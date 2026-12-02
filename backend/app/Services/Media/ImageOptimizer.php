<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Imagick;
use RuntimeException;
use Throwable;

/**
 * Single image pipeline for every admin/partner image upload and for images:convert-avif.
 *
 * Raster uploads (JPEG/PNG/WebP/BMP/TIFF/static GIF) are auto-oriented, converted to sRGB, shrunk to
 * fit the type's max box (aspect ratio kept, never upscaled), stripped of EXIF/ICC/XMP metadata and
 * encoded as AVIF. SVG, animated GIF/WebP, existing AVIF, videos and documents are stored untouched.
 *
 * Encoder: Imagick (libheif) first, GD imageavif() second. If the server has no AVIF encoder at all,
 * WebP is used instead so uploads are still optimized; if neither works the original is stored.
 * Every knob is an Admin → Settings → Appearance row (see the add_image_optimization_settings migration).
 */
class ImageOptimizer
{
    /** Image type => [settings key, default max px]. */
    public const TYPES = [
        'product' => ['image_max_px_product', 2000],
        'category' => ['image_max_px_category', 1000],
        'brand' => ['image_max_px_brand', 800],
        'banner' => ['image_max_px_banner', 2400],
        'content' => ['image_max_px_content', 2000],
        'icon' => ['image_max_px_icon', 600],
    ];

    private const CONVERTIBLE_MIME_TYPES = [
        'image/jpeg', 'image/pjpeg', 'image/png', 'image/webp', 'image/bmp', 'image/x-ms-bmp', 'image/tiff', 'image/gif',
    ];

    private const ENCODER_SPEED = 6;

    private ?string $encoderFormat = null;

    private bool $encoderResolved = false;

    public function enabled(): bool
    {
        return (bool) setting('image_optimization_enabled', true) && $this->encoderFormat() !== null;
    }

    public function quality(): int
    {
        return max(30, min(95, (int) setting('image_avif_quality', 60)));
    }

    public function maxDimension(string $type): int
    {
        [$key, $default] = self::TYPES[$type] ?? self::TYPES['content'];

        return max(64, (int) setting($key, $default));
    }

    public function keepOriginals(): bool
    {
        return (bool) setting('image_keep_originals', false);
    }

    public function isConvertibleMime(?string $mimeType): bool
    {
        return in_array(strtolower((string) $mimeType), self::CONVERTIBLE_MIME_TYPES, true);
    }

    /** 'avif' when the server can encode it, 'webp' as a fallback, null when neither is available. */
    public function encoderFormat(): ?string
    {
        if ($this->encoderResolved) {
            return $this->encoderFormat;
        }

        $this->encoderResolved = true;
        $imagickFormats = class_exists(Imagick::class) ? Imagick::queryFormats() : [];

        $this->encoderFormat = match (true) {
            in_array('AVIF', $imagickFormats, true), function_exists('imageavif') => 'avif',
            in_array('WEBP', $imagickFormats, true), function_exists('imagewebp') => 'webp',
            default => null,
        };

        return $this->encoderFormat;
    }

    /**
     * Store an uploaded image under $directory, optimized when possible.
     *
     * @param  string|null  $basename  file name WITHOUT extension (random when null)
     */
    public function storeUpload(UploadedFile $file, string $directory, string $type = 'content', string $disk = 'public', ?string $basename = null): StoredImage
    {
        $directory = trim($directory, '/');
        $basename ??= Str::random(40);
        $originalExtension = strtolower($file->getClientOriginalExtension() ?: (string) $file->guessExtension()) ?: 'bin';
        $mimeType = (string) $file->getMimeType();
        $originalSize = (int) $file->getSize();

        if ($this->enabled() && $this->isConvertibleMime($mimeType)) {
            $encoded = $this->encodeSafely((string) file_get_contents($file->getRealPath()), $type, $file->getClientOriginalName());

            if ($encoded !== null) {
                [$bytes, $format] = $encoded;
                $path = $directory.'/'.$basename.'.'.$format;
                Storage::disk($disk)->put($path, $bytes);

                if ($this->keepOriginals()) {
                    $file->storeAs($directory, $basename.'.'.$originalExtension, $disk);
                }

                return new StoredImage($path, 'image/'.$format, $format, strlen($bytes), true, $originalSize);
            }
        }

        $path = $file->storeAs($directory, $basename.'.'.$originalExtension, $disk);

        return new StoredImage((string) $path, $mimeType, $originalExtension, $originalSize, false, $originalSize);
    }

    /**
     * Encode raw image bytes. Returns [bytes, format] or null when the image should be kept as-is
     * (unsupported/animated input, no encoder, or encoding failed — failures are logged).
     *
     * @return array{0: string, 1: string}|null
     */
    public function encodeSafely(string $binary, string $type, string $label = ''): ?array
    {
        try {
            return $this->encode($binary, $type);
        } catch (Throwable $e) {
            Log::warning('ImageOptimizer: could not optimize image, keeping original', [
                'image' => $label,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    public function encode(string $binary, string $type): ?array
    {
        $format = $this->encoderFormat();

        if ($format === null || $binary === '') {
            return null;
        }

        $maxDimension = $this->maxDimension($type);

        if (class_exists(Imagick::class) && in_array(strtoupper($format), Imagick::queryFormats(), true)) {
            return $this->encodeWithImagick($binary, $format, $maxDimension);
        }

        return $this->encodeWithGd($binary, $format, $maxDimension);
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function encodeWithImagick(string $binary, string $format, int $maxDimension): ?array
    {
        $image = new Imagick;
        $image->readImageBlob($binary);

        try {
            if ($image->getNumberImages() > 1 || in_array(strtoupper($image->getImageFormat()), ['SVG', 'MVG', 'PDF', 'AVIF', 'HEIC'], true)) {
                return null; // animated or vector/already-modern input: keep the original
            }

            $image->autoOrient();

            if ($image->getImageColorspace() === Imagick::COLORSPACE_CMYK) {
                $image->transformImageColorspace(Imagick::COLORSPACE_SRGB);
            }

            if (max($image->getImageWidth(), $image->getImageHeight()) > $maxDimension) {
                $image->resizeImage($maxDimension, $maxDimension, Imagick::FILTER_LANCZOS, 1, true);
            }

            $image->stripImage();
            $image->setImageFormat($format);
            $image->setOption('heic:speed', (string) self::ENCODER_SPEED);
            $image->setImageCompressionQuality($this->quality());
            $bytes = $image->getImageBlob();
        } finally {
            $image->clear();
        }

        $this->assertDecodable($bytes, $format);

        return [$bytes, $format];
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function encodeWithGd(string $binary, string $format, int $maxDimension): ?array
    {
        $info = @getimagesizefromstring($binary);

        if ($info === false || ! $this->isConvertibleMime($info['mime'] ?? null) || $this->isAnimated($binary, $info['mime'])) {
            return null;
        }

        $image = @imagecreatefromstring($binary);

        if ($image === false) {
            throw new RuntimeException('GD could not decode the image');
        }

        $image = $this->applyExifOrientation($image, $binary, $info['mime']);
        $width = imagesx($image);
        $height = imagesy($image);

        if (max($width, $height) > $maxDimension) {
            $ratio = $maxDimension / max($width, $height);
            $scaled = imagescale($image, max(1, (int) round($width * $ratio)), max(1, (int) round($height * $ratio)), IMG_BICUBIC);
            imagedestroy($image);
            $image = $scaled;
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        $ok = $format === 'avif'
            ? imageavif($image, null, $this->quality(), self::ENCODER_SPEED)
            : imagewebp($image, null, $this->quality());
        $bytes = (string) ob_get_clean();
        imagedestroy($image);

        if (! $ok || $bytes === '') {
            throw new RuntimeException("GD could not encode {$format}");
        }

        $this->assertDecodable($bytes, $format);

        return [$bytes, $format];
    }

    /**
     * Bytes safe to hand to third parties that cannot read AVIF (e.g. OpenAI /images/edits accepts PNG/JPEG/WebP only).
     * AVIF/HEIC input is transcoded to PNG; anything else is returned untouched.
     */
    public function toPortable(string $binary): string
    {
        $head = substr($binary, 0, 32);

        if (! str_contains($head, 'ftypavif') && ! str_contains($head, 'ftypavis') && ! str_contains($head, 'ftypheic')) {
            return $binary;
        }

        try {
            if (class_exists(Imagick::class)) {
                $image = new Imagick;
                $image->readImageBlob($binary);
                $image->setImageFormat('png');
                $png = $image->getImageBlob();
                $image->clear();

                return $png;
            }

            $image = @imagecreatefromstring($binary);

            if ($image !== false) {
                imagesavealpha($image, true);
                ob_start();
                imagepng($image);
                imagedestroy($image);

                return (string) ob_get_clean();
            }
        } catch (Throwable $e) {
            Log::warning('ImageOptimizer: could not transcode AVIF to PNG', ['error' => $e->getMessage()]);
        }

        return $binary;
    }

    /** Verify the encoded bytes are a readable image of the expected format before anything is written. */
    private function assertDecodable(string $bytes, string $format): void
    {
        $info = @getimagesizefromstring($bytes);

        if ($bytes === '' || ($info !== false && ($info['mime'] ?? '') !== 'image/'.$format) || ($info === false && ! str_contains(substr($bytes, 0, 32), 'ftypavif'))) {
            throw new RuntimeException("Encoded {$format} output is not a valid image");
        }
    }

    private function isAnimated(string $binary, string $mimeType): bool
    {
        return match ($mimeType) {
            'image/gif' => substr_count($binary, "\x00\x21\xF9\x04") > 1,
            'image/webp' => str_contains(substr($binary, 0, 64), 'ANIM'),
            default => false,
        };
    }

    private function applyExifOrientation(\GdImage $image, string $binary, string $mimeType): \GdImage
    {
        if ($mimeType !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($binary));
        $rotation = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $rotation === 0 ? $image : (imagerotate($image, $rotation, 0) ?: $image);
    }
}

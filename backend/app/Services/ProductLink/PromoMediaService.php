<?php

namespace App\Services\ProductLink;

use App\Models\ProductImage;
use App\Models\VendorListing;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Client item 7: the vendor's product images / videos with its own share-link QR code stamped in a corner, so sales
 * from social media posts are attributed to the vendor's link (commission-free, see ProductLinkAttributionService).
 *
 * Images are stamped with GD; videos with ffmpeg in a queued job (StampPromoVideoJob). Files are cached on the
 * public disk under promo-media/{listing}/{hash}, the hash covering the source file and the QR url.
 */
class PromoMediaService
{
    public const DIR = 'promo-media';

    public function __construct(private readonly ProductShareLinkService $shareLinks) {}

    /**
     * The listing's media (variant images, else product-level ones — ListingImageResolver's rule), videos included.
     *
     * @return Collection<int, ProductImage>
     */
    public function media(VendorListing $listing): Collection
    {
        $variant = $listing->productVariant;
        if (! $variant) {
            return collect();
        }

        $own = ProductImage::query()->where('product_variant_id', $variant->id)->orderByDesc('is_primary')->orderBy('position')->get();

        return $own->isNotEmpty() ? $own : ProductImage::query()
            ->where('product_id', $variant->product_id)->whereNull('product_variant_id')
            ->orderByDesc('is_primary')->orderBy('position')->get();
    }

    public static function isVideo(ProductImage $media): bool
    {
        return str_starts_with((string) $media->mime_type, 'video/')
            || in_array(strtolower(pathinfo((string) $media->path, PATHINFO_EXTENSION)), ['mp4', 'mov', 'webm', 'm4v'], true);
    }

    /** Absolute path of a ZIP holding every stamped image plus a QR end-card (caller deletes it after sending). */
    public function imagesZip(VendorListing $listing): string
    {
        $zipPath = tempnam(sys_get_temp_dir(), 'promo').'.zip';
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Cannot create promo ZIP.');
        }

        $disk = Storage::disk('public');
        $n = 0;
        foreach ($this->media($listing)->reject(fn ($m) => self::isVideo($m)) as $image) {
            $path = $this->stampedImagePath($listing, $image);
            if ($path) {
                $zip->addFile($disk->path($path), sprintf('image-%02d.jpg', ++$n));
            }
        }
        $zip->addFile($disk->path($this->endCardPath($listing)), 'qr-end-card.png');
        $zip->close();

        return $zipPath;
    }

    /** Stamped copy of one image on the public disk (generated once), or null when the source cannot be read. */
    public function stampedImagePath(VendorListing $listing, ProductImage $image): ?string
    {
        $target = $this->cachePath($listing, $image, 'jpg');
        $disk = Storage::disk('public');
        if ($disk->exists($target)) {
            return $target;
        }

        $binary = Storage::disk($image->disk ?? 'public')->get($image->path);
        $source = $binary ? @imagecreatefromstring($binary) : false;
        if (! $source) {
            return null;
        }

        // Flatten onto white so transparent PNG / WebP do not turn black as JPEG.
        $width = imagesx($source);
        $height = imagesy($source);
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);
        imagedestroy($source);
        $qrSize = max(96, (int) round(min($width, $height) * 0.22));
        $qr = imagecreatefromstring($this->qrPng($listing, $qrSize));
        $inset = max(8, (int) round(min($width, $height) * 0.03));
        imagecopyresampled($canvas, $qr, $width - $qrSize - $inset, $height - $qrSize - $inset, 0, 0, $qrSize, $qrSize, imagesx($qr), imagesy($qr));

        ob_start();
        imagejpeg($canvas, null, 90);
        $disk->put($target, (string) ob_get_clean());
        imagedestroy($canvas);
        imagedestroy($qr);

        return $target;
    }

    /** A square white card with the QR, to append at the end of a video by hand. */
    public function endCardPath(VendorListing $listing): string
    {
        $target = self::DIR.'/'.$listing->id.'/end-card-'.substr(sha1($this->shareLinks->urlFor($listing, ProductShareLinkService::CHANNEL_QR)), 0, 16).'.png';
        $disk = Storage::disk('public');
        if (! $disk->exists($target)) {
            $disk->put($target, $this->qrPng($listing, 1080));
        }

        return $target;
    }

    public static function ffmpegAvailable(): bool
    {
        return Cache::remember('promo_media:ffmpeg', 3600, fn () => Process::run('command -v ffmpeg && command -v ffprobe')->successful());
    }

    public function stampedVideoPath(VendorListing $listing, ProductImage $video): string
    {
        return $this->cachePath($listing, $video, 'mp4');
    }

    /**
     * Product videos and where their stamped copy stands.
     *
     * @return list<array{id: string, name: string, status: string, url: ?string}> status: ready | processing | none
     */
    public function videoStatuses(VendorListing $listing): array
    {
        $disk = Storage::disk('public');

        return $this->media($listing)->filter(fn ($m) => self::isVideo($m))->values()->map(function (ProductImage $video, int $i) use ($listing, $disk) {
            $path = $this->stampedVideoPath($listing, $video);
            $status = $disk->exists($path) ? 'ready' : (Cache::has(self::processingKey($path)) ? 'processing' : 'none');

            return ['id' => (string) $video->id, 'name' => __('product_link.promo.video_n', ['n' => $i + 1]), 'status' => $status, 'url' => $status === 'ready' ? $disk->url($path) : null];
        })->all();
    }

    /** Overlays the QR on the video with ffmpeg (called from the queued job). */
    public function stampVideo(VendorListing $listing, ProductImage $video): void
    {
        $disk = Storage::disk('public');
        $target = $this->stampedVideoPath($listing, $video);
        $source = Storage::disk($video->disk ?? 'public')->path($video->path);

        $probe = Process::run(['ffprobe', '-v', 'error', '-select_streams', 'v:0', '-show_entries', 'stream=width,height', '-of', 'csv=s=x:p=0', $source]);
        [$width, $height] = array_map('intval', explode('x', trim($probe->output())) + [0, 0]);
        if (! $probe->successful() || $width < 1 || $height < 1) {
            throw new RuntimeException('Cannot read video size: '.$probe->errorOutput());
        }

        $qrSize = max(96, (int) round(min($width, $height) * 0.22));
        $inset = max(8, (int) round(min($width, $height) * 0.03));
        $qrFile = tempnam(sys_get_temp_dir(), 'qr').'.png';
        $outFile = tempnam(sys_get_temp_dir(), 'vid').'.mp4';
        file_put_contents($qrFile, $this->qrPng($listing, $qrSize));

        try {
            $result = Process::timeout(900)->run([
                'ffmpeg', '-y', '-i', $source, '-i', $qrFile,
                '-filter_complex', "[0:v][1:v]overlay=W-w-{$inset}:H-h-{$inset}",
                '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '23', '-pix_fmt', 'yuv420p', '-c:a', 'copy', '-movflags', '+faststart',
                $outFile,
            ]);
            if (! $result->successful()) {
                throw new RuntimeException('ffmpeg failed: '.substr($result->errorOutput(), -500));
            }
            $disk->put($target, fopen($outFile, 'r'));
        } finally {
            @unlink($qrFile);
            @unlink($outFile);
            Cache::forget(self::processingKey($target));
        }
    }

    public static function processingKey(string $path): string
    {
        return 'promo_media:processing:'.$path;
    }

    /** PNG of the vendor's QR (QR-channel url), white quiet zone included. */
    private function qrPng(VendorListing $listing, int $size): string
    {
        $margin = max(6, (int) round($size * 0.06));

        return (new PngWriter)->write(new QrCode(
            data: $this->shareLinks->urlFor($listing, ProductShareLinkService::CHANNEL_QR),
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: max(32, $size - 2 * $margin),
            margin: $margin,
        ))->getString();
    }

    private function cachePath(VendorListing $listing, ProductImage $media, string $extension): string
    {
        $hash = sha1(implode('|', [$media->path, $media->size_bytes, $media->updated_at?->timestamp, $this->shareLinks->urlFor($listing, ProductShareLinkService::CHANNEL_QR)]));

        return self::DIR.'/'.$listing->id.'/'.substr($hash, 0, 24).'.'.$extension;
    }
}

<?php

namespace App\Services\PageBuilder\Presets;

use App\Models\File;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Demo imagery of the default home preset (SPEC §6), read from
 * `resources/page-builder/defaults/manifest.json`:
 *
 *   {"files": [{"key": "hero-1", "variant": "desktop"|"mobile"|null, "locale": "en"|"ar"|null,
 *               "path": "hero-1-desktop-en.webp", "width": 1920, "height": 640, "alt_en": "…", "alt_ar": "…"}]}
 *
 * `locale: null` = an image without a text side, used for both languages. A missing manifest, entry or
 * file simply yields null, so the preset degrades to "no image" instead of failing.
 */
class DefaultImageLibrary
{
    public const DISK = 'public';

    public const TARGET_DIRECTORY = 'page-builder/defaults';

    /** @var list<array<string, mixed>>|null */
    private ?array $entries = null;

    /** @var array<string, ?File> */
    private array $files = [];

    public function __construct(private ?string $directory = null)
    {
        $this->directory ??= resource_path('page-builder/defaults');
    }

    /**
     * The manifest entry for (key, locale, variant): the exact locale, else the language-neutral image,
     * else the other language. A `desktop` request also accepts an entry without a variant;
     * a `mobile` request only matches a real mobile image.
     *
     * @return array<string, mixed>|null
     */
    public function entry(string $key, string $locale = 'en', ?string $variant = null): ?array
    {
        $candidates = array_values(array_filter(
            $this->entries(),
            fn (array $entry) => ($entry['key'] ?? null) === $key
                && (($entry['variant'] ?? null) === $variant || ($variant === 'desktop' && ($entry['variant'] ?? null) === null) || ($variant === null && ($entry['variant'] ?? null) === 'desktop')),
        ));

        foreach ([$locale, null, $locale === 'ar' ? 'en' : 'ar'] as $wanted) {
            foreach ($candidates as $entry) {
                if (($entry['locale'] ?? null) === $wanted && is_file($this->directory.'/'.$entry['path'])) {
                    return $entry;
                }
            }
        }

        return null;
    }

    /**
     * File row of a default image (created, and the image copied to the public disk, on first use).
     */
    public function file(string $key, string $locale = 'en', ?string $variant = null): ?File
    {
        $entry = $this->entry($key, $locale, $variant);

        if ($entry === null) {
            return null;
        }

        $path = self::TARGET_DIRECTORY.'/'.basename((string) $entry['path']);

        if (array_key_exists($path, $this->files)) {
            return $this->files[$path];
        }

        try {
            $disk = Storage::disk(self::DISK);
            $source = $this->directory.'/'.$entry['path'];

            if (! $disk->exists($path)) {
                $disk->put($path, (string) file_get_contents($source));
            }

            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

            return $this->files[$path] = File::firstOrCreate(
                ['key' => $path],
                [
                    'path' => $path,
                    'storage_type' => self::DISK,
                    'file_type' => 'page_builder_default',
                    'mime_type' => $extension === 'jpg' ? 'image/jpeg' : "image/{$extension}",
                    'extension' => $extension,
                    'size' => (int) filesize($source),
                    'alt_text_en' => $entry['alt_en'] ?? null,
                    'alt_text_ar' => $entry['alt_ar'] ?? null,
                ],
            );
        } catch (Throwable $e) {
            report($e);

            return $this->files[$path] = null;
        }
    }

    public function fileId(string $key, string $locale = 'en', ?string $variant = null): ?int
    {
        return $this->file($key, $locale, $variant)?->id;
    }

    public function url(string $key, string $locale = 'en', ?string $variant = null): ?string
    {
        $file = $this->file($key, $locale, $variant);

        return $file ? Storage::disk(self::DISK)->url($file->path) : null;
    }

    /**
     * @return array{en: ?string, ar: ?string}
     */
    public function alt(string $key): array
    {
        $entry = $this->entry($key, 'en', 'desktop') ?? $this->entry($key, 'en', 'mobile');

        return ['en' => $entry['alt_en'] ?? null, 'ar' => $entry['alt_ar'] ?? null];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function entries(): array
    {
        if ($this->entries !== null) {
            return $this->entries;
        }

        $manifest = $this->directory.'/manifest.json';
        $decoded = is_file($manifest) ? json_decode((string) file_get_contents($manifest), true) : null;

        return $this->entries = array_values(array_filter(
            is_array($decoded['files'] ?? null) ? $decoded['files'] : [],
            fn ($entry) => is_array($entry) && is_string($entry['key'] ?? null) && is_string($entry['path'] ?? null),
        ));
    }
}

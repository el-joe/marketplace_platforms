<?php

namespace App\Services\Media;

/**
 * Result of ImageOptimizer::storeUpload(): what landed on disk, so callers can fill
 * their `files` / `product_images` rows with the real (post-conversion) mime/size/extension.
 */
final readonly class StoredImage
{
    public function __construct(
        public string $path,
        public string $mimeType,
        public string $extension,
        public int $size,
        public bool $optimized,
        public int $originalSize,
    ) {}
}

<?php

namespace App\Services\PageBuilder\Kinds;

class AdImages4ColKind extends AdImagesKind
{
    public function code(): string
    {
        return 'ad_images_4col';
    }

    protected function defaultAspectRatio(): string
    {
        return '1:1';
    }
}

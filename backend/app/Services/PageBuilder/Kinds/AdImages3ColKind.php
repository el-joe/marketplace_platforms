<?php

namespace App\Services\PageBuilder\Kinds;

class AdImages3ColKind extends AdImagesKind
{
    public function code(): string
    {
        return 'ad_images_3col';
    }

    protected function defaultAspectRatio(): string
    {
        return '4:3';
    }
}

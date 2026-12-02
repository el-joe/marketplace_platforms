<?php

namespace App\Services\PageBuilder\Kinds;

class AdImages2ColKind extends AdImagesKind
{
    public function code(): string
    {
        return 'ad_images_2col';
    }

    protected function defaultAspectRatio(): string
    {
        return '4:3';
    }
}

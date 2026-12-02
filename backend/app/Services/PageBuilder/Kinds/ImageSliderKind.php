<?php

namespace App\Services\PageBuilder\Kinds;

use App\Services\PageBuilder\Templates\Field;

class ImageSliderKind extends AdImagesKind
{
    public function code(): string
    {
        return 'image_slider';
    }

    public function fields(): array
    {
        return [
            Field::textI18n('title'),
            Field::number('columns', 1, 12)->default(5),
            Field::number('rows', 1, 4)->default(1),
            Field::toggle('scrollable')->default(true),
            Field::toggle('show_label')->default(true),
            Field::toggle('show_badge')->default(false),
            Field::select('image_shape', ['rounded', 'circle', 'square'])->default('rounded'),
            Field::select('size_preset', ['small', 'medium', 'large'])->default('medium'),
            Field::select('aspect_ratio', self::ASPECT_RATIOS, 'aspect_ratio'),
        ];
    }
}

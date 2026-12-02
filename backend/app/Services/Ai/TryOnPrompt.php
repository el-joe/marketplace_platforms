<?php

namespace App\Services\Ai;

/**
 * Internal (English) image-edit prompts for virtual try-on, per category try-on type (categories.tryon_type).
 * Image 1 is the customer photo, image 2 the product photo. The person's identity, body, skin tone, pose,
 * head covering and background must never change — only the product is added.
 */
final class TryOnPrompt
{
    public const TYPES = ['glasses', 'watch', 'apparel', 'abaya', 'shoes'];

    /** Types enabled by default (plan M2-10: OpenAI path is good for glasses and watches; others after a bake-off). */
    public const DEFAULT_ENABLED = ['glasses', 'watch'];

    public static function for(?string $type): string
    {
        $base = 'Image 1 is a photo of a customer. Image 2 is a product photo from an online store. ';
        $keep = ' Keep the person exactly the same: face, identity, body shape, skin tone, hair, head covering (hijab if any), pose, expression and background must not change. Reproduce the product faithfully (shape, colour, pattern, logos). Photorealistic, natural lighting. Do not add text, watermarks or other objects.';

        return $base.match ($type) {
            'glasses' => 'Place the eyewear from image 2 on the person\'s face in image 1, correctly sized and aligned with the eyes and ears.',
            'watch' => 'Put the watch from image 2 on the person\'s visible wrist in image 1, correctly sized and oriented.',
            'shoes' => 'Put the shoes from image 2 on the person\'s feet in image 1.',
            'abaya' => 'Dress the person in image 1 in the abaya from image 2, keeping its length, drape, colour and embroidery.',
            default => 'Dress the person in image 1 in the garment from image 2, keeping its colour, pattern and silhouette.',
        }.$keep;
    }
}

<?php

namespace App\Services\Ai;

use App\Services\Ai\Contracts\AiPlatformProvider;
use App\Services\Ai\Data\AiRequest;
use App\Services\Ai\Data\AiResult;
use App\Services\AiProviderInterface;
use Illuminate\Support\Str;

/**
 * Deterministic stand-in for OpenAI (setting ai_provider = mock): no network, no cost, same input → same output.
 *
 * Every Nawy AI feature runs end-to-end locally with it: text tasks build sample output from the request context,
 * embeddings are feature-hashed bag-of-words vectors (so word overlap gives real similarity), moderation passes
 * everything except text containing "unsafe-test", and image editing composites the product onto the photo.
 */
class MockAiProvider implements AiPlatformProvider, AiProviderInterface
{
    public function name(): string
    {
        return 'mock';
    }

    public function generateJson(AiRequest $request): AiResult
    {
        $c = $request->context;

        $data = match ($request->task) {
            'write' => $this->write($c),
            'translate' => $this->translate($c),
            'improve' => ['text' => trim((string) ($c['text'] ?? '')).(($c['locale'] ?? 'en') === 'ar' ? ' — صياغة محسّنة وواضحة.' : ' — refined, clear wording.')],
            'image_review' => $this->imageReview($c),
            'vision_describe' => $this->visionDescribe($c),
            'categorise' => $this->categorise($c),
            'assistant_intent' => $this->assistantIntent($c),
            'assistant_reply' => $this->assistantReply($c),
            'insights' => $this->insights($c),
            'pricing_explain' => [
                'text_en' => 'Similar products sell between the low and high values shown; pricing inside the suggested band keeps you competitive.',
                'text_ar' => 'تُباع المنتجات المشابهة بين القيمتين المعروضتين؛ التسعير داخل النطاق المقترح يبقيك منافسًا.',
            ],
            default => [],
        };

        $tokensIn = (int) ceil(mb_strlen($request->system.$request->user) / 4);

        return new AiResult($data, $request->model, $tokensIn, 0, (int) ceil(mb_strlen(json_encode($data, JSON_UNESCAPED_UNICODE)) / 4));
    }

    public function embed(array $texts, string $model, int $dimensions): AiResult
    {
        $vectors = array_map(fn (string $text) => self::hashVector($text, $dimensions), array_values($texts));

        return new AiResult($vectors, $model, (int) ceil(mb_strlen(implode(' ', $texts)) / 4));
    }

    public function moderate(?string $text, ?string $imageDataUrl, string $model): AiResult
    {
        $flagged = $text !== null && str_contains(mb_strtolower($text), 'unsafe-test');

        return new AiResult(['flagged' => $flagged, 'categories' => $flagged ? ['harassment'] : []], $model);
    }

    public function editImages(array $images, string $prompt, string $model, ?string $safetyIdentifier = null): AiResult
    {
        return new AiResult(self::composite($images[0] ?? '', $images[1] ?? null), $model, 0, 0, 0, 0, 0);
    }

    /** Placeholder art: a soft gradient with the subject name, so the accept/use flow can be tested locally. */
    public function generateImage(string $prompt, string $model, string $size = '1024x1024', ?string $safetyIdentifier = null): AiResult
    {
        [$w, $h] = array_map('intval', explode('x', $size) + [1 => 1024]);
        $image = imagecreatetruecolor($w, $h);
        $seed = crc32($prompt);
        for ($y = 0; $y < $h; $y++) {
            $t = $y / max(1, $h - 1);
            $color = imagecolorallocate($image, (int) (120 + 100 * $t), (int) (60 + ($seed % 120) * (1 - $t)), (int) (200 - 80 * $t));
            imageline($image, 0, $y, $w, $y, $color);
        }
        preg_match('/"([^"]{1,40})"/', $prompt, $m);
        $label = 'AI image (mock): '.($m[1] ?? 'category');
        imagestring($image, 5, 24, $h - 40, $label, imagecolorallocate($image, 255, 255, 255));

        ob_start();
        imagejpeg($image, null, 85);
        imagedestroy($image);

        return new AiResult((string) ob_get_clean(), $model);
    }

    // ─── Legacy AiProviderInterface ───────────────────────────────────────

    public function enhanceImage(string $imagePath): string
    {
        // Mock: "before" and "after" are identical during development.
        return $imagePath;
    }

    public function generateTryOn(string $personPhoto, string $productImage): string
    {
        return 'placeholders/tryon_placeholder.jpg';
    }

    public function generateVideo(string $prompt, array $sourceImages): string
    {
        return 'placeholders/video_placeholder.mp4';
    }

    // ─── Deterministic helpers ─────────────────────────────────────────────

    /**
     * Feature-hashed, L2-normalised bag of words (Arabic + Latin). Shared words → higher cosine similarity.
     *
     * @return list<float>
     */
    public static function hashVector(string $text, int $dimensions): array
    {
        $vector = array_fill(0, $dimensions, 0.0);
        preg_match_all('/[\p{L}\p{N}]{2,}/u', mb_strtolower($text), $matches);

        foreach ($matches[0] as $word) {
            $hash = crc32($word);
            $vector[$hash % $dimensions] += ($hash & 1) ? 1.0 : -1.0;
        }

        $norm = sqrt(array_sum(array_map(fn ($v) => $v * $v, $vector)));
        if ($norm == 0.0) {
            $vector[0] = 1.0;

            return $vector;
        }

        return array_map(fn ($v) => $v / $norm, $vector);
    }

    /** Product image scaled onto the person photo with an "AI preview (mock)" label; webp/jpeg bytes. */
    public static function composite(string $personBytes, ?string $productBytes): string
    {
        $person = $personBytes !== '' ? @imagecreatefromstring($personBytes) : false;
        if (! $person) {
            $person = imagecreatetruecolor(768, 1024);
            imagefill($person, 0, 0, imagecolorallocate($person, 240, 240, 240));
        }

        $width = imagesx($person);
        $height = imagesy($person);

        if ($productBytes && ($product = @imagecreatefromstring($productBytes))) {
            $targetWidth = (int) ($width * 0.45);
            $targetHeight = (int) (imagesy($product) * $targetWidth / max(1, imagesx($product)));
            imagecopyresampled($person, $product, (int) (($width - $targetWidth) / 2), (int) (($height - $targetHeight) / 2), 0, 0, $targetWidth, $targetHeight, imagesx($product), imagesy($product));
            imagedestroy($product);
        }

        $bar = imagecolorallocatealpha($person, 0, 0, 0, 60);
        imagefilledrectangle($person, 0, $height - 40, $width, $height, $bar);
        imagestring($person, 5, 12, $height - 30, 'AI preview (mock provider)', imagecolorallocate($person, 255, 255, 255));

        ob_start();
        imagejpeg($person, null, 85);
        imagedestroy($person);

        return (string) ob_get_clean();
    }

    /** @param array<string, mixed> $c */
    private function write(array $c): array
    {
        $nameEn = trim((string) ($c['name_en'] ?? '')) ?: (trim((string) ($c['title_en'] ?? '')) ?: (trim((string) ($c['name_ar'] ?? '')) !== '' ? 'Product '.Str::limit((string) $c['name_ar'], 40, '') : 'Nawy product'));
        $nameAr = trim((string) ($c['name_ar'] ?? '')) ?: 'منتج '.$nameEn;
        $catEn = (string) ($c['category_en'] ?? 'our catalog');
        $catAr = (string) ($c['category_ar'] ?? 'متجرنا');
        $tone = (string) ($c['tone'] ?? 'marketing');

        $titleEn = trim((string) ($c['title_en'] ?? '')) ?: $nameEn;
        $titleAr = trim((string) ($c['title_ar'] ?? '')) ?: $nameAr;

        $values = [
            'name' => ['en' => Str::limit($nameEn, 120, ''), 'ar' => Str::limit($nameAr, 120, '')],
            'title' => ['en' => Str::limit($titleEn, 120, ''), 'ar' => Str::limit($titleAr, 120, '')],
            'subtitle' => ['en' => "Discover {$titleEn} on Nawy", 'ar' => "اكتشف {$titleAr} على ناوي"],
            'cta_label' => ['en' => 'Shop now', 'ar' => 'تسوّق الآن'],
            'excerpt' => ['en' => "A quick guide to {$titleEn}: what to look for and how to choose.", 'ar' => "دليل سريع حول {$titleAr}: ما الذي تبحث عنه وكيف تختار."],
            'body' => [
                'en' => "{$titleEn}\n\nHere is what you need to know before you choose.\n\n- Compare features that matter to you\n- Check sizes and care instructions\n- Read customer reviews\n\nFind the best picks on Nawy.",
                'ar' => "{$titleAr}\n\nإليك ما تحتاج معرفته قبل الاختيار.\n\n- قارن المزايا المهمة لك\n- تحقق من المقاسات وطريقة العناية\n- اقرأ تقييمات العملاء\n\nاعثر على أفضل الخيارات على ناوي.",
            ],
            'short_desc' => [
                'en' => "{$nameEn}: a practical pick from {$catEn}, made for everyday use.",
                'ar' => "{$nameAr}: اختيار عملي من {$catAr}، مناسب للاستخدام اليومي.",
            ],
            'description' => [
                'en' => "{$nameEn} brings quality and value to {$catEn}.\n\n- Carefully selected by Nawy\n- Easy to use and care for\n- Great as a gift".($tone === 'formal' ? '' : "\n\nOrder today and enjoy fast delivery."),
                'ar' => "يقدّم {$nameAr} الجودة والقيمة ضمن {$catAr}.\n\n- مختار بعناية من ناوي\n- سهل الاستخدام والعناية\n- هدية مناسبة".($tone === 'formal' ? '' : "\n\nاطلبه اليوم واستمتع بتوصيل سريع."),
            ],
            'seo_title' => ['en' => Str::limit("{$nameEn} | Nawy", 60, ''), 'ar' => Str::limit("{$nameAr} | ناوي", 60, '')],
            'seo_description' => [
                'en' => Str::limit("Shop {$nameEn} in {$catEn} on Nawy. Quality products, fast delivery and easy returns.", 160, ''),
                'ar' => Str::limit("تسوّق {$nameAr} في {$catAr} على ناوي. منتجات بجودة عالية وتوصيل سريع وإرجاع سهل.", 160, ''),
            ],
        ];

        $fields = (array) ($c['fields'] ?? array_keys($values));
        $out = [];
        foreach ($fields as $field) {
            $pair = $values[$field] ?? ['en' => "{$nameEn} — {$field}", 'ar' => "{$nameAr} — {$field}"];
            $out[$field.'_en'] = $pair['en'];
            $out[$field.'_ar'] = $pair['ar'];
        }

        return $out;
    }

    /** @param array<string, mixed> $c */
    private function translate(array $c): array
    {
        $to = (string) ($c['to'] ?? 'en');
        $prefix = $to === 'ar' ? '[ترجمة] ' : '[EN] ';
        $glossary = (array) ($c['keep'] ?? []);

        $out = [];
        foreach ((array) ($c['texts'] ?? []) as $key => $text) {
            $out[] = ['key' => (string) $key, 'text' => $prefix.$text];
        }

        return ['translations' => $out, 'kept_terms' => array_values($glossary)];
    }

    /** @param array<string, mixed> $c */
    private function imageReview(array $c): array
    {
        $issues = (array) ($c['local_issues'] ?? []);

        return [
            'score' => max(2, 9 - 2 * count($issues)),
            'issues' => array_values($issues),
            'tips_en' => $issues === [] ? ['Looks good. A plain light background and a second angle would help shoppers.'] : ['Use at least 1000×1000 px, good light and a plain background.'],
            'tips_ar' => $issues === [] ? ['الصورة جيدة. خلفية فاتحة سادة وزاوية ثانية تساعد المشتري.'] : ['استخدم صورة 1000×1000 بكسل على الأقل بإضاءة جيدة وخلفية سادة.'],
        ];
    }

    /** @param array<string, mixed> $c */
    private function visionDescribe(array $c): array
    {
        // Mock "vision": the photo's file name words if meaningful, else a catalog product picked by the image hash.
        $words = trim(preg_replace('/[^\p{L}]+/u', ' ', pathinfo((string) ($c['filename'] ?? ''), PATHINFO_FILENAME)) ?? '');
        $generic = $words === '' || preg_match('/^(img|image|photo|pxl|dsc|screenshot|whatsapp|download|file|test)\b/i', $words);
        $sample = (array) ($c['catalog_sample'] ?? []);

        if ($generic && $sample !== []) {
            $pick = $sample[crc32((string) ($c['image_hash'] ?? '')) % count($sample)];
            $en = (string) ($pick['en'] ?? 'product');
            $ar = (string) ($pick['ar'] ?? $en);
        } else {
            $en = $words !== '' ? $words : 'product';
            $ar = $en;
            // Use the Arabic name of the catalog product that shares the most words with the file name.
            $best = 0;
            foreach ($sample as $item) {
                $hits = count(array_intersect(preg_split('/\s+/', mb_strtolower($en)) ?: [], preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower((string) ($item['en'] ?? ''))) ?: []));
                if ($hits > $best) {
                    $best = $hits;
                    $ar = (string) ($item['ar'] ?? $en);
                }
            }
        }

        return [
            'is_product' => true,
            'product_type' => Str::limit($en, 60, ''),
            'category_guess' => '',
            'colours' => [],
            'material' => '',
            'style' => '',
            'description_en' => $en,
            'description_ar' => $ar,
            'keywords_en' => array_values(array_slice(preg_split('/\s+/', $en) ?: [], 0, 6)),
            'keywords_ar' => array_values(array_slice(preg_split('/\s+/u', $ar) ?: [], 0, 6)),
        ];
    }

    /** @param array<string, mixed> $c */
    private function categorise(array $c): array
    {
        $candidates = array_values((array) ($c['candidates'] ?? []));
        if ($candidates === []) {
            return ['category_id' => '', 'confidence' => 0, 'alternative_ids' => []];
        }

        return [
            'category_id' => (string) $candidates[0]['id'],
            'confidence' => 0.82,
            'alternative_ids' => array_map(fn ($cand) => (string) $cand['id'], array_slice($candidates, 1, 2)),
        ];
    }

    /** @param array<string, mixed> $c */
    private function assistantIntent(array $c): array
    {
        $text = (string) ($c['text'] ?? '');
        $arabicDigits = ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9'];
        $normalized = strtr($text, $arabicDigits);
        preg_match('/(\d+(?:\.\d+)?)/', $normalized, $m);
        $budget = isset($m[1]) ? (float) $m[1] : 0.0;

        $stop = ['i', 'want', 'need', 'a', 'an', 'the', 'for', 'my', 'with', 'budget', 'of', 'under', 'to', 'and', 'gift', 'something',
            'أريد', 'اريد', 'ابغى', 'أبغى', 'هدية', 'لأمي', 'لامي', 'بميزانية', 'ميزانية', 'تحت', 'من', 'في', 'على', 'ريال', 'ريالا', 'ريالًا', 'درهم', 'جنيه', 'aed', 'sar', 'egp', 'dirham', 'riyal'];
        preg_match_all('/[\p{L}]{2,}/u', mb_strtolower($normalized), $words);
        $keywords = array_values(array_diff($words[0], $stop));

        $isGift = (bool) preg_match('/gift|هدية|هديه/iu', $text);

        return [
            'intent' => $isGift ? 'gift' : 'find',
            'on_topic' => true,
            'recipient' => preg_match('/mom|mother|أمي|امي|لأمي|لامي/iu', $text) ? 'mother' : '',
            'max_price' => $budget,
            'currency' => '',
            'query_en' => implode(' ', $keywords),
            'query_ar' => implode(' ', $keywords),
            'keywords' => array_slice($keywords, 0, 6),
        ];
    }

    /** @param array<string, mixed> $c */
    private function assistantReply(array $c): array
    {
        $ar = ($c['locale'] ?? 'ar') === 'ar';
        $candidates = array_values((array) ($c['candidates'] ?? []));

        if ($candidates === []) {
            return [
                'reply_text' => $ar ? 'لم أجد منتجات مطابقة تمامًا لطلبك الآن. جرّب وصفًا آخر أو ميزانية مختلفة.' : "I couldn't find an exact match right now. Try another description or budget.",
                'items' => [],
                'follow_up_chips' => $ar ? ['أرخص', 'هدايا', 'عطور'] : ['Cheaper', 'Gifts', 'Perfumes'],
            ];
        }

        $items = array_map(fn ($cand) => [
            'key' => (string) $cand['key'],
            'reason' => $ar ? 'مناسب لطلبك وضمن الميزانية.' : 'A good match for your request and budget.',
        ], array_slice($candidates, 0, 6));

        return [
            'reply_text' => $ar ? 'هذه اقتراحات مناسبة من ناوي:' : 'Here are some good picks from Nawy:',
            'items' => $items,
            'follow_up_chips' => $ar ? ['أرخص', 'خيارات أكثر', 'الأعلى تقييمًا'] : ['Cheaper', 'More options', 'Top rated'],
        ];
    }

    /** @param array<string, mixed> $c */
    private function insights(array $c): array
    {
        $m = (array) ($c['metrics'] ?? []);
        $ar = ($c['locale'] ?? 'en') === 'ar';
        $out = [];

        foreach ((array) ($m['sales_by_currency'] ?? []) as $currency => $row) {
            $out[] = [
                'title' => $ar ? "مبيعاتك بعملة {$currency}" : "Your {$currency} sales",
                'detail' => $ar
                    ? "حققت {$row['revenue']} {$currency} من {$row['orders']} طلبات ({$row['units']} قطعة) خلال آخر {$m['period_days']} يومًا."
                    : "You made {$row['revenue']} {$currency} from {$row['orders']} orders ({$row['units']} units) in the last {$m['period_days']} days.",
                'metric_refs' => ['sales_by_currency', 'period_days'],
                'action' => $ar ? 'حافظ على توفر المخزون للمنتجات الأكثر طلبًا.' : 'Keep your best sellers in stock.',
            ];
        }

        if ($top = ($m['top_products_by_units'][0] ?? null)) {
            $out[] = [
                'title' => $ar ? 'المنتج الأكثر مبيعًا' : 'Best seller',
                'detail' => $ar ? "{$top['product']} هو الأكثر مبيعًا بعدد {$top['units']} قطعة." : "{$top['product']} leads with {$top['units']} units sold.",
                'metric_refs' => ['top_products_by_units'],
                'action' => $ar ? 'روّج له في حملة أو عرض حزمة.' : 'Promote it in a campaign or bundle offer.',
            ];
        }

        if (($m['cancelled_or_returned_lines'] ?? 0) > 0) {
            $out[] = [
                'title' => $ar ? 'الإلغاءات والمرتجعات' : 'Cancellations and returns',
                'detail' => $ar ? "{$m['cancelled_or_returned_lines']} بنود أُلغيت أو أُرجعت في هذه الفترة." : "{$m['cancelled_or_returned_lines']} order lines were cancelled or returned in this period.",
                'metric_refs' => ['cancelled_or_returned_lines'],
                'action' => $ar ? 'راجع الأوصاف والصور لتقليل المرتجعات.' : 'Check descriptions and photos to reduce returns.',
            ];
        }

        if ($out === []) {
            $out[] = [
                'title' => $ar ? 'ابدأ بجذب أول الطلبات' : 'Get your first orders',
                'detail' => $ar ? 'لا توجد مبيعات في هذه الفترة بعد. الصور الواضحة والأوصاف الكاملة ترفع التحويل.' : 'No sales in this period yet. Clear photos and complete descriptions lift conversion.',
                'metric_refs' => ['sales_by_currency'],
                'action' => $ar ? 'استخدم الكتابة بالذكاء الاصطناعي لتحسين منتجاتك.' : 'Use AI writing to improve your listings.',
            ];
        }

        return ['insights' => array_slice($out, 0, 5)];
    }
}

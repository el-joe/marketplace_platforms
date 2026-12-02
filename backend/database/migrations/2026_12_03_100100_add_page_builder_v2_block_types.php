<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Page Builder v2 (SPEC §2): kind catalogue rows for the block types that had none
 * (`ad_images_3col`, `app_download_banner` were already hydrated) and the new marketplace/engagement kinds.
 * Seeders do not run on live, so the rows are inserted here (BlockTypeSeeder carries the same rows).
 */
return new class extends Migration
{
    /** @var list<string> */
    private const CODES = ['ad_images_3col', 'app_download_banner', 'value_props', 'featured_marketers', 'classified_showcase', 'placement_banner'];

    public function up(): void
    {
        $sortOrder = (int) DB::table('block_types')->max('sort_order');

        foreach ($this->rows() as $row) {
            if (DB::table('block_types')->where('code', $row['code'])->exists()) {
                continue;
            }

            DB::table('block_types')->insert([
                'id' => (string) Str::uuid(),
                'code' => $row['code'],
                'label_en' => $row['label_en'],
                'label_ar' => $row['label_ar'],
                'group' => $row['group'],
                'icon' => $row['icon'],
                'description_en' => $row['description_en'],
                'description_ar' => $row['description_ar'],
                'config_schema' => json_encode($row['config_schema']),
                'default_config' => json_encode((object) $row['default_config']),
                'is_active' => true,
                'requires_permission' => null,
                'max_per_page' => $row['max_per_page'],
                'sort_order' => ++$sortOrder,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('block_types')->whereIn('code', self::CODES)->delete();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(): array
    {
        return [
            [
                'code' => 'ad_images_3col', 'group' => 'ads_banners', 'icon' => 'view-columns', 'max_per_page' => null,
                'label_en' => 'Ad Images (3-col)', 'label_ar' => 'صور إعلانية ثلاثة أعمدة',
                'description_en' => 'Three image tiles in a row.',
                'description_ar' => 'ثلاث صور إعلانية في صف واحد.',
                'config_schema' => ['title_en', 'title_ar', 'aspect_ratio'],
                'default_config' => ['aspect_ratio' => '4:3'],
            ],
            [
                'code' => 'app_download_banner', 'group' => 'engagement', 'icon' => 'device-phone-mobile', 'max_per_page' => 2,
                'label_en' => 'App Download Banner', 'label_ar' => 'بانر تحميل التطبيق',
                'description_en' => 'Band inviting visitors to download the mobile app, with store badges.',
                'description_ar' => 'شريط يدعو الزوار لتحميل تطبيق الجوال مع شارات المتاجر.',
                'config_schema' => ['title_en', 'title_ar', 'subtitle_en', 'subtitle_ar', 'background_color', 'app_store_url', 'play_store_url', 'phone_mockup_url', 'phone_mockup_url_ar'],
                'default_config' => ['background_color' => '#11535F'],
            ],
            [
                'code' => 'value_props', 'group' => 'engagement', 'icon' => 'check-badge', 'max_per_page' => 2,
                'label_en' => 'Value Props', 'label_ar' => 'مزايا المتجر',
                'description_en' => 'Trust strip: icon, title and short text tiles (delivery, returns, payment, support).',
                'description_ar' => 'شريط الثقة: أيقونة وعنوان ونص قصير (التوصيل، الإرجاع، الدفع، الدعم).',
                'config_schema' => ['items'],
                'default_config' => ['items' => []],
            ],
            [
                'code' => 'featured_marketers', 'group' => 'marketplace', 'icon' => 'user-group', 'max_per_page' => 1,
                'label_en' => 'Featured Marketers', 'label_ar' => 'متاجر المشاهير المميزة',
                'description_en' => 'Rail of the celebrity stores featured for the country.',
                'description_ar' => 'شريط متاجر المشاهير المميزة في الدولة.',
                'config_schema' => ['title_en', 'title_ar', 'max_items'],
                'default_config' => ['max_items' => 12],
            ],
            [
                'code' => 'classified_showcase', 'group' => 'marketplace', 'icon' => 'megaphone', 'max_per_page' => 1,
                'label_en' => 'Classifieds Showcase', 'label_ar' => 'عرض الإعلانات المبوبة',
                'description_en' => 'Classified sections placed on the home page with their newest ads.',
                'description_ar' => 'أقسام الإعلانات المبوبة المعروضة في الصفحة الرئيسية مع أحدث إعلاناتها.',
                'config_schema' => ['title_en', 'title_ar', 'max_sections', 'per_section'],
                'default_config' => ['max_sections' => 6, 'per_section' => 8],
            ],
            [
                'code' => 'placement_banner', 'group' => 'marketplace', 'icon' => 'rectangle-group', 'max_per_page' => null,
                'label_en' => 'Placement Banner', 'label_ar' => 'بانر موضع إعلاني',
                'description_en' => 'Shows the live banner or paid ad of a homepage placement.',
                'description_ar' => 'يعرض البانر أو الإعلان المدفوع النشط لأحد مواضع الصفحة الرئيسية.',
                'config_schema' => ['placement'],
                'default_config' => ['placement' => 'homepage_midpage'],
            ],
        ];
    }
};

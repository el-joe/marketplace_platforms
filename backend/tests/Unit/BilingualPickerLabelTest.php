<?php

namespace Tests\Unit;

use App\Support\Bilingual;
use Tests\TestCase;

class BilingualPickerLabelTest extends TestCase
{
    public function test_sku_label_falls_back_to_other_language_then_marks_missing_name(): void
    {
        app()->setLocale('ar');

        $this->assertSame('Phone — SKU-1', Bilingual::skuLabel(['name_ar' => '', 'name_en' => 'Phone'], 'SKU-1'));
        $this->assertSame('SKU-2 — '.__('admin.page_builder.create_page_modal.no_name'), Bilingual::skuLabel(['name_ar' => '', 'name_en' => ''], 'SKU-2'));
    }

    public function test_picker_label_tags_records_without_arabic_name_only_in_arabic(): void
    {
        app()->setLocale('ar');
        $tag = ' ('.__('admin.page_builder.create_page_modal.missing_ar_name').')';

        $this->assertSame('Baseus'.$tag, Bilingual::pickerLabel(['name_ar' => null, 'name_en' => 'Baseus']));
        $this->assertSame('أديداس', Bilingual::pickerLabel(['name_ar' => 'أديداس', 'name_en' => 'Adidas']));

        app()->setLocale('en');
        $this->assertSame('Baseus', Bilingual::pickerLabel(['name_ar' => null, 'name_en' => 'Baseus']));
    }
}

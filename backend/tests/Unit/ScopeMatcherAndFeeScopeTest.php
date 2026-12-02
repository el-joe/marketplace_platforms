<?php

namespace Tests\Unit;

use App\Enums\CommissionVertical;
use App\Enums\MarketingFeeType;
use App\Models\MarketingFeeCountrySetting;
use App\Support\Scope\ScopeMatcher;
use PHPUnit\Framework\TestCase;

/**
 * Wave 2 marketers stream: the shared all / selected / all-except matcher (M2-29 job sections, M2-02 challenge
 * scope) and the marketing fixed-fee type scope (M2-06).
 */
class ScopeMatcherAndFeeScopeTest extends TestCase
{
    public function test_selected_parent_covers_its_children_and_all_except_excludes_them(): void
    {
        $chain = ['child', 'parent', 'root'];

        $this->assertTrue(ScopeMatcher::matches(ScopeMatcher::ALL, [], $chain));
        $this->assertTrue(ScopeMatcher::matches(ScopeMatcher::SELECTED, ['parent'], $chain));
        $this->assertFalse(ScopeMatcher::matches(ScopeMatcher::SELECTED, ['other'], $chain));
        $this->assertFalse(ScopeMatcher::matches(ScopeMatcher::ALL_EXCEPT, ['root'], $chain));
        $this->assertTrue(ScopeMatcher::matches(ScopeMatcher::ALL_EXCEPT, ['other'], $chain));
        $this->assertFalse(ScopeMatcher::matches(ScopeMatcher::NONE, [], $chain));
    }

    public function test_fixed_fee_all_except_fbn_skips_only_fbn(): void
    {
        $row = new MarketingFeeCountrySetting(['applies_to_mode' => 'all_except', 'applies_to_types' => ['fbn']]);

        $this->assertTrue($row->appliesToType(MarketingFeeType::Fbm));
        $this->assertFalse($row->appliesToType(MarketingFeeType::Fbn));
        $this->assertTrue($row->appliesToType(MarketingFeeType::Fbp));
        $this->assertTrue($row->appliesToVertical(CommissionVertical::Classified));
    }

    public function test_fixed_fee_vertical_scope_limits_classified_and_travel(): void
    {
        $row = new MarketingFeeCountrySetting(['applies_to_verticals' => ['travel']]);

        $this->assertFalse($row->appliesToVertical(CommissionVertical::Classified));
        $this->assertTrue($row->appliesToVertical(CommissionVertical::Travel));
    }
}

<?php

return [
    'link' => 'Commission',
    'title' => 'Commission — :category',
    'parent' => 'Sub-category of :parent. Blank fields inherit from it.',
    'help' => [
        'platform' => 'Classified sales are agreed between the seller and the buyer outside the platform, so the platform takes no commission on the sale price itself. The platform earns from classifieds through the campaign fee (per country, for all classified sections) and the commission fee below, taken from every marketer commission earned in this category.',
        'marketer' => 'Influencers earn the fixed amount per campaign set here. Affiliate and broker rates are agreed per marketer on the marketer\'s profile.',
        'marketer_link' => 'Marketers',
        'inherit' => 'Leave a field blank to inherit it (parent section, then the country default). New categories inherit automatically. These are the same values as the category rows in Marketer Settings; changes apply to new campaigns and commissions only.',
        'split' => 'Commission split per category: every marketer commission earned in this category (paid by the seller) is split between the platform (commission fee: % + fixed) and the marketer (the rest). The "Split" column shows the result for a commission of 100.',
        'defaults_link' => 'Country defaults (Marketer Settings)',
    ],
    'columns' => [
        'country' => 'Country',
        'influencer' => 'Influencer amount per campaign',
        'fee_percentage' => 'Platform commission fee (%)',
        'fee_fixed' => 'Platform commission fee (fixed)',
        'campaign_fee' => 'Campaign fee (all classifieds)',
        'split' => 'Split (of 100 commission)',
    ],
    'inherits_value' => 'Blank = :value',
    'split_value' => 'Platform :platform · Marketer :marketer :currency',
    'inherits' => 'Inherited',
    'campaign_fee_link' => 'Marketing fees',
    'saved' => 'Category commission settings saved.',
];

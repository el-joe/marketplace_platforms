<?php

/*
| صفحات المحاور في لوحة الإدارة (المالية، دليل الأشخاص، التقارير) — المرحلة الثانية، مسار admin-ia.
*/

return [
    'only_your_screens' => 'تظهر لك فقط الشاشات التي يسمح بها دورك.',
    'open' => 'فتح',
    'empty' => 'لا توجد شاشات متاحة لدورك في هذا القسم.',

    'finance' => [
        'nav' => 'نظرة عامة على المالية',
        'title' => 'المالية',
        'subtitle' => 'كل شاشات المالية في مكان واحد.',
        'sections' => [
            'money_out' => 'الأموال الصادرة',
            'money_in' => 'الأموال الواردة والتسوية',
            'finance_reports' => 'التقارير والعمولات',
            'subscriptions' => 'الاشتراكات',
        ],
        'counts' => [
            'pending_payouts' => 'مدفوعات بانتظار الاعتماد',
            'pending_withdrawals' => 'طلبات سحب معلقة',
            'pending_refunds' => 'مبالغ مستردة قيد المراجعة',
        ],
    ],

    'people' => [
        'nav' => 'دليل الأشخاص',
        'title' => 'الأشخاص',
        'subtitle' => 'كل أنواع الحسابات على المنصة. افتح القائمة للبحث والتصفية والإدارة.',
        'sections' => [
            'buyers' => 'المشترون',
            'sellers' => 'البائعون والشركاء',
            'delivery' => 'التوصيل',
            'in_store' => 'داخل المتجر',
            'platform_team' => 'فريق المنصة',
        ],
    ],

    'reports' => [
        'nav' => 'التقارير',
        'title' => 'التقارير',
        'subtitle' => 'كل التقارير وشاشات التحليلات مجمعة حسب المجال. يحتفظ كل تقرير بفلاتره وتصديره.',
        'sections' => [
            'overview' => 'نظرة عامة على الأعمال',
            'finance' => 'المالية',
            'operations' => 'العمليات',
            'catalog' => 'الكتالوج والمحتوى',
            'audit' => 'التدقيق',
        ],
    ],

    'descriptions' => [
        'admin.payouts.index' => 'مراجعة واعتماد ومعالجة مدفوعات البائعين',
        'admin.delivery.payouts.index' => 'دفع مستحقات المناديب',
        'admin.wallets.withdrawals' => 'قائمة طلبات السحب من المحافظ',
        'admin.wallets.index' => 'الأرصدة والتجميد والتسويات',
        'admin.transactions.index' => 'المدفوعات وتأكيد التحويلات البنكية',
        'admin.transactions.refunds.index' => 'قبول أو رفض الاسترداد',
        'admin.ledger.index' => 'دفتر القيود المزدوجة (للقراءة فقط)',
        'admin.delivery.cod-settlements.index' => 'توريد نقد التوصيل',
        'admin.wallets.cod-settlements' => 'تسوية ضمان المحفظة',
        'admin.reports.financial.index' => 'الإيرادات والرسوم والتصدير',
        'admin.warranty-purchases.index' => 'مبيعات الضمان',
        'admin.product-link-commission.index' => 'قواعد العمولة',
        'admin.subscriptions.index' => 'اشتراكات البائعين',
        'admin.subscriptions.plans.index' => 'الخطط والأسعار',
        'admin.subscriptions.invoices.index' => 'الفواتير وحالة الدفع',
        'admin.customers.index' => 'حسابات المتسوقين',
        'admin.vendors.index' => 'حسابات البائعين',
        'admin.vendor-applications.index' => 'طلبات تسجيل بانتظار المراجعة',
        'admin.marketers.index' => 'صناع المحتوى والمسوقون بالعمولة',
        'admin.travel.agencies.index' => 'حسابات وكالات السفر',
        'admin.delivery.agents.index' => 'المناديب والسائقون',
        'admin.shipping-companies.index' => 'شركات الشحن ومشرفوها',
        'admin.store-staff.index' => 'كاشير نقاط البيع والمشرفون',
        'admin.admins.index' => 'حسابات الإدارة',
        'admin.roles.index' => 'من يستطيع فعل ماذا',
        'admin.analytics.index' => 'المبيعات والزيارات والتحويل',
        'admin.ai.index' => 'استخدام الذكاء الاصطناعي ورؤاه',
        'admin.marketer-campaigns.financials' => 'إيرادات حملات المسوقين',
        'admin.carrier-scorecard.index' => 'جودة شركات الشحن والتزامها',
        'admin.pos-reports.index' => 'مبيعات المتاجر',
        'admin.fbn.minimum-prices.index' => 'تقرير الحد الأدنى للأسعار',
        'admin.bestsellers.index' => 'المنتجات الأكثر مبيعاً',
        'admin.portal-analytics.index' => 'مسار تسجيل البائعين',
        'admin.activity-log.index' => 'من غيّر ماذا ومتى',
    ],
];

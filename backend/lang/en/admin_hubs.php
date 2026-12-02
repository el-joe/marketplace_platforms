<?php

/*
| Admin hub pages (Finance hub, People directory, Reports hub) — redesign Phase 2, stream admin-ia.
| Link titles reuse the existing admin menu labels; this file only holds hub copy and link descriptions.
*/

return [
    'only_your_screens' => 'You only see the screens your role can open.',
    'open' => 'Open',
    'empty' => 'No screens in this area are available to your role.',

    'finance' => [
        'nav' => 'Finance overview',
        'title' => 'Finance',
        'subtitle' => 'Every finance screen in one place.',
        'sections' => [
            'money_out' => 'Money out',
            'money_in' => 'Money in & reconciliation',
            'finance_reports' => 'Reports & commissions',
            'subscriptions' => 'Subscriptions',
        ],
        'counts' => [
            'pending_payouts' => 'Payouts awaiting approval',
            'pending_withdrawals' => 'Withdrawal requests pending',
            'pending_refunds' => 'Refunds pending review',
        ],
    ],

    'people' => [
        'nav' => 'People directory',
        'title' => 'People',
        'subtitle' => 'Every kind of account on the platform. Open a list to search, filter and manage it.',
        'sections' => [
            'buyers' => 'Buyers',
            'sellers' => 'Sellers & partners',
            'delivery' => 'Delivery',
            'in_store' => 'In-store',
            'platform_team' => 'Platform team',
        ],
    ],

    'reports' => [
        'nav' => 'Reports',
        'title' => 'Reports',
        'subtitle' => 'Every report and analytics screen, grouped by area. Each report keeps its own filters and exports.',
        'sections' => [
            'overview' => 'Business overview',
            'finance' => 'Finance',
            'operations' => 'Operations',
            'catalog' => 'Catalog & content',
            'audit' => 'Audit',
        ],
    ],

    'descriptions' => [
        'admin.payouts.index' => 'Review, approve and process vendor payouts',
        'admin.delivery.payouts.index' => 'Pay delivery agents',
        'admin.wallets.withdrawals' => 'Wallet withdrawal queue',
        'admin.wallets.index' => 'Balances, freezes and adjustments',
        'admin.transactions.index' => 'Payments and bank-transfer confirmations',
        'admin.transactions.refunds.index' => 'Approve or reject refunds',
        'admin.ledger.index' => 'Double-entry ledger (read-only)',
        'admin.delivery.cod-settlements.index' => 'Delivery cash remittance',
        'admin.wallets.cod-settlements' => 'Wallet guarantee settlement',
        'admin.reports.financial.index' => 'Revenue, fees and exports',
        'admin.warranty-purchases.index' => 'Warranty sales',
        'admin.product-link-commission.index' => 'Commission rules',
        'admin.subscriptions.index' => 'Vendor subscriptions',
        'admin.subscriptions.plans.index' => 'Plans and pricing',
        'admin.subscriptions.invoices.index' => 'Invoices and payment status',
        'admin.customers.index' => 'Shopper accounts',
        'admin.vendors.index' => 'Seller accounts',
        'admin.vendor-applications.index' => 'Sign-ups awaiting review',
        'admin.marketers.index' => 'Creators and affiliates',
        'admin.travel.agencies.index' => 'Travel agency accounts',
        'admin.delivery.agents.index' => 'Riders and drivers',
        'admin.shipping-companies.index' => 'Carriers and their supervisors',
        'admin.store-staff.index' => 'POS cashiers and supervisors',
        'admin.admins.index' => 'Back-office accounts',
        'admin.roles.index' => 'Who can do what',
        'admin.analytics.index' => 'Sales, traffic and conversion',
        'admin.ai.index' => 'AI usage and insights',
        'admin.marketer-campaigns.financials' => 'Marketer campaign revenue',
        'admin.carrier-scorecard.index' => 'Carrier SLA and quality',
        'admin.pos-reports.index' => 'In-store sales',
        'admin.fbn.minimum-prices.index' => 'Price-floor report',
        'admin.bestsellers.index' => 'Top-selling products',
        'admin.portal-analytics.index' => 'Seller-portal funnel',
        'admin.activity-log.index' => 'Who changed what, and when',
    ],
];

<?php

/*
 * Vendor brand requests: partner panel page, admin review queue and notifications.
 */
return [
    'title' => 'Brand Requests',
    'admin_subtitle' => 'Vendors asking to add a brand. Approving creates the brand, or links an existing brand with the same name.',
    'panel_subtitle' => 'Brand missing from the list? Ask the admin to add it. You will be notified when it is reviewed.',
    'new_request' => 'Request a new brand',
    'submit' => 'Submit request',
    'all' => 'All',
    'empty' => 'No brand requests yet.',
    'search_placeholder' => 'Search by brand name',
    'filter' => 'Filter',
    'reset' => 'Reset',

    'fields' => [
        'name_en' => 'Brand name (English)',
        'name_ar' => 'Brand name (Arabic)',
        'logo' => 'Logo',
        'logo_hint' => 'JPG, PNG or WEBP, up to 2 MB.',
        'website' => 'Website',
        'notes' => 'Notes for the reviewer',
    ],

    'columns' => [
        'brand' => 'Brand',
        'vendor' => 'Vendor',
        'website' => 'Website',
        'status' => 'Status',
        'submitted_at' => 'Submitted',
        'reviewed_by' => 'Reviewed by',
        'actions' => 'Actions',
    ],

    'linked_brand' => 'Brand: :name',
    'rejection_reason' => 'Rejection reason',
    'rejection_reason_placeholder' => 'Explain why the brand cannot be added (at least 10 characters).',
    'approve' => 'Approve',
    'reject' => 'Reject',
    'cancel' => 'Cancel',
    'approve_confirm' => 'Approve this brand request? The brand will be created (or linked if it already exists).',

    'messages' => [
        'submitted' => 'Your brand request was sent to the admin for review.',
        'approved' => 'Request approved. Brand ":brand" is now in the catalog.',
        'rejected' => 'Brand request rejected.',
        'not_pending' => 'This request has already been reviewed.',
    ],

    'notifications' => [
        'approved' => [
            'title' => 'Brand request approved',
            'message' => 'Your request to add the brand ":name" was approved. You can now select it on your products.',
        ],
        'rejected' => [
            'title' => 'Brand request rejected',
            'message' => 'Your request to add the brand ":name" was rejected. Reason: :reason',
        ],
    ],
];

<?php

namespace App\Support;

/**
 * Third-party service credentials and options managed from Admin → Settings → Integrations instead of .env.
 *
 * Each entry maps a `settings` row (category "integrations") to a `config('services.*')` path. At boot,
 * AppServiceProvider::applyServiceSettingsFromDatabase() copies every non-empty setting over the config value,
 * so the admin panel is the source of truth; config/services.php keeps its env() values only as a fallback for
 * installs that have not filled the settings yet. Secrets are stored encrypted (Setting::is_encrypted).
 */
final class ServiceSettings
{
    /**
     * Setting key => [config path, encrypted, description], grouped by the admin section they appear in.
     *
     * @var array<string, array<string, array{0: string, 1: bool, 2: string}>>
     */
    public const GROUPS = [
        'payment_gateways' => [
            'paytabs_profile_id' => ['services.paytabs.profile_id', false, 'PayTabs profile ID'],
            'paytabs_server_key' => ['services.paytabs.server_key', true, 'PayTabs server key'],
            'paytabs_region' => ['services.paytabs.region', false, 'PayTabs region code (e.g. ARE, SAU, EGY, OMN)'],
            'paytabs_base_url' => ['services.paytabs.base_url', false, 'PayTabs API base URL (e.g. https://secure.paytabs.com)'],
            'tabby_secret_key' => ['services.tabby.secret_key', true, 'Tabby secret key'],
            'tabby_public_key' => ['services.tabby.public_key', false, 'Tabby public key'],
            'tabby_merchant_code' => ['services.tabby.merchant_code', false, 'Tabby merchant code'],
            'noon_pay_app_key' => ['services.noon_pay.app_key', true, 'Noon Payments application key'],
            'noon_pay_app_secret' => ['services.noon_pay.app_secret', true, 'Noon Payments application secret'],
            'noon_pay_business_id' => ['services.noon_pay.business_id', false, 'Noon Payments business ID'],
            'noon_pay_env' => ['services.noon_pay.env', false, 'Noon Payments environment'],
            'stripe_key' => ['services.stripe.key', false, 'Stripe publishable key'],
            'stripe_secret' => ['services.stripe.secret', true, 'Stripe secret key'],
            'stripe_webhook_secret' => ['services.stripe.webhook_secret', true, 'Stripe webhook signing secret'],
        ],
        'shipping_carriers' => [
            'aramex_username' => ['services.aramex.username', false, 'Aramex API username'],
            'aramex_password' => ['services.aramex.password', true, 'Aramex API password'],
            'aramex_account_number' => ['services.aramex.account_number', false, 'Aramex account number'],
            'aramex_account_pin' => ['services.aramex.account_pin', true, 'Aramex account PIN'],
            'aramex_account_entity' => ['services.aramex.account_entity', false, 'Aramex account entity (e.g. DXB)'],
            'aramex_account_country' => ['services.aramex.account_country', false, 'Aramex account country code (e.g. AE)'],
            'aramex_env' => ['services.aramex.env', false, 'Aramex environment'],
            'bosta_api_key' => ['services.bosta.api_key', true, 'Bosta API key'],
            'bosta_env' => ['services.bosta.env', false, 'Bosta environment'],
            'dhl_username' => ['services.dhl.username', false, 'DHL API username'],
            'dhl_password' => ['services.dhl.password', true, 'DHL API password'],
            'dhl_env' => ['services.dhl.env', false, 'DHL environment'],
            'fedex_client_id' => ['services.fedex.client_id', false, 'FedEx client ID'],
            'fedex_client_secret' => ['services.fedex.client_secret', true, 'FedEx client secret'],
            'fedex_account_number' => ['services.fedex.account_number', false, 'FedEx account number'],
            'fedex_env' => ['services.fedex.env', false, 'FedEx environment'],
        ],
        'email_providers' => [
            'postmark_api_key' => ['services.postmark.key', true, 'Postmark API key (only used when the Postmark mailer is selected)'],
            'resend_api_key' => ['services.resend.key', true, 'Resend API key (only used when the Resend mailer is selected)'],
            'ses_access_key_id' => ['services.ses.key', true, 'Amazon SES access key ID'],
            'ses_secret_access_key' => ['services.ses.secret', true, 'Amazon SES secret access key'],
            'ses_region' => ['services.ses.region', false, 'Amazon SES region (e.g. us-east-1)'],
        ],
        'notifications' => [
            'slack_bot_user_oauth_token' => ['services.slack.notifications.bot_user_oauth_token', true, 'Slack bot user OAuth token'],
            'slack_default_channel' => ['services.slack.notifications.channel', false, 'Slack default channel (e.g. #alerts)'],
            'firebase_project_id' => ['services.firebase.project_id', false, 'Firebase project ID (push notifications)'],
            'firebase_credentials_path' => ['services.firebase.credentials', false, 'Path on the server to the Firebase service-account JSON file'],
        ],
        'ai' => [
            'ai_provider' => ['services.ai_provider', false, 'AI provider used for AI features (Mock returns sample output, no cost)'],
            'openai_api_key' => ['ai.openai.api_key', true, 'OpenAI secret API key (platform.openai.com → API keys). Server only, never sent to the website'],
            'openai_organization' => ['ai.openai.organization', false, 'OpenAI organization ID (optional, org-...)'],
            'openai_project' => ['ai.openai.project', false, 'OpenAI project ID (optional, proj-...; use one project per environment)'],
            'openai_base_url' => ['ai.openai.base_url', false, 'OpenAI API base URL'],
            'ai_enabled' => ['ai.enabled', false, 'Master switch for every AI feature (off = all AI buttons hidden, endpoints answer 503)'],
            'ai_monthly_budget_usd' => ['ai.monthly_budget_usd', false, 'Hard monthly AI spend cap in USD (0 = no cap); calls stop when reached'],
            'ai_budget_alert_percent' => ['ai.budget_alert_percent', false, 'Warn admins when this % of the monthly budget is spent'],
            'ai_model_writing' => ['ai.models.writing', false, 'OpenAI model for AI writing (names, descriptions, SEO)'],
            'ai_model_translate' => ['ai.models.translate', false, 'OpenAI model for Arabic ↔ English translation'],
            'ai_model_vision' => ['ai.models.vision', false, 'OpenAI model that reads photos (search by image, image review)'],
            'ai_model_assistant' => ['ai.models.assistant', false, 'OpenAI model for the Nawy AI shopping assistant'],
            'ai_model_classify' => ['ai.models.classify', false, 'OpenAI model for auto-categorisation'],
            'ai_model_insights' => ['ai.models.insights', false, 'OpenAI model for sales insights and pricing explanations'],
            'ai_model_embedding' => ['ai.models.embedding', false, 'OpenAI embedding model (similar products / search by image)'],
            'ai_model_image_edit' => ['ai.models.image_edit', false, 'OpenAI image model for virtual try-on'],
            'ai_model_moderation' => ['ai.models.moderation', false, 'OpenAI moderation model (free)'],
            'ai_feature_writing' => ['ai.features.writing', false, 'AI writing in admin / partner / marketer forms'],
            'ai_feature_translate' => ['ai.features.translate', false, 'AI Arabic ↔ English translation buttons'],
            'ai_feature_image_search' => ['ai.features.image_search', false, 'Search by photo on the website'],
            'ai_feature_assistant' => ['ai.features.assistant', false, 'Nawy AI shopping assistant on the website'],
            'ai_feature_categorise' => ['ai.features.categorise', false, 'Suggested category on product forms'],
            'ai_feature_pricing' => ['ai.features.pricing', false, 'Smart price suggestions for sellers'],
            'ai_feature_insights' => ['ai.features.insights', false, 'AI sales insights for sellers, marketers and admin'],
            'ai_feature_tryon' => ['ai.features.tryon', false, 'Virtual try-on on product pages'],
            'ai_guests_image_search' => ['ai.guests.image_search', false, 'Visitors who are not signed in may search by photo'],
            'ai_guests_assistant' => ['ai.guests.assistant', false, 'Visitors who are not signed in may use the AI assistant'],
            'ai_guests_tryon' => ['ai.guests.tryon', false, 'Visitors who are not signed in may use virtual try-on'],
            'ai_tryon_types' => ['ai.tryon_types', false, 'Virtual try-on types that are live, comma separated (glasses, watch, apparel, abaya, shoes)'],
            'ai_tryon_daily_limit' => ['ai.limits.tryon_daily_per_customer', false, 'Free try-ons per customer per day'],
            'ai_image_search_daily_limit' => ['ai.limits.image_search_daily_per_actor', false, 'Photo searches per customer/visitor per day'],
            'ai_assistant_daily_limit' => ['ai.limits.assistant_daily_per_actor', false, 'Assistant messages per customer/visitor per day'],
            'ai_free_monthly_writing_credits' => ['ai.limits.free_monthly_writing_credits', false, 'Free AI writing/translation credits per seller and marketer each month'],
            'ai_vendor_cost_share_mode' => ['ai.vendor_cost_share.mode', false, 'After the free credits, sellers pay for each AI use: none (blocked at zero credits), percent of the real AI cost, or a fixed USD amount per use. Deducted from the next payout'],
            'ai_vendor_cost_share_percent' => ['ai.vendor_cost_share.percent', false, 'Percent of the real AI cost charged to the seller per paid use (percent mode)'],
            'ai_vendor_cost_share_fixed_per_use' => ['ai.vendor_cost_share.fixed_per_use', false, 'Fixed USD amount charged to the seller per paid AI use (fixed mode), converted to the seller currency'],
            'ai_vendor_monthly_usage_cap' => ['ai.vendor_cost_share.monthly_usage_cap', false, 'Paid AI uses allowed per seller per month after the free credits (0 = unlimited)'],
            'ai_vendor_monthly_spend_cap_usd' => ['ai.vendor_cost_share.monthly_spend_cap_usd', false, 'Maximum AI charges per seller per month in USD (0 = unlimited)'],
        ],
        'maps_and_media' => [
            'google_maps_api_key' => ['services.google.maps_key', false, 'Google Maps API key'],
            'turn_server' => ['services.turn.url', false, 'TURN server for live streams/calls (e.g. turn:turn.example.com:3478)'],
            'turn_tls_server' => ['services.turn.tls_url', false, 'TURN TLS server (e.g. turns:turn.example.com:5349)'],
            'turn_username' => ['services.turn.username', false, 'TURN username'],
            'turn_credential' => ['services.turn.credential', true, 'TURN credential (password)'],
        ],
    ];

    /** @return array<string, array{0: string, 1: bool, 2: string}> every setting key with its definition */
    public static function all(): array
    {
        return array_merge(...array_values(self::GROUPS));
    }

    /**
     * Groups edited in their own module instead of Settings → Integrations (the rows stay in the
     * `integrations` settings category, so storage and the config override are unchanged):
     * payment_gateways → Admin → Payment Gateways ("Provider credentials");
     * shipping_carriers → Admin → Shipping Settings → Carriers ("Carrier API credentials").
     */
    public const MANAGED_ELSEWHERE = ['payment_gateways', 'shipping_carriers'];

    /**
     * Groups not shown anywhere in the admin: email_providers (Postmark/Resend/SES API keys) are only used when
     * the mailer is postmark/resend/ses, which the Email settings do not offer (SMTP/Sendmail/Log). The rows and
     * the config override are kept so nothing changes if a provider is needed later.
     */
    public const HIDDEN = ['email_providers'];

    /**
     * Single settings hidden from the admin (owner, 2026-12-02): Slack notifications are not used — nothing
     * in the app sends to Slack. Rows and the config override are kept, nothing else changes.
     */
    public const HIDDEN_KEYS = ['slack_bot_user_oauth_token', 'slack_default_channel'];

    /** @return array<string, array<string, array{0: string, 1: bool, 2: string}>> groups shown on Settings → Integrations */
    public static function settingsPageGroups(): array
    {
        $groups = array_diff_key(self::GROUPS, array_flip([...self::MANAGED_ELSEWHERE, ...self::HIDDEN]));

        return array_filter(
            array_map(fn (array $keys) => array_diff_key($keys, array_flip(self::HIDDEN_KEYS)), $groups),
            fn (array $keys) => $keys !== []
        );
    }

    /** @return list<string> */
    public static function keys(string $group): array
    {
        return array_keys(self::GROUPS[$group] ?? []);
    }
}

<?php

use App\Jobs\AccrueCampaignProposalFeesJob;
use App\Jobs\ActivateFulfilledCouponInvitationJob;
use App\Jobs\Ads\PaidAdSchedulerJob;
use App\Jobs\AggregateAnalyticsCacheJob;
use App\Jobs\ApproveMarketerConversionsJob;
use App\Jobs\AutoCompleteOrdersJob;
use App\Jobs\BannerSchedulerJob;
use App\Jobs\CheckSlaBreachJob;
use App\Jobs\CompleteEndedMarketerCampaignsJob;
use App\Jobs\CompleteTravelBookingsJob;
use App\Jobs\ExpirePendingPaymentsJob;
use App\Jobs\ExpireWarrantyPurchasesJob;
use App\Jobs\FbnInboundReminderJob;
use App\Jobs\FlashSaleSchedulerJob;
use App\Jobs\GenerateCodSettlementsJob;
use App\Jobs\GenerateFbnStorageFeesJob;
use App\Jobs\GenerateVendorPayoutsJob;
use App\Jobs\MonitorCampaignStockJob;
use App\Jobs\PageSchedulerJob;
use App\Jobs\ProcessAcquisitionCommissionsJob;
use App\Jobs\PublishScheduledBlogPostsJob;
use App\Jobs\RecalculateBestSellerRankingsJob;
use App\Jobs\ReleaseExpiredLocksJob;
use App\Jobs\ReleaseMarketerPendingCommissionJob;
use App\Jobs\ResetAdCampaignDailyBudgetJob;
use App\Jobs\SettleMarketerChallengesJob;
use App\Jobs\SettleMarketerSalesJob;
use App\Jobs\TransitionFlashSaleStatusJob;
use Carbon\Carbon;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new ReleaseExpiredLocksJob)->everyMinute()->withoutOverlapping()->name('release-expired-locks');
Schedule::job(new CheckSlaBreachJob)->everyFifteenMinutes();
Schedule::job(new AutoCompleteOrdersJob)->dailyAt('02:00');
Schedule::job(new TransitionFlashSaleStatusJob)->everyFiveMinutes();
Schedule::job(new FlashSaleSchedulerJob)->everyFiveMinutes()->withoutOverlapping()->name('flash-sale-scheduler');
Schedule::job(new AccrueCampaignProposalFeesJob)->dailyAt('03:00')->withoutOverlapping()->name('campaign-proposal-fee-accrual');
Schedule::job(new BannerSchedulerJob)->everyFiveMinutes();
Schedule::command('streams:sync-recorded')->everyMinute()->withoutOverlapping()->name('sync-recorded-streams');
Schedule::command('streams:reschedule-interrupted')->everyMinute()->withoutOverlapping()->name('reschedule-interrupted-streams');

Schedule::job(new PageSchedulerJob)->everyFiveMinutes()->name('page-scheduler');
Schedule::job(new PublishScheduledBlogPostsJob)->everyFiveMinutes()->name('publish-scheduled-blog-posts');
Schedule::job(new MonitorCampaignStockJob)->hourly()->name('monitor-campaign-stock');

// Reset ad_campaigns.budget_spent_today at midnight — was missing entirely,
// so campaigns that hit budget_daily stayed capped forever (CPC click
// billing and the new CPM impression billing both gate on this column).
Schedule::job(new ResetAdCampaignDailyBudgetJob)->dailyAt('00:00')->name('reset-ad-campaign-daily-budget');
Schedule::job(new PaidAdSchedulerJob)->everyFiveMinutes()->withoutOverlapping()->name('paid-ad-scheduler');
// enhancement.md P-05 task 5: roll back gateway orders stuck 'pending'
// because the customer never returned and no webhook arrived.
Schedule::job(new ExpirePendingPaymentsJob)->everyFiveMinutes()->withoutOverlapping()->name('expire-pending-payments');
// enhancement.md P-09 task 3: active -> expired past coverage_ends_at.
Schedule::job(new ExpireWarrantyPurchasesJob)->dailyAt('03:00')->name('expire-warranty-purchases');

// enhancement.md P-12 task 3: pending -> approved (credits marketer wallet
// pending_balance) once delivered + return window passed, then pending_balance
// -> balance once the payout-clearing window has also passed.
Schedule::job(new ApproveMarketerConversionsJob)->dailyAt('03:15')->name('approve-marketer-conversions');
Schedule::job(new SettleMarketerSalesJob)->dailyAt('03:20')->name('settle-marketer-sales');
Schedule::job(new ReleaseMarketerPendingCommissionJob)->dailyAt('03:30')->name('release-marketer-pending-commission');
// M2-02: settle marketer challenges after their return window (after conversion approval / release).
Schedule::job(new SettleMarketerChallengesJob)->dailyAt('03:40')->name('settle-marketer-challenges')->withoutOverlapping();

// Process vendor acquisition agent commissions for the previous month
Schedule::job(new ProcessAcquisitionCommissionsJob)->monthlyOn(1, '02:00')->name('process-acquisition-commissions');

// Generate vendor payouts every Monday at 06:00 for the previous week (Mon–Sun)
Schedule::call(function () {
    $periodEnd = Carbon::now()->startOfWeek(Carbon::MONDAY)->subDay()->endOfDay();  // last Sunday
    $periodStart = $periodEnd->copy()->startOfWeek(Carbon::MONDAY)->subWeek();        // Monday before last
    GenerateVendorPayoutsJob::dispatch($periodStart->startOfDay(), $periodEnd);
})->weeklyOn(Carbon::MONDAY, '06:00');

Schedule::job(new AggregateAnalyticsCacheJob)->hourly()->name('aggregate-analytics-cache');

// FBN: generate storage fees on the 1st of each month at 07:00
Schedule::call(function () {
    GenerateFbnStorageFeesJob::dispatch(now()->format('Y-m'));
})->monthlyOn(1, '07:00')->name('fbn-generate-storage-fees');

// FBN: remind admins of pending inbound requests every Monday at 08:00
Schedule::job(new FbnInboundReminderJob)->weeklyOn(1, '08:00')->name('fbn-inbound-reminder');

// FBN: compute daily storage overage fees for platform_fbn warehouses past their free period
Schedule::command('fbn:compute-daily-overage')->dailyAt('01:00')->name('fbn-compute-daily-overage');

// Generate COD settlements for delivery agents nightly at 23:30
Schedule::job(new GenerateCodSettlementsJob)->dailyAt('23:30')->name('generate-cod-settlements');

// Mark active gift cards past their expiry date as expired
Schedule::command('gift-cards:expire')
    ->dailyAt('00:30')
    ->withoutOverlapping()
    ->runInBackground()
    ->name('expire-gift-cards');

// Deactivate coupons whose valid_until has passed
Schedule::command('coupons:deactivate-expired')
    ->dailyAt('00:15')
    ->withoutOverlapping()
    ->runInBackground()
    ->name('deactivate-expired-coupons');

// Close/fulfill coupon participation invitations that hit max participants
// or passed their registration deadline, and link approved participants.
Schedule::command('coupons:close-expired-participation-invitations')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->runInBackground()
    ->name('close-expired-coupon-participation-invitations');

Schedule::job(new ActivateFulfilledCouponInvitationJob)->dailyAt('00:30')->name('activate-fulfilled-coupon-invitations');

// Expire marketer ad package subscriptions past expires_at (reads also filter by expires_at)
Schedule::command('ad-packages:expire')->hourly()->withoutOverlapping()->name('expire-ad-package-subscriptions');

// Activate pending exclusive contracts whose start date arrived, and expire those past ends_at
Schedule::command('exclusive-contracts:expire')
    ->dailyAt('00:45')
    ->withoutOverlapping()
    ->runInBackground()
    ->name('expire-exclusive-contracts');

// Seller Agreement versions published with a notice period: record implicit acceptance once they take effect
Schedule::command('contracts:apply-effective')
    ->hourly()
    ->withoutOverlapping()
    ->name('apply-effective-seller-agreement');

// Client feature request doc, section 6: flag vendor listings disposable_by_admin
// once unpaid storage fees exceed their locked-in first_price after a year in storage
Schedule::command('products:flag-overstored-unpaid')
    ->dailyAt('01:15')
    ->withoutOverlapping()
    ->runInBackground()
    ->name('flag-overstored-unpaid-products');

// Recalculate best-seller rankings per category/country
Schedule::job(new RecalculateBestSellerRankingsJob, 'rankings')
    ->everySixHours()
    ->withoutOverlapping(30)
    ->name('recalculate-bestseller-rankings');

// enhancement.md P-11 task 3: GenerateVendorPayoutsJob existed but was never
// scheduled. One entry per vendors.payout_schedule cadence, each computing
// the period that cadence implies and dispatching the job filtered to only
// vendors on that schedule — see GenerateVendorPayoutsJob's $scheduleFilter.
// PayoutCalculationService/GenerateVendorPayoutsJob's own payout_items /
// Payout-exists guards make this idempotent if a run is retried.
Schedule::call(function () {
    $end = now();
    GenerateVendorPayoutsJob::dispatch($end->copy()->subDays(7), $end->copy(), 'weekly');
})->weeklyOn(1, '02:00')->name('generate-vendor-payouts-weekly');

Schedule::call(function () {
    $end = now();
    GenerateVendorPayoutsJob::dispatch($end->copy()->subDays(14), $end->copy(), 'biweekly');
})->cron('0 2 1,15 * *')->name('generate-vendor-payouts-biweekly');

Schedule::call(function () {
    $end = now();
    GenerateVendorPayoutsJob::dispatch($end->copy()->subMonth(), $end->copy(), 'monthly');
})->monthlyOn(1, '02:00')->name('generate-vendor-payouts-monthly');

// Campaigns past their end date are completed: fulfilled influencers are paid, the rest released.
Schedule::job(new CompleteEndedMarketerCampaignsJob)->dailyAt('04:00')->withoutOverlapping()->name('complete-ended-marketer-campaigns');

// Confirmed trip bookings whose trip is over become completed (releases marketer commissions); retries agency campaign fees.
Schedule::job(new CompleteTravelBookingsJob)->dailyAt('03:45')->withoutOverlapping()->name('complete-travel-bookings');

// Expire vendor promotions / promotion items past their end date
Schedule::command('promotion:expire-items')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->runInBackground();

// Client requirement 2: keep portal analytics lean (page views + idle anonymous visitors older than
// config('portal_analytics.retention_days'); registration funnel history is kept).
Schedule::command('portal-analytics:prune')
    ->dailyAt('04:30')
    ->withoutOverlapping()
    ->runInBackground()
    ->name('prune-portal-analytics');

// Virtual try-on privacy retention (customer photos + results, see the tryon_retention_hours admin setting).
Schedule::command('tryon:purge')->hourly()->withoutOverlapping()->name('tryon-purge');

// M2-25: admin trash bin — permanently delete safe, unreferenced items past trash_retention_days (Settings → General).
Schedule::command('trash:purge')->hourly()->withoutOverlapping()->name('trash-purge');

// M1-02: loyalty points upkeep (see App\Console\Commands\LoyaltyMaintenance).
Schedule::command('loyalty:maintain release')->hourly()->withoutOverlapping()->name('loyalty-release-pending');
Schedule::command('loyalty:maintain expire')->dailyAt('01:30')->withoutOverlapping()->name('loyalty-expire');
Schedule::command('loyalty:maintain tiers')->dailyAt('03:15')->withoutOverlapping()->name('loyalty-tiers');
Schedule::command('loyalty:maintain notify')->weeklyOn(1, '10:00')->withoutOverlapping()->name('loyalty-expiry-reminders');

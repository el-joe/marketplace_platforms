<?php

namespace App\Console\Commands;

use App\Mail\SellerAgreementUpdatedMail;
use App\Models\ClassifiedContractTemplate;
use App\Models\Vendor;
use App\Models\VendorAdmin;
use App\Notifications\Vendor\SellerAgreementUpdated;
use App\Services\Vendor\SellerAgreementService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Catch-up for Seller Agreement versions published before the legacy ("all countries") lineage was applied to every
 * country: vendors of a country that had an older agreement of its own were left out of the publish notification.
 * The re-sign gate itself needs no data (it is computed on every request); this only sends the missing in-app and
 * email notice. Idempotent: a vendor whose admins were already notified about a version is skipped.
 */
class NotifyPendingSellerAgreementVendors extends Command
{
    protected $signature = 'contracts:notify-pending-agreement {--dry-run : Only report how many vendors would be notified}';

    protected $description = 'Notify active vendors who must sign the current Seller Agreement of their country and were never told about it';

    public function handle(SellerAgreementService $agreements): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $total = 0;

        $templates = ClassifiedContractTemplate::query()
            ->where('category_scope', ClassifiedContractTemplate::SCOPE_PLATFORM)
            ->where('is_published', true)
            ->where('is_active', true)
            ->get();

        foreach ($templates as $template) {
            $notified = 0;

            $agreements->vendorsToNotify($template)
                ->with('vendorAdmins')
                ->chunkById(100, function ($vendors) use ($agreements, $template, $dryRun, &$notified) {
                    /** @var Vendor $vendor */
                    foreach ($vendors as $vendor) {
                        if ($agreements->latestPublished($vendor->country_id)?->id !== $template->id || $this->alreadyNotified($vendor, $template)) {
                            continue;
                        }

                        $notified++;

                        if (! $dryRun) {
                            $this->notify($vendor, $template);
                        }
                    }
                });

            if ($notified > 0) {
                $this->line(($dryRun ? '[dry-run] ' : '')."{$template->name} v{$template->version} ({$template->id}): {$notified} vendor(s)");
            }

            $total += $notified;
        }

        $this->info(($dryRun ? 'Vendors that would be notified: ' : 'Vendors notified: ').$total);

        return self::SUCCESS;
    }

    private function alreadyNotified(Vendor $vendor, ClassifiedContractTemplate $template): bool
    {
        return $vendor->vendorAdmins->contains(fn (VendorAdmin $vendorAdmin) => $vendorAdmin->notifications()
            ->where('data->type', 'seller_agreement_updated')
            ->where('data->template_id', $template->id)
            ->exists());
    }

    private function notify(Vendor $vendor, ClassifiedContractTemplate $template): void
    {
        $vendor->vendorAdmins->each(fn (VendorAdmin $vendorAdmin) => $vendorAdmin->notify(
            new SellerAgreementUpdated($template, $vendorAdmin->id),
        ));

        try {
            Mail::to($vendor->contact_email ?: $vendor->email)->queue(new SellerAgreementUpdatedMail($template, (string) $vendor->name));
        } catch (\Throwable $e) {
            Log::warning('Seller agreement update email failed: '.$e->getMessage(), ['vendor_id' => $vendor->id]);
        }
    }
}

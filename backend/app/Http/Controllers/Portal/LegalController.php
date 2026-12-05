<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClassifiedContractTemplate;
use App\Models\Country;
use App\Services\Vendor\CategoryContractService;
use App\Services\Vendor\ContractFileService;
use App\Services\Vendor\ContractResolver;
use App\Services\Vendor\SellerAgreementService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Public terms page: the Seller Agreement currently in force, and the next version when one is scheduled.
 */
class LegalController extends Controller
{
    public function __construct(
        private readonly SellerAgreementService $agreements,
        private readonly CategoryContractService $contracts,
        private readonly ContractFileService $files,
        private readonly ContractResolver $resolver,
    ) {}

    /**
     * The agreement of one country: `?country=` (iso code, site code or id), otherwise the portal country the
     * visitor is on. A country without an agreement shows a clear notice instead of another country's contract.
     */
    public function sellerAgreement(Request $request): View
    {
        $registrationCountry = $this->registrationCountry();
        $country = $this->requestedCountry($request, $registrationCountry);
        $inForce = $this->agreements->inForce($country?->id);
        $upcoming = $this->agreements->upcoming($country?->id);

        return view('portal.legal.seller-agreement', [
            'country' => $country,
            'countries' => $registrationCountry ? collect([$registrationCountry]) : Country::portalSelectable()->orderBy('name_en')->get(),
            'inForce' => $inForce,
            'upcoming' => $upcoming,
            'notConfigured' => ! $inForce && ! $upcoming && $this->resolver->anyPlatformAgreementPublished(),
            'inForceDoc' => $inForce ? $this->contracts->presentPublic($inForce, $country) : null,
            'upcomingDoc' => $upcoming ? $this->contracts->presentPublic($upcoming, $country) : null,
        ]);
    }

    /**
     * While a seller is registering, the terms they sign (and the pages linked from the signing step) are restricted
     * to the country they registered for: a request for another country is refused.
     */
    private function requestedCountry(Request $request, ?Country $registrationCountry): ?Country
    {
        $requested = trim((string) $request->query('country', ''));

        if ($registrationCountry) {
            $matchesRegistration = $requested === ''
                || in_array(strtolower($requested), array_map('strtolower', array_filter([(string) $registrationCountry->id, (string) $registrationCountry->site_code, (string) $registrationCountry->iso_code_2])), true);
            abort_unless($matchesRegistration, 403);

            return $registrationCountry;
        }

        if ($requested !== '') {
            $country = Country::query()->where('is_active', true)
                ->where(fn ($query) => $query->where('site_code', $requested)->orWhere('iso_code_2', strtoupper($requested))->orWhere('id', $requested))
                ->first();

            if ($country) {
                return $country;
            }
        }

        $siteCode = Country::resolveSiteCode(null);

        return $siteCode ? Country::where('site_code', $siteCode)->first() : null;
    }

    /**
     * The country the visitor saved in step 1 of the seller registration wizard, if any.
     */
    private function registrationCountry(): ?Country
    {
        $countryId = session('reg_data.step1.country_id');

        return $countryId ? Country::find($countryId) : null;
    }

    /**
     * Only published Seller Agreement documents are public.
     */
    public function sellerAgreementFile(Request $request, string $template, string $language): StreamedResponse
    {
        $template = ClassifiedContractTemplate::where('category_scope', ClassifiedContractTemplate::SCOPE_PLATFORM)
            ->where('is_published', true)
            ->findOrFail($template);

        // A registering seller may only open the agreements that serve the country they registered for.
        $registrationCountry = $this->registrationCountry();
        abort_if($registrationCountry && $template->country_id !== null && $template->country_id !== $registrationCountry->id, 403);

        $file = ($template->files ?? [])[$language] ?? null;
        abort_unless($file, 404);

        return $this->files->respond($file, $request->boolean('download'));
    }
}

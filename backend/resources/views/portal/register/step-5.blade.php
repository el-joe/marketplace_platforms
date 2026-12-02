{{-- Step 5: Review & Submit --}}
@php $isAr = $isAr ?? (session('locale', 'ar') === 'ar'); @endphp
<div class="space-y-5">
    <div>
        <h2 class="text-lg font-bold text-gray-900">{{ portal_content('register', 'step_5', 'heading', 'Review & Confirm Your Application', 'مراجعة البيانات وتأكيد الطلب') }}</h2>
        <p class="text-sm text-gray-500 mt-1">{{ portal_content('register', 'step_5', 'subtitle', 'Review your information before submitting. You can go back to make changes.', 'تحقق من بياناتك قبل الإرسال. يمكنك العودة للتعديل.') }}</p>
    </div>

    {{-- Account Summary --}}
    <div class="bg-gray-50 rounded-xl p-4 border border-gray-300 space-y-2">
        <h3 class="text-xs font-semibold text-primary-600 uppercase tracking-wider mb-3">{{ portal_content('register', 'step_5', 'account_summary_title', 'Account Information', 'معلومات الحساب') }}</h3>
        <div class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
            <div class="text-gray-500">{{ portal_content('register', 'step_5', 'name_label', 'Name', 'الاسم') }}</div>
            <div class="text-gray-900 font-medium" x-text="form.name || '—'"></div>
            <div class="text-gray-500">{{ portal_content('register', 'step_5', 'email_label', 'Email', 'البريد الإلكتروني') }}</div>
            <div class="text-gray-900 font-medium break-all" x-text="form.email || '—'"></div>
            <div class="text-gray-500">{{ portal_content('register', 'step_5', 'phone_label', 'Phone Number', 'رقم الهاتف') }}</div>
            <div class="text-gray-900 font-medium"><span dir="ltr" x-text="form.phone || '—'"></span></div>
        </div>
    </div>

    {{-- Store Summary --}}
    <div class="bg-gray-50 rounded-xl p-4 border border-gray-300 space-y-2">
        <h3 class="text-xs font-semibold text-primary-600 uppercase tracking-wider mb-3">{{ portal_content('register', 'step_5', 'store_summary_title', 'Store Information', 'معلومات المتجر') }}</h3>
        <div class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
            <div class="text-gray-500">{{ portal_content('register', 'step_5', 'store_name_label', 'Store Name', 'اسم المتجر') }}</div>
            <div class="text-gray-900 font-medium" x-text="form.store_name || '—'"></div>
            <div class="text-gray-500">{{ portal_content('register', 'step_5', 'store_slug_label', 'Store Slug', 'الرابط المختصر') }}</div>
            <div class="text-gray-900 font-medium" x-text="form.store_slug || '—'"></div>
            <div class="text-gray-500">{{ portal_content('register', 'step_5', 'business_type_label', 'Business Type', 'نوع النشاط') }}</div>
            <div class="text-gray-900 font-medium" x-text="businessTypeLabel(form.business_type)"></div>
            <div class="text-gray-500">{{ portal_content('register', 'step_5', 'business_name_label', 'Business Name', 'الاسم التجاري') }}</div>
            <div class="text-gray-900 font-medium" x-text="form.business_name || '—'"></div>
        </div>
    </div>

    {{-- Address Summary --}}
    <div class="bg-gray-50 rounded-xl p-4 border border-gray-300 space-y-2">
        <h3 class="text-xs font-semibold text-primary-600 uppercase tracking-wider mb-3">{{ portal_content('register', 'step_5', 'address_summary_title', 'Business Address', 'العنوان التجاري') }}</h3>
        <div class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
            <div class="text-gray-500">{{ portal_content('register', 'step_5', 'street_label', 'Street', 'الشارع') }}</div>
            <div class="text-gray-900 font-medium" x-text="form.street_address || '—'"></div>
            <div class="text-gray-500">{{ portal_content('register', 'step_5', 'city_label', 'City', 'المدينة') }}</div>
            <div class="text-gray-900 font-medium" x-text="selectedCityName()"></div>
        </div>
    </div>

    {{-- Documents Summary --}}
    <div class="bg-gray-50 rounded-xl p-4 border border-gray-300">
        <h3 class="text-xs font-semibold text-primary-600 uppercase tracking-wider mb-3">{{ portal_content('register', 'step_5', 'documents_summary_title', 'Uploaded Documents', 'الوثائق المرفوعة') }}</h3>
        <ul class="space-y-1.5 text-sm">
            <template x-for="doc in docTypes" :key="doc.code">
                <li class="flex items-center gap-2">
                    <span :class="documents[doc.code] ? 'text-green-700' : (doc.requirement_level === 'mandatory' ? 'text-red-600' : 'text-gray-500')">
                        <template x-if="documents[doc.code]">
                            <svg class="w-4 h-4 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                        </template>
                        <template x-if="!documents[doc.code] && doc.requirement_level === 'mandatory'">
                            <svg class="w-4 h-4 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </template>
                        <template x-if="!documents[doc.code] && doc.requirement_level === 'optional'">
                            <svg class="w-4 h-4 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/>
                            </svg>
                        </template>
                    </span>
                    <span :class="doc.requirement_level === 'mandatory' ? 'text-gray-700' : 'text-gray-500'" x-text="doc.name_ar"></span>
                    <span x-show="!documents[doc.code] && doc.requirement_level === 'mandatory'" class="text-red-600 text-xs">{{ portal_content('register', 'step_5', 'required_label', '(required)', '(مطلوب)') }}</span>
                    <span x-show="!documents[doc.code] && doc.requirement_level === 'optional'" class="text-gray-500 text-xs">{{ portal_content('register', 'step_5', 'optional_label', '(optional)', '(اختياري)') }}</span>
                </li>
            </template>
        </ul>
    </div>

    {{-- Missing required docs warning --}}
    <div x-show="docTypes.some(d => d.requirement_level === 'mandatory' && !documents[d.code])"
        class="bg-amber-50 border border-amber-200 rounded-xl p-3 text-sm text-amber-800 flex items-center gap-2"
        x-cloak>
        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
        </svg>
        <span>{{ portal_content('register', 'step_5', 'missing_docs_warning', 'Please go back to the previous step and upload the required documents before submitting.', 'يرجى العودة للخطوة السابقة ورفع الوثائق المطلوبة قبل الإرسال.') }}</span>
    </div>

    {{-- No Seller Agreement is configured for the country chosen in step 1: never fall back to another country's. --}}
    <div x-show="agreementEnforced && !agreementId" x-cloak class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-700">
        <span x-text="agreementMissingMessage"></span>
    </div>

    {{-- Seller Agreement of the seller's country: read it, then sign with your full name. Required before the application can be submitted. --}}
    @foreach (($agreementDocs ?? []) as $templateId => $entry)
        @php($agreement = $entry['template'])
        @php($agreementDoc = $entry['doc'])
        <div x-show="agreementId === '{{ $templateId }}'" x-cloak class="space-y-3 rounded-xl border border-gray-300 bg-gray-50 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-semibold text-gray-900">{{ $agreement->name }} · v{{ $agreement->version }}</h3>
                <div class="flex gap-2">
                    <button type="button" @click="form.agreement_language = 'ar'" :class="form.agreement_language === 'ar' ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700'" class="rounded px-3 py-1 text-xs font-medium">AR</button>
                    <button type="button" @click="form.agreement_language = 'en'" :class="form.agreement_language === 'en' ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700'" class="rounded px-3 py-1 text-xs font-medium">EN</button>
                </div>
            </div>

            <div class="rounded-lg bg-white p-3 text-gray-800">
                @if ($agreementDoc['content_mode'] === 'file')
                    @foreach (['ar', 'en'] as $language)
                        @php($agreementFile = $agreementDoc['files'][$language] ?? ($agreementDoc['files']['ar'] ?? $agreementDoc['files']['en'] ?? null))
                        <div x-show="form.agreement_language === '{{ $language }}'" @if ($language !== 'ar') x-cloak @endif>
                            @if ($agreementFile)
                                @if ($agreementFile['inline'])
                                    <iframe src="{{ $agreementFile['url'] }}" title="{{ $agreementFile['name'] }}" class="h-96 w-full rounded border"></iframe>
                                @endif
                                <a href="{{ $agreementFile['url'] }}?download=1" target="_blank" class="mt-2 inline-block text-xs font-medium text-primary-600 hover:underline">{{ __('portal.registration.agreement_download') }} · {{ $agreementFile['name'] }}</a>
                            @endif
                        </div>
                    @endforeach
                @else
                    <div x-show="form.agreement_language === 'ar'" dir="rtl" class="max-h-96 overflow-y-auto whitespace-pre-line text-sm leading-relaxed">{!! $agreementDoc['content_ar'] !!}</div>
                    <div x-show="form.agreement_language === 'en'" x-cloak dir="ltr" class="max-h-96 overflow-y-auto whitespace-pre-line text-sm leading-relaxed">{!! $agreementDoc['content_en'] !!}</div>
                @endif
            </div>
        </div>
    @endforeach

    {{-- Contract of the Classifieds section chosen on /join, for the seller's country. Signed with the same name. --}}
    @foreach (($categoryContractDocs ?? []) as $templateId => $entry)
        @php($sectionContract = $entry['template'])
        @php($sectionDoc = $entry['doc'])
        @php($sectionName = $isAr ? $classifiedCategory->name_ar : ($classifiedCategory->name_en ?: $classifiedCategory->name_ar))
        <div x-show="categoryContractId === '{{ $templateId }}'" x-cloak data-testid="category-contract" data-template-id="{{ $templateId }}" class="space-y-3 rounded-xl border border-primary-600/50 bg-gray-50 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-semibold text-gray-900">{{ __('portal.registration.category_contract_title', ['category' => $sectionName]) }}</h3>
                    <p class="mt-0.5 text-xs text-gray-500">{{ $sectionContract->name }} · v{{ $sectionContract->version }}</p>
                </div>
                <div class="flex gap-2">
                    <button type="button" @click="form.agreement_language = 'ar'" :class="form.agreement_language === 'ar' ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700'" class="rounded px-3 py-1 text-xs font-medium">AR</button>
                    <button type="button" @click="form.agreement_language = 'en'" :class="form.agreement_language === 'en' ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700'" class="rounded px-3 py-1 text-xs font-medium">EN</button>
                </div>
            </div>
            <p class="text-xs text-gray-500">{{ __('portal.registration.category_contract_intro') }}</p>

            <div class="rounded-lg bg-white p-3 text-gray-800">
                @if ($sectionDoc['content_mode'] === 'file')
                    @foreach (['ar', 'en'] as $language)
                        @php($sectionFile = $sectionDoc['files'][$language] ?? ($sectionDoc['files']['ar'] ?? $sectionDoc['files']['en'] ?? null))
                        <div x-show="form.agreement_language === '{{ $language }}'" @if ($language !== 'ar') x-cloak @endif>
                            @if ($sectionFile)
                                @if ($sectionFile['inline'])
                                    <iframe src="{{ $sectionFile['url'] }}" title="{{ $sectionFile['name'] }}" class="h-96 w-full rounded border"></iframe>
                                @endif
                                <a href="{{ $sectionFile['url'] }}?download=1" target="_blank" class="mt-2 inline-block text-xs font-medium text-primary-600 hover:underline">{{ __('portal.registration.agreement_download') }} · {{ $sectionFile['name'] }}</a>
                            @endif
                        </div>
                    @endforeach
                @else
                    <div x-show="form.agreement_language === 'ar'" dir="rtl" class="max-h-96 overflow-y-auto whitespace-pre-line text-sm leading-relaxed">{!! $sectionDoc['content_ar'] !!}</div>
                    <div x-show="form.agreement_language === 'en'" x-cloak dir="ltr" class="max-h-96 overflow-y-auto whitespace-pre-line text-sm leading-relaxed">{!! $sectionDoc['content_en'] !!}</div>
                @endif
            </div>

            <label class="flex cursor-pointer items-start gap-3">
                <input type="checkbox" x-model="form.category_contract_agreed"
                    class="mt-0.5 h-4 w-4 rounded border-gray-300 bg-white text-primary-600 focus:ring-primary-500 focus:ring-offset-white">
                <span class="text-sm leading-relaxed text-gray-700">{{ __('portal.registration.category_contract_agree', ['category' => $sectionName]) }}</span>
            </label>
            <p x-show="errors.category_contract_agreed" x-text="errors.category_contract_agreed?.[0]" class="text-xs text-red-600" x-cloak></p>
            <p x-show="errors.category_contract_template_id" x-text="errors.category_contract_template_id?.[0]" class="text-xs text-red-600" x-cloak></p>
        </div>
    @endforeach

    @if (! empty($agreementDocs) || ! empty($categoryContractDocs ?? []))
        <div x-show="agreementId || categoryContractId" x-cloak class="space-y-3 rounded-xl border border-gray-300 bg-gray-50 p-4">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-700">{{ __('portal.registration.signature_name_label') }}</label>
                <input type="text" x-model="form.signature_name" maxlength="150" autocomplete="name"
                    placeholder="{{ __('portal.registration.signature_name_placeholder') }}"
                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-500">
                <p x-show="errors.signature_name" x-text="errors.signature_name?.[0]" class="mt-1 text-xs text-red-600" x-cloak></p>
                <p x-show="errors.agreement_template_id" x-text="errors.agreement_template_id?.[0]" class="mt-1 text-xs text-red-600" x-cloak></p>
                <p class="mt-1 text-[11px] text-gray-500">{{ __('portal.registration.signature_name_help') }}</p>
            </div>
        </div>
    @endif

    <div class="border-t border-gray-300 pt-4 space-y-3">
        <h3 class="text-sm font-semibold text-gray-900">{{ portal_content('register', 'step_5', 'agree_terms_heading', 'Agree to Terms', 'الموافقة على الشروط') }}</h3>

        {{-- Terms --}}
        <label class="flex items-start gap-3 cursor-pointer group">
            <input type="checkbox" x-model="form.terms_agreed"
                class="mt-0.5 w-4 h-4 rounded border-gray-300 bg-white text-primary-600 focus:ring-primary-500 focus:ring-offset-white">
            <span class="text-sm text-gray-700 group-hover:text-white transition-colors leading-relaxed">
                @if($isAr)
                    {{ portal_content('register', 'step_5', 'terms_prefix', null, 'أوافق على') }}
                    @php($termsLink = portal_link('register', 'step_5', 'terms_link', 'Terms and Conditions', 'الشروط والأحكام', route('portal.legal.seller-agreement')))
                    @php($termsLink['url'] = in_array($termsLink['url'], ['#', ''], true) ? route('portal.legal.seller-agreement') : $termsLink['url'])
                    <a href="{{ $termsLink['url'] }}" target="_blank" rel="noopener" class="text-primary-600 hover:underline">{{ $termsLink['label'] }}</a>
                    {{ portal_content('register', 'step_5', 'terms_suffix', null, 'الخاصة ببائعي ناوي') }}
                @else
                    {{ portal_content('register', 'step_5', 'terms_prefix', "I agree to Nawy's", null) }}
                    @php($termsLink = portal_link('register', 'step_5', 'terms_link', 'Terms and Conditions', 'الشروط والأحكام', route('portal.legal.seller-agreement')))
                    @php($termsLink['url'] = in_array($termsLink['url'], ['#', ''], true) ? route('portal.legal.seller-agreement') : $termsLink['url'])
                    <a href="{{ $termsLink['url'] }}" target="_blank" rel="noopener" class="text-primary-600 hover:underline">{{ $termsLink['label'] }}</a>
                    {{ portal_content('register', 'step_5', 'terms_suffix', 'for sellers', null) }}
                @endif
            </span>
        </label>
        <p x-show="errors.terms_agreed" x-text="errors.terms_agreed?.[0]" class="text-xs text-red-600 mr-7" x-cloak></p>

        {{-- Privacy --}}
        <label class="flex items-start gap-3 cursor-pointer group">
            <input type="checkbox" x-model="form.privacy_agreed"
                class="mt-0.5 w-4 h-4 rounded border-gray-300 bg-white text-primary-600 focus:ring-primary-500 focus:ring-offset-white">
            <span class="text-sm text-gray-700 group-hover:text-white transition-colors leading-relaxed">
                @if($isAr)
                    {{ portal_content('register', 'step_5', 'privacy_prefix', null, 'أوافق على') }}
                    @php($privacyLink = portal_link('register', 'step_5', 'privacy_link', 'Privacy Policy', 'سياسة الخصوصية', route('portal.legal.seller-agreement').'#privacy'))
                    @php($privacyLink['url'] = in_array($privacyLink['url'], ['#', ''], true) ? route('portal.legal.seller-agreement').'#privacy' : $privacyLink['url'])
                    <a href="{{ $privacyLink['url'] }}" target="_blank" rel="noopener" class="text-primary-600 hover:underline">{{ $privacyLink['label'] }}</a>
                    {{ portal_content('register', 'step_5', 'privacy_suffix', null, 'وأذن لناوي بمعالجة بياناتي التجارية') }}
                @else
                    {{ portal_content('register', 'step_5', 'privacy_prefix', 'I agree to the', null) }}
                    @php($privacyLink = portal_link('register', 'step_5', 'privacy_link', 'Privacy Policy', 'سياسة الخصوصية', route('portal.legal.seller-agreement').'#privacy'))
                    @php($privacyLink['url'] = in_array($privacyLink['url'], ['#', ''], true) ? route('portal.legal.seller-agreement').'#privacy' : $privacyLink['url'])
                    <a href="{{ $privacyLink['url'] }}" target="_blank" rel="noopener" class="text-primary-600 hover:underline">{{ $privacyLink['label'] }}</a>
                    {{ portal_content('register', 'step_5', 'privacy_suffix', 'and authorize Nawy to process my business data', null) }}
                @endif
            </span>
        </label>
        <p x-show="errors.privacy_agreed" x-text="errors.privacy_agreed?.[0]" class="text-xs text-red-600 mr-7" x-cloak>
        </p>
    </div>
</div>
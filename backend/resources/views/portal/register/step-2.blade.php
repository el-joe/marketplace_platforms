{{-- Step 2: Store Information --}}
@php $isAr = $isAr ?? (session('locale', 'ar') === 'ar'); @endphp
<div class="space-y-4">
    <h2 class="text-lg font-bold text-gray-900 mb-4">{{ portal_content('register', 'step_2', 'heading', 'Store Information', 'معلومات المتجر') }}</h2>

    {{-- Store Name --}}
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ portal_content('register', 'step_2', 'store_name_label', 'Store Name', 'اسم المتجر') }} <span
                class="text-red-600">*</span></label>
        <input type="text" x-model="form.store_name" @input="generateSlug($event.target.value)"
            placeholder="{{ portal_content('register', 'step_2', 'store_name_placeholder', 'Elegance Store', 'متجر الأناقة') }}"
            class="w-full bg-white border text-gray-900 placeholder-gray-400 rounded-xl px-4 py-3 text-sm focus:outline-none transition-colors"
            :class="errors.store_name ? 'border-red-500' : 'border-gray-300 focus:border-primary-600'">
        <p x-show="errors.store_name" x-text="errors.store_name?.[0]" class="mt-1 text-xs text-red-600" x-cloak></p>
    </div>

    {{-- Store Slug --}}
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1.5">
            {{ portal_content('register', 'step_2', 'store_slug_label', 'Store URL Slug', 'الرابط المختصر للمتجر') }} <span class="text-red-600">*</span>
            <span class="text-gray-500 font-normal text-xs mr-1">{{ portal_content('register', 'step_2', 'store_slug_hint', '(used in your store URL)', '(يُستخدم في الرابط)') }}</span>
        </label>
        <div class="flex items-center gap-2">
            <div class="relative flex-1">
                <input type="text" x-model="form.store_slug" @input.debounce.600ms="checkSlugAvailability()"
                    placeholder="{{ portal_content('register', 'step_2', 'store_slug_placeholder', 'my-store', 'my-store') }}" dir="ltr"
                    class="w-full bg-white border text-gray-900 placeholder-gray-400 rounded-xl px-4 py-3 text-sm focus:outline-none transition-colors"
                    :class="{
                        'border-red-500': errors.store_slug || slugStatus === 'taken',
                        'border-green-500': slugStatus === 'available',
                        'border-gray-300 focus:border-primary-600': !errors.store_slug && !slugStatus
                    }">
                <span x-show="slugChecking" class="absolute inset-y-0 left-3 flex items-center" x-cloak>
                    <svg class="animate-spin w-4 h-4 text-gray-500" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z" />
                    </svg>
                </span>
            </div>
        </div>
        <p x-show="slugStatus === 'available'" class="mt-1 text-xs text-green-700" x-cloak>{{ portal_content('register', 'step_2', 'store_slug_available', '✓ This URL is available', '✓ الرابط متاح') }}</p>
        <p x-show="slugStatus === 'taken'" class="mt-1 text-xs text-red-600" x-cloak>{{ portal_content('register', 'step_2', 'store_slug_taken', '✗ This URL is already taken, try another', '✗ هذا الرابط مستخدم، جرب آخر') }}</p>
        <p x-show="errors.store_slug" x-text="errors.store_slug?.[0]" class="mt-1 text-xs text-red-600" x-cloak></p>
    </div>

    {{-- Store Description --}}
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ portal_content('register', 'step_2', 'store_description_label', 'Store Description', 'وصف المتجر') }} <span
                class="text-gray-500 font-normal">{{ portal_content('register', 'step_2', 'optional_label', '(optional)', '(اختياري)') }}</span></label>
        <textarea x-model="form.store_description" rows="3" placeholder="{{ portal_content('register', 'step_2', 'store_description_placeholder', 'Briefly describe your store and products…', 'صف متجرك ومنتجاتك باختصار…') }}"
            class="w-full bg-white border border-gray-300 text-gray-900 placeholder-gray-400 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-primary-600 transition-colors resize-none"></textarea>
    </div>

    {{-- Business Type --}}
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ portal_content('register', 'step_2', 'business_type_label', 'Business Type', 'نوع النشاط التجاري') }} <span
                class="text-red-600">*</span></label>
        <select x-model="form.business_type"
            class="w-full bg-white border text-gray-900 rounded-xl px-4 py-3 text-sm focus:outline-none transition-colors"
            :class="errors.business_type ? 'border-red-500' : 'border-gray-300 focus:border-primary-600'">
            <option value="individual">{{ portal_content('register', 'step_2', 'business_type_individual', 'Individual', 'فرد / شخصي') }}</option>
            <option value="sole_prop">{{ portal_content('register', 'step_2', 'business_type_sole_prop', 'Sole Proprietorship', 'مؤسسة فردية') }}</option>
            <option value="llc">{{ portal_content('register', 'step_2', 'business_type_llc', 'Limited Liability Company (LLC)', 'شركة ذات مسؤولية محدودة') }}</option>
            <option value="corp">{{ portal_content('register', 'step_2', 'business_type_corp', 'Corporation', 'شركة مساهمة') }}</option>
        </select>
        <p x-show="errors.business_type" x-text="errors.business_type?.[0]" class="mt-1 text-xs text-red-600" x-cloak>
        </p>
    </div>

    {{-- Business Name --}}
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ portal_content('register', 'step_2', 'business_name_label', 'Official Business Name', 'الاسم التجاري الرسمي') }} <span
                class="text-red-600">*</span></label>
        <input type="text" x-model="form.business_name" placeholder="{{ portal_content('register', 'step_2', 'business_name_placeholder', 'Company name as officially registered', 'اسم الشركة كما هو مسجل رسمياً') }}"
            class="w-full bg-white border text-gray-900 placeholder-gray-400 rounded-xl px-4 py-3 text-sm focus:outline-none transition-colors"
            :class="errors.business_name ? 'border-red-500' : 'border-gray-300 focus:border-primary-600'">
        <p x-show="errors.business_name" x-text="errors.business_name?.[0]" class="mt-1 text-xs text-red-600" x-cloak>
        </p>
    </div>

    {{-- Row: Registration No + Tax ID --}}
    <div class="grid grid-cols-2 gap-3">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ portal_content('register', 'step_2', 'registration_number_label', 'Trade Registration Number', 'رقم السجل التجاري') }}</label>
            <input type="text" x-model="form.business_registration_number" placeholder="{{ portal_content('register', 'step_2', 'registration_number_placeholder', 'CR-XXXXXXXX', 'CR-XXXXXXXX') }}" dir="ltr"
                class="w-full bg-white border border-gray-300 text-gray-900 placeholder-gray-400 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-primary-600 transition-colors">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ portal_content('register', 'step_2', 'tax_id_label', 'Tax ID', 'الرقم الضريبي') }}</label>
            <input type="text" x-model="form.tax_id" placeholder="{{ portal_content('register', 'step_2', 'tax_id_placeholder', 'XXXXXXXXXXXXXXXXX', 'XXXXXXXXXXXXXXXXX') }}" dir="ltr"
                class="w-full bg-white border border-gray-300 text-gray-900 placeholder-gray-400 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-primary-600 transition-colors">
        </div>
    </div>
</div>
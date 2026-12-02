{{-- Step 1: Account Credentials --}}
@php $isAr = $isAr ?? (session('locale', 'ar') === 'ar'); @endphp
<div class="space-y-4">
    <h2 class="text-lg font-bold text-gray-900 mb-4">{{ portal_content('register', 'step_1', 'heading', 'Account Information', 'معلومات الحساب') }}</h2>

    {{-- Name --}}
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ portal_content('register', 'step_1', 'name_label', 'Full Name', 'الاسم الكامل') }} <span
                class="text-red-600">*</span></label>
        <input type="text" x-model="form.name" autocomplete="name" placeholder="{{ portal_content('register', 'step_1', 'name_placeholder', 'John Smith', 'محمد العلي') }}"
            class="w-full bg-white border text-gray-900 placeholder-gray-400 rounded-xl px-4 py-3 text-sm focus:outline-none transition-colors"
            :class="errors.name ? 'border-red-500 focus:border-red-500' : 'border-gray-300 focus:border-primary-600'">
        <p x-show="errors.name" x-text="errors.name?.[0]" class="mt-1 text-xs text-red-600" x-cloak></p>
    </div>

    {{-- Email --}}
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ portal_content('register', 'step_1', 'email_label', 'Business Email', 'البريد الإلكتروني التجاري') }} <span
                class="text-red-600">*</span></label>
        <input type="email" x-model="form.email" autocomplete="email" placeholder="example@business.com" dir="ltr"
            class="w-full bg-white border text-gray-900 placeholder-gray-400 rounded-xl px-4 py-3 text-sm focus:outline-none transition-colors text-left"
            :class="errors.email ? 'border-red-500 focus:border-red-500' : 'border-gray-300 focus:border-primary-600'">
        <p x-show="errors.email" x-text="errors.email?.[0]" class="mt-1 text-xs text-red-600" x-cloak></p>
    </div>

    {{-- Phone --}}
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ portal_content('register', 'step_1', 'phone_label', 'Phone Number', 'رقم الهاتف') }} <span
                class="text-red-600">*</span></label>
        <input type="tel" x-model="form.phone" autocomplete="tel" :placeholder="window._phonePlaceholder(form.country_id)" dir="ltr"
            class="w-full bg-white border text-gray-900 placeholder-gray-400 rounded-xl px-4 py-3 text-sm focus:outline-none transition-colors text-left"
            :class="errors.phone ? 'border-red-500 focus:border-red-500' : 'border-gray-300 focus:border-primary-600'">
        <p x-show="errors.phone" x-text="errors.phone?.[0]" class="mt-1 text-xs text-red-600" x-cloak></p>
    </div>

    {{-- Gender --}}
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ portal_content('register', 'step_1', 'gender_label', 'Store Owner Gender', 'جنس مالك المتجر') }} <span class="text-red-600">*</span></label>
        <div class="grid grid-cols-2 gap-3">
            @foreach (['male' => ['Male', 'ذكر'], 'female' => ['Female', 'أنثى']] as $value => $labels)
                <label class="flex items-center justify-center gap-2 cursor-pointer bg-white border rounded-xl px-4 py-3 text-sm text-gray-900 transition-colors"
                    :class="form.gender === '{{ $value }}' ? 'border-primary-600' : (errors.gender ? 'border-red-500' : 'border-gray-300')">
                    <input type="radio" value="{{ $value }}" x-model="form.gender" class="sr-only">
                    {{ portal_content('register', 'step_1', 'gender_'.$value, $labels[0], $labels[1]) }}
                </label>
            @endforeach
        </div>
        <p x-show="errors.gender" x-text="errors.gender?.[0]" class="mt-1 text-xs text-red-600" x-cloak></p>
    </div>

    {{-- Country --}}
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ portal_content('register', 'step_1', 'country_label', 'Country', 'الدولة') }} <span class="text-red-600">*</span></label>
        <select x-model="form.country_id"
            class="w-full bg-white border text-gray-900 rounded-xl px-4 py-3 text-sm focus:outline-none transition-colors"
            :class="errors.country_id ? 'border-red-500 focus:border-red-500' : 'border-gray-300 focus:border-primary-600'">
            <option value="">{{ portal_content('register', 'step_1', 'country_placeholder', '— Select Country —', '— اختر الدولة —') }}</option>
            @foreach($countries as $country)
                <option value="{{ $country->id }}"
                    @selected(old('country_id', $savedData['step1']['country_id'] ?? '') === $country->id)>
                    {{ $country->flag_emoji }} {{ $isAr ? $country->name_ar : ($country->name_en ?? $country->name_ar) }}
                </option>
            @endforeach
        </select>
        <p x-show="errors.country_id" x-text="errors.country_id?.[0]" class="mt-1 text-xs text-red-600" x-cloak></p>
    </div>

    {{-- Password --}}
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ portal_content('register', 'step_1', 'password_label', 'Password', 'كلمة المرور') }} <span
                class="text-red-600">*</span></label>
        <input type="password" x-model="form.password" autocomplete="new-password" placeholder="{{ portal_content('register', 'step_1', 'password_placeholder', 'At least 8 characters', '٨ أحرف على الأقل') }}"
            dir="ltr"
            class="w-full bg-white border text-gray-900 placeholder-gray-400 rounded-xl px-4 py-3 text-sm focus:outline-none transition-colors"
            :class="errors.password ? 'border-red-500 focus:border-red-500' : 'border-gray-300 focus:border-primary-600'">
        <p x-show="errors.password" x-text="errors.password?.[0]" class="mt-1 text-xs text-red-600" x-cloak></p>
    </div>

    {{-- Password Confirmation --}}
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1.5">{{ portal_content('register', 'step_1', 'password_confirmation_label', 'Confirm Password', 'تأكيد كلمة المرور') }} <span
                class="text-red-600">*</span></label>
        <input type="password" x-model="form.password_confirmation" autocomplete="new-password"
            placeholder="{{ portal_content('register', 'step_1', 'password_confirmation_placeholder', 'Re-enter your password', 'أعد إدخال كلمة المرور') }}" dir="ltr"
            class="w-full bg-white border text-gray-900 placeholder-gray-400 rounded-xl px-4 py-3 text-sm focus:outline-none transition-colors"
            :class="errors.password_confirmation ? 'border-red-500 focus:border-red-500' : 'border-gray-300 focus:border-primary-600'">
        <p x-show="errors.password_confirmation" x-text="errors.password_confirmation?.[0]"
            class="mt-1 text-xs text-red-600" x-cloak></p>
    </div>
</div>
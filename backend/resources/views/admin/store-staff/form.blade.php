@extends('layouts.admin')
@section('title', $member->exists ? __('loyalty.admin.staff.edit') : __('loyalty.admin.staff.create'))
@section('content')
@php($selectedStores = old('stores', $member->exists ? $member->stores->pluck('id')->all() : []))
<div class="mb-6 flex items-center justify-between">
    <h1 class="text-xl font-semibold text-gray-900">{{ $member->exists ? __('loyalty.admin.staff.edit').' — '.$member->name : __('loyalty.admin.staff.create') }}</h1>
    <a href="{{ route('admin.store-staff.index') }}" class="btn btn-secondary btn-sm">{{ __('loyalty.admin.back') }}</a>
</div>
<form method="POST" action="{{ $member->exists ? route('admin.store-staff.update', $member) : route('admin.store-staff.store') }}" autocomplete="off">
    @csrf
    @if($member->exists) @method('PUT') @endif
    <x-card>
        <div class="grid md:grid-cols-2 gap-4 text-sm">
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.staff.name') }} *</label>
                <input name="name" value="{{ old('name', $member->name) }}" required maxlength="150" class="form-input w-full">
                @error('name')<p class="text-xs text-danger-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.staff.phone') }} *</label>
                <input name="phone" value="{{ old('phone', $member->phone) }}" required maxlength="30" placeholder="+9715XXXXXXXX" class="form-input w-full" dir="ltr">
                <p class="text-xs text-gray-500 mt-1">{{ __('loyalty.admin.staff.phone_hint') }}</p>
                @error('phone')<p class="text-xs text-danger-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.staff.email') }}</label>
                <input name="email" type="email" value="{{ old('email', $member->email) }}" maxlength="150" class="form-input w-full" dir="ltr">
            </div>
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.staff.role') }} *</label>
                <select name="role" class="form-input w-full">
                    @foreach(\App\Models\StoreStaff::ROLES as $role)<option value="{{ $role }}" @selected(old('role', $member->role) === $role)>{{ __('pos.roles.'.$role) }}</option>@endforeach
                </select>
                <p class="text-xs text-gray-500 mt-1">{{ __('loyalty.admin.staff.role_hint') }}</p>
            </div>
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.staff.password') }} {{ $member->exists ? '' : '*' }}</label>
                <input name="password" type="password" minlength="8" autocomplete="new-password" class="form-input w-full" @required(! $member->exists)>
                @if($member->exists)<p class="text-xs text-gray-500 mt-1">{{ __('loyalty.admin.staff.keep_blank') }}</p>@endif
                @error('password')<p class="text-xs text-danger-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.staff.pin') }}</label>
                <input name="pin" type="password" inputmode="numeric" maxlength="8" autocomplete="new-password" class="form-input w-full" dir="ltr">
                <p class="text-xs text-gray-500 mt-1">{{ __('loyalty.admin.staff.pin_hint') }}</p>
                @error('pin')<p class="text-xs text-danger-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.status') }}</label>
                <select name="status" class="form-input w-full">
                    @foreach(['active', 'suspended'] as $status)<option value="{{ $status }}" @selected(old('status', $member->status) === $status)>{{ __('loyalty.admin.staff.statuses.'.$status) }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.staff.locale') }}</label>
                <select name="locale" class="form-input w-full">
                    <option value="">—</option>
                    <option value="ar" @selected(old('locale', $member->locale) === 'ar')>العربية</option>
                    <option value="en" @selected(old('locale', $member->locale) === 'en')>English</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <span class="block font-medium text-gray-700 mb-1">{{ __('loyalty.admin.nav.stores') }} *</span>
                <div class="flex flex-wrap gap-3">
                    @forelse($stores as $store)
                        <label class="flex items-center gap-1 border border-gray-200 rounded-lg px-3 py-2">
                            <input type="checkbox" name="stores[]" value="{{ $store->id }}" @checked(in_array($store->id, $selectedStores, true))>
                            <span>{{ $store->code }} — {{ $store->localizedName() }}</span>
                        </label>
                    @empty
                        <p class="text-gray-500">{{ __('loyalty.admin.stores.empty') }}</p>
                    @endforelse
                </div>
                @error('stores')<p class="text-xs text-danger-600 mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="flex justify-end mt-6"><button class="btn btn-primary">{{ __('loyalty.admin.save') }}</button></div>
    </x-card>
</form>
@endsection

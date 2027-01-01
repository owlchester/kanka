<?php /** @var \App\Models\User $user */?>
@extends('layouts.app', [
    'title' => __('settings.profile.title'),
    'breadcrumbs' => false,
    'sidebar' => 'settings',
    'centered' => true,
])

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <h1>{{ __('settings.profile.title') }}</h1>
        <a href="{{ route('users.profile', $user) }}" class="btn2 btn-outline" target="_blank" rel="noopener">
            <x-icon class="fa-solid fa-arrow-up-right-from-square" />
            {{ __('settings.profile.actions.view_profile') }}
        </a>
    </div>

    @include('partials.errors')

    <x-form :action="['settings.profile-process']" method="PATCH" class="grid gap-5 lg:grid-cols-5 mb-8">
        <x-box class="lg:col-span-3 rounded-2xl flex flex-col gap-5">
            <div class="flex items-center gap-4">
                <div class="relative shrink-0" data-profile-avatar>
                    <button type="button" data-dropdown aria-label="{{ __('settings.profile.avatar_menu') }}" aria-haspopup="menu" class="relative block rounded-full cursor-pointer">
                        <img data-avatar-image data-has-avatar="{{ $user->hasAvatar() ? 'true' : 'false' }}" class="size-20 rounded-full bg-base-300 object-cover" src="{{ $user->hasAvatar() ? $user->getAvatarUrl(200) : asset('/images/defaults/avatar.svg') }}" width="80" height="80" alt="{{ __('settings.profile.avatar_alt') }}">
                        <span class="absolute bottom-0 right-0 grid place-items-center size-7 rounded-full bg-primary text-primary-content ring-2 ring-base-100 text-xs">
                            <x-icon class="fa-solid fa-camera" />
                        </span>
                    </button>
                    <div class="dropdown-menu hidden" role="menu">
                        <button type="button" role="menuitem" data-avatar-select class="w-full rounded-xl px-2 py-2 text-left text-sm hover:bg-base-200">{{ __('settings.profile.select_image') }}</button>
                        <button type="button" role="menuitem" data-avatar-remove class="w-full rounded-xl px-2 py-2 text-left text-sm hover:bg-base-200 {{ $user->hasAvatar() ? '' : 'hidden' }}">{{ __('settings.profile.remove_image') }}</button>
                    </div>
                    <input type="file" data-avatar-input accept="image/jpeg,image/png,image/gif,image/webp" class="hidden">
                    <input type="hidden" data-avatar-upload-url value="{{ route('settings.profile.avatar-upload') }}">
                    <input type="hidden" data-avatar-remove-url value="{{ route('settings.profile.avatar-remove') }}">
                    <input type="hidden" data-avatar-placeholder value="{{ asset('/images/defaults/avatar.svg') }}">
                </div>
                <div class="flex flex-col gap-1">
                    <h2 class="text-xl font-semibold">{{ __('settings.profile.details') }}</h2>
                    @if (config('marketplace.enabled'))
                        <p class="text-sm text-neutral-content">{{ __('settings.profile.subtitle') }}</p>
                    @endif
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <x-forms.field field="name" id="name" :label="__('settings.profile.account_name')" required>
                    <input type="text" id="name" name="name" maxlength="191" required minlength="2" autocomplete="name" placeholder="{{ __('profiles.placeholders.name') }}" class="rounded border p-2 w-full" value="{{ old('name', $user->name) }}" />
                </x-forms.field>
                <x-forms.field field="marketplace-name" id="marketplace-name" :label="__('profiles.fields.profile-name')">
                    <input type="text" id="marketplace-name" name="profile[marketplace_name]" maxlength="32" placeholder="{{ $user->name }}" aria-describedby="profile-name-help" class="rounded border p-2 w-full" value="{{ old('profile.marketplace_name', $user->profile['marketplace_name'] ?? null) }}" />
                    <p id="profile-name-help" class="text-xs text-neutral-content">{{ __('settings.profile.public_name') }}</p>
                </x-forms.field>
                <x-forms.field field="pronouns" id="pronouns" :label="__('profiles.fields.pronouns')">
                    <input type="text" id="pronouns" name="profile[pronouns]" maxlength="45" class="rounded border p-2 w-full" value="{{ old('profile.pronouns', $user->profile['pronouns'] ?? null) }}" />
                </x-forms.field>
                <x-forms.field field="link" id="link" :label="__('profiles.fields.link')">
                    <input type="url" id="link" name="profile[link]" maxlength="90" autocomplete="url" placeholder="https://" class="rounded border p-2 w-full" value="{{ old('profile.link', $user->profile['link'] ?? null) }}" />
                </x-forms.field>
            </div>
            <x-forms.field field="bio" id="bio" :label="__('profiles.fields.bio')">
                <x-slot name="action">
                    <output for="bio" class="text-xs text-neutral-content tabular-nums" data-bio-count></output>
                </x-slot>
                <textarea id="bio" name="profile[bio]" placeholder="{{ __('profiles.placeholders.bio') }}" class="w-full rounded border p-2" rows="5" maxlength="300">{{ old('profile.bio', $user->profile['bio'] ?? null) }}</textarea>
            </x-forms.field>
        </x-box>
        <x-box class="lg:col-span-2 rounded-2xl flex flex-col gap-4 self-start">
            <h2 class="text-xl font-semibold">{{ __('footer.privacy') }}</h2>
            <label class="flex items-start gap-3 cursor-pointer">
                <input type="hidden" name="profile[show_activity]" value="0" />
                <input type="checkbox" name="profile[show_activity]" value="1" class="mt-1" @checked(old('profile.show_activity', $user->profile['show_activity'] ?? false)) />
                <span>
                    {{ __('settings.profile.show_activity') }}
                    <span class="block mt-1 text-sm text-neutral-content">{{ __('settings.profile.activity_hint') }}</span>
                </span>
            </label>
            <label class="flex items-start gap-3 cursor-pointer">
                <input type="hidden" name="has_last_login_sharing" value="0" />
                <input type="checkbox" name="has_last_login_sharing" value="1" class="mt-1" @checked(old('has_last_login_sharing', $user->has_last_login_sharing)) />
                {{ __('profiles.options.share_last_login') }}
            </label>
            @if ($user->isSubscriber())
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="hidden" name="profile[hide_subscription]" value="0" />
                    <input type="checkbox" name="profile[hide_subscription]" value="1" class="mt-1" @checked(old('profile.hide_subscription', $user->profile['hide_subscription'] ?? false)) />
                    {{ __('profiles.options.hide_subscription') }}
                </label>
            @endif
        </x-box>
        <div class="lg:col-span-5 flex justify-end">
            <x-buttons.confirm type="primary">{{ __('settings.profile.actions.update_profile') }}</x-buttons.confirm>
        </div>
    </x-form>

        @if (!app()->isProduction())
            <x-box class="border-error border rounded-2xl">
                <x-slot name="title">
                    Reset Tutorials
                </x-slot>
                <div class="flex flex-col gap-4">
                <p>This will reset all tutorials, and make all the dismissible helper texts reappear.</p>
                <x-form :action="['tutorials.reset']" method="PATCH">
                    <x-buttons.confirm type="danger" outline>
                        <x-icon class="trash" />
                        Reset all tutorials
                    </x-buttons.confirm>
                </x-form>
                </div>
            </x-box>
        @endif
@endsection

@section('scripts')
    @parent
    @vite('resources/js/profile.js')
@endsection

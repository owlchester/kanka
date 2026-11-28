<?php
/** @var \App\Models\Campaign $campaign */
/** @var \App\Models\CampaignDomain|null $customDomain */
/** @var \App\Models\CampaignDomain|null $userDomain */
/** @var array<string, bool> $eligibility */
/** @var bool $isEligible */
/** @var string $cnameTarget */
?>
@extends('layouts.app', [
    'title' => __('campaigns/custom-domain.title') . ' - ' . $campaign->name,
    'breadcrumbs' => [
        __('campaigns.show.tabs.custom-domain'),
    ],
    'mainTitle' => false,
    'sidebar' => 'campaign',
    'centered' => true,
])

@section('content')
    <div class="flex flex-col gap-5">
        @include('partials.errors')

        <x-campaigns.page-header
            :title="__('campaigns/custom-domain.title')"
            :lead="__('campaigns/custom-domain.lead')"
        />

        @if ($customDomain !== null)
            <x-box class="bg-base-100">
                <div class="flex flex-col gap-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-sm text-base-content/70">{{ __('campaigns/custom-domain.status.current_domain') }}</div>
                            <div class="text-xl font-semibold">{{ $customDomain->domain }}</div>
                        </div>

                        @php
                            $badgeClass = match ($customDomain->status) {
                                \App\Enums\CampaignDomainStatus::Active => 'badge-success',
                                \App\Enums\CampaignDomainStatus::Suspended => 'badge-error',
                                default => 'badge-warning',
                            };
                        @endphp
                        <span class="badge {{ $badgeClass }}">
                            {{ __('campaigns/custom-domain.status.labels.' . strtolower($customDomain->status->name)) }}
                        </span>
                    </div>

                    @if ($customDomain->grace_ends_at !== null)
                        <x-alert type="warning">
                            {{ __('campaigns/custom-domain.status.grace_warning', ['date' => $customDomain->grace_ends_at->toFormattedDateString()]) }}
                        </x-alert>
                    @endif

                    @if ($campaign->isPrivate())
                        <x-alert type="warning">
                            {{ __('campaigns/custom-domain.status.private_warning') }}
                        </x-alert>
                    @endif

                    @if ($customDomain->user_id !== auth()->id())
                        <p class="text-sm text-base-content">
                            {{ __('campaigns/custom-domain.status.owned_by_other', ['user' => $customDomain->user->name ?? __('crud.history.unknown')]) }}
                        </p>
                    @endif
                </div>
            </x-box>
        @endif

        <div class="text-lg">{{ __('campaigns/custom-domain.requirements.title') }}</div>
        <x-box class="bg-base-100">
            <ul class="flex flex-col gap-2 text-sm">
                <li class="flex items-center gap-2">
                    <x-icon class="{{ $eligibility['tier'] ? 'fa-regular fa-check text-success-content' : 'fa-regular fa-xmark text-error-content' }}" />
                    <span>{{ __('campaigns/custom-domain.requirements.tier') }}</span>
                </li>
                <li class="flex items-center gap-2">
                    <x-icon class="{{ $eligibility['premium'] ? 'fa-regular fa-check text-success-content' : 'fa-regular fa-xmark text-error-content' }}" />
                    <span>{{ __('campaigns/custom-domain.requirements.premium') }}</span>
                </li>
                <li class="flex items-center gap-2">
                    <x-icon class="{{ $eligibility['visibility'] ? 'fa-regular fa-check text-success-content' : 'fa-regular fa-xmark text-error-content' }}" />
                    <span>{{ __('campaigns/custom-domain.requirements.visibility') }}</span>
                </li>
                <li class="flex items-center gap-2">
                    <x-icon class="{{ $eligibility['single_campaign'] ? 'fa-regular fa-check text-success-content' : 'fa-regular fa-xmark text-error-content' }}" />
                    <span>
                        {{ __('campaigns/custom-domain.requirements.single_campaign') }}
                        @if (!$eligibility['single_campaign'] && $userDomain?->campaign !== null)
                            (<a href="{{ route('campaign.custom-domain', $userDomain->campaign) }}" class="text-link">{{ $userDomain->campaign->name }}</a>)
                        @endif
                    </span>
                </li>
                @if (!$eligibility['campaign_available'])
                    <li class="flex items-center gap-2">
                        <x-icon class="fa-regular fa-xmark text-error" />
                        <span>{{ __('campaigns/custom-domain.requirements.campaign_available') }}</span>
                    </li>
                @endif
            </ul>
        </x-box>

        @if ($isEligible)
            <div class="text-lg">{{ $customDomain !== null ? __('campaigns/custom-domain.form.update_title') : __('campaigns/custom-domain.form.title') }}</div>
            <x-box class="bg-base-100">
                <x-form :action="['campaign.custom-domain.store', $campaign]" method="POST">
                    <div class="flex flex-col gap-4">
                        <x-alert type="info">
                            {{ __('campaigns/custom-domain.form.read_only_notice') }}
                        </x-alert>

                        <x-forms.field
                            field="domain"
                            :label="__('campaigns/custom-domain.form.domain_label')"
                            :helper="__('campaigns/custom-domain.form.domain_helper')">
                            <input
                                type="text"
                                id="domain"
                                name="domain"
                                value="{{ old('domain', $customDomain?->domain) }}"
                                placeholder="wiki.example.com"
                                class="input input-bordered w-full max-w-md"
                                required
                            />
                        </x-forms.field>

                        <div>
                            <button type="submit" class="btn2 btn-primary">
                                {{ $customDomain !== null ? __('campaigns/custom-domain.form.update_submit') : __('campaigns/custom-domain.form.submit') }}
                            </button>
                        </div>
                    </div>
                </x-form>
            </x-box>
        @endif

        <div class="text-lg">{{ __('campaigns/custom-domain.dns.title') }}</div>
        <x-box class="bg-base-100">
            <div class="flex flex-col gap-2 text-sm">
                <p>{{ __('campaigns/custom-domain.dns.instructions', ['target' => $cnameTarget]) }}</p>
                <div class="rounded bg-base-200 px-3 py-2 font-mono text-xs">
                    CNAME &rarr; {{ $cnameTarget }}
                </div>
                <p class="text-base-content/70">{{ __('campaigns/custom-domain.dns.apex_note') }}</p>
            </div>
        </x-box>

        @if ($customDomain !== null)
            <div class="text-lg">{{ __('campaigns/custom-domain.remove.title') }}</div>
            <x-box class="bg-base-100">
                <x-form :action="['campaign.custom-domain.destroy', $campaign]" method="DELETE">
                    <div class="flex flex-col gap-3">
                        <p class="text-sm">{{ __('campaigns/custom-domain.remove.description') }}</p>
                        <div>
                            <button type="submit" class="btn2 btn-error">
                                {{ __('campaigns/custom-domain.remove.submit') }}
                            </button>
                        </div>
                    </div>
                </x-form>
            </x-box>
        @endif
    </div>
@endsection

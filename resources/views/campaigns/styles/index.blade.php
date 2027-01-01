<?php /** @var \App\Models\CampaignStyle $style */
use App\Facades\Datagrid ?>
@extends('layouts.app', [
    'title' => __('campaigns/styles.title') . ' - ' . $campaign->name,
    'breadcrumbs' => [
        __('campaigns.show.tabs.styles')
    ],
    'mainTitle' => false,
    'sidebar' => 'campaign',
    'centered' => true,
])

@section('content')
    @include('partials.errors')

    <div class="flex gap-5 flex-col">
        <x-campaigns.page-header
            :title="__('campaigns.show.tabs.styles')"
            learn-more-url="features/campaigns/theming.html"
            :lead="__('campaigns/styles.helpers.tutorial')"
        >
            <x-slot name="actions">
                @if ($campaign->boosted())
                    <a href="{{ route('campaign_styles.builder', $campaign) }}" class="btn2 btn-primary btn-sm">
                        <x-icon class="fa-regular fa-palette" />
                        {{ __('campaigns/styles.actions.builder') }}
                    </a>
                    @if (! $limitReached)
                        <a href="{{ route('campaign_styles.create', $campaign) }}" class="btn2 btn-primary btn-sm">
                            <x-icon class="plus" />
                            {{ __('campaigns/styles.actions.new') }}
                        </a>
                    @endif
                @endif
            </x-slot>
        </x-campaigns.page-header>

        @if (!$campaign->boosted())
            <x-premium-cta-alert :campaign="$campaign" source="theming">
                <x-slot name="title">
                    {!! __('campaigns/styles.cta.title') !!}
                </x-slot>
                <x-slot name="lead">
                    {!! __('campaigns/styles.cta.lead', ['campaign' => e($campaign->name)]) !!}
                </x-slot>
            </x-premium-cta-alert>
        @endif

        @php
            $activeFont = $campaign->uiFont();
            $hasThemeOrFont = !empty($theme) || $activeFont !== \App\Enums\UiFont::Default;
            $themeSubtitleParts = array_filter([
                !empty($theme) ? $theme->label() : null,
                $activeFont !== \App\Enums\UiFont::Default ? $activeFont->label() : null,
            ]);
            $themeSubtitle = !empty($themeSubtitleParts)
                ? implode(' · ', $themeSubtitleParts)
                : __('campaigns/styles.theme.none');
        @endphp
        <x-grid :type="$campaign->boosted() ? '1/2' : '1/1'">
            <x-infoBox
                :title="__('campaigns/styles.theme.override')"
                :icon="$hasThemeOrFont ? 'fa-solid fa-check text-success-content' : 'fa-solid fa-user text-neutral-content'"
                :subtitle="$themeSubtitle"
                background="{{ $hasThemeOrFont ? 'bg-success' : 'bg-neutral' }}"
                :campaign="$campaign"
                :url="$campaign->boosted() ? route('campaign-theme', $campaign) : null"
                :urlTooltip="__('campaigns/styles.theme.title')"
                ajax
            ></x-infoBox>

            @if ($campaign->boosted())
                <x-infoBox
                    :title="__('campaigns/styles.overview.title')"
                    :icon="$limitReached ? 'fa-solid fa-warning text-error-content' : 'fa-solid fa-palette text-success-content'"
                    :subtitle="__('campaigns/styles.overview.limited', ['amount' => $styles->total(), 'total' => $styleLimit])"
                    :background="$limitReached ? 'bg-error' : 'bg-success'"
                    :campaign="$campaign"
                ></x-infoBox>
            @endif
        </x-grid>

        @if ($campaign->boosted() && $limitReached)
            <x-alert type="warning">
                @if ($canUpgradeLimit && $isPremiumUnlocker)
                    <p>{{ __('campaigns/styles.errors.subscription_upgrade', ['max' => $styleLimit, 'upgrade' => $upgradeStyleLimit]) }}</p>
                    <div>
                        <a href="{{ route('settings.subscription') }}" class="text-link">
                            {{ __('callouts.actions.subscription') }}
                        </a>
                    </div>
                @elseif ($canUpgradeLimit)
                    <p>{{ __('campaigns/styles.errors.subscription_limit', ['max' => $styleLimit, 'upgrade' => $upgradeStyleLimit]) }}</p>
                @else
                    <p>{{ __('campaigns/styles.errors.max_reached', ['max' => $styleLimit]) }}</p>
                @endif
            </x-alert>
        @endif
        @if ($styles->count() === 0)
            <x-box class="border-dashed border-neutral-content border">
                <div class="mx-auto max-w-2xl lg:p-4 flex flex-col items-center gap-2">
                    <div class="font-bold text-lg">{{ __('campaigns/styles.helpers.empty')}}</div>

                    @if ($campaign->boosted())
                        <p class="text-neutral-content mb-4">
                            {{ __('campaigns/styles.helpers.what') }}
                        </p>

                        <a href="{{ route('campaign_styles.create', $campaign) }}" class="btn2 btn-primary">
                            <x-icon class="plus" />
                            {{ __('campaigns/styles.actions.new_first') }}
                        </a>
                    @else
                        <p class="text-neutral-content mb-4">
                            {{ __('campaigns/styles.cta.helper', ['campaign' => $campaign->name]) }}
                        </p>

                        <a href="{{ route('settings.subscription', ['f' => 'cta', 's' => 'theming', 'w' => $campaign->id]) }}" class="btn2 btn-primary">
                            {!! __('callouts.actions.subscription') !!}
                            <i class="fa-regular fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    @endif

                </div>
            </x-box>

            <x-helper>
                <p>{!! __('campaigns/styles.helpers.main', ['campaign' => e($campaign->name), 'here' => '<a href="https://blog.kanka.io/category/tutorials" target="_blank" class="text text-link">' . __('campaigns/styles.helpers.here') . '</a>']) !!}</p>
            </x-helper>
        @else
            @if(Datagrid::hasBulks())
                <x-form :action="['campaign_styles.bulk', $campaign]" direct>
                    <div id="datagrid-parent" class="table-responsive">
                        @include('layouts.datagrid._table', ['rows' => $styles])
                    </div>
                </x-form>
            @else
                <div id="datagrid-parent" class="table-responsive">
                    @include('layouts.datagrid._table', ['rows' => $styles])
                </div>
            @endif
        @endif

        @includeWhen($campaign->boosted() && $reorderStyles->count() > 1, 'campaigns.styles._reorder')
    </div>
@endsection


@section('modals')

    @include('partials.helper-modal', [
        'id' => 'theming-help',
        'title' => __('campaigns.show.tabs.styles'),
        'textes' => [
            __('campaigns/styles.helpers.main', ['campaign' => e($campaign->name), 'here' => '<a href="https://blog.kanka.io/category/tutorials" target="_blank">' . __('campaigns/styles.helpers.here') . '</a>']),
    ]])

@endsection

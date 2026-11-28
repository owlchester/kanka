<?php /**
 * @var \App\Models\Campaign $campaign
 * @var \App\Models\CampaignDashboardWidget $widget
 */ ?>
@php
use App\Enums\Widget;
    $position = 0;
    $seoTitle = (!empty($dashboard) ? $dashboard->name : __('sidebar.dashboard')) .  ' - ' . $campaign->name;
    $row = 0;
@endphp

@extends('layouts.app', [
    'title' => __('dashboard.title') . ' ' . (!empty($dashboard) ? $dashboard->name : $campaign->name),
    'seoTitle' => $seoTitle,
    'breadcrumbs' => false,
    'canonical' => true,
    'contentId' => 'campaign-dashboard'
])

@section('og')
    <meta property="og:description" content="{{ $campaign->hasPreview() ? $campaign->preview() : __('seo.dashboard', ['campaign' => $campaign->name]) }}" />
    @if ($campaign->image)<meta property="og:image" content="{{ Img::for($campaign->image)->crop(50, 50)->url()  }}" />@endif
    <meta property="og:url" content="{{ \App\Facades\Domain::isCustom() ? url('/') : route('dashboard', $campaign) }}" />
@endsection

@section('content')
    <div class="max-w-7xl 2xl:mx-auto 2xl:min-w-7xl flex flex-col gap-4">
        @if (\App\Services\TutorialService::eligibleForV4(auth()->user(), 'v4_dashboard_welcome'))
            <div id="v4-dashboard-welcome">
                <v4-walkthrough
                    dismiss-url="{{ route('tutorials.dismiss', ['code' => 'v4_dashboard_welcome']) }}"
                    :can-quick-create="{{ auth()->user()->can('member', $campaign) ? 'true' : 'false' }}"
                    :texts='@json(__('tutorials/v4.dashboard'))'
                ></v4-walkthrough>
            </div>
        @endif

        @if (empty($dashboard))
            @include('dashboard.widgets._campaign')
        @endif

        @include('ads.top')

            <div class="dashboard-widgets grid grid-cols-12 gap-4 md:gap-5 ">

{{--            <x-alert type="error" class="col-span-12">--}}
{{--                <p>Dashboards are currently unavailable. We are working on bringing them back as soon as possible.</p>--}}
{{--            </x-alert>--}}
            @if (!$hasCampaignHeader)
                <div class="col-span-12 flex gap-5 justify-end">
                    @include('dashboard.widgets._actions')
                </div>
            @endif
            @foreach ($widgets as $widget)
                @if($widget->widget === Widget::Campaign)
                    @include('dashboard.widgets._campaign')
                    @continue;
                @endif
                @if ($widget->missingEntity())
                    @continue
                @elseif ($widget->widget === Widget::Preview && !$widget->entity)
                    @continue
                @elseif (!$widget->visible())
                    @continue
                @elseif ($widget->noGuest() && auth()->guest())
                    @continue
                @endif
                    <div class="col-span-12 md:col-span-{{ $widget->mdColSize() }} lg:col-span-{{ $widget->colSize() }} widget widget-{{ $widget->widget->value }}" id="widget-col-{{ $widget->id }}">
                        @include('dashboard.widgets._' . $widget->widget->value)
                    </div>
            @endforeach

        </div>

        @can('dashboard', $campaign)
            <div class="flex justify-center mt-8">
                <a href="{{ route('dashboard.setup', !empty($dashboard) ? [$campaign, 'dashboard' => $dashboard->id] : [$campaign]) }}" class="btn2 btn-block flex gap-1" title="{{ __('dashboard.settings.title') }}">
                    <x-icon class="cog" />
                    {{ __('dashboard.actions.customise') }}
                </a>
            </div>
        @endcan

    </div>
@endsection

@section('scripts')

    @vite('resources/js/dashboard.js')

    @if ($hasMap)
    @vite('resources/js/maps/preview.js')
    @endif
@endsection

@section('styles')
    @vite([
        'resources/css/dashboard.css',
        'resources/css/maps/maps.css'
    ])
@endsection

@section('modals')
    @can('apply', $campaign)
    <x-dialog id="apply-dialog" title="Loading"></x-dialog>
    @endif

@endsection

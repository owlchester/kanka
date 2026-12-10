<?php
/**
 * @var \App\Models\Campaign $campaign
 * @var \App\Models\Entity $entity
 */
$seoTitle = isset($seoTitle) ? $seoTitle : (isset($title) ? $title : null);
$showSidebar = (!empty($sidebar) && $sidebar === 'settings') || !empty($campaign);
$sidebarCollapsed = Cookie::get('toggleState') === 'collapsed';
$cleanCanonical = \App\Facades\Domain::canonicalUrl(request(), $campaign ?? null);
$themeOverride = request()->get('_theme');
if (!empty($themeOverride) && in_array($themeOverride, ['dark', 'midnight', 'base'])) {
    $specificTheme = ($themeOverride === 'base') ? 'light' : $themeOverride;
} elseif (!empty($campaign) && $campaign->boosted() && !empty($campaign->theme_id)) {
    // In prod, midnight is theme id 4, but on local machines it's 3
    $specificTheme = match ($campaign->theme_id) {
        2 => 'dark',
        1 => 'light',
        default => 'midnight',
    };
} elseif (auth()->check() && !empty(auth()->user()->theme)) {
    $specificTheme = auth()->user()->theme;
} else {
    $specificTheme = 'light';
}

?><!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="scroll-pt-16 overflow-auto">
<head>
@includeWhen(!\App\Facades\Domain::isCustom(), 'layouts.tracking.tracking')
    <meta charset="utf-8">
    <title>{!! $seoTitle !!}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta content='width=device-width, initial-scale=1, maximum-scale=5' name='viewport'>
    <meta property="og:title" content="{!! $seoTitle !!}" />
    <meta property="og:site_name" content="{{ \App\Facades\Domain::isCustom() && !empty($campaign) ? $campaign->name : config('app.site_name') }}" />
    <link rel="canonical" href="{{ $cleanCanonical }}" />
    @if (!empty($campaign) && $campaign->isUnlisted())
        <meta name="robots" content="noindex, nofollow" />
    @endif


    @yield('og')
    @include('layouts.links.icons')
    @if (config('app.asset_url'))
        <link rel="preconnect" href="{{ config('app.asset_url') }}" crossorigin>
    @endif
    <link rel="preconnect" href="https://cdn.kanka.io" crossorigin>
    <link rel="preconnect" href="https://images.kanka.io" crossorigin>
    <link rel="preconnect" href="https://th.kanka.io" crossorigin>
    <link rel="dns-prefetch" href="//cdnjs.cloudflare.com">
    @if (!\App\Facades\Domain::isCustom())
        <link rel="dns-prefetch" href="//www.googletagmanager.com">
    @endif
    @vite([
        'resources/css/vendor.css',
        'resources/css/app.css',
    ])
    @includeWhen(config('fontawesome.pro_url') || !config('fontawesome.kit'), 'layouts.styles.fontawesome')
    @includeWhen(config('ads.nitro.enabled') && !\App\Facades\Domain::isCustom(), 'ads.nitro.styles')
    @yield('styles')
    @include('layouts._theme_css')

    @includeWhen(!empty($campaign), 'layouts._theme')
    @livewireStyles
</head>
{{-- Hide the sidebar if the there is no current campaign --}}
<body class=" @if(\App\Facades\DataLayer::groupB())ab-testing-second @else ab-testing-first @endif
@if(!empty($campaign)) has-mobile-navigation @endif
@if(isset($entity)){{ $entity->bodyClasses() }}@endif
@if(isset($dashboard))dashboard-{{ $dashboard->id }}@endif @if(isset($bodyClass)){{ $bodyClass }}@endif @if (!empty($campaign) && auth()->check() && auth()->user()->can('admin', $campaign)) is-admin @endif @guest is-guest @endif @if(!app()->isProduction()) env-{{ app()->environment() }} @endif @if($showSidebar) has-sidebar @endif @if(!$showSidebar || $sidebarCollapsed) sidebar-collapse @endif antialiased" data-theme="{{ $specificTheme }}" @if (!empty($campaign)) data-user-member="{{ auth()->check() && auth()->user()->can('member', $campaign) ? 1 : 0 }}" @endif >

<a href="#{{ isset($contentId) ? $contentId : "main-content" }}" class="skip-nav-link absolute mx-2 top-0 btn2 btn-primary btn-sm rounded-t-none" tabindex="0">
    {{ __('crud.navigation.skip_to_content') }}
</a>
    <div id="app" class="wrapper min-h-screen relative mt-12 flex flex-col">
        @include('layouts.header', ['toggle' => $showSidebar])
        @includeWhen(isset($campaign) || (isset($sidebar) && $sidebar === 'settings'), 'layouts.sidebars.' . ($sidebar ?? 'app'))
        @includeWhen($showSidebar, 'layouts.sidebars._floating-nav')

        <div class="content-wrapper transition-all duration-150 grow" id="{{ isset($contentId) ? $contentId : "main-content" }}">
            @includeWhen(isset($campaign) && auth()->check() && auth()->user()->can('member', $campaign), 'campaigns.partials.copyright-banner')
            @includeWhen(!isset($skipBanners), 'layouts.banner')

            @if(!view()->hasSection('content-header') && (isset($breadcrumbs) && $breadcrumbs !== false))
                <section class="content-header p-4 pb-0 @if (isset($centered) && $centered) max-w-7xl mx-auto @endif">
                    @includeWhen(!isset($breadcrumbs) || $breadcrumbs !== false, 'layouts._breadcrumbs')
                    @if (!view()->hasSection('entity-header'))
                        @if (isset($mainTitle))
                        @else
                            <h1 class="truncate m-0 text-2xl">
                                {!! $title ?? "Page Title" !!}
                            </h1>
                        @endif
                    @endif
                </section>
            @endif

            @yield('content-header')

            <section class="content p-4 flex flex-col gap-2 lg:flex-gap-5 @if (isset($centered) && $centered) max-w-7xl mx-auto  @endif" role="main">
                @include('partials.success')

                @yield('entity-header')

                @yield('content')
            </section>
            <div class="absolute bottom-0 right-0 p-4 hidden back-to-top">
                <a href="#{{ isset($contentId) ? $contentId : "main-content" }}" class="flex items-center gap-1">
                    <x-icon class="fa-regular fa-arrow-up" />
                    Back to top
                </a>
            </div>

            @include('ads.video')
        </div>

        @include('layouts.footer')
    </div>

    <x-dialog id="primary-dialog" :loading="true" />
    <div id="dialog-backdrop" class="z-1000 fixed top-0 left-0 right-0 bottom-0 h-full w-full backdrop-blur-sm hidden" style="--tw-bg-opacity: 0.2"></div>

    @include('layouts.dialogs.languages')
    @yield('modals')

    <div class="toast-container fixed overflow-y-auto overflow-x-hidden bottom-4 right-4 max-h-full flex flex-col gap-2 z-1001"></div>

    @includeWhen(!config('fontawesome.pro_url') && config('fontawesome.kit'), 'layouts.scripts.fontawesome')
    <script>
        window.kankaDropdownI18n = {{ \Illuminate\Support\Js::from([
            'load_more' => __('search.dropdown.load_more'),
            'loading_more' => __('search.dropdown.loading_more'),
            'refine_hint' => __('search.dropdown.refine_hint'),
            'showing_of' => __('search.dropdown.showing_of'),
        ]) }};
    </script>
    @vite('resources/js/app.js')
    @yield('scripts')

@includeWhen(config('tracking.consent') && !\App\Facades\Domain::isCustom(), 'partials.cookieconsent')
@include('ads.anchor')
@livewireScripts
</body>
</html>

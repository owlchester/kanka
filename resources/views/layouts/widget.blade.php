<?php
/**
 * @var \App\Models\Campaign $campaign
 * @var \App\Models\Entity $entity
 */
$seoTitle = isset($seoTitle) ? $seoTitle : (isset($title) ? $title : null);
$showSidebar = (!empty($sidebar) && $sidebar === 'settings') || !empty($campaign);
$resolvedTheme = \App\Enums\UiTheme::resolve(
    campaign: $campaign ?? null,
    user: auth()->user(),
    override: request()->get('_theme'),
);
$specificTheme = $resolvedTheme->value;
$resolvedFont = \App\Enums\UiFont::resolve(
    campaign: $campaign ?? null,
    override: request()->get('_font'),
);
?><!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="scroll-pt-16 overflow-auto">
<head>
    <meta charset="utf-8">
    <title>{!! $seoTitle !!}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta content='width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no' name='viewport'>
    <meta property="og:title" content="{!! $seoTitle !!} - {{ config('app.name') }}" />
    <meta property="og:site_name" content="{{ config('app.site_name') }}" />
    @vite([
        'resources/css/vendor.css',
        'resources/css/app.css',
    ])
    @includeWhen(config('fontawesome.pro_url') || !config('fontawesome.kit'), 'layouts.styles.fontawesome')
    @yield('styles')
    @include('layouts._theme_css')
    @includeWhen(!empty($campaign), 'layouts._theme')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto&display=swap">
</head>
{{-- Hide the sidebar if the there is no current campaign --}}
<body class="@if(isset($entity)){{ $entity->bodyClasses() }}@endif @if(isset($bodyClass)){{ $bodyClass }}@endif @if (!empty($campaign) && auth()->check() && auth()->user()->can('admin', $campaign)) is-admin @endif @guest is-guest @endif @if(!app()->isProduction()) env-{{ app()->environment() }} @endif " data-theme="{{ $specificTheme }}" data-color-scheme="{{ $resolvedTheme->colorScheme() }}" data-font="{{ $resolvedFont->value }}" @if (!empty($campaign)) data-user-member="{{ auth()->check() && auth()->user()->can('member', $campaign) ? 1 : 0 }}" @endif>

    <div id="app" class="wrapper ">
        <div class="content-wrapper">
            <section class="" role="main">
                @yield('content')
            </section>
        </div>
    </div>

    @yield('modals')

    @includeWhen(!config('fontawesome.pro_url') && config('fontawesome.kit'), 'layouts.scripts.fontawesome')
    @vite('resources/js/app.js')
    @yield('scripts')
</body>
</html>

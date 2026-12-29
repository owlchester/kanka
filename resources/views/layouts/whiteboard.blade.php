<?php /**
 * @var \App\Models\Campaign $campaign
 * @var \App\Models\Whiteboard $whiteboard
 */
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
<html lang="{{ app()->getLocale() }}">
<head>
    @include('layouts.tracking.tracking')
    <meta charset="utf-8">
    <title>{{ $title ?? __('default.page_title') }} - {{ config('app.name') }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta content='width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no' name='viewport'>
    <meta property="og:title" content="{{ $title ?? '' }} - {{ config('app.name') }}" />
    <meta property="og:site_name" content="{{ config('app.site_name') }}" />
    @yield('og')
    @include('layouts.links.icons')

    @vite([
        'resources/css/vendor.css',
        'resources/css/app.css',
    ])
    @includeWhen(config('fontawesome.pro_url') || !config('fontawesome.kit'), 'layouts.styles.fontawesome')
    @include('layouts._theme_css')
    @includeWhen(!empty($campaign), 'layouts._theme')
@yield('styles')
</head>
<body id="app" class="whiteboard-page @if (!empty($campaign) && auth()->check() && auth()->user()->can('admin', $campaign)) is-admin @endif @guest is-guest @endif" data-theme="{{ $specificTheme }}" data-color-scheme="{{ $resolvedTheme->colorScheme() }}" data-font="{{ $resolvedFont->value }}">

    @yield('content')
    <x-dialog id="primary-dialog" :loading="true" />
    <div id="dialog-backdrop" class="z-1000 fixed top-0 left-0 right-0 bottom-0 h-full w-full backdrop-blur-sm hidden" style="--tw-bg-opacity: 0.2"></div>

    @include('layouts._toasts')

@vite(['resources/js/app.js', 'resources/js/whiteboards.js'])
    @includeWhen(!config('fontawesome.pro_url') && config('fontawesome.kit'), 'layouts.scripts.fontawesome')

@yield('scripts')
@yield('modals')
@includeWhen(config('tracking.consent'), 'partials.cookieconsent')
</body>
</html>

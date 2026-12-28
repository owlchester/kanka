@php
    $resolvedFont ??= \App\Enums\UiFont::resolve(
        campaign: $campaign ?? null,
        override: request()->get('_font'),
    );
@endphp
@vite('resources/css/themes/' . $specificTheme . '.css')
@if ($resolvedFont->cssPath())
    @vite($resolvedFont->cssPath())
@endif

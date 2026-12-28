@props(['keys'])
@php
    $mac = \Illuminate\Support\Str::contains(request()->userAgent() ?? '', ['Macintosh', 'Mac OS']);
@endphp
<kbd {{ $attributes->class('shortcut-key') }} aria-hidden="true">{{ $mac ? str_ireplace('Ctrl', '⌘', $keys) : $keys }}</kbd>

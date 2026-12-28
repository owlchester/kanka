<?php /** @var \App\Renderers\Layouts\Header $head */ ?>
<a href="{{ $head->route() }}" data-url="{{ $head->route() }}" class="inline-flex items-center gap-1 hover:text-primary focus-visible:text-primary transition-colors duration-150 @if ($head->icon()) text-primary font-semibold @endif">
    @if ($head->icon())
        <x-icon :class="$head->icon()" />
    @endif
    {!! $head->label() !!}
</a>

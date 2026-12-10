<?php /** @var \App\Renderers\Layouts\Header $head */ ?>
<a href="{{ $head->route() }}" data-url="{{ $head->route() }}" class="text-link">
    <x-icon :class="$head->icon()" />{!! $head->label() !!}
</a>

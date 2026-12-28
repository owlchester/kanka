@php
    $destructive = $icon === 'trash' || \Illuminate\Support\Str::contains($css ?? '', ['hover:bg-error', 'text-error-content']);
@endphp
<a
    href="{{ $link }}"
    role="menuitem"
    @if (isset($target)) target="_blank" @endif
    class="{{ $css }} group px-3 py-2 rounded-lg flex items-center gap-2 transition-colors duration-150 text-sm @if ($active) pointer-events-none @endif @if ($destructive) text-error-content hover:bg-error focus-visible:bg-error @else text-base-content hover:bg-base-200 focus-visible:bg-base-200 @endif"
    @if (isset($dialog)) data-toggle="dialog" data-url="{{ $dialog }}" @endif
    @if (isset($popup)) data-toggle="dialog" data-target="{{ $popup }}" @endif
    @if (isset($dataProperties))
        @foreach ($dataProperties as $key => $prop)
            data-{{ $key }}="{{ $prop }}"
        @endforeach
    @endif
>
    <div class="flex items-center gap-3 justify-between w-full">
        <div class="flex items-center gap-2">
            @if (isset($icon) && !empty($icon))
                <span class="shrink-0 w-5 @unless($destructive) text-neutral-content @endunless text-center">
                    <x-icon :class="$icon" />
                </span>
            @endif
            <span class="@if ($active) text-neutral-content  @endif">
            {!! $slot !!}
            </span>
        </div>
        @if ($active)
            <x-icon class="fa-regular fa-check" />
        @endif
        @if (!empty($shortcut))
            <x-shortcut :keys="$shortcut" />
        @endif
    </div>
</a>

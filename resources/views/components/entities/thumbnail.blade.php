@php
    $thumb = Avatar::for($entity)->size($size)->campaignDefault()->thumbnail();
    $icon = $entity->entityType?->icon() ?: 'fa-regular fa-cube';
@endphp
<a class="entity-image overflow-hidden rounded-full w-10 h-10"
    title="{{ $title }}"
    href="{{ $entity->url() }}">
    @if ($thumb)
        <img alt="{{ $title }}" loading="lazy" src="{{ $thumb }}" />
    @else
        <span class="flex h-full w-full items-center justify-center bg-base-200 text-base-content/50">
            <x-icon class="{{ $icon }} text-base" />
        </span>
    @endif
</a>

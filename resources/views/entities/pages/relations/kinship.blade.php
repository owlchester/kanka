@php
    $parts = [$relation->kinship->defaultLabel(), $relation->kinship_subtype?->label()];
    $badge = implode(' · ', array_unique(array_filter($parts)));
@endphp
@if ($badge !== $relation->relation)
    <span class="ms-1 inline-block rounded-full bg-base-200 px-2 py-0.5 text-xs text-neutral-content">{{ $badge }}</span>
@endif

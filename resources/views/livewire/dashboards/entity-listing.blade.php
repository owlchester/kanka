
<?php /** @var \App\Models\Entity[]|\Illuminate\Pagination\LengthAwarePaginator $entities */?>
<div class="flex flex-col gap-2">
@foreach ($entities as $entity)
    @if ($entity->entityType->isStandard() && empty($entity->entity_id))
        @continue
    @endif
    <div class="flex items-center gap-2 justify-between" wire:key="entity-{{ $entity->id }}" data-entity-type="{{ $entity->entityType->pluralCode() }}">
        <div class="flex items-center gap-2 overflow-hidden">
            @php
                $thumb = Avatar::for($entity)->campaign($campaign)->campaignDefault()->size(80)->thumbnail();
                $icon = $entity->entityType?->icon() ?: 'fa-regular fa-cube';
            @endphp
            @if ($thumb)
                <a class="entity-picture inline-block rounded-full cover-background w-9 h-9 shrink-0" style="background-image: url('{{ $thumb }}');"
                    title="{{ $entity->name }}"
                    href="{{ $entity->url() }}">
                </a>
            @else
                <a class="entity-picture inline-flex items-center justify-center rounded-full bg-base-200 text-base-content/50 w-9 h-9 shrink-0"
                    title="{{ $entity->name }}"
                    href="{{ $entity->url() }}">
                    <x-icon class="{{ $icon }} text-sm" />
                </a>
            @endif

            <div class="break-all truncate">
                <x-entity-link
                    :entity="$entity"
                    :campaign="$campaign" />

                @if ($entity->status)
                    <x-entities.status :status="$entity->status->setRelation('entityType', $entity->entityType)" compact />
                @endif
                @if ($entity->is_private)
                    <x-icon class="lock" tooltip title="{{ __('crud.is_private') }}" />
                @endif
            </div>
        </div>

        <div class="blame flex flex-col gap-0.5 text-xs items-end">
            <span class="author block">
                @if (empty($entity->updated_by) && !empty($entity->created_by))
                    {{ UserCache::name($entity->created_by) }}
                @elseif (!empty($entity->updated_by))
                    {{ UserCache::name($entity->updated_by) }}
                @else
                    {{ __('crud.history.unknown') }}
                @endif
            </span>
@can('history', [$entity, $campaign])
            @if (!empty($entity->updated_at))
            <span class="elapsed text-neutral-content text-xs" title="{{ $entity->updated_at }} UTC">
                {{ $entity->updated_at->diffForHumans() }}
            </span>
            @endif
@endcan
        </div>
    </div>
@endforeach

@if($hasMorePages)
    <div class="text-center">
        <a
            class="cursor-pointer"
            wire:click="loadEntities"
        >
            {{ __('entities/story.actions.load_more') }}
        </a>
    </div>
@endif

</div>

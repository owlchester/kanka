<div class="@container flex flex-col divide-y divide-base-content/10">
    @foreach ($entities as $entity)
        @continue($entity->entityType->isStandard() && empty($entity->entity_id))
        @php
            $thumb = Avatar::for($entity)->campaign($campaign)->campaignDefault()->size(80)->thumbnail();
            $author = $entity->updater ?? $entity->creator;
            $tags = $entity->tags;
        @endphp
        <div wire:key="recent-{{ $widget->id }}-{{ $entity->id }}">
            <a
                href="{{ $entity->url() }}"
                data-recent-entity="{{ $entity->id }}"
                data-entity-type="{{ $entity->entityType->pluralCode() }}"
                class="flex items-center gap-2 rounded-lg px-2 py-2.5 text-base-content transition-colors hover:bg-base-200
                    focus-visible:bg-base-200 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary"
            >
                @if ($thumb)
                    <img class="entity-picture size-9 shrink-0 rounded-full object-cover" src="{{ $thumb }}" alt="" />
                @else
                    <span class="entity-picture flex size-9 shrink-0 items-center justify-center rounded-full bg-base-200 text-neutral-content">
                        <x-icon class="{{ $entity->entityType->icon() ?: 'fa-regular fa-cube' }} text-sm" />
                    </span>
                @endif

                <span class="flex min-w-0 grow flex-col gap-0.5">
                    <span class="flex items-center gap-1 text-sm font-semibold">
                        <span class="name truncate" data-toggle="tooltip-ajax" data-id="{{ $entity->id }}"
                            data-url="{{ route('entities.tooltip', [$campaign, $entity]) }}" data-theme="entity-tooltip">
                            {{ $entity->name }}
                        </span>
                        @if ($entity->status)
                            <x-entities.status :status="$entity->status->setRelation('entityType', $entity->entityType)" compact class="min-w-0 truncate text-xs" />
                        @endif
                        @if ($entity->is_private)
                            <x-icon class="lock" tooltip title="{{ __('crud.is_private') }}" />
                        @endif
                    </span>
                    <span class="blame flex min-w-0 items-center gap-1 text-xs text-neutral-content">
                        <span class="author max-w-1/2 shrink-0 truncate only:max-w-full">{{ $author?->name ?? __('crud.history.unknown') }}</span>
                        @can('history', [$entity, $campaign])
                            @if ($entity->updated_at)
                                <span aria-hidden="true">·</span>
                                <time class="elapsed truncate" datetime="{{ $entity->updated_at->toAtomString() }}" title="{{ $entity->updated_at }} UTC">
                                    <span class="@max-[22rem]:hidden">{{ $entity->updated_at->diffForHumans() }}</span>
                                    <span class="@[22rem]:hidden">{{ $entity->updated_at->diffForHumans(short: true) }}</span>
                                </time>
                            @endif
                        @endcan
                    </span>
                </span>

                @if ($tags->isNotEmpty())
                    <span class="flex max-w-[38%] shrink-0 flex-wrap items-center justify-end gap-1">
                        @foreach ($tags as $tag)
                            <x-tags.bubble :tag="$tag" :campaign="$campaign" :linked="false" />
                        @endforeach
                    </span>
                @elseif ($entity->source === 'onboarding')
                    <span class="max-w-[38%] shrink-0 truncate rounded-md bg-base-200 px-2 py-0.5 text-[0.6875rem] font-medium text-neutral-content">
                        {{ __('dashboards/widgets/recent.example') }}
                    </span>
                @endif
                <i class="fa-solid fa-chevron-right shrink-0 text-xs text-base-content/40" aria-hidden="true"></i>
            </a>
        </div>
    @endforeach

    @if ($hasMorePages)
        <button type="button" class="text-link py-2 text-center" wire:click="loadEntities" wire:loading.attr="disabled">
            {{ __('entities/story.actions.load_more') }}
        </button>
    @endif
</div>

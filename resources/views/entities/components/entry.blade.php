@if ($entity->hasEntry())
    <article class="bg-box rounded-lg box-entity-entry" id="entity-entry-{{ $entity->id }}" data-reader-section="{{ __('crud.tabs.overview') }}">
    <div class="p-4 entity-content overflow-x-auto" data-word-count="{{ $entity->words }}" data-reader-section-body>
        @if (auth()->check())
            @can('update', [$entity])
                <div class="float-right ml-2 mb-2">
                    <a href="{{ route('entities.entry.edit', [$campaign, $entity]) }}" data-title="{{ __('crud.edit') }}" role="button" class="" data-toggle="tooltip">
                        <x-icon class="edit" />
                        <span class="sr-only">{{ __('crud.edit') }}</span>
                    </a>
                </div>
            @endcan
        @endif
        {!! $entity->parsedEntry(renderMapPreview: true) !!}
        <x-word-count :count="$entity->words" />
    </div>
</article>
@endif

@include('ads.inline', ['cta' => true])

@includeWhen($entity->isCharacter() && $entity->child->is_appearance_pinned, 'characters.panels._appearance')
@includeWhen($entity->isCharacter() && $entity->child->is_personality_pinned, 'characters.panels._personality')


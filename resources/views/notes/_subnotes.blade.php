<h3 class="text-xl">
    {!! module('note')->plural() !!}
</h3>
<x-box>
    <div class="grid grid-cols-2 gap-5 md:grid-cols-2 xl:grid-cols-5">
        @foreach ($entity->children->sortBy('name') as $childEntity)
            <span>
                <x-entity-link
                    :entity="$childEntity"
                    :campaign="$campaign" />
                @if($childEntity->is_private) <x-icon class="lock" /> @endif
            </span>
        @endforeach
    </div>
</x-box>

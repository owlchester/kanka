@php
/**
 * @var \App\Models\Campaign $campaign
 * @var \App\Models\Entity $entity
 */
@endphp
<div
    class="box-entity-inventory"
    data-inventory-app
    data-api="{{ route('entities.inventory.api.index', [$campaign, $entity]) }}"
    data-entity-id="{{ $entity->id }}"
    data-embedded="{{ !empty($isPost) ? '1' : '0' }}"
></div>

@once
    @section('scripts')
        @parent
        @vite('resources/js/inventory/inventory.js')
    @endsection
@endonce

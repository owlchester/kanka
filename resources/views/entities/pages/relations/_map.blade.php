<?php /** @var \App\Models\Entity $entity
 * @var \App\Models\Relation $relation
 */

$options = [
    '' => __('entities/relations.options.relations'),
    'only_relations' => __('entities/relations.options.only_relations'),
    'related' => __('entities/relations.options.related'),
    'mentions' => __('entities/relations.options.mentions'),
];

$isEmbedded = $isPost ?? false;
$initialMode = ($mode ?? 'map') === 'kinship' ? 'kinship' : 'map';
$initialActive = $isEmbedded || ($mode ?? 'map') !== 'table';
$pageUrl = $isEmbedded ? '' : route('entities.relations.index', [$campaign, $entity, 'mode' => $initialMode, 'option' => $option]);

?>
@if(!$campaign->boosted())
    <x-premium-cta :campaign="$campaign">
        <p data-upsell-copy="map" @if ($initialMode === 'kinship') hidden @endif>{{ __('entities/relations.call-to-action') }}</p>
        <p data-upsell-copy="kinship" @if ($initialMode !== 'kinship') hidden @endif>{{ __('entities/relations.call-to-action-kinship') }}</p>
    </x-premium-cta>
    @if (!$isEmbedded)
        @section('scripts')
            @parent
            @vite('resources/js/relations.js')
        @endsection
    @endif
    <?php return ?>
@endif

<div id="relations-map">
    <relations-map
        url="{{ route('entities.relations_map', [$campaign, $entity, 'option' => $option]) }}"
        page-url="{{ $pageUrl }}"
        empty-label="{{ __('entities/relations.empty') }}"
        mode="{{ $initialMode }}"
        :active="@js($initialActive)"
        :option="@js($option ?? '')"
        :labels="@js($options)"
        :embedded="@js($isEmbedded)"
    ></relations-map>
</div>

@section('scripts')
    @parent
    @vite('resources/js/relations.js')
@endsection

@section('styles')
    @parent
    @vite('resources/css/relations.css')
@endsection

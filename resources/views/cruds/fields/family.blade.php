@if (!$campaign->enabled('families'))
    <?php return ?>
@endif

@php
    $preset = null;
    if (isset($model) && $model->parent) {
        $preset = $model->parent;
    } elseif (!isset($bulk)) {
        $preset = FormCopy::field('parent')->child()->select($isParent ?? false, \App\Models\Family::class);
    }
@endphp
<x-forms.foreign
    :campaign="$campaign"
    name="family_id"
    key="family"
    :allowNew="$allowNew ?? true"
    :allowClear="$allowClear ?? true"
    :dynamicNew="$dynamicNew ?? false"
    :parent="$isParent ?? false"
    :route="route('search-list', [$campaign, module('family')->id()] + (isset($entity) ? ['exclude' => $entity->id] : []))"
    :selected="$preset"
    :dropdownParent="$dropdownParent ?? null"
    :entityTypeID="module('family')->id()">
</x-forms.foreign>

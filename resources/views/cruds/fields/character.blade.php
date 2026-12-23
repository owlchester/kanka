@if (isset($campaign) && !$campaign->enabled('characters'))
    @php return @endphp
@endif

@if (!isset($preset))
    @php
    $preset = null;
    if (isset($model) && $model->character) {
        $preset = $model->character;
    } else {
        $preset = FormCopy::field('character')->child()->select();
    }
    @endphp
@endif

<x-forms.foreign
    :campaign="$campaign"
    :name="$name ?? 'character_id'"
    key="character"
    :label="$label ?? null"
    :placeholder="$placeholder ?? null"
    :allowNew="$allowNew ?? true"
    :dynamicNew="$dynamicNew ?? false"
    :allowClear="$allowClear ?? true"
    :parent="$isParent ?? false"
    :route="route($route ?? 'search-list', [$campaign, module('character')->id()] + (isset($model) ? ['exclude' => $model->id] : []))"
    :selected="$preset"
    :helper="$helper ?? null"
    :dropdownParent="$dropdownParent ?? null"
    :entityTypeID="module('character')->id()">
</x-forms.foreign>

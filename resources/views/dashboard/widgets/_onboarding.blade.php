@php
    $i18n = __('dashboards/widgets/onboarding_widget.write') + [
        'title' => __('dashboards/widgets/onboarding_widget.title'),
        'heading' => __('dashboards/widgets/onboarding_widget.step1.heading'),
        'dismiss' => __('dashboards/widgets/onboarding_widget.dismiss'),
        'name' => __('crud.fields.name'),
        'addImage' => __('whiteboards/draw.actions.add-image'),
        'remove' => __('crud.remove'),
        'close' => __('crud.actions.close'),
        'back' => __('crud.actions.back'),
        'retry' => __('filters.retry'),
        'save' => __('crud.save'),
        'post' => __('crud.actions.new_post'),
        'relation' => __('entities/relations.create.new_title'),
    ];
    foreach ($i18n['paths'] as $intent => $path) {
        $i18n['paths'][$intent]['art'] = asset('images/onboarding/' . $intent . '.svg');
    }
@endphp
<x-box class="widget-welcome" id="dashboard-widget-{{ $widget->id }}">
    <div id="onboarding-widget">
        <onboarding-widget
            widget-id="{{ $widget->id }}"
            state-api="{{ route('campaign.onboarding.widget.state', $campaign) }}"
            quick-create-api="{{ route('campaign.onboarding.quick-create', $campaign) }}"
            dismiss-api="{{ route('campaign.onboarding.widget.dismiss', $campaign) }}"
            @can('setting', $campaign)
                import-url="{{ route('campaign.import', $campaign) }}"
            @endcan
            @can('galleryUpload', $campaign)
                can-upload
            @endcan
            i18n-json="{{ json_encode($i18n) }}"
        ></onboarding-widget>
    </div>
</x-box>

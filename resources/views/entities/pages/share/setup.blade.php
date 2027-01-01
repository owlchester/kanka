@php
    $shareTranslations = [
        'status_hidden'          => __('entities/share.status.hidden'),
        'helper_hidden'          => __('entities/share.helpers.hidden_explanation', ['campaign' => $campaign->name]),
        'helper_hidden_unlisted' => __('entities/share.helpers.hidden_unlisted_explanation', ['campaign' => $campaign->name]),
        'status_public'          => __('entities/share.status.public'),
        'helper_public'          => __('entities/share.helpers.public_explanation', ['campaign' => $campaign->name]),
        'status_unlisted'        => __('entities/share.status.unlisted'),
        'helper_unlisted'        => __('entities/share.helpers.unlisted_explanation', ['campaign' => $campaign->name]),
        'status_private'         => __('entities/share.status.private'),
        'helper_private'         => __('entities/share.helpers.private_explanation'),
        'warning_entity_permissions' => __('entities/share.helpers.entity_permissions_warning', ['campaign' => $campaign->name]),

        'field_visibility_mode'  => __('entities/share.fields.visibility_mode'),
        'option_entity_public'   => __('entities/share.options.make_entity_public', ['name' => $entity->name]),
        'option_global_public'   => __('entities/share.options.make_all_public', ['module' => $entity->entityType->plural()]),

        'field_campaign_access'  => __('entities/share.fields.campaign_access'),
        'helper_campaign_access' => __('entities/share.helpers.campaign_access', ['campaign' => $campaign->name]),
        'helper_member_link' => __('entities/share.helpers.member-link'),

        'label_member_link'      => __('entities/share.labels.member_link'),
        'label_public_link'      => __('entities/share.labels.public_link'),
        'btn_save'               => __('crud.actions.save-changes'),
        'btn_make_public'        => __('entities/share.buttons.make_public'),
        'btn_copy'               => __('entities/share.buttons.copy'),
        'btn_close'              => __('crud.actions.close'),
        'success_copied_public'  => __('entities/share.success.copied_public'),
        'success_copied_members' => __('entities/share.success.copied_members'),
        'success_updated'        => __('entities/share.success.updated'),
        'error_generic'          => __('errors.500.body.1'),
        'visibility_locked'      => __('campaigns/share.copyright_visibility_locked'),
        'title'                  => __('entities/share.title'),
    ];
@endphp

@extends('layouts.' . (request()->ajax() ? 'ajax' : 'app'), [
    'title' => __('entities/share.title', ['name' => $campaign->name]),
    'breadcrumbs' => [
        __('entities/share.title')
    ]
])

@section('content')

<div
    id="entity-share-container"
    data-initial-campaign-visibility="{{ $campaign->visibility_id->name }}"
    data-initial-entity-private="{{ $entity->is_private ? '1' : '0' }}"
    data-url="{{ $entity->url() }}"
    data-save-endpoint="{{ route('entities.share.save', [$campaign, $entity]) }}"
    data-can-change-visibility="{{ $canChangeVisibility ? '1' : '0' }}"
    data-trans="{{ json_encode($shareTranslations) }}"
></div>

@endsection

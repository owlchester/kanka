<?php
/**
 * @var \App\Models\CampaignRole $model
 * @var \App\Models\Campaign $campaign
 */
?>
<div class="flex gap-2 items-center">

@if (!$model->isAdmin())
    <a
        href="{{ route('campaign_roles.show', [$campaign, 'campaign_role' => $model]) }}"
        title="{{ __('campaigns.roles.actions.permissions') }}">
        {{ \Illuminate\Support\Number::format($model->role_permissions_count) }}
    </a>
@endif

@if ($model->isPublic() && $campaign->isPrivate() && $model->role_permissions_count > 0)
    <div class="hidden sm:block">
        <x-icon class="fa-regular fa-exclamation-triangle" tooltip title="{{ __('campaigns.roles.hints.campaign_not_public', ['campaign' => $campaign->name]) }}" />
    </div>
    <div class="sm:hidden cursor-pointer" x-data="{open: false}" @click="open = !open">
        <span role="button" class="btn2 btn-xs" >
            <x-icon class="fa-regular fa-exclamation-triangle" />
        </span>
        <span x-show="open" class="help-block text-xs">
            {{ __('campaigns.roles.hints.campaign_not_public', ['campaign' => $campaign->name]) }}
        </span>
    </div>
@endif
</div>

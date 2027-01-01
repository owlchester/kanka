<?php

namespace App\Services\Campaign;

use App\Events\Campaigns\Members\UserLeft;
use App\Models\CampaignRoleUser;
use App\Models\CampaignUser;
use App\Notifications\Header;
use App\Traits\CampaignAware;
use App\Traits\UserAware;
use Exception;

class LeaveService
{
    use CampaignAware;
    use UserAware;

    public function leave(): void
    {
        /** @var ?CampaignUser $member */
        $member = CampaignUser::where('campaign_id', $this->campaign->id)
            ->where('user_id', $this->user->id)
            ->first();
        if (empty($member)) {
            throw new Exception(__('campaigns.leave.error', ['campaign' => $this->campaign->name]));
        }

        // Delete the member
        $member->delete();

        // Delete the member from all the roles in the campaign
        $roles = CampaignRoleUser::select('campaign_role_users.*')
            ->where('user_id', $this->user->id)
            ->leftJoin('campaign_roles as cr', 'cr.id', '=', 'campaign_role_users.campaign_role_id')
            ->where('cr.campaign_id', $this->campaign->id)
            ->get();
        foreach ($roles as $role) {
            $role->deleteQuietly();
        }

        app(CustomDomainService::class)
            ->campaign($this->campaign)
            ->user($this->user)
            ->handleUserLeftCampaign();

        UserLeft::dispatch($this->campaign, $this->user);

        $this->user->notify(new Header(
            'campaign.left',
            'user',
            'info',
            [
                'campaign' => $this->campaign->name,
            ]
        ));
    }
}

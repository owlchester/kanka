<?php

namespace App\Policies;

use App\Enums\CampaignExportStatus;
use App\Enums\CampaignFilterType;
use App\Enums\CampaignFlags;
use App\Facades\CampaignCache;
use App\Facades\Identity;
use App\Models\Campaign;
use App\Models\CampaignPermission;
use App\Models\User;
use App\Services\Permissions\EntityPermission;
use Illuminate\Auth\Access\HandlesAuthorization;

class CampaignPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the campaign.
     */
    public function view(User $user, Campaign $campaign): bool
    {
        return $this->access($user, $campaign);
    }

    public function member(User $user, Campaign $campaign): bool
    {
        return CampaignCache::campaign($campaign)
            ->members()
            ->where('id', $user->id)->count() == 1;
    }

    /**
     * Determine whether the user can access the campaign
     */
    public function access(User $user, Campaign $campaign): bool
    {
        return true;
    }

    public function admin(User $user, Campaign $campaign): bool
    {
        static $cache = [];
        $key = $user->id . '-' . $campaign->id;

        return $cache[$key] ??= $user->campaignRoles
            ->where('campaign_id', $campaign->id)
            ->where('is_admin', 1)
            ->isNotEmpty();
    }

    /**
     * Can't create a campaign while impersonating another user. Should be handled in the controller?
     */
    public function create(User $user): bool
    {
        return ! Identity::isImpersonating();
    }

    /**
     * Determine whether the user can update the campaign.
     */
    public function update(User $user, Campaign $campaign): bool
    {
        return
            $this->member($user, $campaign) && (
                $user->can('admin', $campaign) || $this->checkPermission(CampaignPermission::ACTION_MANAGE, $user, $campaign)
            );
    }

    public function visibility(User $user, Campaign $campaign): bool
    {
        return $this->update($user, $campaign) && ! $campaign->flags()
            ->where('flag', CampaignFlags::Copyright->value)
            ->exists();
    }

    public function customDomain(User $user, Campaign $campaign): bool
    {
        return (bool) config('domains.custom.enabled', true)
            && $this->member($user, $campaign)
            && $user->can('admin', $campaign);
    }

    /**
     * Determine whether the user can manage the roles of the campaign.
     */
    public function roles(User $user, Campaign $campaign): bool
    {
        return
            $this->member($user, $campaign) && (
                $user->can('admin', $campaign)
            );
    }

    /**
     * Determine whether the user can manage the webhooks of the campaign.
     */
    public function webhooks(User $user, Campaign $campaign): bool
    {
        return $this->recover($user, $campaign);
    }

    /**
     * Determine whether the user can manage the webhooks of the campaign.
     */
    public function logs(User $user, Campaign $campaign): bool
    {
        return $this->recover($user, $campaign);
    }

    /**
     * Determine whether the user can delete the campaign.
     */
    public function delete(User $user, Campaign $campaign): bool
    {
        return
            $this->member($user, $campaign) &&
            $user->can('admin', $campaign) &&
            CampaignCache::campaign($campaign)->members()->count() == 1;
    }

    public function invite(User $user, Campaign $campaign): bool
    {
        return $this->member($user, $campaign) && (
            $user->can('admin', $campaign) || $this->checkPermission(CampaignPermission::ACTION_MEMBERS, $user, $campaign)
        );
    }

    public function setting(User $user, Campaign $campaign): bool
    {
        return $user->can('admin', $campaign);
    }

    public function recover(User $user, Campaign $campaign): bool
    {
        return $user->can('admin', $campaign);
    }

    public function history(User $user, Campaign $campaign): bool
    {
        return $this->recover($user, $campaign);
    }

    public function dashboard(User $user, Campaign $campaign): bool
    {
        return $user->can('admin', $campaign) || $this->checkPermission(CampaignPermission::ACTION_DASHBOARD, $user, $campaign);
    }

    public function stats(User $user, Campaign $campaign): bool
    {
        return $this->member($user, $campaign);
    }

    public function search(User $user, Campaign $campaign): bool
    {
        return $user->can('admin', $campaign);
    }

    public function import(User $user, Campaign $campaign): bool
    {
        return $user->isWyvern() || $user->isElemental() || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can leave the campaign
     */
    public function leave(User $user, Campaign $campaign): bool
    {
        if (Identity::isImpersonating()) {
            return false;
        }
        if (! $this->member($user, $campaign)) {
            return false;
        }

        // If we are not the owner
        if (! $user->can('admin', $campaign)) {
            return true;
        }

        // If there are other admins
        return $campaign->roles()
            ->admin()
            ->first()
            ->users
            ->count() > 1;
    }

    /**
     * Determine if a user can follow a campaign
     */
    public function follow(User $user, Campaign $campaign): bool
    {
        if (! $campaign->isPublic()) {
            return false;
        }

        return ! $this->member($user, $campaign);
    }

    /**
     * Determine if the campaign setup is complete enough to be opened for applications
     */
    public function canOpen(User $user, Campaign $campaign): bool
    {
        return $campaign->filters->count() === count(CampaignFilterType::cases())
            && $campaign->systems->isNotEmpty()
            && $campaign->genres->isNotEmpty()
            && $campaign->playstyles->isNotEmpty()
            && ! empty($campaign->locale);
    }

    /**
     * Determine if a user can apply to a campaign
     */
    public function apply(User $user, Campaign $campaign): bool
    {
        if ($campaign->isPrivate() || ! $campaign->is_open) {
            return false;
        }

        return ! $this->member($user, $campaign);
    }

    /**
     * Permission to view the members of a campaign
     */
    public function members(User $user, Campaign $campaign): bool
    {
        return ($user->can('admin', $campaign) || $this->checkPermission(CampaignPermission::ACTION_MEMBERS, $user, $campaign)) ||
            ! ($campaign->boosted() && $campaign->hide_members);
    }

    /**
     * Permission to view the campaign applications
     */
    public function applications(?User $user, Campaign $campaign): bool
    {
        return $user && $user->can('admin', $campaign);
    }

    public function gallery(?User $user, Campaign $campaign): bool
    {
        return $user && (
            $user->can('admin', $campaign) ||
            $this->checkPermission(CampaignPermission::ACTION_GALLERY, $user, $campaign) ||
            $this->checkPermission(CampaignPermission::ACTION_GALLERY_BROWSE, $user, $campaign)
        );
    }

    public function relations(?User $user, Campaign $campaign): bool
    {
        return $user && $user->can('admin', $campaign);
    }

    public function mapPresets(?User $user, Campaign $campaign): bool
    {
        return $user && $user->can('admin', $campaign);
    }

    public function relationPresets(?User $user, Campaign $campaign): bool
    {
        return $user && $user->can('admin', $campaign);
    }

    /**
     * Check if a user can unboost a campaign
     */
    public function unboost(?User $user, Campaign $campaign): bool
    {
        $boost = $campaign->boosts->first();

        return $user && $boost && $boost->user_id === $user->id;
    }

    public function galleryManage(?User $user, Campaign $campaign): bool
    {
        return $user && (
            $user->can('admin', $campaign) ||
                $this->checkPermission(CampaignPermission::ACTION_GALLERY, $user, $campaign)
        );
    }

    public function galleryBrowse(?User $user, Campaign $campaign): bool
    {
        return $user && (
            $user->can('admin', $campaign) ||
                $this->checkPermission(CampaignPermission::ACTION_GALLERY, $user, $campaign) ||
                $this->checkPermission(CampaignPermission::ACTION_GALLERY_BROWSE, $user, $campaign)
        );
    }

    public function galleryUpload(?User $user, Campaign $campaign): bool
    {
        return $user && (
            $user->can('admin', $campaign) ||
                $this->checkPermission(CampaignPermission::ACTION_GALLERY, $user, $campaign) ||
                $this->checkPermission(CampaignPermission::ACTION_GALLERY_UPLOAD, $user, $campaign)
        );
    }

    protected function checkPermission(int $action, User $user, ?Campaign $campaign = null): bool
    {
        return app(EntityPermission::class)->hasPermission(0, $action, null, $user, $campaign);
    }

    /**
     * Determine if the user can use templates on the campaign
     */
    public function useTemplates(?User $user, Campaign $campaign): bool
    {
        return true;
    }

    /**
     * Determine if the user can set templates on the campaign
     */
    public function setTemplates(?User $user, Campaign $campaign): bool
    {
        return ($user && $user->can('admin', $campaign)) || $this->checkPermission(CampaignPermission::ACTION_TEMPLATES, $user, $campaign);
    }

    /**
     * Determine if the user can set post templates on the campaign
     */
    public function setPostTemplates(?User $user, Campaign $campaign): bool
    {
        return ($user && $user->can('admin', $campaign)) || $this->checkPermission(CampaignPermission::ACTION_POST_TEMPLATES, $user, $campaign);
    }

    public function export(User $user, Campaign $campaign): bool
    {
        if (! app()->isProduction()) {
            return true;
        }
        if ($user->hasRole('admin')) {
            return true;
        }

        return $campaign->campaignExports()
            ->whereDate('created_at', today())
            ->where('status', '!=', CampaignExportStatus::failed)
            ->doesntExist();
    }

    public function galleryWidget(?User $user, Campaign $campaign): bool
    {
        return $campaign->premium();
    }

    public function whiteboards(User $user, Campaign $campaign): bool
    {
        if (app()->hasDebugModeEnabled() || app()->environment('qa')) {
            return true;
        }

        return $campaign->premium() && ($campaign->isWyvern() || $campaign->isElemental());
    }
}

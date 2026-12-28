<?php

namespace App\Models\Relations;

use App\Enums\FeatureStatus;
use App\Models\Application;
use App\Models\Campaign;
use App\Models\CampaignBoost;
use App\Models\CampaignDomain;
use App\Models\CampaignFollower;
use App\Models\CampaignPermission;
use App\Models\CampaignRole;
use App\Models\CampaignRoleUser;
use App\Models\CampaignUser;
use App\Models\ConversationMessage;
use App\Models\ConversationParticipant;
use App\Models\Entity;
use App\Models\EntityClaim;
use App\Models\EntityUser;
use App\Models\FeatureChampion;
use App\Models\FeatureVote;
use App\Models\PasswordSecurity;
use App\Models\Plugin;
use App\Models\Role;
use App\Models\SubscriptionCancellation;
use App\Models\User;
use App\Models\UserApp;
use App\Models\UserAttribution;
use App\Models\UserBillingInfo;
use App\Models\UserDevice;
use App\Models\UserFlag;
use App\Models\UserLog;
use App\Models\Users\Tutorial;
use App\Models\UserValidation;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Trait UserRelations
 *
 * @property Collection|CampaignBoost[] $boosts
 * @property Collection|CampaignRole[] $campaignRoles
 * @property Collection|Campaign[] $campaigns
 * @property Collection|Campaign[] $following
 * @property Campaign|null $lastCampaign
 * @property ?User $referrer
 * @property Collection|Application[] $applications
 * @property Collection|Entity[] $entities
 * @property Collection|Plugin[] $plugins
 * @property Collection|UserApp[] $apps
 * @property Collection|Role[] $roles
 * @property Collection|CampaignPermission[] $permissions
 * @property PasswordSecurity|null $passwordSecurity
 * @property Collection|UserFlag[] $flags
 * @property Collection|Tutorial[] $tutorials
 * @property Collection|UserDevice[] $devices
 * @property ?UserAttribution $attribution
 * @property ?UserBillingInfo $billingInfo
 * @property Collection|EntityClaim[] $entityClaims
 * @property ?CampaignDomain $customDomain
 */
trait UserRelations
{
    /** @return MorphMany<ConversationParticipant, $this> */
    public function conversationParticipants(): MorphMany
    {
        return $this->morphMany(ConversationParticipant::class, 'participant');
    }

    /** @return MorphMany<ConversationMessage, $this> */
    public function conversationMessages(): MorphMany
    {
        return $this->morphMany(ConversationMessage::class, 'participant');
    }

    /**
     * Last campaign the user switched to.
     *
     * @return BelongsTo<Campaign, $this>
     */
    public function lastCampaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class, 'last_campaign_id', 'id');
    }

    /**
     * List of campaigns the user is a member of
     *
     * @return BelongsToMany<
     *     Campaign,
     *     $this,
     *     CampaignUser
     * >
     */
    public function campaigns(): BelongsToMany
    {
        return $this->belongsToMany(Campaign::class, 'campaign_user')
            ->withPivot('created_at')
            ->using('App\Models\CampaignUser');
    }

    /**
     * List of campaigns the user is following
     *
     * @return BelongsToMany<
     *     Campaign,
     *     $this,
     *     CampaignFollower
     * >
     */
    public function following(): BelongsToMany
    {
        return $this->belongsToMany(Campaign::class, 'campaign_followers')
            ->withPivot('created_at')
            ->using('App\Models\CampaignFollower');
    }

    /**
     * @return HasManyThrough<CampaignRole, CampaignRoleUser, $this>
     */
    public function campaignRoles(): HasManyThrough
    {
        return $this->hasManyThrough(
            CampaignRole::class,
            'App\Models\CampaignRoleUser',
            'user_id',
            'id',
            'id',
            'campaign_role_id'
        );
    }

    /**
     * @return HasMany<EntityClaim, $this>
     */
    public function entityClaims(): HasMany
    {
        return $this->hasMany(EntityClaim::class);
    }

    /**
     * List of campaign roles the user is part of
     *
     * @return HasMany<CampaignRoleUser, $this>
     */
    public function campaignRoleUser(): HasMany
    {
        return $this->hasMany(CampaignRoleUser::class);
    }

    /**
     * List of boosts the user is giving
     *
     * @return HasMany<CampaignBoost, $this>
     */
    public function boosts(): HasMany
    {
        return $this->hasMany(CampaignBoost::class, 'user_id', 'id');
    }

    /**
     * List of logs the user has recently done
     *
     * @return HasMany<UserLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(UserLog::class, 'user_id', 'id');
    }

    /**
     * List of connected apps (Discord) the user has set up
     *
     * @return HasMany<UserApp, $this>
     */
    public function apps(): HasMany
    {
        return $this->hasMany(UserApp::class, 'user_id', 'id');
    }

    /**
     * List of campaign permissions the user has
     *
     * @return HasMany<CampaignPermission, $this>
     */
    public function permissions(): HasMany
    {
        return $this->hasMany(CampaignPermission::class, 'user_id');
    }

    /**
     * The referral code a user used
     *
     * @return BelongsTo<User, $this>
     */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by', 'id');
    }

    /**
     * List of campaign applications the user is trying to join
     *
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * List of entities the user is currently editing
     *
     * @return BelongsToMany<
     *     Entity,
     *     $this,
     *     EntityUser
     * >
     */
    public function entities(): BelongsToMany
    {
        return $this->belongsToMany(Entity::class)
            ->using(EntityUser::class);
    }

    /**
     * @return HasMany<Plugin, $this>
     */
    public function plugins(): HasMany
    {
        return $this->hasMany(Plugin::class, 'created_by');
    }

    /**
     * Return alternative User Roles.
     *
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles');
    }

    /**
     * List of subscription cancellations for the user
     *
     * @return HasMany<SubscriptionCancellation, $this>
     */
    public function cancellations(): HasMany
    {
        return $this->hasMany(SubscriptionCancellation::class, 'user_id', 'id');
    }

    /**
     * List of the user's flags, used to know when a user can be deleted
     *
     * @return HasMany<UserFlag, $this>
     */
    public function flags(): HasMany
    {
        return $this->hasMany(UserFlag::class, 'user_id', 'id');
    }

    /**
     * List of tutorials the user has completed
     *
     * @return HasMany<Tutorial, $this>
     */
    public function tutorials(): HasMany
    {
        return $this->hasMany(Tutorial::class);
    }

    /**
     * List of ideas the user has upvoted in the roadmap
     *
     * @return HasMany<FeatureVote, $this>
     */
    public function upvotes(): HasMany
    {
        return $this->hasMany(FeatureVote::class);
    }

    /**
     * List of ideas the user has championed in the roadmap
     *
     * @return HasMany<FeatureChampion, $this>
     */
    public function featureChampions(): HasMany
    {
        return $this->hasMany(FeatureChampion::class);
    }

    /**
     * The user's currently active championed roadmap idea
     *
     * @return HasOne<FeatureChampion, $this>
     */
    public function activeFeatureChampion(): HasOne
    {
        return $this->hasOne(FeatureChampion::class)
            ->whereHas('feature', fn ($q) => $q->whereNotIn('status_id', [FeatureStatus::Done, FeatureStatus::Rejected]));
    }

    /**
     * User email validation done
     */
    public function userValidation(): HasOne|UserValidation
    {
        return $this->hasOne(UserValidation::class, 'user_id', 'id');
    }

    /**
     * @return HasMany<UserDevice, $this>
     */
    public function devices(): HasMany
    {
        return $this->hasMany(UserDevice::class);
    }

    /**
     * @return HasOne<UserAttribution, $this>
     */
    public function attribution(): HasOne
    {
        return $this->hasOne(UserAttribution::class);
    }

    /**
     * @return HasOne<UserBillingInfo, $this>
     */
    public function billingInfo(): HasOne
    {
        return $this->hasOne(UserBillingInfo::class);
    }

    /**
     * @return HasOne<CampaignDomain, $this>
     */
    public function customDomain(): HasOne
    {
        return $this->hasOne(CampaignDomain::class);
    }
}

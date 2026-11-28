<?php

namespace App\Models;

use App\Enums\CampaignDomainStatus;
use App\Observers\CampaignDomainObserver;
use Carbon\Carbon;
use Database\Factories\CampaignDomainFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class CampaignDomain
 *
 * @property int $id
 * @property int $campaign_id
 * @property int $user_id
 * @property string $domain
 * @property CampaignDomainStatus $status
 * @property string|null $external_hostname_id
 * @property Carbon|null $verified_at
 * @property Carbon|null $grace_ends_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Campaign|null $campaign
 * @property-read User|null $user
 */
#[ObservedBy(CampaignDomainObserver::class)]
class CampaignDomain extends Model
{
    /** @use HasFactory<CampaignDomainFactory> */
    use HasFactory;

    protected $fillable = [
        'campaign_id',
        'user_id',
        'domain',
        'status',
        'external_hostname_id',
        'verified_at',
        'grace_ends_at',
    ];

    protected $casts = [
        'status' => CampaignDomainStatus::class,
        'verified_at' => 'datetime',
        'grace_ends_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => CampaignDomainStatus::Pending->value,
    ];

    /**
     * @return BelongsTo<Campaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<CampaignDomain>  $query
     * @return Builder<CampaignDomain>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', CampaignDomainStatus::Active);
    }

    /**
     * @param  Builder<CampaignDomain>  $query
     * @return Builder<CampaignDomain>
     */
    public function scopeForDomain(Builder $query, string $domain): Builder
    {
        return $query->where('domain', self::normalize($domain));
    }

    public static function normalize(string $domain): string
    {
        return strtolower(trim(rtrim($domain, '.')));
    }

    public static function cacheKey(string $domain): string
    {
        return 'custom_domain:' . self::normalize($domain);
    }

    public static function campaignCacheKey(int $campaignId): string
    {
        return 'campaign_custom_domain:' . $campaignId;
    }

    public function inGracePeriod(): bool
    {
        return $this->status === CampaignDomainStatus::Active
            && $this->grace_ends_at !== null
            && $this->grace_ends_at->isFuture();
    }

    public function isServable(): bool
    {
        return $this->status === CampaignDomainStatus::Active
            && $this->campaign !== null
            && ($this->campaign->premium() || $this->inGracePeriod())
            && ($this->campaign->isPublic() || $this->campaign->isUnlisted());
    }
}

<?php

namespace App\Policies;

use App\Models\Campaign;
use App\Models\Map;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class MapPolicy
{
    use HandlesAuthorization;

    public function addGroup(User $user, Map $map, Campaign $campaign): bool
    {
        $max = config('limits.campaigns.maps.groups.standard');
        if ($campaign->boosted()) {
            $max = config('limits.campaigns.maps.groups.premium');
        }

        return $map->groups()->count() < $max;
    }

    public function addLayer(User $user, Map $map, Campaign $campaign): bool
    {
        $max = config('limits.campaigns.maps.layers.standard');
        if ($campaign->boosted()) {
            $max = config('limits.campaigns.maps.layers.premium');
        }

        return $map->layers()->count() < $max;
    }
}

<?php

namespace App\Services;

use App\Models\Pledge;
use App\Models\Role;
use App\Traits\UserAware;

/**
 * Class PatreonService
 */
class PatreonService
{
    use UserAware;

    protected function getRole()
    {
        return Role::where('name', '=', Pledge::ROLE)->first();
    }

    /**
     * Remove a user's legacy link to the patreon service
     */
    public function unlink(): bool
    {
        if (! $this->user->isLegacyPatron()) {
            return false;
        }

        if ($this->user->hasRole(Pledge::ROLE)) {
            $this->user->roles()->detach($this->getRole()->id);
        }

        $this->user->pledge = null;
        $this->user->settings->clearPatreon();
        $this->user->save();

        return true;
    }
}

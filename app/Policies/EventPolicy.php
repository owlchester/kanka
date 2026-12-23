<?php

namespace App\Policies;

use App\Enums\EntityTypeCode;
use App\Models\CampaignPermission;
use App\Models\User;

class EventPolicy extends MiscPolicy
{
    public function entityTypeID(): int
    {
        return EntityTypeCode::Event->id();
    }

    public function calendar(User $user)
    {
        return $this->checkPermission(CampaignPermission::ACTION_ADD, $user);
    }
}

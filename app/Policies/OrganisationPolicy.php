<?php

namespace App\Policies;

use App\Enums\EntityTypeCode;
use App\Models\Organisation;
use App\Models\User;

class OrganisationPolicy extends MiscPolicy
{
    public function entityTypeID(): int
    {
        return EntityTypeCode::Organisation->id();
    }

    public function member(User $user, Organisation $organisation)
    {
        return $user->can('update', $organisation->entity);
    }
}

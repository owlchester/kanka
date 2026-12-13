<?php

namespace App\Policies;

use App\Models\Organisation;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class OrganisationPolicy
{
    use HandlesAuthorization;

    public function member(User $user, Organisation $organisation)
    {
        return $user->can('update', $organisation->entity);
    }
}

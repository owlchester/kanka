<?php

namespace App\Policies;

use App\Models\Character;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class CharacterPolicy
{
    use HandlesAuthorization;

    public function personality(User $user, Character $character): bool
    {
        return $character->is_personality_visible || $user->can('admin', $character->campaign);
    }
}

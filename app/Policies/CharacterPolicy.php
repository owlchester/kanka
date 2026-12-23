<?php

namespace App\Policies;

use App\Enums\EntityTypeCode;
use App\Models\Character;
use App\Models\User;

class CharacterPolicy extends MiscPolicy
{
    public function entityTypeID(): int
    {
        return EntityTypeCode::Character->id();
    }

    public function personality(User $user, Character $character): bool
    {
        return $character->is_personality_visible || $user->can('admin', $character->campaign);
    }
}

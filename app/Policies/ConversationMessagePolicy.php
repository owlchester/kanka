<?php

namespace App\Policies;

use App\Enums\ConversationMessageKind;
use App\Models\ConversationMessage;
use App\Models\User;

class ConversationMessagePolicy
{
    public function delete(?User $user, ConversationMessage $message): bool
    {
        if (! $user || ! $message->isVisibleTo($user)) {
            return false;
        }

        if ($message->created_by === $user->id) {
            return true;
        }

        $campaign = $message->conversation?->campaign;

        return $campaign !== null && $user->can('admin', $campaign);
    }

    public function edit(?User $user, ConversationMessage $message): bool
    {
        if (! $user || ! $message->isVisibleTo($user)) {
            return false;
        }

        if ($message->kind === ConversationMessageKind::Roll) {
            return false;
        }

        return $message->created_by === $user->id;
    }
}

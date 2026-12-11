<?php

use App\Models\Conversation;
use App\Models\Map;
use App\Models\User;
use App\Models\Whiteboard;
use Illuminate\Support\Facades\Broadcast;

// Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
//    return (int) $user->id === (int) $id;
// });

Broadcast::channel('whiteboard.{id}', function (User $user, $id) {
    $whiteboard = Whiteboard::withInvisible()->findOrFail($id);
    $entity = $whiteboard->entity()->withInvisible()->firstOrFail();

    if ($user->can('member', $entity->campaign) && $user->can('view', $entity)) {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'image' => $user->hasAvatar() ? $user->getAvatarUrl() : null,
            'url' => route('users.profile', [$user]),
            'role' => $user->can('update', $entity) ? 'edit' : 'view',
        ];
    }

    return false;
});

Broadcast::channel('conversation.{id}.user.{userId}', function (User $user, $id, $userId) {
    if ((int) $user->id !== (int) $userId) {
        return false;
    }

    $conversation = Conversation::withInvisible()->findOrFail($id);
    $entity = $conversation->entity()->withInvisible()->firstOrFail();

    return $user->can('member', $entity->campaign) && $user->can('view', $entity);
});

Broadcast::channel('map.{id}', function (User $user, $id) {
    $map = Map::withInvisible()->findOrFail($id);
    $entity = $map->entity()->withInvisible()->firstOrFail();

    if ($user->can('member', $entity->campaign) && $user->can('view', $entity)) {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'image' => $user->hasAvatar() ? $user->getAvatarUrl() : null,
            'url' => route('users.profile', [$user]),
            'role' => $user->can('update', $entity) ? 'edit' : 'view',
        ];
    }

    return false;
});

Broadcast::channel('conversation.{id}.user.{userId}', function (User $user, $id, $userId) {
    if ((int) $user->id !== (int) $userId) {
        return false;
    }

    $conversation = Conversation::withInvisible()->findOrFail($id);
    $entity = $conversation->entity()->withInvisible()->firstOrFail();

    return $user->can('member', $entity->campaign) && $user->can('view', $entity);
});

Broadcast::channel('map.{id}.admin', function (User $user, $id) {
    $map = Map::withInvisible()->findOrFail($id);
    $entity = $map->entity()->withInvisible()->firstOrFail();

    return $user->can('member', $entity->campaign) && $user->can('update', $entity);
});

Broadcast::channel('conversation.{id}', function (User $user, $id) {
    $conversation = Conversation::withInvisible()->findOrFail($id);
    $entity = $conversation->entity()->withInvisible()->firstOrFail();

    if ($user->can('member', $entity->campaign) && $user->can('view', $entity)) {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'image' => $user->hasAvatar() ? $user->getAvatarUrl() : null,
            'url' => route('users.profile', [$user]),
        ];
    }

    return false;
});

Broadcast::channel('conversation.{id}.user.{userId}', function (User $user, $id, $userId) {
    if ((int) $user->id !== (int) $userId) {
        return false;
    }

    $conversation = Conversation::withInvisible()->findOrFail($id);
    $entity = $conversation->entity()->withInvisible()->firstOrFail();

    return $user->can('member', $entity->campaign) && $user->can('view', $entity);
});

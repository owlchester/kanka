<?php

namespace App\Services\Conversation;

use App\Enums\ConversationMessageKind;
use App\Models\ConversationMessage;
use App\Models\User;
use App\Notifications\Header;
use App\Traits\CampaignAware;
use App\Traits\UserAware;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    use CampaignAware;
    use UserAware;

    public function notify(ConversationMessage $message): void
    {
        $conversation = $message->conversation;
        if (! $conversation || ! $conversation->entity || ! isset($this->campaign)) {
            return;
        }

        $senderId = $this->user?->id;

        if ($conversation->forEntities()) {
            $userIds = $conversation->messages()
                ->whereNotNull('created_by')
                ->when($senderId !== null, fn ($q) => $q->where('created_by', '!=', $senderId))
                ->distinct()
                ->pluck('created_by');

            /** @var Collection<int, User> $recipients */
            $recipients = $userIds->isEmpty()
                ? collect()
                : User::whereIn('id', $userIds)->get();
        } else {
            /** @var Collection<int, User> $recipients */
            $recipients = $conversation->participants()
                ->with('participant')
                ->get()
                ->map(fn ($row) => $row->participant)
                ->filter(fn ($participant) => $participant instanceof User && $participant->id !== $senderId)
                ->unique('id')
                ->values();
        }

        $memberIds = array_keys($this->campaign->membersList());
        $isPrivate = (bool) $conversation->entity->is_private;

        $recipients = $recipients->filter(
            fn (User $recipient) => in_array($recipient->id, $memberIds, true)
                && $recipient->can('view', $conversation->entity)
                && (! $isPrivate || $recipient->can('admin', $this->campaign))
        );

        if ($recipients->isEmpty()) {
            return;
        }

        $authorName = match ($message->kind) {
            ConversationMessageKind::Narrator => __('conversations.messages.narrator'),
            ConversationMessageKind::Scene => $this->user->name ?? __('crud.users.unknown'),
            default => $message->participant->name ?? $this->user->name ?? __('crud.users.unknown'),
        };

        Notification::send($recipients, new Header(
            'conversation.new_message',
            'comments',
            'info',
            [
                'link' => route('entities.show', [$this->campaign, $conversation->entity]),
                'conversation' => e($conversation->entity->name),
                'author' => e($authorName),
            ]
        ));
    }
}

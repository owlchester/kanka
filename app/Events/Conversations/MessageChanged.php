<?php

namespace App\Events\Conversations;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithBroadcasting;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageChanged implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable;
    use InteractsWithBroadcasting;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * @param  list<int>  $recipientUserIds
     */
    public function __construct(
        public int $conversationId,
        public int $messageId,
        public string $action,
        public array $recipientUserIds = [],
    ) {
        $this->broadcastVia('reverb');
    }

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        if ($this->recipientUserIds !== []) {
            return array_values(array_map(
                fn (int $userId): PrivateChannel => new PrivateChannel('conversation.' . $this->conversationId . '.user.' . $userId),
                array_values(array_unique($this->recipientUserIds))
            ));
        }

        return [
            new PresenceChannel('conversation.' . $this->conversationId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ConversationMessageChanged';
    }

    /**
     * Broadcast only the action and message ID so private mentions, locations,
     * and sender-specific permissions are always resolved per-viewer via API.
     *
     * @return array{action: string, id: int}
     */
    public function broadcastWith(): array
    {
        return [
            'action' => $this->action,
            'id' => $this->messageId,
        ];
    }
}

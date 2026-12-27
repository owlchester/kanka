<?php

namespace App\Events\Maps;

use App\Models\Map;
use App\Models\MapMarker;
use App\Models\Scopes\VisibilityIDScope;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithBroadcasting;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PinsReordered implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable;
    use InteractsWithBroadcasting;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public Map $map,
        public bool $includeRestricted = false,
    ) {
        $this->broadcastVia('reverb');
    }

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            $this->includeRestricted
                ? new PrivateChannel('map.' . $this->map->id . '.admin')
                : new PresenceChannel('map.' . $this->map->id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'MapPinsReordered';
    }

    /**
     * @return array{pins: array<int, array{id: int, group_id: ?int, position: ?int}>, hidden_ids: array<int, int>}
     */
    public function broadcastWith(): array
    {
        $markers = $this->map->markers()
            ->withoutGlobalScope(VisibilityIDScope::class)
            ->get();

        $pins = [];
        $hiddenIds = [];

        /** @var MapMarker $marker */
        foreach ($markers as $marker) {
            if (! $this->includeRestricted && ! $marker->isPubliclyVisible()) {
                $hiddenIds[] = $marker->id;

                continue;
            }

            $pins[] = [
                'id' => $marker->id,
                'group_id' => $marker->group_id,
                'position' => $marker->position !== null ? (int) $marker->position : null,
            ];
        }

        return [
            'pins' => $pins,
            'hidden_ids' => $hiddenIds,
        ];
    }
}

<?php

namespace App\Http\Resources\Conversation;

use App\Models\Conversation;
use App\Models\Entity;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Resources\Json\JsonResource;

class ConversationResource extends JsonResource
{
    private const PAGE_SIZE = 20;

    public function toArray($request): array
    {
        /** @var Conversation $resource */
        $resource = $this->resource;
        $query = $resource->messages()
            ->visibleTo(auth()->user())
            ->with([
                'participant' => fn (MorphTo $morph) => $morph->morphWith([
                    Entity::class => ['image', 'entityType'],
                ]),
                'locationEntity.image',
                'locationEntity.entityType',
                'recipients:id,name',
            ]);

        if ($request->filled('id')) {
            $results = $query->where('id', $request->integer('id'))->limit(1)->get();

            return [
                'messages' => ConversationMessageResource::collection($results),
            ];
        }

        $query->limit(self::PAGE_SIZE + 1);
        $forward = $request->filled('newest');
        if ($forward) {
            $query->where('id', '>', $request->integer('newest'))->oldest('id');
        } else {
            $query->latest('id');
            if ($request->filled('oldest')) {
                $query->where('id', '<', $request->integer('oldest'));
            }
        }

        $results = $query->get();
        $more = $results->count() > self::PAGE_SIZE;
        $messages = $results->take(self::PAGE_SIZE);

        return [
            'messages' => ConversationMessageResource::collection($forward ? $messages : $messages->reverse()->values()),
            ...($forward ? ['more_newer' => $more] : ['previous' => $more]),
        ];
    }
}

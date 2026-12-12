<?php

namespace App\Http\Resources\Conversation;

use App\Enums\ConversationMessageKind;
use App\Models\Conversation;
use App\Services\Conversation\MessageFormatterService;
use Illuminate\Http\Resources\Json\JsonResource;

class ConversationResource extends JsonResource
{
    private const PAGE_SIZE = 20;

    public function toArray($request): array
    {
        /** @var Conversation $resource */
        $resource = $this->resource;
        $query = $resource->messages()
            ->visibleTo($request->user())
            ->chaperone('conversation')
            ->withThreadDetails();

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
        if ($messages->isNotEmpty()) {
            app(MessageFormatterService::class)->campaign($resource->campaign)->preload($messages->pluck('message')->implode("\n"));
        }

        return [
            'messages' => ConversationMessageResource::collection($forward ? $messages : $messages->reverse()->values()),
            'scenes' => $this->when(! $forward && ! $request->filled('oldest'), fn () => $resource->messages()
                ->visibleTo($request->user())
                ->where('kind', ConversationMessageKind::Scene)
                ->oldest('id')
                ->get(['id', 'message', 'in_game_date'])),
            'first_message_id' => $this->when(! $forward && ! $request->filled('oldest'), fn () => $resource->messages()
                ->visibleTo($request->user())
                ->min('id')),
            ...($forward ? ['more_newer' => $more] : ['previous' => $more]),
        ];
    }
}

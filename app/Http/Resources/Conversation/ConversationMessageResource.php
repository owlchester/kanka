<?php

namespace App\Http\Resources\Conversation;

use App\Enums\ConversationMessageKind;
use App\Facades\CampaignLocalization;
use App\Models\ConversationMessage;
use App\Models\Entity;
use App\Models\User;
use App\Services\Conversation\MessageFormatterService;
use App\Services\Images\Avatar;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

class ConversationMessageResource extends JsonResource
{
    public function toArray($request)
    {
        $campaign = CampaignLocalization::getCampaign();
        /** @var ConversationMessage $resource */
        $resource = $this->resource;

        $avatar = null;
        if ($resource->participant instanceof Entity) {
            $avatar = Avatar::for($resource->participant)->fallback()->size(40)->thumbnail();
        } elseif ($resource->participant instanceof User && $resource->participant->hasAvatar()) {
            $avatar = $resource->participant->getAvatarUrl(40);
        }

        $formatter = app(MessageFormatterService::class);
        if ($campaign !== null) {
            $formatter->campaign($campaign);
        }
        $rawMessage = (string) $resource->message;

        $location = $resource->locationEntity && Gate::forUser(auth()->user())->allows('view', $resource->locationEntity)
            ? $resource->locationEntity
            : null;

        return [
            'id' => $resource->id,
            'from_id' => $resource->participant_id,
            'user' => $resource->participant instanceof User ? $resource->participant->name : null,
            'entity' => $resource->participant instanceof Entity ? $resource->participant->name : null,
            'entity_url' => $resource->participant instanceof Entity ? $resource->participant->url() : null,
            'entity_id' => $resource->participant instanceof Entity ? $resource->participant_id : null,
            'avatar' => $avatar,
            'message' => $rawMessage,
            'message_html' => $formatter->toHtml($rawMessage),
            'is_action' => $formatter->isAction($rawMessage),
            'kind' => ($resource->kind ?? ConversationMessageKind::Message)->value,
            'in_game_date' => $resource->in_game_date,
            'is_whisper' => (bool) $resource->is_whisper,
            'whisper_recipients' => $resource->is_whisper
                ? $resource->recipients->map(fn (User $recipient): array => [
                    'id' => $recipient->id,
                    'name' => $recipient->name,
                ])->values()->all()
                : [],
            'metadata' => $resource->metadata,
            'location' => $location ? [
                'id' => $location->id,
                'name' => $location->name,
                'url' => $location->url(),
                'image' => Avatar::for($location)->fallback()->size(40)->thumbnail(),
            ] : null,
            'created_at' => $resource->created_at->diffForHumans(),
            'created_at_iso' => $resource->created_at->toISOString(),
            'updated_at' => $resource->updated_at->diffForHumans(),
            'created_by' => $resource->created_by,
            'can_delete' => auth()->check() && auth()->user()->can('delete', $resource),
            'can_edit' => auth()->check() && auth()->user()->can('edit', $resource),
            'delete_url' => route('conversations.conversation_messages.destroy', [$campaign, $resource->conversation_id, $resource->id]),
            'is_updated' => $resource->updated_at != $resource->created_at,
        ];
    }
}

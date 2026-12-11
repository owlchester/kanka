<?php

namespace App\Http\Controllers;

use App\Enums\ConversationMessageKind;
use App\Events\Conversations\MessageChanged;
use App\Http\Requests\StoreConversationMessage;
use App\Http\Resources\Conversation\ConversationMessageResource;
use App\Http\Resources\Conversation\ConversationResource;
use App\Models\Campaign;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Entity;
use App\Services\Conversation\NotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ConversationMessageController extends Controller
{
    public function index(Request $request, Campaign $campaign, Conversation $conversation): ConversationResource
    {
        abort_unless($conversation->campaign_id === $campaign->id && $conversation->entity, 404);
        $this->authorize('view', $conversation->entity);

        $request->validate([
            'id' => ['nullable', 'integer', 'min:1', 'prohibits:oldest,newest'],
            'oldest' => ['nullable', 'integer', 'min:1', 'prohibits:newest'],
            'newest' => ['nullable', 'integer', 'min:0'],
        ]);

        return new ConversationResource($conversation);
    }

    /**
     * @throws AuthorizationException
     */
    public function store(StoreConversationMessage $request, Campaign $campaign, Conversation $conversation): ConversationMessageResource
    {
        abort_unless($conversation->campaign_id === $campaign->id && $conversation->entity, 404);
        $this->authorize('update', $conversation->entity);
        abort_if($conversation->is_closed, 403, __('conversations.show.is_closed'));

        $kind = ConversationMessageKind::tryFrom((string) $request->validated('kind')) ?? ConversationMessageKind::Message;

        $participant = null;
        if ($kind === ConversationMessageKind::Message) {
            $participant = $request->user();
            if ($conversation->forEntities()) {
                $participant = $conversation->postingParticipants($participant)[$request->validated('entity_id')] ?? null;
                if (! $participant) {
                    throw ValidationException::withMessages([
                        'entity_id' => __('conversations.messages.invalid_speaker'),
                    ]);
                }
            }
        }

        $locationEntity = $kind === ConversationMessageKind::Scene
            ? $this->resolveLocationEntity($request, $campaign)
            : null;

        $message = new ConversationMessage([
            'message' => $request->validated('message'),
            'kind' => $kind,
            'in_game_date' => $request->validated('in_game_date'),
            'location_entity_id' => $locationEntity?->id,
        ]);
        $message->conversation()->associate($conversation);
        if ($participant !== null) {
            $message->participant()->associate($participant);
        }
        $message->save();

        if ($locationEntity !== null) {
            $message->load(['locationEntity.image', 'locationEntity.entityType']);
        }

        broadcast(new MessageChanged($conversation->id, $message->id, 'created'))->toOthers();

        app(NotificationService::class)
            ->campaign($campaign)
            ->user($request->user())
            ->notify($message);

        return new ConversationMessageResource($message);
    }

    public function update(StoreConversationMessage $request, Campaign $campaign, Conversation $conversation, ConversationMessage $conversationMessage): ConversationMessageResource
    {
        abort_unless($conversation->campaign_id === $campaign->id && $conversation->entity && $conversationMessage->conversation_id === $conversation->id, 404);
        $this->authorize('update', $conversation->entity);
        $this->authorize('edit', $conversationMessage);
        abort_if($conversation->is_closed, 403, __('conversations.show.is_closed'));

        $payload = ['message' => $request->validated('message')];
        if ($request->exists('in_game_date')) {
            $payload['in_game_date'] = $request->validated('in_game_date');
        }
        if ($conversationMessage->kind === ConversationMessageKind::Scene && $request->exists('location_entity_id')) {
            $payload['location_entity_id'] = $this->resolveLocationEntity($request, $campaign)?->id;
        }
        $conversationMessage->update($payload);

        if ($conversationMessage->location_entity_id !== null) {
            $conversationMessage->load(['locationEntity.image', 'locationEntity.entityType']);
        }

        broadcast(new MessageChanged($conversation->id, $conversationMessage->id, 'updated'))->toOthers();

        return new ConversationMessageResource($conversationMessage);
    }

    /**
     * @return JsonResponse|RedirectResponse
     *
     * @throws AuthorizationException
     */
    public function destroy(Campaign $campaign, Conversation $conversation, ConversationMessage $conversationMessage)
    {
        abort_unless($conversation->campaign_id === $campaign->id && $conversation->entity && $conversationMessage->conversation_id === $conversation->id, 404);
        $this->authorize('update', $conversation->entity);
        $this->authorize('delete', $conversationMessage);

        $messageId = $conversationMessage->id;
        if (! $conversationMessage->delete()) {
            abort(500);
        }

        broadcast(new MessageChanged($conversation->id, $messageId, 'deleted'))->toOthers();

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
            ]);
        }

        return redirect()
            ->route('entities.show', [$campaign, $conversation->entity])
            ->with('success', trans('conversations.messages.destroy.success', [
                'name' => $conversationMessage->author(),
                'conversation' => $conversation->entity->name,
            ]));
    }

    protected function resolveLocationEntity(Request $request, Campaign $campaign): ?Entity
    {
        $locationEntityId = $request->input('location_entity_id');
        if ($locationEntityId === null || $locationEntityId === '') {
            return null;
        }

        $locationEntity = Entity::where('campaign_id', $campaign->id)->find((int) $locationEntityId);
        if (! $locationEntity || ! $request->user()?->can('view', $locationEntity)) {
            throw ValidationException::withMessages([
                'location_entity_id' => __('conversations.messages.invalid_location'),
            ]);
        }

        return $locationEntity;
    }
}

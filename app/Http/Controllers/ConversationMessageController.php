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
use App\Models\User;
use App\Services\Conversation\NotificationService;
use App\Services\Dice\RollEvaluator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ConversationMessageController extends Controller
{
    public function index(Request $request, Campaign $campaign, Conversation $conversation): ConversationResource
    {
        abort_unless($conversation->campaign_id === $campaign->id && $conversation->entity, 404);
        $this->authorize('view', $conversation->entity);
        $conversation->setRelation('campaign', $campaign);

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
        $conversation->setRelation('campaign', $campaign);

        $kind = ConversationMessageKind::tryFrom((string) $request->validated('kind')) ?? ConversationMessageKind::Message;
        $rawMessage = (string) $request->validated('message');

        if ($kind === ConversationMessageKind::Message && preg_match('/^\s*\/(?:wroll|roll|r)\b/i', $rawMessage) === 1) {
            $kind = ConversationMessageKind::Roll;
        }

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
        } elseif ($kind === ConversationMessageKind::Roll) {
            $participant = $request->user();
            if ($conversation->forEntities() && $request->filled('entity_id')) {
                $participant = $conversation->postingParticipants($participant)[$request->validated('entity_id')] ?? null;
                if (! $participant) {
                    throw ValidationException::withMessages([
                        'entity_id' => __('conversations.messages.invalid_speaker'),
                    ]);
                }
            }
        }

        $metadata = null;
        $storedMessage = $rawMessage;
        if ($kind === ConversationMessageKind::Roll) {
            try {
                $metadata = app(RollEvaluator::class)->evaluate(
                    $rawMessage,
                    $participant instanceof Entity ? $participant : null,
                    $request->user()
                );
            } catch (InvalidArgumentException $e) {
                throw ValidationException::withMessages([
                    'message' => $e->getMessage(),
                ]);
            }

            $storedMessage = trim($metadata['expression'] . ($metadata['label'] ? ' ' . $metadata['label'] : ''));
        }

        $whisperRecipientIds = $kind === ConversationMessageKind::Scene
            ? []
            : $this->resolveWhisperRecipients($request, $campaign, $conversation);
        $hasWhisperCommand = $kind !== ConversationMessageKind::Scene
            && preg_match('/^\s*\/(?:wroll|whisper|w)\b/i', $rawMessage) === 1;
        if ($whisperRecipientIds === [] && ($request->input('whisper_user_ids') || $hasWhisperCommand)) {
            throw ValidationException::withMessages([
                'whisper_user_ids' => __('conversations.messages.invalid_whisper_recipient'),
            ]);
        }

        $locationEntity = $kind === ConversationMessageKind::Scene
            ? $this->resolveLocationEntity($request, $campaign)
            : null;

        $message = new ConversationMessage([
            'message' => $storedMessage,
            'kind' => $kind,
            'in_game_date' => $request->validated('in_game_date'),
            'location_entity_id' => $locationEntity?->id,
            'is_whisper' => $whisperRecipientIds !== [],
            'metadata' => $metadata,
        ]);
        $message->conversation()->associate($conversation);
        if ($participant !== null) {
            $message->participant()->associate($participant);
        }
        $message->save();

        if ($whisperRecipientIds !== []) {
            $message->recipients()->sync($whisperRecipientIds);
        }

        $message->load(ConversationMessage::threadDetails());

        $broadcastRecipients = $message->is_whisper
            ? array_values(array_unique([$request->user()->id, ...$whisperRecipientIds]))
            : [];

        broadcast(new MessageChanged($conversation->id, $message->id, 'created', $broadcastRecipients))->toOthers();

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
        abort_unless($conversationMessage->isVisibleTo($request->user()), 404);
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

        $conversationMessage->load(ConversationMessage::threadDetails());
        $conversation->setRelation('campaign', $campaign);
        $conversationMessage->setRelation('conversation', $conversation);

        $broadcastRecipients = $this->whisperBroadcastRecipients($conversationMessage);

        broadcast(new MessageChanged($conversation->id, $conversationMessage->id, 'updated', $broadcastRecipients))->toOthers();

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
        abort_unless($conversationMessage->isVisibleTo(auth()->user()), 404);
        $this->authorize('delete', $conversationMessage);

        $messageId = $conversationMessage->id;
        $broadcastRecipients = $this->whisperBroadcastRecipients($conversationMessage);
        if (! $conversationMessage->delete()) {
            abort(500);
        }

        broadcast(new MessageChanged($conversation->id, $messageId, 'deleted', $broadcastRecipients))->toOthers();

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

    /**
     * @return list<int>
     */
    protected function resolveWhisperRecipients(Request $request, Campaign $campaign, Conversation $conversation): array
    {
        $rawIds = $request->input('whisper_user_ids', []);
        if (! is_array($rawIds) || $rawIds === []) {
            return [];
        }

        $senderId = $request->user()?->id;
        $ids = collect($rawIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0 && $id !== $senderId)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $memberIds = array_keys($campaign->membersList());
        $users = User::whereIn('id', $ids)->get()->keyBy('id');

        foreach ($ids as $id) {
            $target = $users->get($id);
            if (! $target || ! in_array($id, $memberIds, true) || ! $target->can('view', $conversation->entity)) {
                throw ValidationException::withMessages([
                    'whisper_user_ids' => __('conversations.messages.invalid_whisper_recipient'),
                ]);
            }
        }

        return $ids->all();
    }

    /**
     * @return list<int>
     */
    protected function whisperBroadcastRecipients(ConversationMessage $message): array
    {
        if (! $message->is_whisper) {
            return [];
        }

        $recipientIds = $message->recipients()->pluck('users.id')->all();

        return array_values(array_unique(array_map('intval', array_filter([
            $message->created_by,
            ...$recipientIds,
        ]))));
    }
}

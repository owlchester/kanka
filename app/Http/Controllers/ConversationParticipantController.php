<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreConversationParticipant;
use App\Models\Campaign;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Entity;
use App\Models\User;
use App\Services\Images\Avatar;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ConversationParticipantController extends Controller
{
    public function index(Request $request, Campaign $campaign, Conversation $conversation)
    {
        abort_unless($conversation->campaign_id === $campaign->id && $conversation->entity, 404);
        $this->authorize('view', $conversation->entity);

        if ($request->expectsJson()) {
            $conversation->load([
                'participants.participant' => fn (MorphTo $morph) => $morph->morphWith([
                    Entity::class => ['image', 'entityType'],
                ]),
            ]);

            return response()->json($this->participantsPayload($campaign, $conversation, $request->user()));
        }

        return view('conversations.participants', ['campaign' => $campaign, 'model' => $conversation]);
    }

    public function store(StoreConversationParticipant $request, Campaign $campaign, Conversation $conversation)
    {
        abort_unless($conversation->campaign_id === $campaign->id && $conversation->entity, 404);
        $this->authorize('update', $conversation->entity);

        $data = $request->validated();
        $forEntities = isset($data['entity_ids']) || isset($data['entity_id']);
        $participantClass = $forEntities ? Entity::class : User::class;
        $ids = collect($data['entity_ids'] ?? $data['user_ids'] ?? [$data['entity_id'] ?? $data['user_id']])
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($forEntities) {
            $targets = Entity::where('campaign_id', $campaign->id)
                ->whereIn('id', $ids)
                ->get()
                ->keyBy('id');

            if ($targets->count() !== $ids->count()) {
                throw ValidationException::withMessages([
                    'entity_ids' => __('validation.exists', ['attribute' => 'entity']),
                ]);
            }
        } else {
            $memberIds = $campaign->members()
                ->whereIn('user_id', $ids)
                ->pluck('user_id');

            if ($memberIds->count() !== $ids->count()) {
                throw ValidationException::withMessages([
                    'user_ids' => __('validation.exists', ['attribute' => 'user']),
                ]);
            }

            $targets = User::whereIn('id', $ids)->get()->keyBy('id');
        }

        $participants = $ids->map(function (int $id) use ($conversation, $participantClass, $targets) {
            if ($conversation->participants()
                ->where('participant_type', $participantClass)
                ->where('participant_id', $id)
                ->exists()) {
                return null;
            }

            $participant = new ConversationParticipant;
            $participant->conversation()->associate($conversation);
            $participant->participant()->associate($targets->get($id));
            $participant->save();

            return $participant;
        })->filter();

        if ($request->expectsJson()) {
            $conversation->load([
                'participants.participant' => fn (MorphTo $morph) => $morph->morphWith([
                    Entity::class => ['image', 'entityType'],
                ]),
            ]);

            return response()->json(
                $this->participantsPayload($campaign, $conversation, $request->user()),
                $participants->isNotEmpty() ? 201 : 200
            );
        }

        $participant = $participants->first();
        if (! $participant) {
            return back();
        }

        return redirect()
            ->route('entities.show', [$campaign, $conversation->entity])
            ->with('success', __('conversations.participants.create.success', [
                'name' => $conversation->entity->name,
                'entity' => $participants->map(fn (ConversationParticipant $participant) => $participant->name())->join(', '),
            ]));
    }

    public function edit(Campaign $campaign, Conversation $conversation, ConversationParticipant $conversationParticipant)
    {
        abort(404);
    }

    public function update(
        StoreConversationParticipant $request,
        Campaign $campaign,
        Conversation $conversation,
        ConversationParticipant $conversationParticipant
    ) {
        abort_unless(
            $conversation->campaign_id === $campaign->id
            && $conversation->entity
            && $conversationParticipant->conversation_id === $conversation->id,
            404
        );
        $this->authorize('update', $conversation->entity);

        $conversationParticipant->update($request->validated());

        return redirect()
            ->route('entities.show', [$campaign, $conversation->entity])
            ->with('success', trans('crud.notes.edit.success', [
                'name' => $conversationParticipant->entity()?->name, 'entity' => $conversation->entity->name,
            ]));
    }

    public function destroy(
        Request $request,
        Campaign $campaign,
        Conversation $conversation,
        ConversationParticipant $conversationParticipant
    ) {
        abort_unless(
            $conversation->campaign_id === $campaign->id
            && $conversation->entity
            && $conversationParticipant->conversation_id === $conversation->id,
            404
        );
        $this->authorize('update', $conversation->entity);

        $removedName = $conversationParticipant->entity()?->name ?? __('conversations.messages.author_unknown');

        if (! $conversationParticipant->delete()) {
            abort(500);
        }

        if ($request->expectsJson()) {
            $conversation->load([
                'participants.participant' => fn (MorphTo $morph) => $morph->morphWith([
                    Entity::class => ['image', 'entityType'],
                ]),
            ]);

            return response()->json($this->participantsPayload($campaign, $conversation, $request->user()));
        }

        return redirect()
            ->route('entities.show', [$campaign, $conversation->entity])
            ->with('success', trans('conversations.participants.destroy.success', [
                'name' => $conversation->entity->name,
                'entity' => $removedName,
            ]));
    }

    /**
     * @return array<string, mixed>
     */
    protected function participantsPayload(Campaign $campaign, Conversation $conversation, ?User $viewer): array
    {
        $canManage = $viewer?->can('update', $conversation->entity) ?? false;

        $participants = [];
        foreach ($conversation->participants as $row) {
            $target = $row->entity();
            if ($target instanceof Entity && ! ($viewer?->can('view', $target) ?? false)) {
                continue;
            }

            $avatar = null;
            if ($target instanceof Entity) {
                $avatar = Avatar::for($target)->fallback()->size(40)->thumbnail();
            } elseif ($target instanceof User && $target->hasAvatar()) {
                $avatar = $target->getAvatarUrl(40);
            }

            $participants[] = [
                'id' => $row->id,
                'participant_id' => $row->participant_id,
                'name' => $row->name(),
                'is_member' => $row->isMember(),
                'avatar' => $avatar,
                'url' => $target instanceof Entity ? $target->url() : null,
                'delete_url' => $canManage
                    ? route('conversations.conversation_participants.destroy', [$campaign, $conversation, $row])
                    : null,
            ];
        }

        $speakers = [];
        if ($canManage && ! $conversation->is_closed && $viewer !== null) {
            foreach ($conversation->postingParticipants($viewer) as $speaker) {
                $speakers[] = [
                    'id' => $speaker->id,
                    'name' => $speaker->name,
                    'avatar' => Avatar::for($speaker)->fallback()->size(40)->thumbnail(),
                ];
            }
        }

        $availableMembers = [];
        if ($canManage && ! $conversation->forEntities()) {
            foreach ($campaign->membersList($conversation->participantsList(false, true)) as $id => $name) {
                $availableMembers[] = ['id' => $id, 'name' => $name];
            }
        }

        return [
            'participants' => $participants,
            'speakers' => $speakers,
            'available_members' => $availableMembers,
        ];
    }
}

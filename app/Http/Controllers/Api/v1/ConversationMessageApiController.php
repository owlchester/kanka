<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Requests\StoreConversationMessage as RequestMessage;
use App\Http\Resources\ConversationMessageResource as Resource;
use App\Models\Campaign;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ConversationMessageApiController extends ApiController
{
    /**
     * @return AnonymousResourceCollection
     *
     * @throws AuthorizationException
     */
    public function index(Campaign $campaign, Conversation $conversation)
    {
        $this->authorize('access', $campaign);
        $this->authorize('view', $conversation->entity);

        return Resource::collection(
            $conversation
                ->messages()
                ->visibleTo(auth()->user())
                ->lastSync(request()->get('lastSync'))
                ->paginate()
        );
    }

    /**
     * @return resource
     */
    public function show(
        Campaign $campaign,
        Conversation $conversation,
        ConversationMessage $conversationMessage
    ) {
        $this->authorize('access', $campaign);
        $this->authorize('view', $conversation->entity);
        $this->ensureBelongsTo($conversation->campaign_id, $campaign->id);
        $this->ensureBelongsTo($conversationMessage->conversation_id, $conversation->id);
        abort_unless($conversationMessage->isVisibleTo(auth()->user()), 404);

        return new Resource($conversationMessage);
    }

    /**
     * @return resource
     *
     * @throws AuthorizationException
     */
    public function store(RequestMessage $requestMessage, Campaign $campaign, Conversation $conversation)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $conversation->entity);
        $data = $requestMessage->validated();
        $model = new ConversationMessage(['message' => $data['message']]);
        $model->conversation()->associate($conversation);
        $model->participant()->associate(isset($data['entity_id'])
            ? Entity::findOrFail($data['entity_id'])
            : User::findOrFail($data['user_id']));
        $model->save();

        return new Resource($model);
    }

    /**
     * @return resource
     */
    public function update(
        RequestMessage $requestMessage,
        Campaign $campaign,
        Conversation $conversation,
        ConversationMessage $conversationMessage
    ) {
        $this->authorize('access', $campaign);
        $this->authorize('update', $conversation->entity);
        $this->ensureBelongsTo($conversation->campaign_id, $campaign->id);
        $this->ensureBelongsTo($conversationMessage->conversation_id, $conversation->id);
        abort_unless($conversationMessage->isVisibleTo(auth()->user()), 404);
        $conversationMessage->update($requestMessage->validated());

        return new Resource($conversationMessage);
    }

    /**
     * @return JsonResponse
     *
     * @throws AuthorizationException
     */
    public function destroy(
        Request $request,
        Campaign $campaign,
        Conversation $conversation,
        ConversationMessage $conversationMessage
    ) {
        $this->authorize('access', $campaign);
        $this->authorize('update', $conversation->entity);
        $this->ensureBelongsTo($conversation->campaign_id, $campaign->id);
        $this->ensureBelongsTo($conversationMessage->conversation_id, $conversation->id);
        abort_unless($conversationMessage->isVisibleTo(auth()->user()), 404);
        $conversationMessage->delete();

        return response()->json(null, 204);
    }
}

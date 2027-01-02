<?php

namespace App\Http\Controllers\Api\v1;

use App\Exceptions\TranslatableException;
use App\Http\Requests\EditPostVisibility;
use App\Http\Requests\MovePostRequest;
use App\Http\Requests\ReorderStories;
use App\Http\Requests\StorePost as Request;
use App\Http\Resources\PostResource as Resource;
use App\Models\Campaign;
use App\Models\Entity;
use App\Models\Post;
use App\Services\Entity\PostService;
use App\Services\Entity\RemindableService;
use App\Services\Entity\StoryService;
use App\Services\Entity\TagFormSyncService;
use App\Services\Entity\TemplateService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PostApiController extends ApiController
{
    public function __construct(
        protected TagFormSyncService $tagFormSyncService,
        protected RemindableService $remindableService,
        protected PostService $postService,
        protected TemplateService $templateService,
        protected StoryService $storyService,
    ) {}

    /**
     * @return AnonymousResourceCollection
     *
     * @throws AuthorizationException
     */
    public function index(Campaign $campaign, Entity $entity)
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->authorize('view', $entity);

        return Resource::collection($entity->posts()->with('permissions')->paginate());
    }

    /**
     * @return resource
     */
    public function show(Campaign $campaign, Entity $entity, Post $post)
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->authorize('view', $entity);
        $this->ensurePostBelongsToEntity($entity, $post);

        return new Resource($post);
    }

    /**
     * @return resource
     *
     * @throws AuthorizationException
     */
    public function store(Request $request, Campaign $campaign, Entity $entity)
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->authorize('update', $entity);
        $data = $request->all();
        $data['entity_id'] = $entity->id;
        $model = Post::create($data);
        $this->tagFormSyncService->sync($model, $request);
        $this->remindableService->save($model, $request);
        $model->refresh();

        return new Resource($model);
    }

    /**
     * @return resource
     */
    public function update(Request $request, Campaign $campaign, Entity $entity, Post $post)
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->authorize('update', $entity);
        $this->ensurePostBelongsToEntity($entity, $post);

        $data = $request->all();
        unset($data['entity_id']);
        $post->update($data);
        $this->tagFormSyncService->sync($post, $request);
        $this->remindableService->save($post, $request);

        return new Resource($post);
    }

    /**
     * @return JsonResponse
     *
     * @throws AuthorizationException
     */
    public function destroy(
        \Illuminate\Http\Request $request,
        Campaign $campaign,
        Entity $entity,
        Post $post
    ) {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->authorize('update', $entity);
        $this->ensurePostBelongsToEntity($entity, $post);
        $post->delete();

        return response()->json(null, 204);
    }

    public function move(MovePostRequest $request, Campaign $campaign, Entity $entity, Post $post): Resource|JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->authorize('update', $entity);
        $this->ensurePostBelongsToEntity($entity, $post);

        /** @var Entity $newEntity */
        $newEntity = Entity::where('campaign_id', $campaign->id)->findOrFail($request->input('entity'));
        $this->authorize('update', $newEntity);

        try {
            if ($post->layout_id && $post->layout?->entity_type_id !== null && $post->layout->entity_type_id != $newEntity->type_id) {
                throw new TranslatableException(__('errors.post_layout'));
            }

            $newPost = $this->postService
                ->post($post)
                ->user($request->user())
                ->handle($request);

            return new Resource($newPost->refresh());
        } catch (TranslatableException $ex) {
            return response()->json([
                'message' => __($ex->getMessage(), ['name' => $entity->name]),
            ], 422);
        }
    }

    public function toggleTemplate(Campaign $campaign, Entity $entity, Post $post): Resource
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->authorize('setPostTemplates', $campaign);
        $this->ensurePostBelongsToEntity($entity, $post);

        $this->templateService->post($post)->toggle();

        return new Resource($post->refresh());
    }

    public function updateVisibility(EditPostVisibility $request, Campaign $campaign, Entity $entity, Post $post): Resource
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->ensurePostBelongsToEntity($entity, $post);
        $this->authorize('post', [$entity, 'edit', $post]);
        $this->authorize('visibility', [$post, $campaign]);

        $post->update($request->all());

        return new Resource($post->refresh()->load('permissions'));
    }

    public function reorder(ReorderStories $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->authorize('update', $entity);

        $this->storyService
            ->entity($entity)
            ->user($request->user())
            ->reorder($request);

        return response()->json([
            'success' => true,
            'message' => __('entities/story.reorder.success'),
        ]);
    }

    private function ensurePostBelongsToEntity(Entity $entity, Post $post): void
    {
        abort_unless((int) $post->entity_id === (int) $entity->id, 404);
    }
}

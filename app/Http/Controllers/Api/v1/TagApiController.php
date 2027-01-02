<?php

namespace App\Http\Controllers\Api\v1;

use App\Enums\EntityTypeCode;
use App\Exceptions\TranslatableException;
use App\Http\Requests\StoreTag;
use App\Http\Requests\TransferTag;
use App\Http\Resources\TagResource;
use App\Models\Campaign;
use App\Models\Tag;
use App\Services\TagService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TagApiController extends MiscApiController
{
    public function index(Campaign $campaign): AnonymousResourceCollection
    {
        return $this->listModels($campaign, $campaign->tags(), TagResource::class);
    }

    public function show(Campaign $campaign, Tag $tag): TagResource
    {
        return new TagResource($this->viewModel($campaign, $tag));
    }

    public function store(StoreTag $request, Campaign $campaign): TagResource
    {
        return new TagResource($this->storeModel($request, $campaign, EntityTypeCode::Tag->id()));
    }

    public function update(StoreTag $request, Campaign $campaign, Tag $tag): TagResource
    {
        return new TagResource($this->updateModel($request, $campaign, $tag));
    }

    public function destroy(Campaign $campaign, Tag $tag): JsonResponse
    {
        return $this->deleteModel($campaign, $tag);
    }

    public function transfer(TransferTag $request, Campaign $campaign, Tag $tag, TagService $tagService): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($tag->campaign_id, $campaign->id);
        $this->authorize('update', $tag->entity);

        /** @var Tag $newTag */
        $newTag = Tag::where('campaign_id', $campaign->id)->findOrFail($request->input('tag_id'));
        $this->authorize('view', $newTag->entity);

        try {
            $tagService->transfer($tag, $newTag);

            return response()->json([
                'success' => true,
                'message' => __('tags.transfer.success', ['tag' => $tag->entity->name, 'newTag' => $newTag->entity->name]),
            ]);
        } catch (TranslatableException $ex) {
            return response()->json([
                'message' => __('tags.transfer.fail', ['tag' => $tag->entity->name, 'newTag' => $newTag->entity->name]),
            ], 422);
        }
    }

    public function transferPosts(TransferTag $request, Campaign $campaign, Tag $tag, TagService $tagService): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($tag->campaign_id, $campaign->id);
        $this->authorize('update', $tag->entity);

        /** @var Tag $newTag */
        $newTag = Tag::where('campaign_id', $campaign->id)->findOrFail($request->input('tag_id'));
        $this->authorize('view', $newTag->entity);

        try {
            $tagService->transferPosts($tag, $newTag);

            return response()->json([
                'success' => true,
                'message' => __('tags.transfer.success_post', ['tag' => $tag->entity->name, 'newTag' => $newTag->entity->name]),
            ]);
        } catch (TranslatableException $ex) {
            return response()->json([
                'message' => __('tags.transfer.fail_post', ['tag' => $tag->entity->name, 'newTag' => $newTag->entity->name]),
            ], 422);
        }
    }
}

<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Requests\StoreBookmark as Request;
use App\Http\Resources\BookmarkResource as Resource;
use App\Models\Bookmark;
use App\Models\Campaign;
use App\Services\Entity\TagFormSyncService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BookmarkApiController extends ApiController
{
    public function __construct(protected TagFormSyncService $tagFormSyncService) {}

    /**
     * @return AnonymousResourceCollection
     *
     * @throws AuthorizationException
     */
    public function index(Campaign $campaign)
    {
        $this->authorize('access', $campaign);

        return Resource::collection($campaign
            ->bookmarks()
            ->lastSync(request()->get('lastSync'))
            ->paginate());
    }

    /**
     * @return resource
     */
    public function show(Campaign $campaign, Bookmark $bookmark)
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($bookmark->campaign_id, $campaign->id);
        $this->authorize('view', $bookmark);

        return new Resource($bookmark);
    }

    /**
     * @return resource
     *
     * @throws AuthorizationException
     */
    public function store(Request $request, Campaign $campaign)
    {
        $this->authorize('access', $campaign);
        $this->authorize('create', [Bookmark::class, $campaign]);

        $data = $request->validated();
        $data['campaign_id'] = $campaign->id;
        /** @var Bookmark $model */
        $model = Bookmark::create($data);
        $this->tagFormSyncService->sync($model, $request);

        return new Resource($model);
    }

    /**
     * @return resource
     */
    public function update(Request $request, Campaign $campaign, Bookmark $bookmark)
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($bookmark->campaign_id, $campaign->id);
        $this->authorize('update', $bookmark);
        $bookmark->update($request->validated());
        $this->tagFormSyncService->sync($bookmark, $request);

        return new Resource($bookmark);
    }

    /**
     * @return JsonResponse
     *
     * @throws AuthorizationException
     */
    public function destroy(Campaign $campaign, Bookmark $bookmark)
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($bookmark->campaign_id, $campaign->id);
        $this->authorize('delete', $bookmark);
        $bookmark->delete();

        return response()->json(null, 204);
    }
}

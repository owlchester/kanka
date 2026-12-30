<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Requests\Campaigns\GalleryImageStore;
use App\Http\Requests\Campaigns\GalleryImageUpdate;
use App\Http\Resources\ImageResource as Resource;
use App\Models\Campaign;
use App\Models\Image;
use App\Services\Gallery\SummernoteService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class CampaignImageApiController extends ApiController
{
    protected SummernoteService $service;

    public function __construct(SummernoteService $summernoteService)
    {
        $this->service = $summernoteService;
    }

    public function index(Campaign $campaign)
    {
        $this->authorize('access', $campaign);

        return Resource::collection(
            $campaign
                ->images()
                ->where('is_default', false)
                ->defaultOrder()
                ->lastSync(request()->get('lastSync'))
                ->paginate(auth()->user()->isSubscriber() ? 100 : 45)
        );
    }

    public function show(Campaign $campaign, Image $image)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $campaign);
        $this->ensureBelongsTo($image->campaign_id, $campaign->id);

        return new Resource($image);
    }

    public function store(GalleryImageStore $request, Campaign $campaign)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $campaign);
        $images = $this->service
            ->user($request->user())
            ->campaign($campaign)
            ->store($request);

        return Resource::collection($images);
    }

    public function update(GalleryImageUpdate $request, Campaign $campaign, Image $image)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $campaign);
        $this->ensureBelongsTo($image->campaign_id, $campaign->id);
        $image->update($request->only('name', 'description', 'author', 'folder_id'));

        return new Resource($image);
    }

    /**
     * @return JsonResponse
     *
     * @throws AuthorizationException
     */
    public function destroy(Campaign $campaign, Image $image)
    {
        $this->authorize('access', $campaign);
        $this->authorize('update', $campaign);
        $this->ensureBelongsTo($image->campaign_id, $campaign->id);
        $image->delete();

        return response()->json(null, 204);
    }
}

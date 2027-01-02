<?php

namespace App\Http\Controllers\Api\v1;

use App\Enums\EntityTypeCode;
use App\Http\Requests\StoreWhiteboard;
use App\Http\Resources\WhiteboardResource;
use App\Models\Campaign;
use App\Models\Whiteboard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WhiteboardApiController extends MiscApiController
{
    public function index(Campaign $campaign): AnonymousResourceCollection
    {
        return $this->listModels($campaign, $campaign->whiteboards(), WhiteboardResource::class);
    }

    public function show(Campaign $campaign, Whiteboard $whiteboard): WhiteboardResource
    {
        return new WhiteboardResource($this->viewModel($campaign, $whiteboard));
    }

    public function store(StoreWhiteboard $request, Campaign $campaign): WhiteboardResource
    {
        return new WhiteboardResource($this->storeModel($request, $campaign, EntityTypeCode::Whiteboard->id()));
    }

    public function update(StoreWhiteboard $request, Campaign $campaign, Whiteboard $whiteboard): WhiteboardResource
    {
        return new WhiteboardResource($this->updateModel($request, $campaign, $whiteboard));
    }

    public function destroy(Campaign $campaign, Whiteboard $whiteboard): JsonResponse
    {
        return $this->deleteModel($campaign, $whiteboard);
    }
}

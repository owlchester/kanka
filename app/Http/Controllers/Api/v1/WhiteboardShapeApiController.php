<?php

namespace App\Http\Controllers\Api\v1;

use App\Events\Whiteboards\Updated;
use App\Http\Requests\Whiteboards\CreateStrokeRequest;
use App\Http\Requests\Whiteboards\StoreShapeRequest;
use App\Http\Requests\Whiteboards\UpdateShapeRequest;
use App\Http\Resources\WhiteboardShapeResource;
use App\Http\Resources\WhiteboardStrokeResource;
use App\Models\Campaign;
use App\Models\Whiteboard;
use App\Models\WhiteboardShape;
use App\Models\WhiteboardStroke;
use App\Services\Whiteboards\Shapes\PersistanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WhiteboardShapeApiController extends ApiController
{
    public function __construct(protected PersistanceService $persistanceService) {}

    public function index(Campaign $campaign, Whiteboard $whiteboard): AnonymousResourceCollection
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($whiteboard->campaign_id, $campaign->id);
        $this->authorize('view', $whiteboard->entity);

        return WhiteboardShapeResource::collection(
            $whiteboard->shapes()->with('strokes')->orderBy('z_index')->paginate()
        );
    }

    public function show(Campaign $campaign, Whiteboard $whiteboard, WhiteboardShape $whiteboardShape): WhiteboardShapeResource
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($whiteboard->campaign_id, $campaign->id);
        $this->ensureBelongsTo($whiteboardShape->whiteboard_id, $whiteboard->id);
        $this->authorize('view', $whiteboard->entity);

        $whiteboardShape->load('strokes');

        return new WhiteboardShapeResource($whiteboardShape);
    }

    public function store(StoreShapeRequest $request, Campaign $campaign, Whiteboard $whiteboard): WhiteboardShapeResource
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($whiteboard->campaign_id, $campaign->id);
        $this->authorize('update', $whiteboard->entity);

        $shape = $this->persistanceService
            ->whiteboard($whiteboard)
            ->request($request)
            ->create();

        $shape->setRelation('whiteboard', $whiteboard);
        $whiteboard->setRelation('campaign', $campaign);
        broadcast(new Updated($whiteboard, 'created', $shape, $shape->image()))->toOthers();

        return new WhiteboardShapeResource($shape->load('strokes'));
    }

    public function update(UpdateShapeRequest $request, Campaign $campaign, Whiteboard $whiteboard, WhiteboardShape $whiteboardShape): WhiteboardShapeResource
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($whiteboard->campaign_id, $campaign->id);
        $this->ensureBelongsTo($whiteboardShape->whiteboard_id, $whiteboard->id);
        $this->authorize('update', $whiteboard->entity);

        $this->persistanceService
            ->whiteboard($whiteboard)
            ->request($request)
            ->shape($whiteboardShape)
            ->save();

        $whiteboardShape->refresh();
        $whiteboardShape->setRelation('whiteboard', $whiteboard);
        $whiteboard->setRelation('campaign', $campaign);
        broadcast(new Updated($whiteboard, 'updated', $whiteboardShape))->toOthers();

        return new WhiteboardShapeResource($whiteboardShape->load('strokes'));
    }

    public function destroy(Campaign $campaign, Whiteboard $whiteboard, WhiteboardShape $whiteboardShape): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($whiteboard->campaign_id, $campaign->id);
        $this->ensureBelongsTo($whiteboardShape->whiteboard_id, $whiteboard->id);
        $this->authorize('update', $whiteboard->entity);

        $whiteboardShape->delete();
        $whiteboardShape->setRelation('whiteboard', $whiteboard);
        $whiteboard->setRelation('campaign', $campaign);
        broadcast(new Updated($whiteboard, 'deleted', $whiteboardShape))->toOthers();

        return response()->json(null, 204);
    }

    public function storeStroke(CreateStrokeRequest $request, Campaign $campaign, Whiteboard $whiteboard, WhiteboardShape $whiteboardShape): WhiteboardStrokeResource|JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($whiteboard->campaign_id, $campaign->id);
        $this->ensureBelongsTo($whiteboardShape->whiteboard_id, $whiteboard->id);
        $this->authorize('update', $whiteboard->entity);

        $stroke = $this->persistanceService
            ->whiteboard($whiteboard)
            ->request($request)
            ->shape($whiteboardShape)
            ->addStroke();

        if (! $stroke) {
            return response()->json([
                'message' => 'Strokes can only be added to drawing shapes with points.',
            ], 422);
        }

        return new WhiteboardStrokeResource($stroke);
    }

    public function destroyStroke(Campaign $campaign, Whiteboard $whiteboard, WhiteboardShape $whiteboardShape, WhiteboardStroke $whiteboardStroke): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($whiteboard->campaign_id, $campaign->id);
        $this->ensureBelongsTo($whiteboardShape->whiteboard_id, $whiteboard->id);
        $this->ensureBelongsTo($whiteboardStroke->shape_id, $whiteboardShape->id);
        $this->authorize('update', $whiteboard->entity);

        $whiteboardStroke->delete();

        return response()->json(null, 204);
    }
}

<?php

namespace App\Http\Controllers\Entity\Maps;

use App\Events\Maps\ContentsChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReorderExploreMapLayers;
use App\Http\Requests\StoreExploreMapLayer;
use App\Http\Requests\UpdateExploreMapLayer;
use App\Http\Resources\Maps\Explore\LayerResource;
use App\Models\Campaign;
use App\Models\Entity;
use App\Models\Map;
use App\Models\MapLayer;
use App\Traits\CampaignAware;
use App\Traits\GuestAuthTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LayerController extends Controller
{
    use CampaignAware;
    use GuestAuthTrait;

    public function store(StoreExploreMapLayer $request, Campaign $campaign, Entity $entity)
    {
        $this->campaign($campaign)->authEntityView($entity);
        if (! $entity->isMap()) {
            abort(404);
        }
        $this->authorize('update', $entity);

        /** @var Map $map */
        $map = $entity->child;
        $this->authorize('addLayer', [$map, $campaign]);

        $data = $this->normalizeOverlayFields($request->validated(), (int) $request->input('type_id', 0));
        $layer = MapLayer::create($data + ['map_id' => $map->id]);
        $layer->load('image', 'map.entity');

        return response()->json(new LayerResource($layer), 201);
    }

    public function update(UpdateExploreMapLayer $request, Campaign $campaign, Entity $entity, MapLayer $mapLayer)
    {
        $this->campaign($campaign)->authEntityView($entity);
        $this->guardLayer($entity, $mapLayer);
        $this->authorize('update', $entity);

        $data = $request->validated();
        $effectiveTypeId = array_key_exists('type_id', $data)
            ? (int) $data['type_id']
            : (int) ($mapLayer->type_id ?? 0);

        $effectiveMin = array_key_exists('min_zoom', $data) ? $data['min_zoom'] : $mapLayer->min_zoom;
        $effectiveMax = array_key_exists('max_zoom', $data) ? $data['max_zoom'] : $mapLayer->max_zoom;
        if ($effectiveTypeId >= 1 && $effectiveMin !== null && $effectiveMax !== null && (float) $effectiveMax < (float) $effectiveMin) {
            throw ValidationException::withMessages([
                'max_zoom' => [__('validation.gte.numeric', ['attribute' => 'max_zoom', 'value' => $effectiveMin])],
            ]);
        }

        // Keep existing image_uuid if omitted or null on a legacy layer
        if (array_key_exists('image_uuid', $data) && $data['image_uuid'] === null) {
            unset($data['image_uuid']);
        }

        $data = $this->normalizeOverlayFields($data, $effectiveTypeId);

        $mapLayer->update($data);
        $mapLayer->load('image', 'map.entity');

        return response()->json(new LayerResource($mapLayer));
    }

    public function destroy(Campaign $campaign, Entity $entity, MapLayer $mapLayer)
    {
        $this->campaign($campaign)->authEntityView($entity);
        $this->guardLayer($entity, $mapLayer);
        $this->authorize('update', $entity);

        $mapLayer->delete();

        return response()->json(null, 204);
    }

    public function reorder(ReorderExploreMapLayers $request, Campaign $campaign, Entity $entity)
    {
        $this->campaign($campaign)->authEntityView($entity);
        if (! $entity->isMap()) {
            abort(404);
        }
        $this->authorize('update', $entity);

        /** @var Map $map */
        $map = $entity->child;
        $ids = array_map('intval', $request->validated('layers'));

        $layersById = $map->layers()->get()->keyBy('id');
        foreach ($ids as $id) {
            if (! $layersById->has($id)) {
                throw ValidationException::withMessages([
                    'layers' => ['Invalid layer for this map.'],
                ]);
            }
        }

        DB::transaction(function () use ($ids, $layersById) {
            $position = 1;
            foreach ($ids as $id) {
                /** @var MapLayer $layer */
                $layer = $layersById->get($id);
                $layer->position = $position++;
                $layer->updateQuietly();
            }

            // Preserve any layers not included in the request (e.g. restricted visibility) after the reordered ones
            foreach ($layersById as $id => $layer) {
                if (in_array($id, $ids, true)) {
                    continue;
                }
                $layer->position = $position++;
                $layer->updateQuietly();
            }
        });

        $entity->touchSilently();
        $this->broadcastContents($map);

        $ordered = $map->layers()
            ->orderBy('position')
            ->orderBy('name')
            ->get()
            ->filter(fn (MapLayer $layer) => $layer->isExplorable())
            ->values();

        return response()->json(LayerResource::collection($ordered));
    }

    /**
     * Positioning and zoom-range settings only apply to overlay layers (type_id >= 1).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeOverlayFields(array $data, int $effectiveTypeId): array
    {
        if ($effectiveTypeId < 1) {
            $data['offset_x'] = null;
            $data['offset_y'] = null;
            $data['min_zoom'] = null;
            $data['max_zoom'] = null;
        }

        return $data;
    }

    protected function guardLayer(Entity $entity, MapLayer $mapLayer): void
    {
        if (! $entity->isMap() || $mapLayer->map_id !== $entity->child->id) {
            abort(404);
        }
    }

    protected function broadcastContents(Map $map): void
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return;
        }

        ContentsChanged::dispatch($map);
        ContentsChanged::dispatch($map, true);
    }
}

<?php

namespace App\Http\Controllers\Entity\Maps;

use App\Events\Maps\ContentsChanged;
use App\Events\Maps\PinsReordered;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReorderExploreMapLegend;
use App\Http\Resources\Maps\Explore\GroupResource;
use App\Models\Campaign;
use App\Models\Entity;
use App\Models\Map;
use App\Models\MapGroup;
use App\Models\MapMarker;
use App\Traits\CampaignAware;
use App\Traits\GuestAuthTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LegendReorderController extends Controller
{
    use CampaignAware;
    use GuestAuthTrait;

    public function update(ReorderExploreMapLegend $request, Campaign $campaign, Entity $entity)
    {
        $this->campaign($campaign)->authEntityView($entity);
        if (! $entity->isMap()) {
            abort(404);
        }
        $this->authorize('update', $entity);

        /** @var Map $map */
        $map = $entity->child;
        $validated = $request->validated();
        $groupUpdates = $validated['groups'] ?? [];
        $pinUpdates = $validated['pins'] ?? [];

        $existingGroups = $map->groups()->get()->keyBy('id');
        $existingPins = $map->markers()->get()->keyBy('id');

        // Validate every referenced group belongs to this map and has no parent cycle
        $proposedParents = $existingGroups->mapWithKeys(fn (MapGroup $g) => [$g->id => $g->parent_id])->all();
        foreach ($groupUpdates as $item) {
            $id = (int) $item['id'];
            $parentId = $item['parent_id'] !== null ? (int) $item['parent_id'] : null;

            if (! $existingGroups->has($id)) {
                throw ValidationException::withMessages([
                    'groups' => ['Invalid group for this map.'],
                ]);
            }
            if ($parentId !== null && ! $existingGroups->has($parentId)) {
                throw ValidationException::withMessages([
                    'groups' => ['Invalid parent group for this map.'],
                ]);
            }

            $proposedParents[$id] = $parentId;
        }

        if ($this->hasParentCycle($proposedParents)) {
            throw ValidationException::withMessages([
                'groups' => ['Group hierarchy cannot contain a cycle.'],
            ]);
        }

        // Validate every referenced pin and target group belongs to this map
        foreach ($pinUpdates as $item) {
            $id = (int) $item['id'];
            $groupId = $item['group_id'] !== null ? (int) $item['group_id'] : null;

            if (! $existingPins->has($id)) {
                throw ValidationException::withMessages([
                    'pins' => ['Invalid marker for this map.'],
                ]);
            }
            if ($groupId !== null && ! $existingGroups->has($groupId)) {
                throw ValidationException::withMessages([
                    'pins' => ['Invalid group for marker.'],
                ]);
            }
        }

        DB::transaction(function () use ($groupUpdates, $pinUpdates, $existingGroups, $existingPins) {
            foreach ($groupUpdates as $item) {
                /** @var MapGroup $group */
                $group = $existingGroups->get((int) $item['id']);
                $group->parent_id = $item['parent_id'] !== null ? (int) $item['parent_id'] : null;
                $group->position = (int) $item['position'];
                $group->updateQuietly();
            }

            foreach ($pinUpdates as $item) {
                /** @var MapMarker $pin */
                $pin = $existingPins->get((int) $item['id']);
                $pin->group_id = $item['group_id'] !== null ? (int) $item['group_id'] : null;
                $pin->position = (int) $item['position'];
                $pin->updateQuietly();
            }
        });

        $entity->touchSilently();

        if (! (app()->runningInConsole() && ! app()->runningUnitTests())) {
            if (! empty($groupUpdates)) {
                ContentsChanged::dispatch($map);
                ContentsChanged::dispatch($map, true);
            }
            if (! empty($pinUpdates)) {
                PinsReordered::dispatch($map);
                PinsReordered::dispatch($map, true);
            }
        }

        $groups = $map->groups()->orderBy('position')->orderBy('name')->get();
        $pins = $map->markers()
            ->get()
            ->filter(fn (MapMarker $marker) => $marker->visible())
            ->values()
            ->map(fn (MapMarker $marker) => [
                'id' => $marker->id,
                'group_id' => $marker->group_id,
                'position' => $marker->position !== null ? (int) $marker->position : null,
            ])
            ->all();

        return response()->json([
            'groups' => GroupResource::collection($groups),
            'pins' => $pins,
        ]);
    }

    /**
     * @param  array<int, ?int>  $parents
     */
    protected function hasParentCycle(array $parents): bool
    {
        foreach (array_keys($parents) as $startId) {
            $visited = [$startId => true];
            $current = $parents[$startId] ?? null;

            while ($current !== null) {
                if (isset($visited[$current])) {
                    return true;
                }
                $visited[$current] = true;
                $current = $parents[$current] ?? null;
            }
        }

        return false;
    }
}

<?php

namespace App\Http\Controllers\Entity;

use App\Facades\Datagrid;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRelation;
use App\Http\Resources\Web\EntityResource;
use App\Models\Campaign;
use App\Models\Entity;
use App\Models\Relation;
use App\Services\Entity\Connections\RelatedService;
use App\Services\Entity\RelationService;
use App\Traits\CampaignAware;
use App\Traits\GuestAuthTrait;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\Factory;
use Illuminate\View\View;

class RelationController extends Controller
{
    use CampaignAware;
    use GuestAuthTrait;

    protected RelatedService $connectionService;

    protected RelationService $relationService;

    public function __construct(RelatedService $connectionService, RelationService $relationService)
    {
        $this->connectionService = $connectionService;
        $this->relationService = $relationService;
    }

    public function index(Campaign $campaign, Entity $entity)
    {
        $this->campaign($campaign)->authEntityView($entity);

        $supportsKinship = $entity->isCharacter() || $entity->isFamily();
        $mode = request()->get('mode', null);
        if (! in_array($mode, ['map', 'table', 'kinship'])) {
            $mode = null;
        }
        if ($mode === 'kinship' && ! $supportsKinship) {
            $mode = null;
        }

        $option = request()->get('option', null);
        if (! in_array($option, ['related', 'mentions', 'only_relations'])) {
            $option = null;
        }

        $order = request()->get('order', null);

        $rows = $connections = $connectionService = [];
        // @phpstan-ignore-next-line
        $defaultToTable = ! $campaign->boosted() || ($campaign->boosted() && $campaign->defaultToConnection());
        if ($mode === 'table' || (empty($mode) && $defaultToTable)) {
            $mode = 'table';

            Datagrid::layout(\App\Renderers\Layouts\Entity\Relation::class)
                ->route('entities.relations_table', ['campaign' => $campaign, 'entity' => $entity, 'mode' => 'table']);

            $rows = $entity
                ->allRelationships()
                ->sort(request()->only(['o', 'k']))
                ->with([
                    'target.locations' => fn ($sub) => $sub->select('locations.id'),
                    'target.locations.entity' => fn ($sub) => $sub->grid(),
                ])
                ->paginate()
                ->withPath(route('entities.relations_table', ['campaign' => $campaign, 'entity' => $entity, 'mode' => 'table']));

            $connections = $this->connectionService
                ->entity($entity)
                ->order($order)
                ->connections();

            $connectionService = $this->connectionService;

            if (request()->boolean('partial')) {
                return view('entities.pages.relations._tables', compact(
                    'campaign',
                    'entity',
                    'rows',
                    'mode',
                    'connections',
                    'connectionService',
                ));
            }
        } else {
            $mode = $mode ?: 'map';
        }
        // @phpstan-ignore-next-line
        $defaultToMap = ! $campaign->boosted() || ($campaign->boosted() && $campaign->defaultToConnectionMode());
        if ($mode === 'map' && empty($option) && $defaultToMap) {
            if ($campaign->defaultToConnectionMode() == 1) {
                $option = 'only_relations';
            } elseif ($campaign->defaultToConnectionMode() == 2) {
                $option = 'related';
            } elseif ($campaign->defaultToConnectionMode() == 3) {
                $option = 'mentions';
            }
        }
        $entityTypeId = 'connection';

        return view('entities.pages.relations.index', compact(
            'campaign',
            'entity',
            'entityTypeId',
            'rows',
            'mode',
            'option',
            'connections',
            'connectionService',
            'supportsKinship',
        ));
    }

    /**
     * @return Factory|View
     *
     * @throws AuthorizationException
     */
    public function create(Campaign $campaign, Entity $entity)
    {
        $this->authorize('update', $entity);

        $from = request()->get('from', 0);
        if (! in_array($from, ['web', 'kinship'], true)) {
            $from = (int) $from;
        }
        $coOwnerId = (int) request()->query('co_owner_id', 0);
        $coOwnerId = $coOwnerId > 0 && $coOwnerId !== $entity->id ? $coOwnerId : null;
        $mode = $this->getModeOption();

        return view('entities.pages.relations.create', compact(
            'campaign',
            'entity',
            'from',
            'coOwnerId',
            'mode'
        ));
    }

    public function store(StoreRelation $request, Campaign $campaign, Entity $entity)
    {
        $this->authorize('update', $entity);
        if ($request->ajax() && $request->input('from') !== 'kinship') {
            return response()->json(['success' => true]);
        }

        $this->relationService->campaign($campaign)->createRelations($request);
        $count = $this->relationService->getCount();

        $coOwnerId = (int) $request->input('co_owner_id', 0);
        if ($coOwnerId > 0 && $coOwnerId !== $entity->id) {
            $coOwner = Entity::where('campaign_id', $campaign->id)->find($coOwnerId);
            if ($coOwner && auth()->user()?->can('update', $coOwner)) {
                $this->relationService->campaign($campaign)->createRelations($request, $coOwner->id);
                $count += $this->relationService->getCount();
            }
        }

        if ($request->ajax() && $request->input('from') === 'kinship') {
            return response()->json([
                'created' => true,
                'count' => $count,
            ]);
        }

        $mode = $this->getModeOption(true);
        $redirect = [$campaign, $entity];
        if (! empty($mode)) {
            $redirect['mode'] = $mode;
        }

        return redirect()
            ->route('entities.relations.index', $redirect)
            ->with('success', trans_choice('entities/relations.create.success_bulk', $count, [
                'entity' => $entity->name,
                'count' => $count,
            ]));
    }

    // This page doesn't exist, but crawlers will try
    public function show(Campaign $campaign, Entity $entity, Relation $relation)
    {
        abort(404);
    }

    public function edit(Campaign $campaign, Entity $entity, Relation $relation)
    {
        $this->authorize('update', $entity);

        $from = request()->get('from', 0);
        if (! in_array($from, ['web', 'kinship'], true)) {
            $from = (int) $from;
        }
        $mode = $this->getModeOption();

        return view('entities.pages.relations.update', compact(
            'campaign',
            'entity',
            'relation',
            'from',
            'mode'
        ));
    }

    public function update(StoreRelation $request, Campaign $campaign, Entity $entity, Relation $relation)
    {
        $this->authorize('update', $entity);
        if ($request->ajax() && ! in_array($request->input('from'), ['web', 'kinship'], true)) {
            return response()->json(['success' => true]);
        }

        $data = $request->only(['target_id', 'attitude', 'relation', 'kinship', 'kinship_subtype', 'colour', 'is_pinned', 'two_way', 'visibility_id']);

        $relation = $this->relationService->updateRelation($relation, $data, $request->boolean('unmirror'));
        $mode = $this->getModeOption();

        if (request()->has('from')) {
            $from = request()->post('from');
            if (in_array($from, ['web', 'kinship'], true)) {
                return response()
                    ->json([
                        'updated' => true,
                        'id' => $relation->id,
                        'colour' => $relation->colour,
                        'attitude' => $relation->attitude,
                        'text' => $relation->relation,
                        'target' => (new EntityResource($relation->target))->campaign($campaign),
                    ]);
            } elseif (! empty($from)) {
                $redirect = [$campaign, (int) $from];
                if (! empty($mode)) {
                    $redirect['mode'] = $mode;
                }
                if (request()->has('option')) {
                    $redirect['option'] = request()->get('option');
                }

                return redirect()
                    ->route('entities.relations.index', $redirect)
                    ->with('success', trans('entities/relations' . '.update.success', [
                        'target' => $relation->target->name,
                        'entity' => $entity->name,
                    ]));
            }
        }

        $redirect = [$campaign, $entity];
        if (! empty($mode)) {
            $redirect['mode'] = $mode;
        }
        if (request()->has('option')) {
            $redirect['option'] = request()->get('option');
        }

        return redirect()
            ->route('entities.relations.index', $redirect)
            ->with('success', __('entities/relations' . '.update.success', [
                'target' => $relation->target->name,
                'entity' => $entity->name,
            ]));
    }

    public function destroy(Campaign $campaign, Entity $entity, Relation $relation)
    {
        $this->authorize('update', $entity);

        if (request()->has('mode')) {
            $mode = request()->get('mode');
        } else {
            $mode = $this->getModeOption();
        }

        $deletedMirror = false;
        if (request()->get('remove_mirrored') === '1' && $relation->isMirrored()) {
            $mirror = $relation->mirror;
            if (! empty($mirror) && auth()->user()->can('relation', [$relation->target, 'delete'])) {
                $mirror->delete();
                $deletedMirror = true;
            }
        }

        // Update the mirror to remove it's mirrored status
        if ($deletedMirror === false && $relation->isMirrored()) {
            $mirror = $relation->mirror;
            $mirror->update([
                'mirror_id' => null,
            ]);
        }

        $relation->delete();
        $redirect = [$campaign, $entity];
        if (! empty($mode)) {
            $redirect['mode'] = $mode;
        }
        if (request()->has('option')) {
            $redirect['option'] = request()->get('option');
        }
        if (in_array(request()->get('from'), ['web', 'kinship'], true)) {
            return response()
                ->json(['deleted' => true, 'id' => $relation->id]);
        }

        return redirect()
            ->route('entities.relations.index', $redirect)
            ->with('success', trans('entities/relations.destroy.success', [
                'target' => $relation->target->name,
                'entity' => $entity->name,
            ]));
    }

    protected function getModeOption(bool $post = false)
    {
        $mode = request()->get('mode');
        if ($post) {
            $mode = request()->post('mode');
        }
        if (in_array($mode, ['mode', 'table'])) {
            return $mode;
        }

        return null;
    }
}

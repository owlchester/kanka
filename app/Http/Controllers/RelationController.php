<?php

namespace App\Http\Controllers;

use App\Datagrids\Actions\RelationDatagridActions;
use App\Datagrids\Filters\RelationFilter;
use App\Http\Requests\StoreRelation;
use App\Http\Resources\Web\EntityResource;
use App\Models\Campaign;
use App\Models\Relation;
use App\Services\Entity\RelationService;
use App\Services\FilterService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class RelationController extends CampaignTableController
{
    protected RelationService $relationService;

    protected string $view = 'relations';

    protected string $langKey = 'entities/relations';

    protected string $model = Relation::class;

    /** @var string The datagrid controlling the bulk actions */
    protected string $datagridActions = RelationDatagridActions::class;

    protected string $datagridLayout = \App\Renderers\Layouts\Campaign\Relation::class;

    protected ?string $actionRoute = 'relations';

    protected string $filter = RelationFilter::class;

    public function __construct(FilterService $filterService, RelationService $relationService)
    {
        parent::__construct($filterService);
        $this->relationService = $relationService;
    }

    /**
     * @return Application|Factory|\Illuminate\Contracts\View\View|Response
     *
     * @throws AuthorizationException
     */
    public function create(Campaign $campaign)
    {
        $this->authorize('relations', $campaign);

        $params['campaign'] = $campaign;
        $params['entityAttributeTemplates'] = [];
        $params['source'] = null;
        $params['langKey'] = $this->langKey;

        return view('entities.pages.relations.full-form.create', array_merge(['name' => $this->view], $params));
    }

    /**
     * @return JsonResponse|RedirectResponse
     *
     * @throws AuthorizationException
     */
    public function store(StoreRelation $request, Campaign $campaign)
    {
        $this->authorize('relations', $campaign);

        if ($request->get('from') === 'web') {
            $this->relationService->campaign($campaign)->createRelations($request);
            $new = $this->relationService->getNew();
            $new->load('target', 'owner');

            return response()->json([
                'created' => true,
                'id' => $new->id,
                'source' => $new->owner_id,
                'target' => (new EntityResource($new->target))->campaign($campaign),
                'text' => $new->relation,
                'colour' => $new->colour,
                'attitude' => $new->attitude,
                'shape' => $new->isMirrored() ? 'none' : 'triangle',
                'url' => route('entities.relations.edit', [
                    'campaign' => $campaign,
                    'entity' => $new->owner_id,
                    'relation' => $new,
                    'from' => 'web',
                ]),
            ]);
        }

        // For ajax requests, send back that the validation succeeded, so we can really send the form to be saved.
        if (request()->ajax()) {
            return response()->json(['success' => true]);
        }

        try {
            $this->relationService->campaign($campaign)->createRelations($request);
            $new = $this->relationService->getNew();
            $count = $this->relationService->getCount();

            $success = trans_choice($this->langKey . '.create.success_bulk', $count, [
                'entity' => '<a href="' . $new->owner->url() . '" class="text-link">' . $new->owner->name . '</a>',
                'count' => $count,
            ]);
            session()->flash('success_raw', $success);

            if ($request->has('submit-new')) {
                $route = route($this->view . '.create', $campaign);

                return response()->redirectTo($route);
            } elseif ($request->has('submit-update')) {
                $route = route($this->view . '.edit', [$campaign, $new]);

                return response()->redirectTo($route);
            } elseif ($request->has('submit-view')) {
                $route = route($this->view . '.show', [$campaign, $new]);

                return response()->redirectTo($route);
            } elseif ($request->has('submit-copy')) {
                $route = route($this->view . '.create', [$campaign, 'copy' => $new->id]);

                return response()->redirectTo($route);
            } elseif (auth()->user()->new_entity_workflow == 'created') {
                $route = route($this->view . '.show', [$campaign, $new]);

                return response()->redirectTo($route);
            }

            $route = route($this->view . '.index', $campaign);

            return response()->redirectTo($route);
        } catch (\LogicException $exception) {
            $error = str_replace(' ', '_', mb_strtolower($exception->getMessage()));

            return redirect()
                ->back()
                ->withInput()
                ->with('error', __('crud.errors.' . $error));
        }
    }

    /**
     * @return RedirectResponse
     */
    public function show(Campaign $campaign, Relation $relation)
    {
        return redirect()
            ->route('relations.index', $campaign);
    }

    /**
     * @return Application|Factory|View
     *
     * @throws AuthorizationException
     */
    public function edit(Campaign $campaign, Relation $relation)
    {
        $this->authorize('update', $relation->owner);

        $params = [
            'campaign' => $campaign,
            'model' => $relation,
            'relation' => $relation,
            'name' => $this->view,
            'source' => null,
            'langKey' => $this->langKey,
        ];

        return view('entities.pages.relations.full-form.update', $params);
    }

    /**
     * @return JsonResponse|RedirectResponse
     *
     * @throws AuthorizationException
     */
    public function update(StoreRelation $request, Campaign $campaign, Relation $relation)
    {
        $this->authorize('update', $relation->owner);

        // For ajax requests, send back that the validation succeeded, so we can really send the form to be saved.
        if (request()->ajax()) {
            return response()->json(['success' => true]);
        }

        $data = $request->only(['owner_id', 'target_id', 'attitude', 'relation', 'kinship', 'kinship_subtype', 'colour', 'is_pinned', 'two_way', 'visibility_id']);
        $relation = $this->relationService->updateRelation($relation, $data, $request->boolean('unmirror'));

        return redirect()
            ->route('relations.index', $campaign)
            ->with('success', __('entities/relations' . '.update.success', [
                'target' => $relation->target->name,
                'entity' => $relation->owner->name,
            ]));
    }

    public function destroy(Campaign $campaign, Relation $relation)
    {
        $this->authorize('update', $relation->owner);

        $deletedMirror = false;
        if (request()->get('remove_mirrored') === '1' && $relation->isMirrored()) {
            $mirror = $relation->mirror;
            if (! empty($mirror) && auth()->user()->can('relation', [$relation->target, 'delete'])) {
                $mirror->delete();
                $deletedMirror = true;
            }
        }

        if ($deletedMirror === false && $relation->isMirrored()) {
            $relation->mirror?->update([
                'mirror_id' => null,
            ]);
        }

        $relation->delete();

        return redirect()
            ->route('relations.index', $campaign)
            ->with('success', __('entities/relations.destroy.success', [
                'target' => $relation->target->name,
                'entity' => $relation->owner->name,
            ]));
    }
}

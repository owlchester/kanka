<?php

namespace App\Http\Controllers;

use App\Datagrids\Filters\DatagridFilter;
use App\Enums\EntityTypeCode;
use App\Facades\Datagrid;
use App\Models\Bookmark;
use App\Models\Campaign;
use App\Models\EntityType;
use App\Models\Relation;
use App\Services\FilterService;
use App\Traits\BulkControllerTrait;
use App\Traits\CampaignAware;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

abstract class CampaignTableController extends Controller
{
    use BulkControllerTrait;
    use CampaignAware;

    protected string $view;

    /** @var class-string<Bookmark|Relation> */
    protected string $model;

    /** @var class-string<DatagridFilter> */
    protected string $filter;

    protected string $datagridActions;

    protected string $datagridLayout;

    protected ?string $actionRoute = null;

    protected string $langKey;

    public function __construct(
        protected FilterService $filterService,
    ) {}

    public function index(Request $request, Campaign $campaign)
    {
        $this->campaign($campaign);
        $model = new $this->model;
        $name = $route = $this->view;
        $langKey = $this->langKey ?? $name;
        $filter = isset($this->filter) ? new $this->filter : null;
        $filter?->campaign($campaign)->build();
        $bulk = $this->bulkModel($model);
        $datagridActions = new $this->datagridActions;

        $this->filterService->request($request);
        if (method_exists($model, 'explicitFilters')) {
            $this->filterService->model($model)->make($name);
        }

        $base = $model->preparedSelect()->preparedWith()
            ->sort($request->only(['o', 'k']))
            ->distinct();

        if ($this->filterService->hasFilters()) {
            $unfilteredCount = $base->count();
            $models = $base->filter($this->filterService->filters())->paginate();
            $filteredCount = $models->total();
        } else {
            if ($model instanceof Relation) {
                $base->whereHas('owner', fn ($query) => $query->whereNull('entities.archived_at'))
                    ->whereHas('target', fn ($query) => $query->whereNull('entities.archived_at'));
            }
            $models = $base->paginate();
            $unfilteredCount = $filteredCount = $models->count();
        }

        if ((int) $request->query('page', 1) > $models->lastPage()) {
            return redirect()->route($route . '.index', [
                $campaign,
                'page' => $models->lastPage(),
                'k' => $request->query('k'),
                'o' => $request->query('o'),
            ]);
        }

        $data = compact('campaign', 'models', 'name', 'langKey', 'model', 'filter', 'filteredCount', 'unfilteredCount', 'route', 'bulk', 'datagridActions');
        $data['mode'] = 'table';
        if ($model instanceof Bookmark) {
            $type = EntityType::findOrFail(EntityTypeCode::Bookmark->id());
            $data['entityType'] = $type;
            $data['templates'] = collect();

            if ($campaign->boosted()) {
                $data['titleKey'] = Arr::get($campaign->ui_settings, 'sidebar.labels.' . $langKey) ?: $type->plural();
                if ($request->filled('bookmark')) {
                    $bookmark = Bookmark::where('campaign_id', $campaign->id)->find($request->query('bookmark'));
                    if ($bookmark) {
                        $data['bookmark'] = $bookmark;
                        $data['titleKey'] = $bookmark->name;
                    }
                }
            }
        } else {
            $data['singular'] = __('entities.relation');
            $data['titleKey'] = __('sidebar.relations');
        }

        Datagrid::campaign($campaign)
            ->layout($this->datagridLayout)
            ->route($route . '.index', [])
            ->checkboxes(auth()->check());
        if ($this->actionRoute !== null) {
            Datagrid::actionRoute($this->actionRoute);
        }

        if ($request->ajax()) {
            $html = view('layouts.datagrid._table', ['rows' => $models, 'campaign' => $campaign])->render();
            $deletes = view('layouts.datagrid.delete-forms', ['models' => Datagrid::deleteForms(), 'params' => [], 'campaign' => $campaign])->render();

            return response()->json([
                'success' => true,
                'html' => $html,
                'deletes' => $deletes,
            ]);
        }

        return view('cruds.index', $data + ['filterService' => $this->filterService]);
    }
}

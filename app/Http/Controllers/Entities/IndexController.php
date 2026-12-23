<?php

namespace App\Http\Controllers\Entities;

use App\Facades\Domain;
use App\Http\Controllers\Controller;
use App\Http\Middleware\CachedResponse;
use App\Http\Resources\Entities\ExploreResource;
use App\Http\Resources\Entities\TemplateResource;
use App\Http\Resources\EntityTypeResource;
use App\Models\Bookmark;
use App\Models\Campaign;
use App\Models\Entity;
use App\Models\EntityListingPreference;
use App\Models\EntityType;
use App\Services\Entity\ColumnDefinitionService;
use App\Services\Entity\ListingFilterService;
use App\Services\FilterService;
use App\Services\PaginationService;
use App\Traits\Controllers\HasNested;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class IndexController extends Controller
{
    use HasNested;

    protected EntityType $entityType;

    protected Campaign $campaign;

    protected Request $request;

    protected ?EntityListingPreference $preference = null;

    public function __construct(
        protected FilterService $filterService,
        protected ColumnDefinitionService $columnDefinitionService,
        protected PaginationService $paginationService,
    ) {
        $this->middleware([CachedResponse::class]);
    }

    public function index(Request $request, Campaign $campaign, EntityType $entityType, ListingFilterService $listingFilters)
    {
        if (! $entityType->isEnabled()) {
            return redirect()->route('dashboard', $campaign)->with(
                'error_raw',
                __('campaigns/modules.errors.disabled', [
                    'name' => $entityType->plural(),
                    'fix' => '<a href="' . route('campaign.modules', [$campaign, '#' . $entityType->code]) . '" class="text-link">' . __('crud.fix-this-issue') . '</a>',
                ])
            );
        } elseif ($entityType->isStandard() && ! $campaign->enabled($entityType->pluralCode())) {
            return redirect()->route('dashboard', $campaign)->with(
                'error_raw',
                __('campaigns/modules.errors.disabled', [
                    'name' => $entityType->plural(),
                    'fix' => '<a href="' . route('campaign.modules', [$campaign, '#' . $entityType->code]) . '" class="text-link">' . __('crud.fix-this-issue') . '</a>',
                ])
            );
        } elseif ($entityType->isBookmark()) {
            return redirect()->route('bookmarks.index', $campaign);
        }

        $this->entityType = $entityType;
        $this->campaign = $campaign;
        $this->request = $request;

        $this->filterService->request($request)->entityType($entityType)->campaign($campaign);
        if ($this->isParentNavigation()) {
            $this->filterService->ignoring(['parent_id', 'parent_id_option']);
        }
        $this->filterService->build(
            $this->columnDefinitionService->sortableFields($entityType, $campaign)
        );

        $nested = $this->isNested();
        $mode = $this->layoutMode();
        $title = $entityType->plural();

        $parent = null;
        if ($this->isParentNavigation()) {
            $parent = Entity::select([
                'entities.id', 'entities.name', 'entities.type', 'entities.is_private',
                'entities.type_id', 'entities.child_type', 'entities.parent_id', 'entities.entity_id',
                'entities.image_uuid', 'entities.focus_x', 'entities.focus_y',
            ])
                ->inTypes([$entityType->id])->where('id', $request->get('parent_id'))->first();
        }

        $apiParams = [$campaign, $entityType];
        if ($parent) {
            $apiParams['parent_id'] = $parent;
        }
        if ($request->get('_from') === 'bookmark') {
            $apiParams['_from'] = 'bookmark';
            $apiParams['bookmark'] = $request->get('bookmark');
        }
        if ($request->has('bookmark')) {
            $bookmark = Bookmark::where('id', $request->get('bookmark'))->first();
            if ($bookmark) {
                $title = $bookmark->name;
            }
        }

        return view('entities.index.index')
            ->with('campaign', $campaign)
            ->with('entityType', $entityType)
            ->with('mode', $mode)
            ->with('parent', $parent)
            ->with('filterService', $this->filterService)
            ->with('filterConfig', auth()->check() && ! Domain::isCustom()
                ? $listingFilters->campaign($campaign)->entityType($entityType)->configuration($this->filterService->activeFilters())
                : null)
            ->with('nestable', $nested)
            ->with('templates', new Collection)
            ->with('apiParams', $apiParams)
            ->with('title', $title);
    }

    protected function loadTemplates(Campaign $campaign, EntityType $entityType): Collection
    {
        // No valid user, or invalid entity type (ie relations)
        if (auth()->guest()) {
            return new Collection;
        } elseif (! auth()->user()->can('create', [$entityType, $campaign])) {
            return new Collection;
        }

        return Entity::select('id', 'name', 'entity_id', 'child_type', 'type_id')
            ->with('entityType')
            ->templates($entityType->id)
            ->orderBy('name')
            ->get();
    }

    public function api(Request $request, Campaign $campaign, EntityType $entityType)
    {
        if ($entityType->isBookmark()) {
            return redirect()->route('bookmarks.index', $campaign);
        }

        $this->entityType = $entityType;
        $this->campaign = $campaign;
        $this->request = $request;

        $filterService = $this->filterService->request($request)->entityType($entityType)->campaign($campaign)->deferSessionWrite();
        if ($this->isParentNavigation()) {
            $filterService->ignoring(['parent_id', 'parent_id_option']);
        }
        $filterService->build($this->columnDefinitionService->sortableFields($entityType, $campaign));

        // Column definitions
        $columns = $this->columnDefinitionService->columns($entityType, $campaign);
        $relations = $this->columnDefinitionService->relationMap($entityType, $campaign);
        $entityCountRelations = $this->columnDefinitionService->entityCountRelations($entityType, $campaign);

        // User preferences (query once, reuse in isNested/layoutMode)
        $this->preference = null;
        if (auth()->check()) {
            $this->preference = EntityListingPreference::query()->where([
                'user_id' => auth()->id(),
                'campaign_id' => $campaign->id,
                'type_id' => $entityType->id,
            ])->first();
        }
        $preference = $this->preference;
        $columnPreferences = $preference->visible_columns
            ?? $this->columnDefinitionService->defaultVisibleColumns($entityType, $campaign);

        // Tell the resource which columns to serialize
        ExploreResource::withColumns(array_map(fn ($c) => $c['key'], $columns));

        $nested = $this->isNested();
        $layout = $this->layoutMode();
        $perPage = $this->perPageValue();

        $with = $relations;
        // All entity types: nesting uses entities.parent_id
        $with['children'] = fn ($q) => $q->whereNull('archived_at')->with('image');

        $base = Entity::inTypes($entityType->id)
            ->select([
                'entities.id', 'entities.name', 'entities.type', 'entities.is_private', 'entities.entity_id',
                'entities.type_id', 'entities.child_type', 'entities.campaign_id', 'entities.parent_id', 'entities.status_id',
                'entities.image_uuid', 'entities.focus_x', 'entities.focus_y', 'entities.image_path',
            ])
            ->with($with)
            ->withCount(array_merge(
                ['children' => fn ($q) => $q->whereNull('archived_at')],
                $entityCountRelations,
            ))
            ->search($this->filterService->search())
            ->order($this->filterService->order(), $entityType)
            ->when($entityType->isStandard(), fn ($q) => $q->whereHasMorph('child', $entityType->getMiscClass()::class))
            ->distinct();

        $parent = null;
        if ($this->isParentNavigation()) {
            $parent = Entity::select([
                'entities.id', 'entities.name', 'entities.type', 'entities.is_private',
                'entities.type_id', 'entities.child_type', 'entities.parent_id', 'entities.entity_id',
                'entities.image_uuid', 'entities.focus_x', 'entities.focus_y',
            ])
                ->inTypes([$entityType->id])->where('id', $request->get('parent_id'))->first();
            if ($parent) {
                $base->where('entities.parent_id', $request->get('parent_id'));
            }
        }
        $hasListingCriteria = $this->filterService->hasFilters() || $this->filterService->search() !== '';

        if (empty($parent) && $nested && ! $hasListingCriteria) {
            $base->where(function ($query) {
                $query->whereNull('entities.parent_id')
                    ->orWhereDoesntHave('parent');
            });
        }

        $loadError = false;
        $models = null;

        try {
            if ($this->filterService->hasFilters()) {
                $base = $base->filter($this->filterService->filters(), $entityType);
            } else {
                $base = $base->whereNull('entities.archived_at');
            }
            $models = $base->orderBy('entities.name')->paginate($perPage);

            // All children share the same entity type — set it without an extra DB query
            $models->each(function (Entity $entity) use ($entityType): void {
                $entity->children->each(fn (Entity $child) => $child->setRelation('entityType', $entityType));
            });

            $hasClientHeader = $request->headers->has('X-Listing-Client');
            $hasSeqHeader = $request->headers->has('X-Listing-Seq');
            if ($hasClientHeader || $hasSeqHeader) {
                $rawClient = $request->header('X-Listing-Client');
                $rawSeq = $request->header('X-Listing-Seq');
                $validClient = is_string($rawClient) && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $rawClient) === 1;
                $validSeq = is_string($rawSeq) && preg_match('/^[1-9][0-9]{0,11}$/', $rawSeq) === 1;
                if ($validClient && $validSeq) {
                    $filterService->persistSession($rawClient, (int) $rawSeq);
                }
            } else {
                $filterService->persistSession();
            }
        } catch (\Throwable $e) {
            report($e);
            $loadError = true;
        }

        $bookmarkable = $this->filterService->activeFiltersCount() > 0 && auth()->check() && auth()->user()->can('create', [Bookmark::class, $campaign]) && ! $request->has('bookmark');
        $isCustomDomain = Domain::isCustom();
        $filtersPayload = [
            'enabled' => ! $isCustomDomain,
            'values' => auth()->check() && ! $isCustomDomain
                ? Arr::except($this->filterService->activeFilters(), $this->isParentNavigation() ? ['parent_id', 'parent_id_option'] : [])
                : [],
            'count' => $this->filterService->activeFiltersCount(),
            'name' => $this->filterService->single('name'),
            'active' => $hasListingCriteria,
            'urls' => [
                'clear' => route('entities.index', [$campaign, $entityType, 'reset-filter' => true]),
            ],
        ];

        // Children requests only need the entity list and effective filter state — skip the heavy metadata
        if ($request->boolean('children')) {
            return response()->json([
                'error' => $loadError,
                'parent' => $parent ? new ExploreResource($parent) : null,
                'entities' => $models ? ExploreResource::collection($models)->response()->getData(true) : null,
                'bookmarkable' => $bookmarkable,
                'filters' => $filtersPayload,
                'order' => $this->filterService->order(),
            ]);
        }

        $i18n = [
            'fields' => [
                'name' => __('crud.fields.name'),
                'type' => __('crud.fields.type'),
                'is_private' => __('crud.fields.is_private'),
            ],
            'is_private' => __('crud.is_private'),
            'select' => __('crud.select'),
            'selected' => __('datagrids.bulks.selected'),
            'selectAll' => __('general.select_all'),
            'done' => __('general.done'),
            'filters' => __('datagrids.actions.filters'),
            'bookmark' => __('filters.actions.bookmark'),
            'noResults' => __('search.no_results'),
            'templates' => __('entries/archetypes.helpers.how'),
            'actions' => __('crud.actions.actions'),
            'display' => __('datagrids.display.title'),
            'perPage' => __('datagrids.display.per_page'),
            'sortBy' => __('datagrids.display.sort_by'),
            'createdAt' => __('crud.fields.created_at'),
            'updatedAt' => __('crud.fields.updated_at'),
            'clearFilters' => __('datagrids.filters.clear'),
            'flatten' => __('datagrids.modes.flatten'),
            'nest' => __('datagrids.modes.nested'),
            'layout_grid' => __('datagrids.modes.grid'),
            'layout_table' => __('datagrids.modes.table'),
            'nestShort' => __('datagrids.modes_short.nested'),
            'flattenShort' => __('datagrids.modes_short.flatten'),
            'gridShort' => __('datagrids.modes_short.grid'),
            'listShort' => __('datagrids.modes_short.list'),
            'bulkEdit' => __('crud.bulk.actions.edit'),
            'bulkRemove' => __('crud.remove'),
            'bulkPermissions' => __('crud.bulk.actions.permissions'),
            'bulkTemplate' => __('crud.bulk.actions.kits'),
            'bulkTransform' => __('crud.actions.transform'),
            'bulkCopy' => __('crud.actions.copy_to_campaign'),
            'bulkPrint' => __('crud.actions.print'),
            'bulkDelete' => __('crud.remove'),
            'columns' => __('datagrids.columns.title'),
            'resetDefaults' => __('datagrids.columns.reset'),
            'relations' => __('entries/tabs.relations'),
            'inventory' => __('crud.tabs.inventory'),
            'edit' => __('crud.edit'),
            'loadMore' => __('entities/story.actions.load_more'),
            'add' => __('crud.add'),
            'close' => __('crud.actions.close'),
            'findInList' => __('search.lookup.hint_name'),
            'filterSort' => __('mobile.lists.filter_sort'),
            'listSettings' => __('datagrids.display.title'),
            'fromTemplate' => __('entities.creator.modes.archetypes'),
            'advertisement' => __('misc.ads.label'),
            'retry' => __('filters.retry'),
            'loadError' => __('filters.load_error'),
        ];

        return response()->json([
            'error' => $loadError,
            'parent' => $parent ? new ExploreResource($parent) : null,
            'entities' => $models ? ExploreResource::collection($models)->response()->getData(true) : null,
            'nested' => $nested,
            'i18n' => $i18n,
            'bookmarkable' => $bookmarkable,
            'entityType' => new EntityTypeResource($entityType),
            'templates' => TemplateResource::collection($this->loadTemplates($campaign, $entityType)),
            'permissions' => auth()->check() ? [
                'create' => auth()->user()->can('create', [$entityType, $campaign]),
                'delete' => auth()->user()->can('deleteEntities', [$entityType, $campaign]),
                'template' => auth()->user()->can('useTemplates', $campaign),
                'admin' => auth()->user()->can('admin', $campaign),
            ] : null,
            'features' => [
                'inventories' => $campaign->enabled('inventories'),
            ],
            'urls' => [
                'create' => $entityType->createRoute($campaign),
                'batch' => route('bulk.batch', [$campaign, $entityType]),
                'template' => route('bulk.templates', [$campaign, $entityType]),
                'transform' => route('bulk.transform', [$campaign, $entityType]),
                'permissions' => route('bulk.permissions', [$campaign, $entityType]),
                'copy' => route('bulk.copy-to-campaign', [$campaign, $entityType]),
                'delete' => route('bulk.delete', [$campaign, $entityType]),
                'print' => route('bulk.print', [$campaign, $entityType]),
                'bookmark' => route('filters.modal_form', [$campaign, $entityType]),
                'preferences' => $isCustomDomain ? null : route('entities.listing-preferences.update', [$campaign, $entityType]),
                'preferencesReset' => $isCustomDomain ? null : route('entities.listing-preferences.destroy', [$campaign, $entityType]),
            ],
            'csrf' => csrf_token(),
            'filters' => $filtersPayload,
            'order' => $this->filterService->order(),
            'columns' => $columns,
            'columnPreferences' => $columnPreferences,
            'ads' => [
                'enabled' => $this->showAds($campaign),
                'frequency' => 10,
            ],
            'preferences' => [
                'layout' => $preference?->layout,
                'nested' => $preference?->nested,
                'per_page' => $perPage,
            ],
            'subscription' => [
                'isSubscriber' => auth()->check() && auth()->user()->isSubscriber(),
                'url' => route('datagrids.subscription'),
            ],
            'perPageOptions' => $isCustomDomain ? $this->paginationService->guestOptions() : $this->paginationService->options(),
            'subscriberPerPageOptions' => $isCustomDomain ? [] : $this->paginationService->subscriberOnlyOptions(),
            'emptyState' => [
                'title' => __('lists.empty.title', ['plural' => strtolower($entityType->plural())]),
                'helper' => __($entityType->pluralCode() . '.lists.empty'),
                'docsUrl' => 'https://docs.kanka.io/en/latest/entries/' . Str::replace('_', '-', $entityType->isAttributeTemplate() ? 'property-kits' : $entityType->pluralCode()) . '.html',
                'publicUrl' => Domain::toFront('campaigns'),
                'learn' => __('lists.actions.learn'),
                'public' => __('lists.actions.public'),
            ],
        ]);
    }

    protected function isParentNavigation(): bool
    {
        return $this->request->has('parent_id')
            && ($this->request->boolean('children') || ! $this->request->has('parent_id_option'));
    }

    protected function showAds(Campaign $campaign): bool
    {
        if (! config('ads.nitro.enabled')) {
            return false;
        }
        if (request()->has('_showads')) {
            return true;
        }
        if (auth()->check()) {
            $user = auth()->user();
            if ($user->isSubscriber()) {
                return false;
            }
            if ($user->created_at->diffInHours(now()) < 24) {
                return false;
            }
        }

        return ! $campaign->boosted();
    }

    /**
     * Determine if the current layout should be nested or not
     */
    protected function isNested(): bool
    {
        if (! $this->entityType->isNested()) {
            return false;
        }

        $key = $this->entityType->code . '_nested';

        // URL override
        if ($this->request->has('n')) {
            return $this->saveNested($key);
        }

        // Check preferences table
        if ($this->preference && $this->preference->nested !== null) {
            return $this->preference->nested;
        }

        // Fallback to session for guests
        if (auth()->guest()) {
            return (bool) Session::get($key, true);
        }

        return true;
    }

    /**
     * Determine if the current layout should be grid or table
     */
    protected function layoutMode(): string
    {
        $key = $this->entityType->code . '_layout';

        if ($this->request->has('m') && in_array($this->request->get('m'), ['grid', 'table'])) {
            $new = $this->request->get('m', 'grid');

            if (auth()->guest()) {
                Session::put($key, $new);
            } else {
                $settings = auth()->user()->settings;
                if (auth()->check() && Arr::get($settings, $key) != $new) {
                    $settings = auth()->user()->settings;
                    if ($new === 'grid') {
                        unset($settings[$key]);
                    } else {
                        $settings[$key] = 'table';
                    }
                    auth()->user()->settings = $settings;
                    auth()->user()->updateQuietly();
                }
            }

            return $new;
        }

        // Check preferences table
        if ($this->preference && $this->preference->layout !== null) {
            return $this->preference->layout;
        }

        if (auth()->guest()) {
            return Session::get($key, 'grid');
        }

        return Arr::get(auth()->user()->settings, $key, 'grid');
    }

    protected function perPageValue(): int
    {
        $allowed = $this->paginationService->options();
        $subscriberOnly = $this->paginationService->subscriberOnlyOptions();
        $isSubscriber = auth()->user()?->isSubscriber() ?? false;
        $default = 25;

        $cap = function (int $value) use ($subscriberOnly, $isSubscriber, $default): int {
            if (in_array($value, $subscriberOnly) && ! $isSubscriber) {
                return $default;
            }

            return $value;
        };

        // URL override (e.g. from pagination links)
        if ($this->request->has('pp')) {
            $pp = (int) $this->request->get('pp');
            if (in_array($pp, $allowed)) {
                return $cap($pp);
            }
        }

        // Preference
        if ($this->preference && in_array($this->preference->per_page, $allowed)) {
            return $cap($this->preference->per_page);
        }

        return $default;
    }
}

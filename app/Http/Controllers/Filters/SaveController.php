<?php

namespace App\Http\Controllers\Filters;

use App\Http\Controllers\Controller;
use App\Models\Bookmark;
use App\Models\Campaign;
use App\Models\EntityType;
use App\Services\Bookmarks\RoutingService;
use App\Services\Campaign\Sidebar\SetupService;
use App\Services\Entity\ListingFilterService;
use App\Services\FilterService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SaveController extends Controller
{
    public function __construct(
        protected FilterService $filterService,
        protected RoutingService $routingService,
        protected SetupService $sidebarService,
        protected ListingFilterService $listingFilterService)
    {
        $this->middleware(['auth']);
    }

    protected function render(Request $request, Campaign $campaign, EntityType $entityType)
    {
        $validated = $request->validate([
            'm' => ['nullable', 'string', 'in:grid,table'],
            'filters' => ['nullable', 'string', 'max:4000'],
        ]);
        $mode = $validated['m'] ?? '';
        $parents = $this->sidebarService->campaign($campaign)->availableParents();
        $filters = $this->resolveFilters($request, $campaign, $entityType, $validated['filters'] ?? null);

        return view('filters.save_form')
            ->with('campaign', $campaign)
            ->with('entityType', $entityType)
            ->with('parents', $parents)
            ->with('mode', $mode)
            ->with('filters', $filters);
    }

    public function save(Request $request, Campaign $campaign, EntityType $entityType)
    {
        $this->authorize('create', [Bookmark::class, $campaign]);
        if ($request->ajax()) {
            return response()->json(['success' => true]);
        }

        // Check limit
        if (Bookmark::count() >= config('limits.campaigns.bookmarks') && ! $campaign->boosted()) {
            return redirect()->back()->withErrors(__('filters.bookmark.premium'));
        }

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:191'],
            'icon' => ['nullable', 'string', 'max:191'],
            'm' => ['nullable', 'string', 'in:grid,table'],
            'filters' => ['nullable', 'string', 'max:4000'],
        ]);

        $filterQuery = $this->resolveFilters($request, $campaign, $entityType, $validated['filters'] ?? null);
        $mode = $validated['m'] ?? '';

        $filters = $entityType->isCustom()
            ? $filterQuery
            : 'm=' . $mode . '&' . $filterQuery;

        $bookmark = new Bookmark;
        $bookmark->campaign_id = $campaign->id;
        $bookmark->name = ! empty($validated['name'])
            ? $validated['name']
            : __('filters.bookmark.name', ['module' => $entityType->plural()]);
        $bookmark->icon = $validated['icon'] ?? null;
        $bookmark->entity_type_id = $entityType->id;
        $bookmark->filters = $filters;
        $bookmark->parent = $entityType->isCustom() ? null : $entityType->pluralCode();
        $bookmark->save();

        $route = $this->routingService->campaign($campaign)->bookmark($bookmark)->url();

        return redirect()->to($route)->withSuccess(__('filters.bookmark.success'));
    }

    protected function resolveFilters(
        Request $request,
        Campaign $campaign,
        EntityType $entityType,
        ?string $explicitSnapshot = null,
    ): string {
        $service = $this->filterService->entityType($entityType)->campaign($campaign);

        if ($request->has('filters')) {
            $snapshot = $explicitSnapshot ?? '';
            parse_str($snapshot, $parsed);
            $normalized = $this->validateSnapshotFields(
                is_array($parsed) ? $parsed : [],
                $campaign,
                $entityType,
            );
            $service->session(false)->options($normalized)->build();

            return $service->clipboardFilters();
        }

        $service->build();

        return $service->clipboardFilters();
    }

    /**
     * Validate and normalize an explicit filter snapshot against the module's field schema.
     *
     * @param  array<mixed>  $parsed
     * @return array<string, string|array<int, string>>
     */
    protected function validateSnapshotFields(array $parsed, Campaign $campaign, EntityType $entityType): array
    {
        $presenceValues = [];
        foreach ($parsed as $key => $value) {
            if (is_string($key)) {
                $presenceValues[$key] = true;
            }
        }
        $config = $this->listingFilterService->campaign($campaign)->entityType($entityType)->configuration($presenceValues);
        $schema = collect($config['fields'])->keyBy('field');
        $secondaryFields = $schema->filter(fn (array $field) => ! empty($field['secondary']))
            ->keyBy('secondary');

        $normalized = [];

        foreach ($parsed as $key => $value) {
            if (! is_string($key)) {
                throw ValidationException::withMessages(['filters' => __('validation.array', ['attribute' => 'filters'])]);
            }

            if (str_ends_with($key, '_option')) {
                $baseKey = substr($key, 0, -7);
                $field = $schema->get($baseKey);
                if (! $field) {
                    continue;
                }
                if (! is_scalar($value) || $value === '') {
                    throw ValidationException::withMessages(['filters' => __('validation.string', ['attribute' => $key])]);
                }
                $option = (string) $value;
                $allowedOperators = array_keys($field['operators'] ?? []);
                if (! in_array($option, $allowedOperators, true)) {
                    throw ValidationException::withMessages(['filters' => __('validation.in', ['attribute' => $key])]);
                }
                $normalized[$key] = $option;

                continue;
            }

            if ($secondaryFields->has($key)) {
                $parentField = $secondaryFields->get($key);
                if (! is_scalar($value)) {
                    throw ValidationException::withMessages(['filters' => __('validation.string', ['attribute' => $key])]);
                }
                $str = trim((string) $value);
                if ($str === '') {
                    continue;
                }
                if (($parentField['type'] ?? 'text') === 'date' && ! $this->isValidCalendarDate($str)) {
                    throw ValidationException::withMessages(['filters' => __('validation.date', ['attribute' => $key])]);
                }
                $normalized[$key] = $str;

                continue;
            }

            $field = $schema->get($key);
            if (! $field) {
                continue;
            }

            $type = $field['type'] ?? 'text';
            if ($type === 'lookup' && ! empty($field['multiple'])) {
                if (! is_array($value)) {
                    throw ValidationException::withMessages(['filters' => __('validation.array', ['attribute' => $key])]);
                }
                $ids = [];
                foreach ($value as $item) {
                    if (! is_scalar($item)) {
                        throw ValidationException::withMessages(['filters' => __('validation.integer', ['attribute' => $key])]);
                    }
                    $str = trim((string) $item);
                    if ($str === '') {
                        continue;
                    }
                    if (! ctype_digit($str) || (int) $str <= 0) {
                        throw ValidationException::withMessages(['filters' => __('validation.integer', ['attribute' => $key])]);
                    }
                    $ids[] = $str;
                }
                if ($ids !== []) {
                    $normalized[$key] = array_values(array_unique($ids));
                }

                continue;
            }

            if ($type === 'status') {
                $items = is_array($value) ? $value : [$value];
                $statuses = [];
                foreach ($items as $item) {
                    if (! is_scalar($item)) {
                        throw ValidationException::withMessages(['filters' => __('validation.string', ['attribute' => $key])]);
                    }
                    $str = trim((string) $item);
                    if ($str === '') {
                        continue;
                    }
                    if ($str !== 'none' && ! ctype_digit($str) && ! preg_match('/^deleted:\d+$/', $str)) {
                        throw ValidationException::withMessages(['filters' => __('validation.in', ['attribute' => $key])]);
                    }
                    $statuses[] = $str;
                }
                if ($statuses !== []) {
                    $normalized[$key] = array_values(array_unique($statuses));
                }

                continue;
            }

            if (! is_scalar($value)) {
                throw ValidationException::withMessages(['filters' => __('validation.string', ['attribute' => $key])]);
            }

            $str = trim((string) $value);
            if ($str === '') {
                continue;
            }

            if ($type === 'lookup') {
                if (! ctype_digit($str) || (int) $str <= 0) {
                    throw ValidationException::withMessages(['filters' => __('validation.integer', ['attribute' => $key])]);
                }
            } elseif ($type === 'boolean') {
                if (! in_array($str, ['0', '1'], true)) {
                    throw ValidationException::withMessages(['filters' => __('validation.in', ['attribute' => $key])]);
                }
            } elseif ($type === 'archived') {
                if ($str !== '1') {
                    throw ValidationException::withMessages(['filters' => __('validation.in', ['attribute' => $key])]);
                }
            } elseif ($type === 'date') {
                if (! $this->isValidCalendarDate($str)) {
                    throw ValidationException::withMessages(['filters' => __('validation.date', ['attribute' => $key])]);
                }
            }

            $normalized[$key] = $str;
        }

        // Enforce presence and prerequisite consistency just like activeValues().
        foreach ($schema as $key => $field) {
            $option = $normalized[$key . '_option'] ?? null;
            if (in_array($option, ['none', 'not_empty'], true)) {
                unset($normalized[$key]);
            } elseif (! isset($normalized[$key])) {
                unset($normalized[$key . '_option']);
            }
        }
        if (! isset($normalized['attribute_name']) || str_starts_with((string) $normalized['attribute_name'], '!')) {
            unset($normalized['attribute_value']);
        }

        return $normalized;
    }

    protected function isValidCalendarDate(string $value): bool
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches)) {
            return false;
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
    }
}

<?php

namespace App\Services;

use App\Http\Middleware\ConditionalStartSession;
use App\Models\Location;
use App\Models\MiscModel;
use App\Traits\CampaignAware;
use App\Traits\EntityTypeAware;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class FilterService
{
    use CampaignAware, EntityTypeAware;

    private const int MAX_TRACKED_CLIENTS = 16;

    /** @var array The filters as saved in the session */
    protected array $filters = [];

    /** @var array|null The order as saved in the session */
    protected ?array $order = [];

    /** @var array The request data */
    protected array $data = [];

    /** @var string The index crud for session keys */
    protected string $crud = '';

    /** @var string Search option */
    protected string $search = '';

    /** @var bool If the filters are stored in the session */
    protected bool $session = true;

    /** @var bool Whether to write resolved filters/order back to the session */
    protected bool $persistSession = true;

    /** @var string Resolved filter session key for deferred writes */
    protected ?string $filterSessionKey = null;

    /** @var string Resolved order session key for deferred writes */
    protected ?string $orderSessionKey = null;

    /** @var string Sequence session key for concurrent live filter edits */
    protected ?string $sequenceSessionKey = null;

    /** @var string Sequence session key for concurrent live sort edits */
    protected ?string $orderSequenceSessionKey = null;

    /** @var Request The request object */
    protected Request $request;

    protected bool $hasRequest = false;

    /** @var array Keys excluded from filter persistence (navigation params) */
    protected array $ignored = [];

    /** @var Model|MiscModel|Location The entity sub model */
    protected Model|MiscModel|Location $model;

    public function request(Request $request): self
    {
        $this->request = $request;
        $this->data = $request->all();
        $this->hasRequest = true;
        $this->ignored = [];

        return $this;
    }

    public function options(array $data): self
    {
        $this->data = $data;

        return $this;
    }

    /**
     * Mark keys as navigation-only so they are not persisted to the filter session.
     *
     * @param  string[]  $keys
     */
    public function ignoring(array $keys): self
    {
        $this->ignored = $keys;

        return $this;
    }

    /**
     * @throws \Exception
     */
    public function model(Model $model): self
    {
        if (! method_exists($model, 'getFilterableColumns')) {
            throw new \Exception(
                'Model ' . $model . ' doesn\'t implement the Filterable trait.',
            );
        }
        $this->model = $model;

        return $this;
    }

    public function build(array $sortableColumns = [])
    {
        $this->crud = $this->entityType->id . '-' . $this->campaign->id;

        $orderFields = array_unique(
            array_merge(['name', 'type', 'is_private', 'created_at', 'updated_at'], $sortableColumns),
        );

        $baseFilters = [
            'name',
            'type',
            'is_private',
            'status_id',
            'parent_id',
            'template',
            'tag_id',
            'tags',
            'locations',
            'has_image',
            'has_posts',
            'has_entry',
            'has_entity_files',
            'has_attributes',
            'has_character_sheet',
            'created_by',
            'updated_by',
            'attribute_name',
            'attribute_value',
            'connection_target',
            'connection_name',
            'archived',
        ];

        // Merge entity-type-specific filterable columns
        if ($this->entityType->isStandard()) {
            $model = $this->entityType->getClass();
            if (method_exists($model, 'getFilterableColumns')) {
                $baseFilters = array_unique(
                    array_merge($baseFilters, $model->getFilterableColumns()),
                );
            }
        }

        $this->prepareFilters($baseFilters)
            ->prepareOrder($orderFields)
            ->prepareSearch();
    }

    public function persistSession(?string $clientId = null, ?int $seq = null): self
    {
        if (! $this->session) {
            return $this;
        }

        if ($this->isStatelessRequest()) {
            if ($this->filterSessionKey !== null) {
                session()->put($this->filterSessionKey, $this->filters);
            }
            if ($this->orderSessionKey !== null) {
                session()->put($this->orderSessionKey, $this->order ?? []);
            }

            return $this;
        }

        $session = session()->driver();
        $sessionId = $session->getId();
        Cache::lock($this->cacheLockKey($sessionId), 5)->block(5, function () use ($session, $sessionId, $clientId, $seq): void {
            $cacheKey = $this->cacheStateKey($sessionId);
            $cacheEntry = Cache::get($cacheKey);
            if (! is_array($cacheEntry)) {
                $cacheEntry = ['keys' => []];
            }
            $keys = is_array($cacheEntry['keys'] ?? null) ? $cacheEntry['keys'] : [];

            $handler = $session->getHandler();
            $committed = $this->readCommittedSession($handler->read($sessionId));
            $hasCommitted = $committed !== null;
            $committedData = $committed ?? [];

            $clientKey = $clientId !== null && $clientId !== '' ? $clientId : null;

            $resolveCommitted = function (string $key, array $default = []) use ($keys, $hasCommitted, $committedData, $session): array {
                $cached = $keys[$key] ?? null;
                $sessionHas = $session->has($key);
                $sessionVal = $session->get($key, $default);
                $sessionArray = is_array($sessionVal) ? $sessionVal : $default;

                if (is_array($cached) && array_key_exists('value', $cached)) {
                    $cachedVal = is_array($cached['value']) ? $cached['value'] : $default;
                    if ($sessionHas) {
                        $sessionVer = $session->get($key . ':ver');
                        $sessionSig = $session->get($key . ':sig');
                        $sessionHash = $this->stateHash($sessionArray);

                        $isSignedFilterState = is_int($sessionVer) && is_string($sessionSig) && $sessionSig === $sessionHash;
                        $isPreMigrationSnapshot = $sessionVer === null && $sessionSig === null
                            && isset($cached['initial_sig']) && $cached['initial_sig'] === $sessionHash;

                        if (! $isSignedFilterState && ! $isPreMigrationSnapshot) {
                            return $sessionArray;
                        }
                    }

                    return $cachedVal;
                }

                if ($hasCommitted && array_key_exists($key, $committedData) && is_array($committedData[$key])) {
                    return $committedData[$key];
                }

                return $sessionArray;
            };

            $writeKeyToCacheAndSession = function (string $key, array $value) use (&$keys, $session): void {
                $prev = is_array($keys[$key] ?? null) ? $keys[$key] : [];
                $nextVer = ((int) ($prev['ver'] ?? 0)) + 1;
                $initialSig = $prev['initial_sig'] ?? null;
                if ($prev === [] && $session->has($key) && is_array($session->get($key)) && $session->get($key . ':sig') === null) {
                    $initialSig = $this->stateHash($session->get($key));
                }
                $sig = $this->stateHash($value);

                $keys[$key] = [
                    'ver' => $nextVer,
                    'value' => $value,
                    'initial_sig' => $initialSig,
                ];
                $session->put($key, $value);
                $session->put($key . ':ver', $nextVer);
                $session->put($key . ':sig', $sig);
            };

            $restoreKeyToSession = function (string $key, array $value) use ($keys, $session): void {
                $ver = $keys[$key]['ver'] ?? null;
                $session->put($key, $value);
                if ($ver !== null) {
                    $session->put($key . ':ver', $ver);
                    $session->put($key . ':sig', $this->stateHash($value));
                }
            };

            if ($this->filterSessionKey !== null) {
                $committedFilters = $resolveCommitted($this->filterSessionKey, []);
                $committedWatermarks = $this->sequenceSessionKey !== null
                    ? $resolveCommitted($this->sequenceSessionKey, [])
                    : [];

                if ($seq !== null && $clientKey !== null && $this->sequenceSessionKey !== null && $this->isStaleClientSequence($committedWatermarks, $clientKey, $seq)) {
                    $restoreKeyToSession($this->filterSessionKey, $committedFilters);
                    $restoreKeyToSession($this->sequenceSessionKey, $committedWatermarks);
                } else {
                    $writeKeyToCacheAndSession($this->filterSessionKey, $this->filters);
                    if ($seq !== null && $clientKey !== null && $this->sequenceSessionKey !== null) {
                        $nextWatermarks = $this->recordClientSequence($committedWatermarks, $clientKey, $seq);
                        $writeKeyToCacheAndSession($this->sequenceSessionKey, $nextWatermarks);
                    }
                }
            }

            if ($this->orderSessionKey !== null) {
                $committedOrder = $resolveCommitted($this->orderSessionKey, []);
                $committedOrderWatermarks = $this->orderSequenceSessionKey !== null
                    ? $resolveCommitted($this->orderSequenceSessionKey, [])
                    : [];

                if ($seq !== null && $clientKey !== null && $this->orderSequenceSessionKey !== null && $this->isStaleClientSequence($committedOrderWatermarks, $clientKey, $seq)) {
                    $restoreKeyToSession($this->orderSessionKey, $committedOrder);
                    $restoreKeyToSession($this->orderSequenceSessionKey, $committedOrderWatermarks);
                } else {
                    $writeKeyToCacheAndSession($this->orderSessionKey, $this->order ?? []);
                    if ($seq !== null && $clientKey !== null && $this->orderSequenceSessionKey !== null) {
                        $nextOrderWatermarks = $this->recordClientSequence($committedOrderWatermarks, $clientKey, $seq);
                        $writeKeyToCacheAndSession($this->orderSequenceSessionKey, $nextOrderWatermarks);
                    }
                }
            }

            $cacheEntry['keys'] = $keys;
            Cache::put($cacheKey, $cacheEntry, now()->addMinutes(max(60, (int) config('session.lifetime', 120))));
        });

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readCommittedSession(mixed $raw): ?array
    {
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $data = config('session.serialization') === 'json'
            ? json_decode($raw, true)
            : @unserialize($raw);

        return is_array($data) ? $data : null;
    }

    private function isStatelessRequest(): bool
    {
        return $this->hasRequest
            && $this->request->attributes->get(ConditionalStartSession::STATELESS_ATTRIBUTE) === true;
    }

    private function cacheStateKey(string $sessionId): string
    {
        return 'filter-service-state:' . sha1($sessionId . '|' . $this->crud);
    }

    private function cacheLockKey(string $sessionId): string
    {
        return 'filter-session:' . sha1($sessionId . '|' . $this->crud);
    }

    private function stateHash(array $value): string
    {
        return sha1(serialize($value));
    }

    private function normalizeClientKey(string $clientKey): string
    {
        return 'c:' . $clientKey;
    }

    private function readVersionedState(string $key, array $default = []): array
    {
        $session = session()->driver();
        $hasSession = $session->has($key);
        $sessionVal = $session->get($key, $default);
        $sessionArray = is_array($sessionVal) ? $sessionVal : $default;

        if ($this->isStatelessRequest()) {
            return $sessionArray;
        }

        $sessionId = $session->getId();
        $cacheEntry = Cache::get($this->cacheStateKey($sessionId));
        $cached = is_array($cacheEntry) ? ($cacheEntry['keys'][$key] ?? null) : null;
        if (is_array($cached) && array_key_exists('value', $cached)) {
            $cachedVal = is_array($cached['value']) ? $cached['value'] : $default;
            if ($hasSession) {
                $sessionVer = $session->get($key . ':ver');
                $sessionSig = $session->get($key . ':sig');
                $sessionHash = $this->stateHash($sessionArray);

                $isSignedFilterState = is_int($sessionVer) && is_string($sessionSig) && $sessionSig === $sessionHash;
                $isPreMigrationSnapshot = $sessionVer === null && $sessionSig === null
                    && isset($cached['initial_sig']) && $cached['initial_sig'] === $sessionHash;

                if (! $isSignedFilterState && ! $isPreMigrationSnapshot) {
                    return $sessionArray;
                }
            }

            return $cachedVal;
        }

        return $sessionArray;
    }

    private function writeVersionedState(string $key, array $value): void
    {
        $session = session()->driver();
        if ($this->isStatelessRequest()) {
            $session->put($key, $value);

            return;
        }

        $sessionId = $session->getId();

        Cache::lock($this->cacheLockKey($sessionId), 5)->block(5, function () use ($session, $sessionId, $key, $value): void {
            $cacheKey = $this->cacheStateKey($sessionId);
            $cacheEntry = Cache::get($cacheKey);
            if (! is_array($cacheEntry)) {
                $cacheEntry = ['keys' => []];
            }
            $keys = is_array($cacheEntry['keys'] ?? null) ? $cacheEntry['keys'] : [];
            $prev = is_array($keys[$key] ?? null) ? $keys[$key] : [];
            $nextVer = ((int) ($prev['ver'] ?? 0)) + 1;
            $initialSig = $prev['initial_sig'] ?? null;
            if ($prev === [] && $session->has($key) && is_array($session->get($key)) && $session->get($key . ':sig') === null) {
                $initialSig = $this->stateHash($session->get($key));
            }
            $sig = $this->stateHash($value);

            $keys[$key] = [
                'ver' => $nextVer,
                'value' => $value,
                'initial_sig' => $initialSig,
            ];
            $cacheEntry['keys'] = $keys;
            Cache::put($cacheKey, $cacheEntry, now()->addMinutes(max(60, (int) config('session.lifetime', 120))));

            $session->put($key, $value);
            $session->put($key . ':ver', $nextVer);
            $session->put($key . ':sig', $sig);
        });
    }

    private function isStaleClientSequence(mixed $watermarks, string $clientKey, int $seq): bool
    {
        if (! is_array($watermarks)) {
            return false;
        }

        $normalized = $this->normalizeClientKey($clientKey);
        if (array_key_exists($normalized, $watermarks)) {
            return $seq <= (int) $watermarks[$normalized];
        }
        if (array_key_exists($clientKey, $watermarks)) {
            return $seq <= (int) $watermarks[$clientKey];
        }

        return false;
    }

    /**
     * @return array<string, int>
     */
    private function recordClientSequence(mixed $watermarks, string $clientKey, int $seq): array
    {
        $map = [];
        if (is_array($watermarks)) {
            foreach ($watermarks as $key => $value) {
                if ((is_string($key) || is_int($key)) && is_numeric($value)) {
                    $rawKey = (string) $key;
                    $mapKey = str_starts_with($rawKey, 'c:') ? $rawKey : $this->normalizeClientKey($rawKey);
                    $map[$mapKey] = (int) $value;
                }
            }
        }
        $targetKey = $this->normalizeClientKey($clientKey);
        unset($map[$targetKey]);
        $map[$targetKey] = $seq;
        if (count($map) > self::MAX_TRACKED_CLIENTS) {
            $map = array_slice($map, -self::MAX_TRACKED_CLIENTS, null, true);
        }

        return $map;
    }

    protected function isCleanRequest(): bool
    {
        if (! $this->hasRequest) {
            return false;
        }

        $value = $this->request->get('_clean');
        if (is_bool($value)) {
            return $value;
        }
        if (! is_scalar($value)) {
            return false;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true'], true);
    }

    public function deferSessionWrite(bool $defer = true): self
    {
        $this->persistSession = ! $defer;

        return $this;
    }

    public function make(string $crud)
    {
        $this->crud = isset($this->campaign)
            ? $crud . '-' . $this->campaign->id
            : $crud;

        $this->prepareFilters($this->model->getFilterableColumns()) // @phpstan-ignore-line
            ->prepareOrder($this->model->sortableColumns()) // @phpstan-ignore-line
            ->prepareSearch();
    }

    /**
     * Prepare the filters
     */
    protected function prepareFilters(array $availableFilters = []): self
    {
        // No point in doing any work if the model has no fields to filter.
        if (empty($availableFilters)) {
            return $this;
        }

        // Load the filters from the session if we're revisiting a page
        $sessionKey = 'filterService-filter-' . $this->crud;
        $sequenceKey = 'filterService-seq-' . $this->crud;
        if (
            $this->hasRequest &&
            $this->request->get('_from', false) == 'bookmark'
        ) {
            $sessionKey .= '-bookmark';
            $sequenceKey .= '-bookmark';
        }
        $this->sequenceSessionKey = $sequenceKey;
        $this->orderSequenceSessionKey = 'filterService-order-seq-' . $this->crud;
        $this->filters = Arr::except(
            $this->sessionLoad($sessionKey),
            $this->ignored,
        );
        $this->stripLegacyOptionOnlyFilters();

        // If the request has _clean, we only want filters that are set in the url
        if ($this->isCleanRequest()) {
            $this->filters = [];
        }

        foreach (
            [
                'tags',
                'locations',
                'participants',
                'organisations',
                'races',
                'families',
                'creators',
            ] as $key
        ) {
            $this->checkFilterData($key, $availableFilters);
        }

        // If we have data but no "tags" array, it's empty
        if (
            ! empty($this->data) &&
            in_array('tags', $availableFilters) &&
            ! isset($this->data['tags'])
        ) {
            // Not calling from a page or order result, we can junk the filters
            if (empty($this->data['page']) && empty($this->data['order']) && empty($this->data['k'])) {
                unset($this->data['tags']);
            }
        }
        // If we have data but no "locations" array, it's empty
        if (
            ! empty($this->data) &&
            in_array('locations', $availableFilters) &&
            ! isset($this->data['locations'])
        ) {
            // Not calling from a page or order result, we can junk the filters
            if (empty($this->data['page']) && empty($this->data['order']) && empty($this->data['k'])) {
                unset($this->data['locations']);
            }
        }

        // If we have data but no "organisations" array, it's empty
        if (
            ! empty($this->data) &&
            in_array('organisations', $availableFilters) &&
            ! isset($this->data['organisations'])
        ) {
            // Not calling from a page or order result, we can junk the filters
            if (empty($this->data['page']) && empty($this->data['order']) && empty($this->data['k'])) {
                unset($this->data['organisations']);
            }
        }

        // If we have data but no "races" array, it's empty
        if (
            ! empty($this->data) &&
            in_array('races', $availableFilters) &&
            ! isset($this->data['races'])
        ) {
            // Not calling from a page or order result, we can junk the filters
            if (empty($this->data['page']) && empty($this->data['order']) && empty($this->data['k'])) {
                unset($this->data['races']);
            }
        }

        // If we have data but no "families" array, it's empty
        if (
            ! empty($this->data) &&
            in_array('families', $availableFilters) &&
            ! isset($this->data['families'])
        ) {
            // Not calling from a page or order result, we can junk the filters
            if (empty($this->data['page']) && empty($this->data['order']) && empty($this->data['k'])) {
                unset($this->data['families']);
            }
        }

        // Convert legacy tag_id to tags[] so it is treated like a normal tag filter
        if (isset($this->data['tag_id']) && in_array('tags', $availableFilters)) {
            $this->data['tags'] = array_merge(
                is_array($this->data['tags'] ?? null) ? $this->data['tags'] : [],
                [(int) $this->data['tag_id']],
            );
            unset($this->data['tag_id']);
        }

        // Don't support the old tags, force using tags[]
        if (isset($this->data['tags']) && ! is_array($this->data['tags'])) {
            unset($this->data['tags']);
        }

        foreach ($this->data as $key => $value) {
            if (in_array($key, $this->ignored)) {
                continue;
            }
            if (in_array($key, $availableFilters)) {
                // Update the value we have in the session.
                // But skip empty arrays (typically when sending `families[]=`
                if ($value === [0 => null]) {
                    $value = null;
                }
                $this->filters[$key] = $value;

                continue;
            }

            // Or if it's the _option of a filter
            if (Str::endsWith($key, '_option')) {
                $stripedKey = Str::before($key, '_option');
                if (in_array($stripedKey, ['family_id', 'race_id'], true) && ! array_key_exists($stripedKey, $this->data)) {
                    continue;
                }
                if (in_array($stripedKey, $availableFilters)) {
                    // Update the value we have in the session.
                    $this->filters[$key] = $value;

                    continue;
                }
            }
        }

        // Foreign keys that are not set might have been cleared. If so, remove them from the filters.
        // However, only do this if not ordering or changing pages, and not doing a clean reset.
        $isClean = $this->isCleanRequest();
        if (
            ! $isClean &&
            ! empty($this->data) &&
            ! array_key_exists('order', $this->data) &&
            ! array_key_exists('k', $this->data) &&
            ! array_key_exists('page', $this->data)
        ) {
            foreach ($availableFilters as $filter) {
                if (in_array($filter, $this->ignored)) {
                    continue;
                }
                if (
                    ! isset($this->data[$filter]) &&
                    (Str::endsWith($filter, '_id') || in_array($filter, ['created_by', 'updated_by']))
                ) {
                    $this->filters[$filter] = null;
                }
            }
        }

        // Reset the filters if requested, before saving it to the session.
        if (Arr::has($this->data, 'reset-filter')) {
            $this->filters = [];
        }

        $this->stripLegacyOptionOnlyFilters();
        $this->filterSessionKey = $sessionKey;

        // Save the new data into the session
        if ($this->persistSession) {
            $this->sessionSave($sessionKey, $this->filters);
        }

        return $this;
    }

    /**
     * Prepare the Order By data
     *
     * @property array $availableFields
     */
    protected function prepareOrder(array $availableFields = []): self
    {
        // Get all the posted data. We need to see if any of it is part of a filter.
        $field = Arr::get($this->data, 'order');
        $direction = Arr::get($this->data, 'desc');

        $sessionKey = 'filterService-order-' . $this->crud;
        $this->order = $this->session ? $this->readVersionedState($sessionKey, []) : [];

        // Validate that the session's saved order field is still valid
        if (! empty($this->order) && ! empty($availableFields)) {
            $sessionField = array_key_first($this->order);
            if (! in_array($sessionField, $availableFields)) {
                $this->order = [];
            }
        }

        if (! empty($field) && is_string($field)) {
            if ($field === 'clear') {
                // Explicit reset from the grid's third-click cycle
                $this->order = [];
            } else {
                $this->order = [
                    $field => empty($direction) ? 'asc' : 'desc',
                ];

                if (! in_array($field, $availableFields)) {
                    $this->order = [];
                }
            }
        }

        // Reset the filters if requested, before saving it to the session.
        if (Arr::has($this->data, 'reset-filter')) {
            $this->order = [];
        }

        $this->orderSessionKey = $sessionKey;

        // Save the new data into the session
        if ($this->session && $this->persistSession) {
            $this->writeVersionedState($sessionKey, $this->order ?? []);
        }

        return $this;
    }

    private function stripLegacyOptionOnlyFilters(): void
    {
        foreach (['family_id', 'race_id'] as $legacy) {
            $value = $this->filters[$legacy] ?? null;
            $hasValue = is_array($value)
                ? array_filter($value, fn ($v) => $v !== null && $v !== '') !== []
                : ($value !== null && $value !== '');
            if (! $hasValue) {
                unset($this->filters[$legacy], $this->filters[$legacy . '_option']);
            }
        }
    }

    private function checkFilterData(string $key, array $availableFilters): void
    {
        // If we have data but no array, it's empty
        if (
            ! empty($this->data) &&
            in_array($key, $availableFilters) &&
            ! isset($this->data[$key])
        ) {
            // Not calling from a page or order result, we can junk the filters
            if (empty($this->data['page']) && empty($this->data['order']) && empty($this->data['k'])) {
                unset($this->data[$key]);
            }
        }
    }

    private function prepareSearch(): self
    {
        $search = Arr::get($this->data, 'search');
        $this->search = $search ? strip_tags($search) : '';

        return $this;
    }

    /**
     * @param  string|array  $key
     * @return array|Translator|mixed|string|null
     *
     * @throws \Exception
     */
    public function single(mixed $key, ?string $default = null)
    {
        if (is_array($key)) {
            throw new \Exception('Key for FilterService can\'t be an array');
        }
        if (! empty($this->filters) && isset($this->filters[$key])) {
            if ($this->isCheckbox($key)) {
                return $this->filters[$key] == '1'
                    ? __('general.yes')
                    : __('general.no');
            }
            $result = $this->filters[$key];

            return is_array($result) ? $default : $result;
        }

        return $default;
    }

    /**
     * @param  string|array  $key
     *
     * @throws \Exception
     */
    public function filterValue(mixed $key, ?string $default = null)
    {
        if (is_array($key)) {
            throw new \Exception('Key for FilterService can\'t be an array');
        }
        if (! empty($this->filters) && isset($this->filters[$key])) {
            return $this->filters[$key];
        }

        return $default;
    }

    /**
     * Get the filters
     */
    public function filters(): array
    {
        return $this->filters;
    }

    /**
     * Get the order data
     */
    public function order(): array
    {
        return $this->order;
    }

    /**
     * Get the search data
     */
    public function search(): string
    {
        return $this->search;
    }

    /**
     * Determine if a filter is a checkbox
     */
    public function isCheckbox(string $field): bool
    {
        return Str::startsWith($field, ['is_', 'has_']);
    }

    /**
     * Get the active filters
     */
    public function activeFilters(): array
    {
        if (empty($this->filters)) {
            return [];
        }

        $filters = [];
        foreach ($this->filters as $key => $val) {
            if ($val !== null) {
                $filters[$key] = $val;
            }
        }

        return $filters;
    }

    public function activeFiltersCount(): int
    {
        return count($this->activeFilters());
    }

    /**
     * Determine if the request has active filters
     */
    public function hasFilters(): bool
    {
        return $this->activeFiltersCount() > 0;
    }

    /**
     * Prepare data to append to the crud pagination
     */
    public function pagination(): array
    {
        $options = [];
        if (! empty($this->search)) {
            $options['search'] = $this->search;
        }

        if (! $this->hasRequest) {
            return $options;
        }

        if ($this->request->get('_from', false) == 'bookmark') {
            $options['_from'] = 'bookmark';
        }

        if ($bookmarkId = $this->request->get('bookmark')) {
            $options['bookmark'] = (int) $bookmarkId;
        }

        if ($this->request->filled('parent_id')) {
            $options['parent_id'] = (int) $this->request->get('parent_id');
        }

        return $options;
    }

    /**
     * Flag the service to save the filters in session
     */
    public function session(bool $session = true): self
    {
        $this->session = $session;

        return $this;
    }

    /**
     * Load the stored filter data from session
     */
    protected function sessionLoad(string $key): array
    {
        if (! $this->session) {
            return [];
        }

        return $this->readVersionedState($key, []);
    }

    /**
     * Save the filter data to the session
     */
    protected function sessionSave(string $key, $data): self
    {
        if (! $this->session) {
            return $this;
        }

        $this->writeVersionedState($key, is_array($data) ? $data : []);

        return $this;
    }

    /**
     * Prepare filters to be copied to the clipboard
     */
    public function clipboardFilters(): string
    {
        $filters = [];
        foreach ($this->filters as $key => $val) {
            if ($val !== null) {
                if (! is_array($val)) {
                    $filters[] = $key . '=' . urlencode((string) $val);

                    continue;
                }

                foreach ($val as $arrValue) {
                    // If it's an array in an array, we don't support it.
                    // For example calling the page with tags[bla][bli][blo]
                    if (is_array($arrValue)) {
                        continue;
                    }
                    $filters[] = $key . '[]=' . urlencode((string) $arrValue);
                }
            }
        }

        return (string) implode('&', $filters);
    }
}

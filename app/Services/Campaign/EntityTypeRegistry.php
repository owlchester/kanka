<?php

namespace App\Services\Campaign;

use App\Enums\EntityTypeCode;
use App\Models\EntityType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * Cached registry mapping standard EntityType codes, IDs, and models.
 */
class EntityTypeRegistry
{
    private const string CACHE_KEY = 'entity_types.defaults.v1';

    /** @var array<string, array{id: int, code: string, icon: ?string}>|null */
    private ?array $byCode = null;

    /** @var array<int, array{id: int, code: string, icon: ?string}>|null */
    private ?array $byId = null;

    /** @var Collection<string, EntityType>|null */
    private ?Collection $modelsByCode = null;

    public function id(EntityTypeCode|string $code): int
    {
        $id = $this->tryId($code);
        if ($id === null) {
            $name = $code instanceof EntityTypeCode ? $code->value : $code;
            throw new InvalidArgumentException('Invalid entity type code ' . $name);
        }

        return $id;
    }

    public function tryId(EntityTypeCode|string $code): ?int
    {
        $enum = EntityTypeCode::tryFromAny($code);
        if ($enum === null) {
            return null;
        }

        $this->load();

        return $this->byCode[$enum->value]['id'] ?? null;
    }

    public function codeForId(int $id): ?EntityTypeCode
    {
        $this->load();

        return isset($this->byId[$id]) ? EntityTypeCode::tryFrom($this->byId[$id]['code']) : null;
    }

    public function iconForCode(EntityTypeCode|string $code): ?string
    {
        $enum = EntityTypeCode::tryFromAny($code);
        if ($enum === null) {
            return null;
        }

        $this->load();

        return $this->byCode[$enum->value]['icon'] ?? null;
    }

    public function iconForId(int $id): ?string
    {
        $this->load();

        return $this->byId[$id]['icon'] ?? null;
    }

    /**
     * @return array<string, int>
     */
    public function idsByCode(): array
    {
        $this->load();

        $ids = [];
        foreach ($this->byCode ?? [] as $code => $row) {
            $ids[$code] = $row['id'];
        }

        return $ids;
    }

    /**
     * @return list<int>
     */
    public function allIds(): array
    {
        $this->load();

        return array_values($this->idsByCode());
    }

    public function isStandardId(int $id): bool
    {
        $this->load();

        return isset($this->byId[$id]);
    }

    public function model(EntityTypeCode|string $code): EntityType
    {
        $enum = EntityTypeCode::tryFromAny($code);
        if ($enum === null) {
            $name = $code instanceof EntityTypeCode ? $code->value : $code;
            throw new InvalidArgumentException('Invalid entity type code ' . $name);
        }

        if ($this->modelsByCode === null) {
            $models = EntityType::default()->get()->keyBy('code');
            if ($models->isNotEmpty()) {
                $this->modelsByCode = $models;
            }
        } else {
            $models = $this->modelsByCode;
        }

        $model = $models->get($enum->value);
        if (! $model instanceof EntityType) {
            throw (new ModelNotFoundException)->setModel(EntityType::class, [$enum->value]);
        }

        return $model;
    }

    public function flush(): void
    {
        $this->byCode = null;
        $this->byId = null;
        $this->modelsByCode = null;
        Cache::forget(self::CACHE_KEY);
    }

    private function load(): void
    {
        if ($this->byCode !== null) {
            return;
        }

        $cached = Cache::get(self::CACHE_KEY);
        if (is_array($cached) && $cached !== []) {
            $this->hydrate($cached);

            return;
        }

        $rows = EntityType::default()->get(['id', 'code', 'icon']);
        if ($rows->isEmpty()) {
            // Do not cache an empty table (e.g. before seeding in tests).
            return;
        }

        $byCode = [];
        foreach ($rows as $row) {
            $byCode[$row->code] = [
                'id' => (int) $row->id,
                'code' => (string) $row->code,
                'icon' => $row->icon,
            ];
        }

        Cache::forever(self::CACHE_KEY, $byCode);
        $this->hydrate($byCode);
    }

    /**
     * @param  array<string, array{id: int, code: string, icon: ?string}>  $byCode
     */
    private function hydrate(array $byCode): void
    {
        $this->byCode = $byCode;
        $this->byId = [];
        foreach ($byCode as $row) {
            $this->byId[(int) $row['id']] = $row;
        }
    }
}

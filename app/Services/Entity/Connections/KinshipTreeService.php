<?php

namespace App\Services\Entity\Connections;

use App\Enums\EntityTypeCode;
use App\Enums\Kinship;
use App\Models\Character;
use App\Models\Entity;
use App\Models\Family;
use App\Models\Relation;
use App\Services\Images\Avatar;
use App\Traits\CampaignAware;
use App\Traits\EntityAware;
use App\Traits\UserAware;
use Illuminate\Support\Collection;

class KinshipTreeService
{
    use CampaignAware;
    use EntityAware;
    use UserAware;

    public const int MAX_CHARACTER_DEPTH = 4;

    public const int MAX_PEOPLE = 120;

    /**
     * Build a kinship family-tree graph for a Character or Family entity.
     *
     * @return array<string, mixed>
     */
    public function build(): array
    {
        if (! $this->entity->isCharacter() && ! $this->entity->isFamily()) {
            return $this->emptyPayload();
        }

        $focusId = $this->entity->isCharacter() ? $this->entity->id : null;
        [$entityIds, $relations] = $this->entity->isFamily()
            ? $this->collectForFamily()
            : $this->collectForCharacter();

        if (empty($entityIds)) {
            return $this->emptyPayload($focusId);
        }

        return $this->assembleGraph($entityIds, $relations, $focusId);
    }

    /**
     * @return array{0: int[], 1: Collection<int, Relation>}
     */
    protected function collectForCharacter(): array
    {
        $discovered = [$this->entity->id => true];
        $frontier = [$this->entity->id];
        /** @var array<int, Relation> $collected */
        $collected = [];

        for ($depth = 0; $depth < self::MAX_CHARACTER_DEPTH && ! empty($frontier) && count($discovered) < self::MAX_PEOPLE; $depth++) {
            $wave = Relation::kinship()
                ->where('campaign_id', $this->campaign->id)
                ->where(function ($query) use ($frontier) {
                    $query->whereIn('owner_id', $frontier)
                        ->orWhereIn('target_id', $frontier);
                })
                ->get();

            $candidateIds = [];
            foreach ($wave as $relation) {
                $collected[$relation->id] = $relation;
                if (! isset($discovered[$relation->owner_id])) {
                    $candidateIds[$relation->owner_id] = true;
                }
                if (! isset($discovered[$relation->target_id])) {
                    $candidateIds[$relation->target_id] = true;
                }
            }

            if (empty($candidateIds)) {
                break;
            }

            $remaining = self::MAX_PEOPLE - count($discovered);
            $allowed = $this->filterAccessibleEntityIds(array_keys($candidateIds), $remaining);
            $frontier = [];
            foreach ($allowed as $id) {
                $discovered[$id] = true;
                $frontier[] = $id;
            }
        }

        $ids = array_keys($discovered);
        $finalRelations = $this->loadInternalKinshipRelations($ids, $collected);

        return [$ids, $finalRelations];
    }

    /**
     * @return array{0: int[], 1: Collection<int, Relation>}
     */
    protected function collectForFamily(): array
    {
        /** @var ?Family $family */
        $family = $this->entity->child;
        if (! $family instanceof Family) {
            return [[], collect()];
        }

        $memberEntityIds = $family->allMembers()
            ->with('entity:id,entity_id,type_id')
            ->get()
            ->pluck('entity.id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $seedIds = $this->filterAccessibleEntityIds($memberEntityIds, self::MAX_PEOPLE);
        if (empty($seedIds)) {
            return [[], collect()];
        }

        $discovered = array_fill_keys($seedIds, true);
        /** @var array<int, Relation> $collected */
        $collected = [];

        // Pull 1 hop of kinship relations from family members so married-in partners and
        // parents/children outside the family tag still appear cleanly in the tree.
        $wave = Relation::kinship()
            ->where('campaign_id', $this->campaign->id)
            ->where(function ($query) use ($seedIds) {
                $query->whereIn('owner_id', $seedIds)
                    ->orWhereIn('target_id', $seedIds);
            })
            ->get();

        $candidateIds = [];
        foreach ($wave as $relation) {
            $collected[$relation->id] = $relation;
            if (! isset($discovered[$relation->owner_id])) {
                $candidateIds[$relation->owner_id] = true;
            }
            if (! isset($discovered[$relation->target_id])) {
                $candidateIds[$relation->target_id] = true;
            }
        }

        $remaining = self::MAX_PEOPLE - count($discovered);
        if (! empty($candidateIds) && $remaining > 0) {
            foreach ($this->filterAccessibleEntityIds(array_keys($candidateIds), $remaining) as $id) {
                $discovered[$id] = true;
            }
        }

        $ids = array_keys($discovered);
        $finalRelations = $this->loadInternalKinshipRelations($ids, $collected);

        return [$ids, $finalRelations];
    }

    /**
     * @param  int[]  $ids
     * @return int[]
     */
    protected function filterAccessibleEntityIds(array $ids, int $limit): array
    {
        if (empty($ids) || $limit <= 0) {
            return [];
        }

        return Entity::where('campaign_id', $this->campaign->id)
            ->whereIn('id', $ids)
            ->limit($limit)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param  int[]  $entityIds
     * @param  array<int, Relation>  $seedRelations
     * @return Collection<int, Relation>
     */
    protected function loadInternalKinshipRelations(array $entityIds, array $seedRelations): Collection
    {
        if (count($entityIds) < 2) {
            return collect();
        }

        $allowedSet = array_flip($entityIds);

        $extra = Relation::kinship()
            ->where('campaign_id', $this->campaign->id)
            ->whereIn('owner_id', $entityIds)
            ->whereIn('target_id', $entityIds)
            ->get();

        foreach ($extra as $relation) {
            $seedRelations[$relation->id] = $relation;
        }

        return collect($seedRelations)
            ->filter(fn (Relation $relation) => isset($allowedSet[$relation->owner_id], $allowedSet[$relation->target_id])
                && $relation->owner_id !== $relation->target_id)
            ->values();
    }

    /**
     * @param  int[]  $entityIds
     * @param  Collection<int, Relation>  $relations
     * @return array<string, mixed>
     */
    protected function assembleGraph(array $entityIds, Collection $relations, ?int $focusId): array
    {
        $entities = Entity::where('campaign_id', $this->campaign->id)
            ->whereIn('id', $entityIds)
            ->with(['image', 'entityType'])
            ->get()
            ->filter(fn (Entity $entity) => ! $entity->isMissingChild())
            ->keyBy('id');

        if ($entities->isEmpty()) {
            return $this->emptyPayload($focusId);
        }

        $characterIds = $entities
            ->filter(fn (Entity $entity) => (int) $entity->type_id === EntityTypeCode::Character->id())
            ->pluck('entity_id')
            ->filter()
            ->all();

        $characters = ! empty($characterIds)
            ? Character::whereIn('id', $characterIds)->get(['id', 'title'])->keyBy('id')
            : collect();

        /** @var array<int, bool> $canEditByEntityId */
        $canEditByEntityId = [];
        foreach ($entities as $entityId => $entity) {
            $canEditByEntityId[$entityId] = $this->canEditEntity($entity);
        }

        /** @var array<string, array<string, mixed>> $partnerPairs */
        $partnerPairs = [];
        /** @var array<string, array<string, mixed>> $parentChildPairs */
        $parentChildPairs = [];
        /** @var array<string, array<string, mixed>> $siblingPairs */
        $siblingPairs = [];

        foreach ($relations as $relation) {
            if (! $entities->has($relation->owner_id) || ! $entities->has($relation->target_id)) {
                continue;
            }

            $kinship = $relation->kinship;
            if (! $kinship instanceof Kinship) {
                continue;
            }

            $subtype = $relation->kinship_subtype?->value;
            $customLabel = $this->customLabelFor($relation);
            $colour = $relation->colour ?: null;
            $editUrl = $this->editUrlFor($relation, $canEditByEntityId);

            if ($kinship === Kinship::Parent || $kinship === Kinship::Child) {
                $parentId = $kinship === Kinship::Parent ? $relation->target_id : $relation->owner_id;
                $childId = $kinship === Kinship::Parent ? $relation->owner_id : $relation->target_id;
                $key = "{$parentId}-{$childId}";
                $parentChildPairs[$key] = $this->mergeEdge($parentChildPairs[$key] ?? null, [
                    'parent_id' => $parentId,
                    'child_id' => $childId,
                    'kind' => $subtype,
                    'label' => $customLabel,
                    'colour' => $colour,
                    'edit_url' => $editUrl,
                ]);
            } elseif ($kinship === Kinship::Partner) {
                [$a, $b] = $this->orderedPair($relation->owner_id, $relation->target_id);
                $key = "{$a}-{$b}";
                $partnerPairs[$key] = $this->mergeEdge($partnerPairs[$key] ?? null, [
                    'a' => $a,
                    'b' => $b,
                    'type' => $subtype,
                    'label' => $customLabel,
                    'colour' => $colour,
                    'edit_url' => $editUrl,
                ]);
            } elseif ($kinship === Kinship::Sibling) {
                [$a, $b] = $this->orderedPair($relation->owner_id, $relation->target_id);
                $key = "{$a}-{$b}";
                $siblingPairs[$key] = $this->mergeEdge($siblingPairs[$key] ?? null, [
                    'a' => $a,
                    'b' => $b,
                    'kind' => $subtype,
                    'label' => $customLabel,
                    'colour' => $colour,
                    'edit_url' => $editUrl,
                ]);
            }
        }

        // Build explicit partner unions
        /** @var array<string, array<string, mixed>> $unionsByKey */
        $unionsByKey = [];
        foreach ($partnerPairs as $key => $pair) {
            $type = $pair['type'] ?? 'partner';
            $unionsByKey[$key] = [
                'id' => "u-{$key}",
                'partners' => ["p-{$pair['a']}", "p-{$pair['b']}"],
                'type' => $type,
                'role' => $pair['label'] ?? null,
                'colour' => $pair['colour'] ?? null,
                'edit_url' => $pair['edit_url'] ?? null,
                'create_child_url' => $this->unionChildUrl($pair['a'], $pair['b'], $canEditByEntityId),
            ];
        }

        // Group parents per child to attach children to unions or direct single-parent links
        /** @var array<int, array<int, array<string, mixed>>> $parentsByChild */
        $parentsByChild = [];
        foreach ($parentChildPairs as $edge) {
            $parentsByChild[$edge['child_id']][$edge['parent_id']] = $edge;
        }

        $links = [];
        foreach ($parentsByChild as $childId => $parentEdges) {
            $parentIds = array_keys($parentEdges);
            sort($parentIds);
            $matchedParents = [];

            // 1. Match pairs of parents that already share an explicit partner union
            $count = count($parentIds);
            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    $a = $parentIds[$i];
                    $b = $parentIds[$j];
                    if (isset($matchedParents[$a]) || isset($matchedParents[$b])) {
                        continue;
                    }
                    $pairKey = "{$a}-{$b}";
                    if (! isset($unionsByKey[$pairKey])) {
                        continue;
                    }

                    $edgeA = $parentEdges[$a];
                    $edgeB = $parentEdges[$b];
                    $links[] = $this->buildLineageLink(
                        id: "l-u-{$pairKey}-{$childId}",
                        unionId: $unionsByKey[$pairKey]['id'],
                        parentId: null,
                        childId: $childId,
                        kind: $edgeA['kind'] ?? $edgeB['kind'],
                        label: $edgeA['label'] ?? $edgeB['label'],
                        colour: $edgeA['colour'] ?? $edgeB['colour'],
                        editUrl: $edgeA['edit_url'] ?? $edgeB['edit_url'] ?? null,
                    );
                    $matchedParents[$a] = true;
                    $matchedParents[$b] = true;
                }
            }

            // 2. If exactly 2 unmatched parents remain, infer a neutral co-parent union
            $unmatched = array_values(array_filter($parentIds, fn ($pid) => ! isset($matchedParents[$pid])));
            if (count($unmatched) === 2) {
                [$a, $b] = $unmatched;
                $pairKey = "{$a}-{$b}";
                if (! isset($unionsByKey[$pairKey])) {
                    $unionsByKey[$pairKey] = [
                        'id' => "u-{$pairKey}",
                        'partners' => ["p-{$a}", "p-{$b}"],
                        'type' => 'coparent',
                        'role' => null,
                        'colour' => null,
                        'edit_url' => null,
                        'create_child_url' => $this->unionChildUrl($a, $b, $canEditByEntityId),
                    ];
                }
                $edgeA = $parentEdges[$a];
                $edgeB = $parentEdges[$b];
                $links[] = $this->buildLineageLink(
                    id: "l-u-{$pairKey}-{$childId}",
                    unionId: $unionsByKey[$pairKey]['id'],
                    parentId: null,
                    childId: $childId,
                    kind: $edgeA['kind'] ?? $edgeB['kind'],
                    label: $edgeA['label'] ?? $edgeB['label'],
                    colour: $edgeA['colour'] ?? $edgeB['colour'],
                    editUrl: $edgeA['edit_url'] ?? $edgeB['edit_url'] ?? null,
                );
                $matchedParents[$a] = true;
                $matchedParents[$b] = true;
                $unmatched = [];
            }

            // 3. Any single remaining parent connects directly without an "unknown" placeholder
            foreach ($unmatched as $parentId) {
                $edge = $parentEdges[$parentId];
                $links[] = $this->buildLineageLink(
                    id: "l-p-{$parentId}-{$childId}",
                    unionId: null,
                    parentId: "p-{$parentId}",
                    childId: $childId,
                    kind: $edge['kind'],
                    label: $edge['label'],
                    colour: $edge['colour'],
                    editUrl: $edge['edit_url'] ?? null,
                );
            }
        }

        // Only emit explicit sibling links when the two characters do not already share a parent
        $siblings = [];
        foreach ($siblingPairs as $key => $pair) {
            $parentsA = array_keys($parentsByChild[$pair['a']] ?? []);
            $parentsB = array_keys($parentsByChild[$pair['b']] ?? []);
            if (! empty(array_intersect($parentsA, $parentsB))) {
                continue;
            }

            $siblings[] = [
                'id' => "s-{$key}",
                'source' => "p-{$pair['a']}",
                'target' => "p-{$pair['b']}",
                'kind' => $pair['kind'] ?? null,
                'label' => $pair['label'] ?? ($pair['kind'] ? __('entities/relations.kinship_subtypes.' . $pair['kind']) : __('entities/relations.kinships.sibling')),
                'colour' => $pair['colour'] ?? null,
                'edit_url' => $pair['edit_url'] ?? null,
            ];
        }

        $unions = array_values($unionsByKey);

        // If a focal character has no kinship connections at all, return empty so the UI shows the empty state
        if ($focusId !== null && empty($unions) && empty($links) && empty($siblings)) {
            return $this->emptyPayload($focusId);
        }

        $people = $entities->values()->map(function (Entity $entity) use ($characters, $focusId, $canEditByEntityId) {
            /** @var ?Character $character */
            $character = (int) $entity->type_id === EntityTypeCode::Character->id()
                ? $characters->get($entity->entity_id)
                : null;
            $canEdit = $canEditByEntityId[$entity->id] ?? false;

            return [
                'id' => "p-{$entity->id}",
                'entity_id' => $entity->id,
                'name' => $entity->name,
                'title' => $character?->title,
                'is_focus' => $entity->id === $focusId,
                'thumb' => Avatar::for($entity)->size(128)->campaignDefault()->thumbnail() ?: null,
                'url' => $entity->url(),
                'map_url' => route('entities.relations.index', [$this->campaign, $entity->id, 'mode' => 'kinship']),
                'can_edit' => $canEdit,
                'create_relation_url' => $canEdit
                    ? route('entities.relations.create', [$this->campaign, $entity->id, 'from' => 'kinship'])
                    : null,
            ];
        })->all();

        return [
            'mode' => 'kinship',
            'focus_id' => $focusId !== null ? "p-{$focusId}" : null,
            'people' => $people,
            'unions' => $unions,
            'links' => $links,
            'siblings' => $siblings,
            'subtypes' => __('entities/relations.kinship_subtypes'),
            'strings' => __('entities/relations.tree'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function emptyPayload(?int $focusId = null): array
    {
        return [
            'mode' => 'kinship',
            'focus_id' => $focusId !== null ? "p-{$focusId}" : null,
            'people' => [],
            'unions' => [],
            'links' => [],
            'siblings' => [],
            'subtypes' => __('entities/relations.kinship_subtypes'),
            'strings' => __('entities/relations.tree'),
        ];
    }

    /**
     * @return array{0: int, 1: int}
     */
    protected function orderedPair(int $a, int $b): array
    {
        return $a < $b ? [$a, $b] : [$b, $a];
    }

    protected function customLabelFor(Relation $relation): ?string
    {
        $text = trim((string) $relation->relation);
        if ($text === '' || $text === $relation->kinship?->defaultLabel()) {
            return null;
        }

        return $text;
    }

    /**
     * @param  ?array<string, mixed>  $existing
     * @param  array<string, mixed>  $incoming
     * @return array<string, mixed>
     */
    protected function mergeEdge(?array $existing, array $incoming): array
    {
        if ($existing === null) {
            return $incoming;
        }

        foreach ($incoming as $key => $value) {
            if (($existing[$key] ?? null) === null && $value !== null) {
                $existing[$key] = $value;
            }
        }

        return $existing;
    }

    protected function canEditEntity(Entity $entity): bool
    {
        return $this->user !== null && $this->user->can('update', $entity);
    }

    /**
     * @param  array<int, bool>  $canEditByEntityId
     */
    protected function editUrlFor(Relation $relation, array $canEditByEntityId): ?string
    {
        if (! ($canEditByEntityId[$relation->owner_id] ?? false)) {
            return null;
        }

        return route('entities.relations.edit', [
            'campaign' => $this->campaign,
            'entity' => $relation->owner_id,
            'relation' => $relation->id,
            'from' => 'kinship',
        ]);
    }

    /**
     * @param  array<int, bool>  $canEditByEntityId
     */
    protected function unionChildUrl(int $partnerA, int $partnerB, array $canEditByEntityId): ?string
    {
        $canEditA = $canEditByEntityId[$partnerA] ?? false;
        $canEditB = $canEditByEntityId[$partnerB] ?? false;

        if (! $canEditA && ! $canEditB) {
            return null;
        }

        $primaryId = $canEditA ? $partnerA : $partnerB;
        $coOwnerId = ($canEditA && $canEditB) ? $partnerB : null;

        $params = [
            'campaign' => $this->campaign,
            'entity' => $primaryId,
            'kinship' => Kinship::Child->value,
            'from' => 'kinship',
        ];
        if ($coOwnerId !== null) {
            $params['co_owner_id'] = $coOwnerId;
        }

        return route('entities.relations.create', $params);
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildLineageLink(
        string $id,
        ?string $unionId,
        ?string $parentId,
        int $childId,
        ?string $kind,
        ?string $label,
        ?string $colour,
        ?string $editUrl = null,
    ): array {
        return [
            'id' => $id,
            'union_id' => $unionId,
            'parent_id' => $parentId,
            'child_id' => "p-{$childId}",
            'kind' => $kind,
            'label' => $label,
            'colour' => $colour,
            'edit_url' => $editUrl,
        ];
    }
}

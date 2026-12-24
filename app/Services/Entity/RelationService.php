<?php

namespace App\Services\Entity;

use App\Enums\Kinship;
use App\Http\Requests\StoreRelation;
use App\Models\Relation;
use App\Traits\CampaignAware;

class RelationService
{
    use CampaignAware;

    protected array $entities;

    protected Relation $new;

    protected int $count;

    public function createRelations(StoreRelation $request, ?int $ownerId = null): self
    {
        $this->count = 0;
        $data = $request->only([
            'owner_id', 'attitude', 'relation', 'kinship', 'kinship_subtype', 'colour', 'is_pinned', 'two_way', 'visibility_id',
        ]);
        if ($ownerId !== null) {
            $data['owner_id'] = $ownerId;
        }
        $data['campaign_id'] = $this->campaign->id;

        $data['kinship'] = ! empty($data['kinship']) ? $data['kinship'] : null;
        $data['kinship_subtype'] = $data['kinship'] !== null && ! empty($data['kinship_subtype'])
            ? $data['kinship_subtype']
            : null;

        if ($data['kinship'] !== null && empty($data['relation'])) {
            $data['relation'] = Kinship::from((string) $data['kinship'])->defaultLabel();
        }

        $shouldMirror = $request->has('two_way')
            ? $request->boolean('two_way')
            : $data['kinship'] !== null;

        if ($request->has('targets')) {
            $this->entities = is_array($request->get('targets')) ? $request->get('targets') : [$request->get('targets')];
        } else {
            $this->entities = [$request->get('target_id')];
        }
        $new = null;
        foreach ($this->entities as $entity_id) {
            $data['target_id'] = $entity_id;
            $relation = new Relation;
            $relation = $relation->create($data);
            $this->count++;
            if (! isset($new)) {
                $new = $relation;
            }
            if ($shouldMirror) {
                $relation->createMirror();
                $this->count++;
            }
        }
        $this->new = $new;

        return $this;
    }

    public function updateRelation(Relation $relation, array $data, bool $unmirror = false): Relation
    {
        if (array_key_exists('kinship', $data)) {
            $data['kinship'] = ! empty($data['kinship']) ? $data['kinship'] : null;
        }
        if (array_key_exists('kinship_subtype', $data)) {
            $data['kinship_subtype'] = ! empty($data['kinship_subtype']) ? $data['kinship_subtype'] : null;
        }

        if ($unmirror && $relation->mirror) {
            $relation->mirror->update(['mirror_id' => null]);
            $data['mirror_id'] = null;
        }

        if (array_key_exists('kinship', $data)) {
            if ($data['kinship'] === null) {
                $data['kinship_subtype'] = null;
            } else {
                $newKinship = $data['kinship'] instanceof Kinship
                    ? $data['kinship']
                    : Kinship::from((string) $data['kinship']);
                if (array_key_exists('relation', $data) && blank($data['relation'])) {
                    $data['relation'] = $newKinship->defaultLabel();
                }
                if (! array_key_exists('kinship_subtype', $data)
                    && $relation->kinship_subtype !== null
                    && ! $relation->kinship_subtype->isValidFor($newKinship)) {
                    $data['kinship_subtype'] = null;
                }
            }
        }

        $relation->update($data);
        $relation->refresh();

        $kinshipChanged = array_key_exists('kinship', $data) || array_key_exists('kinship_subtype', $data);
        if ($kinshipChanged && $relation->isMirrored() && $relation->mirror) {
            $relation->mirror->update([
                'kinship' => $relation->kinship?->inverse(),
                'kinship_subtype' => $relation->kinship !== null ? $relation->kinship_subtype : null,
            ]);
        }

        return $relation;
    }

    public function getEntities(): array
    {
        return $this->entities;
    }

    public function getNew(): Relation
    {
        return $this->new;
    }

    public function getCount(): int
    {
        return $this->count;
    }
}

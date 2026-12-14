<?php

namespace App\Http\Resources;

use App\Models\Character;
use Illuminate\Http\Request;

class CharacterResource extends EntityResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray($request)
    {
        /** @var Character $model */
        $model = $this->resource;

        $raceIDs = $model->characterRaces->pluck('race.id');
        $privateRaceIDs = $model->characterRaces->where('is_private', true)->pluck('race.id');
        $familyIDs = $model->characterFamilies->pluck('family.id');
        $privateFamilyIDs = $model->characterFamilies->where('is_private', true)->pluck('family.id');
        $locationIds = $model->entity->locations->pluck('id');

        $character = [
            'title' => $model->title,
            'age' => $model->age,
            'sex' => $model->sex,
            'pronouns' => $model->pronouns,
            'races' => $raceIDs,
            'private_races' => $privateRaceIDs,

            'families' => $familyIDs,
            'private_families' => $privateFamilyIDs,

            'locations' => $locationIds,

            'traits' => CharacterTraitResource::collection($model->characterTraits),
            'is_personality_visible' => $model->is_personality_visible,
            'is_personality_pinned' => $model->is_personality_pinned,
            'is_appearance_pinned' => $model->is_appearance_pinned,
        ];

        if (request()->get('related', false)) {
            $memberships = $model->relationLoaded('organisationMemberships')
                ? $model->organisationMemberships
                : $model->organisationMemberships()->has('organisation')->get();
            $character['organisations'] = new CharacterOrganisationResource($memberships);
        }

        return $this->entity($character);
    }
}

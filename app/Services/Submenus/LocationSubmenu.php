<?php

namespace App\Services\Submenus;

use App\Enums\EntityTypeCode;
use App\Facades\Module;
use App\Models\Location;

class LocationSubmenu extends BaseSubmenu
{
    public function extra(): array
    {
        $items = [];
        /** @var Location $location */
        $location = $this->entity->child;

        $count = $location->setRelation('entity', $this->entity)->allCharacters()->count();
        if ($this->campaign->enabled('characters') && $count > 0) {
            $items['second']['characters'] = [
                'name' => Module::for(EntityTypeCode::Character)->plural(),
                'route' => 'locations.characters',
                'count' => $count,
            ];
        }

        return $items;
    }
}

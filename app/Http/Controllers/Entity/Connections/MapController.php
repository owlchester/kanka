<?php

namespace App\Http\Controllers\Entity\Connections;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Entity;
use App\Services\Entity\Connections\KinshipTreeService;
use App\Services\Entity\Connections\MapService;
use App\Traits\CampaignAware;
use App\Traits\GuestAuthTrait;

class MapController extends Controller
{
    use CampaignAware;
    use GuestAuthTrait;

    public function __construct(
        protected MapService $mapService,
        protected KinshipTreeService $kinshipTreeService,
    ) {}

    public function index(Campaign $campaign, Entity $entity)
    {
        $this->campaign($campaign)->authEntityView($entity);

        $option = request()->get('option', null);

        if ($option === 'family_tree' && ($entity->isCharacter() || $entity->isFamily())) {
            if (auth()->check()) {
                $this->kinshipTreeService->user(auth()->user());
            }

            return response()->json(
                $this->kinshipTreeService
                    ->campaign($campaign)
                    ->entity($entity)
                    ->build()
            );
        }

        if (auth()->check()) {
            $this->mapService->user(auth()->user());
        }

        $map = $this->mapService
            ->campaign($campaign)
            ->entity($entity)
            ->option($option)
            ->map();

        return response()->json(
            $map
        );
    }
}

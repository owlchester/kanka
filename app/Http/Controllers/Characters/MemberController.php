<?php

namespace App\Http\Controllers\Characters;

use App\Facades\Datagrid;
use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Character;
use App\Renderers\Layouts\Character\Organisation;
use App\Traits\CampaignAware;
use App\Traits\Controllers\HasDatagrid;
use App\Traits\Controllers\HasSubview;
use App\Traits\GuestAuthTrait;

class MemberController extends Controller
{
    use CampaignAware;
    use GuestAuthTrait;
    use HasDatagrid;
    use HasSubview;

    public function index(Campaign $campaign, Character $character)
    {
        $this->campaign($campaign)->authEntityView($character->entity);

        Datagrid::layout(Organisation::class)
            ->route('characters.organisations', [$character]);

        $this->rows = $character
            ->organisationMemberships()
            ->with([
                'organisation.entity' => fn ($sub) => $sub->grid(),
                'organisation.entity.image',
                'organisation.entity.entityType' => function ($sub) {
                    $sub->select('id', 'code', 'icon', 'campaign_id');
                },
                'organisation.entity.tags',
            ])
            ->rows()
            ->paginate(config('limits.pagination'));

        if (request()->ajax()) {
            return $this->campaign($campaign)->datagridAjax();
        }

        return $this
            ->campaign($campaign)
            ->subview('characters.organisations', $character);
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\Widget;
use App\Facades\DataLayer;
use App\Models\Campaign;
use App\Models\CampaignDashboardWidget;
use App\Models\Conversation;
use App\Models\Entity;
use App\Models\Image;
use App\Services\DashboardService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class DashboardController extends Controller
{
    public function __construct(protected DashboardService $dashboardService) {}

    public function index(Campaign $campaign)
    {
        // Determine the user's dashboard
        $requestedDashboard = request()->get('dashboard');
        if ($requestedDashboard == 'default') {
            $requestedDashboard = -1;
        }
        if (auth()->check()) {
            $this->dashboardService->user(auth()->user());
        }
        $dashboard = $this
            ->dashboardService
            ->campaign($campaign)
            ->getDashboard((int) $requestedDashboard);
        $dashboards = $this->dashboardService->getDashboards();

        $widgets =
            CampaignDashboardWidget::onDashboard($dashboard)
                ->positioned()
                ->get();

        $this->eagerLoadWidgets($widgets, $campaign);

        // Images are in the json, not their own column, so we eager load them this way
        $imageUuids = $widgets->pluck('config')
            ->map(fn ($config) => $config['image_uuid'] ?? null)
            ->filter()
            ->unique();
        if ($imageUuids->isNotEmpty()) {
            $cardImages = Image::where('campaign_id', $campaign->id)
                ->whereIn('id', $imageUuids)
                ->get()
                ->keyBy('id');
            foreach ($widgets as $widget) {
                $widget->setRelation('cardImage', $cardImages->get($widget->conf('image_uuid')));
            }
        }

        // A user with campaigns doesn't need this process.
        $welcome = false;
        if (session()->has('user_registered')) {
            session()->remove('user_registered');
            DataLayer::newAccount();
            $welcome = true;
        }
        $hasMap = $hasCampaignHeader = false;
        foreach ($widgets as $w) {
            if ($w->widget === Widget::Preview && $w->entity && $w->visible() && $w->entity->isMap()) {
                $hasMap = true;
            } elseif ($w->widget === Widget::Campaign) {
                $hasCampaignHeader = true;
            }
        }
        if (empty($requestedDashboard)) {
            $hasCampaignHeader = true;
        }

        return view('home', compact(
            'campaign',
            'widgets',
            'dashboard',
            'dashboards',
            'welcome',
        ))
            ->with('hasMap', $hasMap)
            ->with('hasCampaignHeader', $hasCampaignHeader);
    }

    /**
     * Conditionally eager-load relations per widget type to avoid over-fetching and N+1s.
     *
     * @param  EloquentCollection<int, CampaignDashboardWidget>  $widgets
     */
    protected function eagerLoadWidgets(EloquentCollection $widgets, Campaign $campaign): void
    {
        if ($widgets->isEmpty()) {
            return;
        }

        $withEntityType = $widgets->filter(fn (CampaignDashboardWidget $w) => ! empty($w->entity_type_id));
        if ($withEntityType->isNotEmpty()) {
            (new EloquentCollection($withEntityType->all()))->loadMissing('entityType');
        }

        $recentWidgets = $widgets->filter(fn (CampaignDashboardWidget $w) => $w->widget === Widget::Recent);
        if ($recentWidgets->isNotEmpty()) {
            (new EloquentCollection($recentWidgets->all()))->loadMissing('tags');
        }

        $headerWidgets = $widgets->filter(fn (CampaignDashboardWidget $w) => $w->widget === Widget::Header && ! empty($w->target_id));
        if ($headerWidgets->isNotEmpty()) {
            (new EloquentCollection($headerWidgets->all()))->loadMissing([
                'target' => fn ($morph) => $morph->morphWith([
                    Entity::class => ['entityType:id,code,is_special,icon,campaign_id'],
                ]),
            ]);
        }

        $entityWidgets = $widgets->filter(fn (CampaignDashboardWidget $w) => ! empty($w->entity_id));
        if ($entityWidgets->isEmpty()) {
            return;
        }

        (new EloquentCollection($entityWidgets->all()))->loadMissing([
            'entity',
            'entity.image',
            'entity.entityType',
            'entity.header',
            'entity.status',
            'entity.child' => fn ($child) => $child
                ->morphWith(CampaignDashboardWidget::previewChildRelations())
                ->morphWithCount([Conversation::class => ['participants']]),
        ]);

        $previewEntryWidgets = $entityWidgets->filter(
            fn (CampaignDashboardWidget $w) => $w->widget === Widget::Preview && $w->conf('full') !== '2'
        );
        if ($previewEntryWidgets->isEmpty()) {
            return;
        }

        (new EloquentCollection($previewEntryWidgets->all()))->loadMissing([
            'entity.mentions',
            'entity.mentions.target',
            'entity.mentions.target.tags:id,name,slug',
            'entity.mentions.target.entityType:id,code,is_special,icon,campaign_id',
        ]);

        if (! $campaign->boosted()) {
            return;
        }

        $withAttributes = $previewEntryWidgets->filter(fn (CampaignDashboardWidget $w) => $w->showAttributes());
        if ($withAttributes->isNotEmpty()) {
            (new EloquentCollection($withAttributes->all()))->loadMissing('entity.pinnedAttributes');
        }

        $withRelations = $previewEntryWidgets->filter(fn (CampaignDashboardWidget $w) => $w->showRelations());
        if ($withRelations->isNotEmpty()) {
            (new EloquentCollection($withRelations->all()))->loadMissing('entity.pinnedRelations');
        }
    }

    /**
     * @param  int  $id
     */
    public function recent(Campaign $campaign, $id)
    {
        /** @var CampaignDashboardWidget $widget */
        $widget = CampaignDashboardWidget::findOrFail($id);
        if ($widget->widget != Widget::Recent) {
            return response()->json([
                'success' => true,
            ]);
        }

        $entities = $widget->entities();

        return view('dashboard.widgets._recent_list')
            ->with('campaign', $campaign)
            ->with('entities', $entities)
            ->with('widget', $widget)
            ->with('campaign', $campaign);
    }

    /**
     * @param  int  $id
     */
    public function unmentioned(Campaign $campaign, $id)
    {
        /** @var CampaignDashboardWidget $widget */
        $widget = CampaignDashboardWidget::findOrFail($id);
        if ($widget->widget != Widget::Unmentioned) {
            return response()->json([
                'success' => true,
            ]);
        }

        $entities = Entity::unmentioned()
            ->inTags($widget->tags->pluck('id')->toArray())
            ->inTypes($widget->conf('entity'))
            ->with(['updater'])
            ->paginate(10);

        return view('dashboard.widgets._recent_list')
            ->with('campaign', $campaign)
            ->with('entities', $entities)
            ->with('widget', $widget)
            ->with('campaign', $campaign);
    }
}

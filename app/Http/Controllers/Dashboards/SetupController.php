<?php

namespace App\Http\Controllers\Dashboards;

use App\Enums\Widget;
use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\CampaignDashboard;
use App\Models\CampaignDashboardWidget;
use App\Models\Entity;
use App\Models\Image;

class SetupController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Campaign $campaign)
    {
        $this->authorize('dashboard', $campaign);

        // Validate dashboard
        $dashboard = request()->has('dashboard') ? CampaignDashboard::where('id', request()->get('dashboard'))->first() : null;
        $dashboards = CampaignDashboard::exclude($dashboard)->orderBy('name')->get();

        $widgets = CampaignDashboardWidget::onDashboard($dashboard)
            ->with([
                'entity',
                'entityType',
                'tags',
                'target' => fn ($morph) => $morph->morphWith([
                    Entity::class => ['entityType:id,code,is_special,icon,campaign_id'],
                ]),
            ])
            ->positioned()
            ->get();

        $folderIds = $widgets
            ->filter(fn (CampaignDashboardWidget $w) => $w->widget === Widget::Gallery && ! empty($w->conf('folder_id')))
            ->map(fn (CampaignDashboardWidget $w) => $w->conf('folder_id'))
            ->unique();
        if ($folderIds->isNotEmpty()) {
            $galleryFolders = Image::where('campaign_id', $campaign->id)
                ->whereIn('id', $folderIds)
                ->get()
                ->keyBy('id');
            foreach ($widgets as $widget) {
                if ($widget->widget === Widget::Gallery && ! empty($widget->conf('folder_id'))) {
                    $widget->setRelation('galleryFolder', $galleryFolders->get($widget->conf('folder_id')));
                }
            }
        }

        return view('dashboard.setup')
            ->with('campaign', $campaign)
            ->with('dashboards', $dashboards)
            ->with('dashboard', $dashboard)
            ->with('widgets', $widgets);
    }

    /**
     * Save the new dashboard widgets order
     */
    public function save(Campaign $campaign)
    {
        $this->authorize('dashboard', $campaign);

        $position = 0;
        $widgets = (array) request()->post('widgets', []);
        foreach ($widgets as $i => $widget) {
            $wi = CampaignDashboardWidget::findOrFail($widget);
            $wi->update([
                'position' => $position,
            ]);
            $position++;
        }

        return response()->json([
            'success' => true,
            'message' => __('dashboard.setup.reorder.success'),
        ]);
    }
}

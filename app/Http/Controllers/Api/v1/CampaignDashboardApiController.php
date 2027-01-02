<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Requests\StoreCampaignDashboard;
use App\Http\Resources\CampaignDashboardResource;
use App\Models\Campaign;
use App\Models\CampaignDashboard;
use App\Models\CampaignDashboardWidget;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CampaignDashboardApiController extends ApiController
{
    public function __construct(protected DashboardService $service) {}

    public function index(Campaign $campaign): AnonymousResourceCollection
    {
        $this->authorize('access', $campaign);
        $this->authorize('dashboard', $campaign);

        return CampaignDashboardResource::collection(
            $campaign->dashboards()->with(['roles', 'widgets'])->orderBy('name')->paginate()
        );
    }

    public function show(Campaign $campaign, CampaignDashboard $campaignDashboard): CampaignDashboardResource
    {
        $this->authorize('access', $campaign);
        $this->authorize('dashboard', $campaign);
        $this->ensureBelongsTo($campaignDashboard->campaign_id, $campaign->id);

        return new CampaignDashboardResource($campaignDashboard->load(['roles', 'widgets']));
    }

    public function store(StoreCampaignDashboard $request, Campaign $campaign): CampaignDashboardResource|JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->authorize('dashboard', $campaign);

        if (! $campaign->boosted()) {
            return response()->json(['message' => __('dashboards/premium.pitch', ['campaign' => $campaign->name])], 403);
        }

        if ($request->filled('source')) {
            $source = CampaignDashboard::findOrFail($request->input('source'));
            $this->ensureBelongsTo($source->campaign_id, $campaign->id);
        }

        $dashboard = $this->service
            ->campaign($campaign)
            ->request($request)
            ->user($request->user())
            ->create();

        return (new CampaignDashboardResource($dashboard->load(['roles', 'widgets'])))->response()->setStatusCode(201);
    }

    public function update(StoreCampaignDashboard $request, Campaign $campaign, CampaignDashboard $campaignDashboard): CampaignDashboardResource
    {
        $this->authorize('access', $campaign);
        $this->authorize('dashboard', $campaign);
        $this->ensureBelongsTo($campaignDashboard->campaign_id, $campaign->id);

        $dashboard = $this->service
            ->campaign($campaign)
            ->dashboard($campaignDashboard)
            ->request($request)
            ->update();

        return new CampaignDashboardResource($dashboard->refresh()->load(['roles', 'widgets']));
    }

    public function destroy(Campaign $campaign, CampaignDashboard $campaignDashboard): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->authorize('dashboard', $campaign);
        $this->ensureBelongsTo($campaignDashboard->campaign_id, $campaign->id);

        $campaignDashboard->delete();

        return response()->json(null, 204);
    }

    public function reorderWidgets(Request $request, Campaign $campaign): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->authorize('dashboard', $campaign);

        $validated = $request->validate([
            'widgets' => 'required|array',
            'widgets.*' => 'integer',
        ]);

        $position = 0;
        foreach ($validated['widgets'] as $widgetId) {
            $widget = CampaignDashboardWidget::where('campaign_id', $campaign->id)->findOrFail($widgetId);
            $widget->update(['position' => $position]);
            $position++;
        }

        return response()->json([
            'success' => true,
            'message' => __('dashboard.setup.reorder.success'),
        ]);
    }
}

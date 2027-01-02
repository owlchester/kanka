<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Resources\CampaignPluginResource;
use App\Models\Campaign;
use App\Models\CampaignPlugin;
use App\Models\Plugin;
use App\Services\Campaign\PluginService;
use App\Services\Plugins\ImporterService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CampaignPluginApiController extends ApiController
{
    public function __construct(
        protected PluginService $pluginService,
        protected ImporterService $importerService,
    ) {}

    public function index(Request $request, Campaign $campaign): AnonymousResourceCollection|JsonResponse
    {
        $this->ensureMarketplaceEnabled();
        $this->authorize('access', $campaign);

        $query = $campaign->campaignPlugins()->with(['plugin', 'version']);

        if (! $request->user()->can('member', $campaign)) {
            $query->where('is_active', true);
        }

        return CampaignPluginResource::collection($query->paginate());
    }

    public function show(Request $request, Campaign $campaign, Plugin $plugin): CampaignPluginResource
    {
        $this->ensureMarketplaceEnabled();
        $this->authorize('access', $campaign);

        $campaignPlugin = $this->findCampaignPlugin($campaign, $plugin);
        if (! $request->user()->can('member', $campaign) && ! $campaignPlugin->is_active) {
            abort(404);
        }

        return new CampaignPluginResource($campaignPlugin);
    }

    public function enable(Request $request, Campaign $campaign, Plugin $plugin): CampaignPluginResource
    {
        $this->ensureMarketplaceEnabled();
        $this->authorize('access', $campaign);
        $this->authorize('recover', $campaign);
        $this->findCampaignPlugin($campaign, $plugin);

        $this->pluginService->campaign($campaign)->user($request->user())->plugin($plugin)->enable();

        return new CampaignPluginResource($this->findCampaignPlugin($campaign, $plugin));
    }

    public function disable(Request $request, Campaign $campaign, Plugin $plugin): CampaignPluginResource
    {
        $this->ensureMarketplaceEnabled();
        $this->authorize('access', $campaign);
        $this->authorize('recover', $campaign);
        $this->findCampaignPlugin($campaign, $plugin);

        $this->pluginService->campaign($campaign)->user($request->user())->plugin($plugin)->disable();

        return new CampaignPluginResource($this->findCampaignPlugin($campaign, $plugin));
    }

    public function import(Request $request, Campaign $campaign, Plugin $plugin): JsonResponse
    {
        $this->ensureMarketplaceEnabled();
        $this->authorize('access', $campaign);
        $this->authorize('recover', $campaign);
        $this->findCampaignPlugin($campaign, $plugin);

        if (! $campaign->boosted()) {
            return response()->json(['message' => 'This feature requires a boosted campaign.'], 403);
        }

        $validated = $request->validate([
            'force_private' => 'nullable|boolean',
            'only_new' => 'nullable|boolean',
        ]);

        try {
            $count = $this->importerService
                ->plugin($plugin)
                ->campaign($campaign)
                ->user($request->user())
                ->options($validated)
                ->import();

            return response()->json([
                'success' => true,
                'count' => $count,
                'created' => $this->importerService->created(),
                'updated' => $this->importerService->updated(),
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => __('campaigns/plugins.import.errors.' . $e->getMessage(), ['plugin' => $plugin->name]),
            ], 422);
        }
    }

    public function update(Request $request, Campaign $campaign, Plugin $plugin): CampaignPluginResource
    {
        $this->ensureMarketplaceEnabled();
        $this->authorize('access', $campaign);
        $this->authorize('recover', $campaign);
        $this->findCampaignPlugin($campaign, $plugin);

        $this->pluginService->plugin($plugin)->user($request->user())->campaign($campaign)->update();

        return new CampaignPluginResource($this->findCampaignPlugin($campaign, $plugin));
    }

    public function destroy(Request $request, Campaign $campaign, Plugin $plugin): JsonResponse
    {
        $this->ensureMarketplaceEnabled();
        $this->authorize('access', $campaign);
        $this->authorize('recover', $campaign);
        $this->findCampaignPlugin($campaign, $plugin);

        try {
            $this->pluginService->campaign($campaign)->user($request->user())->plugin($plugin)->remove();

            return response()->json(null, 204);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    protected function ensureMarketplaceEnabled(): void
    {
        abort_unless(config('marketplace.enabled'), 404);
    }

    protected function findCampaignPlugin(Campaign $campaign, Plugin $plugin): CampaignPlugin
    {
        return CampaignPlugin::with(['plugin', 'version'])
            ->where('campaign_id', $campaign->id)
            ->where('plugin_id', $plugin->id)
            ->firstOrFail();
    }
}

<?php

namespace App\Http\Controllers\Api\v1;

use App\Enums\Widget;
use App\Http\Requests\StoreCampaignDashboardWidget as Request;
use App\Http\Resources\CampaignDashboardWidgetResource as Resource;
use App\Models\Campaign;
use App\Models\CampaignDashboardWidget;
use App\Models\Entity;
use App\Services\Entity\TagFormSyncService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CampaignDashboardWidgetApiController extends ApiController
{
    public function __construct(protected TagFormSyncService $tagFormSyncService) {}

    /**
     * @return AnonymousResourceCollection
     *
     * @throws AuthorizationException
     */
    public function index(Campaign $campaign)
    {
        $this->authorize('access', $campaign);

        return Resource::collection(
            $campaign->widgets()
                ->lastSync(request()->get('lastSync'))
                ->paginate()
        );
    }

    /**
     * @return resource
     */
    public function show(Campaign $campaign, CampaignDashboardWidget $campaignDashboardWidget)
    {
        $this->authorize('update', $campaign);
        $this->ensureBelongsTo($campaignDashboardWidget->campaign_id, $campaign->id);

        return new Resource($campaignDashboardWidget);
    }

    /**
     * @return resource
     *
     * @throws AuthorizationException
     */
    public function store(Request $request, Campaign $campaign)
    {
        $this->authorize('update', $campaign);
        if ($request->input('widget') === Widget::Gallery->value) {
            $this->authorize('galleryWidget', $campaign);
        }

        $data = array_merge(['campaign_id' => $campaign->id], $request->validated());
        $data = $this->prepareWidgetTarget($data);
        $model = CampaignDashboardWidget::create($data);
        $this->tagFormSyncService->sync($model, $request);

        return new Resource($model);
    }

    /**
     * @return resource
     */
    public function update(Request $request, Campaign $campaign, CampaignDashboardWidget $campaignDashboardWidget)
    {
        $this->authorize('update', $campaign);
        $this->ensureBelongsTo($campaignDashboardWidget->campaign_id, $campaign->id);
        $data = $this->prepareWidgetTarget($request->validated());
        $campaignDashboardWidget->update($data);
        $this->tagFormSyncService->sync($campaignDashboardWidget, $request);

        return new Resource($campaignDashboardWidget);
    }

    /**
     * @return JsonResponse
     *
     * @throws AuthorizationException
     */
    public function destroy(Campaign $campaign, CampaignDashboardWidget $campaignDashboardWidget)
    {
        $this->authorize('update', $campaign);
        $this->ensureBelongsTo($campaignDashboardWidget->campaign_id, $campaign->id);
        $campaignDashboardWidget->delete();

        return response()->json(null, 204);
    }

    protected function prepareWidgetTarget(array $data): array
    {
        if (($data['widget'] ?? null) !== Widget::Header->value) {
            return $data;
        }

        $data['target_type'] = isset($data['entity_id']) ? Entity::class : null;
        $data['target_id'] = $data['entity_id'] ?? null;
        $data['entity_id'] = null;

        return $data;
    }
}

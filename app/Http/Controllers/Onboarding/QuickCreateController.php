<?php

namespace App\Http\Controllers\Onboarding;

use App\Http\Controllers\Controller;
use App\Http\Requests\Onboarding\QuickCreateRequest;
use App\Models\Campaign;
use App\Models\EntityType;
use App\Services\Onboarding\WriteFirstService;
use Illuminate\Http\JsonResponse;

class QuickCreateController extends Controller
{
    public function store(QuickCreateRequest $request, Campaign $campaign, WriteFirstService $service): JsonResponse
    {
        $this->authorize('update', $campaign);
        $type = EntityType::default()->where('code', $request->validated('type'))->firstOrFail();
        $this->authorize('create', [$type, $campaign]);
        if ($request->hasFile('entry_image')) {
            $this->authorize('galleryUpload', $campaign);
        }

        $entity = $service->campaign($campaign)->user($request->user())->create($type, $request->validated());

        return response()->json([
            'id' => $entity->entity_id,
            'name' => $entity->name,
            'url' => $entity->url(),
        ]);
    }
}

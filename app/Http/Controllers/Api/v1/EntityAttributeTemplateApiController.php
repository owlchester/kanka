<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Requests\ApplyAttributeTemplate;
use App\Http\Resources\AttributeResource;
use App\Models\Campaign;
use App\Models\Entity;
use App\Services\Attributes\TemplateService;
use Illuminate\Http\JsonResponse;

class EntityAttributeTemplateApiController extends ApiController
{
    public function __construct(protected TemplateService $templateService) {}

    public function apply(ApplyAttributeTemplate $request, Campaign $campaign, Entity $entity): JsonResponse
    {
        $this->authorize('access', $campaign);
        $this->ensureBelongsTo($entity->campaign_id, $campaign->id);
        $this->authorize('update', $entity);

        $success = $this->templateService
            ->entity($entity)
            ->apply($request->input('template_id'));

        if (! $success) {
            return response()->json([
                'message' => __('entities/attributes.template.error'),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'template' => $this->templateService->templateName(),
            'data' => AttributeResource::collection($entity->attributes()->ordered()->get()),
        ]);
    }
}

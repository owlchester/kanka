<?php

namespace App\Http\Controllers;

use App\Enums\Visibility;
use App\Http\Requests\StoreRelationPreset;
use App\Models\Campaign;
use App\Models\Preset;
use App\Models\PresetType;
use Illuminate\Http\JsonResponse;

class RelationPresetController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function store(StoreRelationPreset $request, Campaign $campaign): JsonResponse
    {
        $this->authorize('relationPresets', $campaign);

        $preset = Preset::create([
            'name' => $request->validated('name'),
            'type_id' => PresetType::RELATION,
            'campaign_id' => $campaign->id,
            'visibility_id' => Visibility::All,
            'config' => $this->configFromRequest($request),
        ]);

        return response()->json($this->serializePreset($campaign, $preset), 201);
    }

    public function update(StoreRelationPreset $request, Campaign $campaign, Preset $preset): JsonResponse
    {
        $this->authorize('relationPresets', $campaign);
        $this->ensureRelationPreset($campaign, $preset);

        $preset->update([
            'name' => $request->validated('name'),
            'config' => $this->configFromRequest($request),
        ]);

        return response()->json($this->serializePreset($campaign, $preset));
    }

    public function destroy(Campaign $campaign, Preset $preset): JsonResponse
    {
        $this->authorize('relationPresets', $campaign);
        $this->ensureRelationPreset($campaign, $preset);

        $preset->delete();

        return response()->json(null, 204);
    }

    protected function ensureRelationPreset(Campaign $campaign, Preset $preset): void
    {
        if ($preset->campaign_id !== $campaign->id || $preset->type_id !== PresetType::RELATION) {
            abort(404);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function configFromRequest(StoreRelationPreset $request): array
    {
        $twoWay = $request->boolean('two_way');

        return array_filter([
            'relation' => $request->validated('relation'),
            'kinship' => $request->validated('kinship'),
            'kinship_subtype' => $request->validated('kinship_subtype'),
            'two_way' => $twoWay,
            'target_relation' => $twoWay ? $request->validated('target_relation') : null,
            'attitude' => $request->validated('attitude') !== null ? (int) $request->validated('attitude') : 0,
            'colour' => $request->validated('colour'),
            'visibility_id' => $request->validated('visibility_id') !== null ? (int) $request->validated('visibility_id') : null,
            'is_pinned' => $request->boolean('is_pinned'),
        ], fn ($value) => $value !== null && $value !== '');
    }

    /**
     * @return array<string, mixed>
     */
    protected function serializePreset(Campaign $campaign, Preset $preset): array
    {
        return [
            'id' => $preset->id,
            'name' => $preset->name,
            'config' => $preset->config ?? [],
            'update_url' => route('relations.presets.update', [$campaign, $preset]),
            'destroy_url' => route('relations.presets.destroy', [$campaign, $preset]),
        ];
    }
}

<?php

namespace App\Http\Controllers\Dashboards;

use App\Enums\Widget;
use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\CampaignDashboardWidget;
use App\Models\CampaignEvent;
use App\Services\Images\Avatar;
use App\Services\Onboarding\WriteFirstService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OnboardingWidgetController extends Controller
{
    public function state(Campaign $campaign, WriteFirstService $service): JsonResponse
    {
        $this->authorize('update', $campaign);

        $intent = $campaign->settings['onboarding'] ?? null;
        $state = $campaign->settings['onboarding_widget'] ?? [
            'step' => $intent ? 2 : 1,
            'intent' => $intent,
            'entities' => [],
            'dismissed' => false,
        ];

        $entry = $service->campaign($campaign)->firstEntry();
        if ($entry && auth()->user()->can('update', $entry)) {
            $timezone = auth()->user()->timezone ?? 'UTC';
            $postParams = match ($state['intent'] ?? null) {
                'campaign' => ['secret' => 1],
                'worldbuilding' => ['legend' => 1],
                'story' => ['backstory' => 1],
                default => [],
            };
            $state['entry'] = [
                'id' => $entry->id,
                'name' => $entry->name,
                'image' => Avatar::for($entry)->size(256)->thumbnail() ?: null,
                'edit' => $entry->url('edit'),
                'post' => route('entities.posts.create', [$campaign, $entry, ...$postParams]),
                'relation' => route('entities.relations.create', [$campaign, $entry, 'mode' => 'table']),
                'returning' => $entry->created_at->timezone($timezone)->isBefore(now($timezone)->startOfDay()),
            ];
        }

        return response()->json($state);
    }

    public function progress(Request $request, Campaign $campaign): JsonResponse
    {
        $this->authorize('update', $campaign);

        $validated = $request->validate([
            'step' => 'required|integer|min:1|max:6',
            'intent' => 'nullable|in:worldbuilding,campaign,story',
            'entity_id' => 'nullable|integer',
        ]);

        $settings = $campaign->settings ?? [];
        $state = $settings['onboarding_widget'] ?? [
            'step' => 1,
            'intent' => null,
            'entities' => [],
            'dismissed' => false,
        ];

        $state['step'] = $validated['step'];

        if (($validated['intent'] ?? null) !== null) {
            $state['intent'] = $validated['intent'];
        }

        if (($validated['entity_id'] ?? null) !== null) {
            $state['entities'][] = $validated['entity_id'];
        }

        $settings['onboarding_widget'] = $state;
        $campaign->update(['settings' => $settings]);

        CampaignEvent::create([
            'campaign_id' => $campaign->id,
            'created_by' => auth()->user()->id,
            'event' => 'onboarding_widget_step_' . $validated['step'],
        ]);

        return response()->json($state);
    }

    public function dismiss(Request $request, Campaign $campaign): JsonResponse
    {
        $this->authorize('update', $campaign);

        $validated = $request->validate([
            'step' => 'required|integer|min:1|max:6',
            'widget_id' => 'required|integer',
        ]);

        $widget = CampaignDashboardWidget::where('campaign_id', $campaign->id)
            ->where('widget', Widget::Onboarding)
            ->findOrFail($validated['widget_id']);

        $settings = $campaign->settings ?? [];
        $state = $settings['onboarding_widget'] ?? [
            'step' => $validated['step'],
            'intent' => null,
            'entities' => [],
            'dismissed' => false,
        ];

        $state['dismissed'] = true;
        $settings['onboarding_widget'] = $state;
        $campaign->update(['settings' => $settings]);

        CampaignEvent::create([
            'campaign_id' => $campaign->id,
            'created_by' => auth()->user()->id,
            'event' => 'onboarding_widget_dismissed',
            'metadata' => ['step' => $validated['step']],
        ]);

        $widget->delete();

        return response()->json(['success' => true]);
    }
}

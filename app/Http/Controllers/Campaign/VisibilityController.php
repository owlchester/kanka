<?php

namespace App\Http\Controllers\Campaign;

use App\Http\Controllers\Controller;
use App\Http\Requests\Campaigns\StoreCampaignVisibility;
use App\Models\Campaign;

class VisibilityController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function edit(Campaign $campaign)
    {
        $this->authorize('visibility', $campaign);
        $from = request()->get('from');

        return view('campaigns.forms.modals.visibility', compact('campaign', 'from'));
    }

    public function save(StoreCampaignVisibility $request, Campaign $campaign)
    {
        $this->authorize('visibility', $campaign);
        if ($request->ajax()) {
            return response()->json();
        }

        $campaign->update([
            'visibility_id' => $request->get('visibility_id'),
        ]);

        $key = $campaign->isUnlisted() ? 'unlisted' : ($campaign->isPublic() ? 'public' : 'private');
        $success = __('campaigns/public.update.' . $key, [
            'campaign' => e($campaign->name),
            'public-campaigns' => '<a href="https://kanka.io/worlds" class="text-link">' . __('footer.worlds') . '</a>',
        ]);

        if ($request->get('from') === 'overview') {
            return redirect()
                ->route('overview', $campaign)
                ->with('success_raw', $success);
        }

        return redirect()
            ->back()
            ->with('success_raw', $success);
    }
}

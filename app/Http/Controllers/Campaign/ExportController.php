<?php

namespace App\Http\Controllers\Campaign;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Services\Campaign\Exports\QueueService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;

class ExportController extends Controller
{
    public function __construct(protected QueueService $queueService)
    {
        $this->middleware('auth');
    }

    public function index(Campaign $campaign)
    {
        $this->authorize('setting', $campaign);

        return view('campaigns.export', compact('campaign'));
    }

    /**
     * Dispatch the campaign export jobs and have the user wait for a bit
     *
     * @throws AuthorizationException
     */
    public function export(Request $request, Campaign $campaign)
    {
        $this->authorize('setting', $campaign);
        if (request()->ajax()) {
            return response()->json();
        }

        if (! $request->user()->can('export', $campaign)) {
            return redirect()
                ->route('campaign.export', $campaign)
                ->withError(__('campaigns/export.errors.limit', ['campaign' => $campaign->name]));
        }

        if ($request->get('type') == 2 && ! $campaign->premium()) {
            return redirect()
                ->route('campaign.export', $campaign)
                ->withError(__('campaigns/export.errors.premium'));
        }

        $this->queueService
            ->campaign($campaign)
            ->user($request->user())
            ->type($request->get('type'))
            ->queue();

        $adminRoleName = $campaign->adminRoleName();

        return redirect()
            ->route('campaign.export', $campaign)
            ->withSuccess(__('campaigns/export.success', [
                'admin' => $adminRoleName,
            ]));
    }
}

<?php

namespace App\Http\Controllers\Campaign;

use App\Exceptions\TranslatableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Campaigns\StoreCustomDomain;
use App\Models\Campaign;
use App\Models\User;
use App\Services\Campaign\CustomDomainService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CustomDomainController extends Controller
{
    public function __construct(protected CustomDomainService $service)
    {
        $this->middleware('auth');
    }

    public function index(Campaign $campaign): View
    {
        $this->authorize('customDomain', $campaign);

        /** @var User $user */
        $user = auth()->user();
        $customDomain = $campaign->customDomain()->with('user')->first();
        $userDomain = $user->customDomain()->with('campaign')->first();
        $eligibility = $this->service->campaign($campaign)->user($user)->eligibility();
        $isEligible = ! in_array(false, $eligibility, true);

        return view('campaigns.custom-domain.index', compact(
            'campaign',
            'customDomain',
            'userDomain',
            'eligibility',
            'isEligible',
        ) + [
            'cnameTarget' => config('domains.custom.cname_target'),
        ]);
    }

    public function store(StoreCustomDomain $request, Campaign $campaign): RedirectResponse|JsonResponse
    {
        $this->authorize('customDomain', $campaign);
        if ($request->ajax()) {
            return response()->json();
        }

        /** @var User $user */
        $user = auth()->user();

        try {
            $this->service
                ->campaign($campaign)
                ->user($user)
                ->request((string) $request->validated('domain'));
        } catch (TranslatableException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors($e->getMessage());
        }

        return redirect()
            ->route('campaign.custom-domain', $campaign)
            ->with('success', __('campaigns/custom-domain.flash.requested'));
    }

    public function destroy(Request $request, Campaign $campaign): RedirectResponse|JsonResponse
    {
        $this->authorize('customDomain', $campaign);
        if ($request->ajax()) {
            return response()->json();
        }

        /** @var User $user */
        $user = auth()->user();

        $this->service
            ->campaign($campaign)
            ->user($user)
            ->remove();

        return redirect()
            ->route('campaign.custom-domain', $campaign)
            ->with('success', __('campaigns/custom-domain.flash.removed', ['campaign' => $campaign->name]));
    }
}

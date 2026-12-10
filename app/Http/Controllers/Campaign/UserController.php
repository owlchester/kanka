<?php

namespace App\Http\Controllers\Campaign;

use App\Facades\Datagrid;
use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\CampaignUser;
use App\Services\Search\DropdownPaginator;
use App\Traits\CampaignAware;
use App\Traits\Controllers\HasDatagrid;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    use CampaignAware;
    use HasDatagrid;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * @return Application|Factory|View|JsonResponse
     *
     * @throws AuthorizationException
     */
    public function index(Campaign $campaign)
    {
        $this->authorize('members', $campaign);

        $this->rows = $campaign
            ->members()
            ->sort(request()->only(['o', 'k']), ['id' => 'desc'])
            ->with([
                'user:id,name,avatar,last_login_at,has_last_login_sharing,banned_until',
                'user.campaignRoles',
            ])
            ->paginate();

        $invitations = $campaign
            ->invites()
            ->where('is_active', true)
            ->with('role')
            ->paginate();

        $roles = $campaign->roles->where('is_public', false)->all();

        Datagrid::campaign($campaign)->layout(\App\Renderers\Layouts\Campaign\CampaignUser::class);
        if (request()->ajax()) {
            return $this->campaign($campaign)->datagridAjax();
        }

        return view('campaigns.members.index', [
            'campaign' => $campaign,
            'roles' => $roles,
            'invitations' => $invitations,
            'rows' => $this->rows,
            'unlimited' => $campaign->boosted() || empty(config('limits.campaigns.members')),
        ]);
    }

    public function show(Campaign $campaign, CampaignUser $campaignUser): RedirectResponse
    {
        return redirect()->route('dashboard', $campaign);
    }

    /**
     * @return RedirectResponse
     *
     * @throws AuthorizationException
     */
    public function destroy(Campaign $campaign, CampaignUser $campaignUser)
    {
        $this->authorize('invite', $campaign);
        $this->authorize('view', [$campaignUser, $campaign]);

        $campaignUser->delete();

        return redirect()->route('campaign_users.index', $campaign);
    }

    /**
     * @return JsonResponse
     *
     * @throws AuthorizationException
     */
    public function search(Request $request, Campaign $campaign)
    {
        $this->authorize('members', $campaign);

        $term = $request->get('q', null);
        $query = $campaign->users();

        if (! empty($term)) {
            $query->where('name', 'like', '%' . $term . '%');
        }

        $query->orderBy('name', 'asc')->orderBy('id', 'asc');

        return response()->json(
            DropdownPaginator::execute(
                $query,
                $request,
                fn ($member): array => [
                    'id' => $member->id,
                    'text' => $member->name,
                ],
                legacyLimit: 5
            )
        );
    }
}

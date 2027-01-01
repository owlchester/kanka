<?php

namespace App\Http\Controllers\Search;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Services\Search\RecentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Controller that loads recently searched entities and other information for the search popout
 */
class RecentController extends Controller
{
    public function __construct(protected RecentService $recentService) {}

    /**
     * Get a user's recent searches
     */
    public function index(Campaign $campaign): JsonResponse
    {
        $recent = [];
        $this->recentService->campaign($campaign);
        if (Auth::check()) {
            $recent = $this->recentService
                ->user(Auth::user())
                ->recent();
        }

        $fulltextAllowed = $campaign->canUseFullTextSearch();
        $premiumCtaLabel = null;
        $premiumCtaUrl = null;
        if (! $fulltextAllowed && Auth::check()) {
            $user = Auth::user();
            if ($user->can('boost', $user)) {
                $premiumCtaLabel = $user->can('admin', $campaign)
                    ? __('callouts.alert.enable', ['campaign' => $campaign->name])
                    : __('callouts.alert.sponsor', ['campaign' => $campaign->name]);
                $premiumCtaUrl = route('settings.premium', ['campaign' => $campaign->id, 'f' => 'cta', 's' => 'command-center']);
            } else {
                $premiumCtaLabel = __('callouts.actions.subscription');
                $premiumCtaUrl = route('settings.subscription', ['f' => 'cta', 's' => 'command-center', 'w' => $campaign->id]);
            }
        }

        return response()->json([
            'recent' => $recent,
            'bookmarks' => $this->recentService->bookmarks(),
            'indexes' => $this->recentService->indexes(),
            'fulltext_route' => route('search.fulltext', [$campaign]),
            'texts' => [
                'recents' => __('search.lookup.recents'),
                'results' => __('search.lookup.results'),
                'bookmarks' => __('entities.bookmarks'),
                'index' => __('search.lookup.lists'),
                'hint_entries' => __('search.lookup.hint_name'),
                'hint_fulltext' => __('search.lookup.hint_fulltext'),
                'entries' => __('entities.entries'),
                'matches' => __('search.lookup.matches'),
                'everywhere' => __('search.everywhere'),
                'fulltext' => __('search.fulltext'),
                'keyboard' => __('search.lookup.keyboard', [
                    'k' => '<strong>k</strong>',
                    'esc' => '<strong>esc</strong>',
                ]),
                'pages' => __('search.lookup.pages'),
                'no_results' => __('search.lookup.nothing'),
                'fulltext_maintenance' => __('search/fulltext.maintenance'),
                'fulltext_search_available' => ! config('scout.search_maintenance', false),
                'fulltext_premium_required' => ! $fulltextAllowed,
                'fulltext_premium_title' => __('callouts.premium.title'),
                'fulltext_premium_message' => __('search/fulltext.premium'),
                'fulltext_premium_cta_label' => $premiumCtaLabel,
                'fulltext_premium_cta_url' => $premiumCtaUrl,
            ],
        ]);
    }
}

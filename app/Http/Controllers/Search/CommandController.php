<?php

namespace App\Http\Controllers\Search;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\User;
use App\Services\Search\CommandSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommandController extends Controller
{
    public function __construct(protected CommandSearchService $service) {}

    public function index(Campaign $campaign, Request $request): JsonResponse
    {
        $term = mb_trim(strip_tags($request->get('q', '')));
        $mode = $request->get('mode', 'name');

        if ($mode === 'fulltext' && ! $campaign->canUseFullTextSearch()) {
            return response()->json([
                'results' => [],
                'pages' => [],
                'premium_required' => true,
                'message' => __('search/fulltext.premium'),
            ], 403);
        }

        if (mb_strlen($term) < 2) {
            return response()->json($mode === 'fulltext' ? [
                'results' => [],
                'pages' => [],
                'maintenance' => config('scout.search_maintenance', false),
                'message' => config('scout.search_maintenance', false) ? __('search/fulltext.maintenance') : null,
            ] : ['entities' => [], 'pages' => []]);
        }

        $this->service->campaign($campaign);
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();
            $this->service->user($user);
        }

        $results = $mode === 'fulltext'
            ? $this->service->fulltext($term)
            : $this->service->name($term);

        return response()->json($results);
    }
}

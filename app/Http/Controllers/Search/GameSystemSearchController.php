<?php

namespace App\Http\Controllers\Search;

use App\Http\Controllers\Controller;
use App\Models\GameSystem;
use App\Services\Search\DropdownPaginator;
use Illuminate\Http\JsonResponse;

/**
 * Controller that loads popular game systems
 */
class GameSystemSearchController extends Controller
{
    /**
     * Get a user's recent searches
     */
    public function index(): JsonResponse
    {
        $request = request();
        $query = GameSystem::where('name', 'like', '%' . $request->get('q') . '%')
            ->withCount('campaignSystem')
            ->orderBy('campaign_system_count', 'desc')
            ->orderBy('name', 'asc')
            ->orderBy('id', 'asc');

        $payload = DropdownPaginator::execute(
            $query,
            $request,
            fn (GameSystem $system): array => [
                'id' => $system->id,
                'text' => $system->name,
            ],
            legacyLimit: 20,
            perPage: 20
        );

        $page = DropdownPaginator::requestedPage($request);

        // Add Other if it's empty
        if ($page === null && empty($payload)) {
            $other = GameSystem::where('name', 'Other')->first();
            if ($other) {
                $payload[] = [
                    'id' => $other->id,
                    'text' => __('sidebar.other'),
                ];
            }
        } elseif ($page === 1 && empty($payload['results'])) {
            $other = GameSystem::where('name', 'Other')->first();
            if ($other) {
                $payload['results'] = [[
                    'id' => $other->id,
                    'text' => __('sidebar.other'),
                ]];
                $payload['pagination']['total'] = 1;
                $payload['pagination']['more'] = false;
            }
        }

        return response()->json($payload);
    }
}

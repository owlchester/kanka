<?php

namespace App\Http\Controllers\Search;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Services\Search\LegacyMentionLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Legacy mention lookup endpoint for Summernote and TinyMCE editors.
 */
class LegacyMentionController extends Controller
{
    public function __construct(protected LegacyMentionLookupService $searchService) {}

    public function index(Request $request, Campaign $campaign): JsonResponse
    {
        $term = mb_trim($request->get('q') ?? '');
        $exclude = mb_trim($request->get('exclude') ?? '');
        if ($exclude === 'undefined') {
            $exclude = null;
        }
        if (auth()->check()) {
            $this->searchService->user(auth()->user());
        }
        if ($request->has('posts')) {
            $this->searchService->posts();
        } else {
            $this->searchService->new(true);
        }

        $this->searchService
            ->term($term)
            ->campaign($campaign)
            ->excludeIds($exclude);

        return response()->json(
            $this->searchService->find()
        );
    }
}

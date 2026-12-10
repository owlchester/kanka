<?php

namespace App\Http\Controllers\Search;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\MapMarker;
use App\Services\Search\DropdownPaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MarkerController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request, Campaign $campaign)
    {
        $term = mb_trim($request->get('q') ?? '');
        // parent map_id allowed for the marker (limits search to the markers of the map only)
        $include = $request->has('include') ? [$request->get('include')] : [];

        // marker must be in given map
        $modelClass = MapMarker::whereIn('map_id', $include);

        // Search text
        if (! empty($term)) {
            if (Str::startsWith($term, '=')) {
                $modelClass->where('name', mb_ltrim($term, '='));
            } else {
                $modelClass->where('name', 'like', "%{$term}%");
            }
            $modelClass->orderBy('name', 'asc')->orderBy('id', 'asc');
        } else {
            $modelClass->orderBy('updated_at', 'desc')->orderBy('id', 'desc');
        }

        return response()->json(
            DropdownPaginator::execute(
                $modelClass,
                $request,
                fn (MapMarker $model): array => [
                    'id' => $model->id,
                    'text' => $model->markerTitle(),
                ],
                legacyLimit: 10
            )
        );
    }
}

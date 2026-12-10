<?php

namespace App\Http\Controllers\Search;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Image;
use App\Services\Search\DropdownPaginator;

class ImageController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Campaign $campaign)
    {
        $query = Image::where('is_default', false)
            ->where('is_folder', false)
            ->withoutFonts()
            ->where('name', 'like', '%' . request()->get('q') . '%')
            ->orderBy('name', 'asc')
            ->orderBy('id', 'asc');

        return response()->json(
            DropdownPaginator::execute(
                $query,
                request(),
                fn (Image $image): array => [
                    'id' => $image->id,
                    'text' => $image->name,
                    'image' => $image->getUrl(40),
                ],
                legacyLimit: 10
            )
        );
    }
}

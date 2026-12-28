<?php

namespace App\Services\Search;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;

class DropdownPaginator
{
    public const int DEFAULT_PER_PAGE = 15;

    /**
     * Extract the requested page number from the request, or null when unpaginated.
     */
    public static function requestedPage(Request $request): ?int
    {
        if (! $request->filled('page')) {
            return null;
        }

        return max(1, $request->integer('page', 1));
    }

    /**
     * Execute a dropdown search query, returning either a legacy flat array or a paginated payload.
     *
     * @param  Builder<*>|Relation<*,*,*>  $query
     * @param  callable(mixed): array<string, mixed>  $formatter
     * @return array<int|string, mixed>
     */
    public static function execute(
        Builder|Relation $query,
        Request $request,
        callable $formatter,
        int $legacyLimit = 10,
        int $perPage = self::DEFAULT_PER_PAGE
    ): array {
        $page = self::requestedPage($request);

        if ($page === null) {
            return $query
                ->limit($legacyLimit)
                ->get()
                ->map($formatter)
                ->values()
                ->all();
        }

        $total = (clone $query)->toBase()->getCountForPagination();
        $items = $query
            ->forPage($page, $perPage)
            ->get()
            ->map($formatter)
            ->values()
            ->all();

        return self::formatResponse($items, $page, $perPage, $total);
    }

    /**
     * Format an empty dropdown response, preserving legacy vs. paginated payloads.
     *
     * @return array<int|string, mixed>
     */
    public static function emptyResponse(Request $request, int $perPage = self::DEFAULT_PER_PAGE): array
    {
        $page = self::requestedPage($request);

        if ($page === null) {
            return [];
        }

        return self::formatResponse([], $page, $perPage, 0);
    }

    /**
     * Format a paginated dropdown response payload.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{results: array<int, array<string, mixed>>, pagination: array{page: int, per_page: int, total: int, more: bool}}
     */
    public static function formatResponse(array $items, int $page, int $perPage, int $total): array
    {
        return [
            'results' => $items,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'more' => ($page * $perPage) < $total,
            ],
        ];
    }
}

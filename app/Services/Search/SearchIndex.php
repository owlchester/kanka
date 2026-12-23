<?php

namespace App\Services\Search;

class SearchIndex
{
    public const SHARDS = 8;

    public static function forCampaign(?int $campaignId): string
    {
        return 'entities_' . (abs((int) $campaignId) % self::SHARDS);
    }

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return array_map(
            fn (int $shard): string => 'entities_' . $shard,
            range(0, self::SHARDS - 1),
        );
    }
}

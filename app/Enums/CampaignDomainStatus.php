<?php

namespace App\Enums;

enum CampaignDomainStatus: int
{
    case Pending = 1;
    case Active = 2;
    case Suspended = 3;

    public function isActive(): bool
    {
        return $this === self::Active;
    }
}

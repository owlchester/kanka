<?php

namespace App\Services\Mentions;

final readonly class MentionRenderOptions
{
    public function __construct(
        public bool $onlyName = false,
        public bool $isCopying = false,
        public bool $renderMapPreview = false,
        public bool $inlineOnly = false,
    ) {}
}

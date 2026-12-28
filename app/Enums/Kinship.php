<?php

namespace App\Enums;

enum Kinship: string
{
    case Parent = 'parent';
    case Child = 'child';
    case Partner = 'partner';
    case Sibling = 'sibling';

    public function inverse(): self
    {
        return match ($this) {
            self::Parent => self::Child,
            self::Child => self::Parent,
            self::Partner => self::Partner,
            self::Sibling => self::Sibling,
        };
    }

    public function isSymmetric(): bool
    {
        return $this->inverse() === $this;
    }

    public function defaultLabel(): string
    {
        return __('entities/relations.kinships.' . $this->value);
    }

    /**
     * @return KinshipSubtype[]
     */
    public function allowedSubtypes(): array
    {
        return KinshipSubtype::allowedFor($this);
    }
}

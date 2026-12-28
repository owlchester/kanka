<?php

namespace App\Enums;

enum KinshipSubtype: string
{
    // Lineage (parent / child)
    case Biological = 'biological';
    case Adopted = 'adopted';
    case Foster = 'foster';
    case Step = 'step';
    case Bastard = 'bastard';

    // Sibling
    case Full = 'full';
    case Half = 'half';

    // Partner
    case Married = 'married';
    case Betrothed = 'betrothed';
    case Partner = 'partner';
    case Divorced = 'divorced';
    case Widowed = 'widowed';
    case Affair = 'affair';

    /**
     * @return self[]
     */
    public static function allowedFor(Kinship $kinship): array
    {
        return match ($kinship) {
            Kinship::Parent, Kinship::Child => [
                self::Biological,
                self::Adopted,
                self::Foster,
                self::Step,
                self::Bastard,
            ],
            Kinship::Partner => [
                self::Married,
                self::Betrothed,
                self::Partner,
                self::Divorced,
                self::Widowed,
                self::Affair,
            ],
            Kinship::Sibling => [
                self::Full,
                self::Half,
                self::Adopted,
                self::Step,
                self::Foster,
            ],
        };
    }

    public function isValidFor(Kinship $kinship): bool
    {
        return in_array($this, self::allowedFor($kinship), true);
    }

    public function label(): string
    {
        return __('entities/relations.kinship_subtypes.' . $this->value);
    }
}

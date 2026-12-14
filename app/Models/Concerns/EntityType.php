<?php

namespace App\Models\Concerns;

use App\Enums\EntityTypeCode;

/**
 * @property ?int $type_id
 */
trait EntityType
{
    public function isAbility(): bool
    {
        return $this->type_id === EntityTypeCode::Ability->id();
    }

    public function isCharacter(): bool
    {
        return $this->type_id === EntityTypeCode::Character->id();
    }

    public function isLocation(): bool
    {
        return $this->type_id === EntityTypeCode::Location->id();
    }

    public function isFamily(): bool
    {
        return $this->type_id === EntityTypeCode::Family->id();
    }

    public function isMap(): bool
    {
        return $this->type_id === EntityTypeCode::Map->id();
    }

    public function isQuest(): bool
    {
        return $this->type_id === EntityTypeCode::Quest->id();
    }

    public function isOrganisation(): bool
    {
        return $this->type_id === EntityTypeCode::Organisation->id();
    }

    public function isRace(): bool
    {
        return $this->type_id === EntityTypeCode::Race->id();
    }

    public function isTimeline(): bool
    {
        return $this->type_id === EntityTypeCode::Timeline->id();
    }

    public function isCreature(): bool
    {
        return $this->type_id === EntityTypeCode::Creature->id();
    }

    public function isEvent(): bool
    {
        return $this->type_id === EntityTypeCode::Event->id();
    }

    public function isDiceRoll(): bool
    {
        return $this->type_id === EntityTypeCode::DiceRoll->id();
    }

    public function isAttributeTemplate(): bool
    {
        return $this->type_id === EntityTypeCode::AttributeTemplate->id();
    }

    public function isTag(): bool
    {
        return $this->type_id === EntityTypeCode::Tag->id();
    }

    public function isItem(): bool
    {
        return $this->type_id === EntityTypeCode::Item->id();
    }

    public function isConversation(): bool
    {
        return $this->type_id === EntityTypeCode::Conversation->id();
    }
}

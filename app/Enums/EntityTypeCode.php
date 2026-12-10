<?php

namespace App\Enums;

use App\Models\Ability;
use App\Models\AttributeTemplate;
use App\Models\Bookmark;
use App\Models\Calendar;
use App\Models\Character;
use App\Models\Conversation;
use App\Models\Creature;
use App\Models\DiceRoll;
use App\Models\EntityType;
use App\Models\Event;
use App\Models\Family;
use App\Models\Item;
use App\Models\Journal;
use App\Models\Location;
use App\Models\Map;
use App\Models\Note;
use App\Models\Organisation;
use App\Models\Quest;
use App\Models\Race;
use App\Models\Tag;
use App\Models\Timeline;
use App\Models\Whiteboard;
use App\Services\Campaign\EntityTypeRegistry;

enum EntityTypeCode: string
{
    case Character = 'character';
    case Family = 'family';
    case Location = 'location';
    case Organisation = 'organisation';
    case Item = 'item';
    case Note = 'note';
    case Event = 'event';
    case Calendar = 'calendar';
    case Race = 'race';
    case Quest = 'quest';
    case Journal = 'journal';
    case Tag = 'tag';
    case DiceRoll = 'dice_roll';
    case Conversation = 'conversation';
    case AttributeTemplate = 'attribute_template';
    case Ability = 'ability';
    case Map = 'map';
    case Timeline = 'timeline';
    case Bookmark = 'bookmark';
    case Creature = 'creature';
    case Whiteboard = 'whiteboard';

    public function id(): int
    {
        return app(EntityTypeRegistry::class)->id($this);
    }

    public function entityType(): EntityType
    {
        return app(EntityTypeRegistry::class)->model($this);
    }

    public function pluralCode(): string
    {
        return match ($this) {
            self::Character => 'characters',
            self::Family => 'families',
            self::Location => 'locations',
            self::Organisation => 'organisations',
            self::Item => 'items',
            self::Note => 'notes',
            self::Event => 'events',
            self::Calendar => 'calendars',
            self::Race => 'races',
            self::Quest => 'quests',
            self::Journal => 'journals',
            self::Tag => 'tags',
            self::DiceRoll => 'dice_rolls',
            self::Conversation => 'conversations',
            self::AttributeTemplate => 'attribute_templates',
            self::Ability => 'abilities',
            self::Map => 'maps',
            self::Timeline => 'timelines',
            self::Bookmark => 'bookmarks',
            self::Creature => 'creatures',
            self::Whiteboard => 'whiteboards',
        };
    }

    /**
     * @return class-string
     */
    public function modelClass(): string
    {
        return match ($this) {
            self::Character => Character::class,
            self::Family => Family::class,
            self::Location => Location::class,
            self::Organisation => Organisation::class,
            self::Item => Item::class,
            self::Note => Note::class,
            self::Event => Event::class,
            self::Calendar => Calendar::class,
            self::Race => Race::class,
            self::Quest => Quest::class,
            self::Journal => Journal::class,
            self::Tag => Tag::class,
            self::DiceRoll => DiceRoll::class,
            self::Conversation => Conversation::class,
            self::AttributeTemplate => AttributeTemplate::class,
            self::Ability => Ability::class,
            self::Map => Map::class,
            self::Timeline => Timeline::class,
            self::Bookmark => Bookmark::class,
            self::Creature => Creature::class,
            self::Whiteboard => Whiteboard::class,
        };
    }

    public function singularKey(): string
    {
        return 'entities.' . $this->value;
    }

    public function pluralKey(): string
    {
        return 'entities.' . $this->pluralCode();
    }

    public static function tryFromPlural(string $plural): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->pluralCode() === $plural) {
                return $case;
            }
        }

        return null;
    }

    public static function tryFromAny(self|string $value): ?self
    {
        if ($value instanceof self) {
            return $value;
        }

        return self::tryFrom($value) ?? self::tryFromPlural($value);
    }

    public static function tryFromId(int $id): ?self
    {
        return app(EntityTypeRegistry::class)->codeForId($id);
    }

    /**
     * @return array<string, int>
     */
    public static function ids(): array
    {
        return app(EntityTypeRegistry::class)->idsByCode();
    }

    /**
     * @return list<int>
     */
    public static function allIds(): array
    {
        return app(EntityTypeRegistry::class)->allIds();
    }

    /**
     * @return list<string>
     */
    public static function codes(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function isStandardId(int $id): bool
    {
        return app(EntityTypeRegistry::class)->isStandardId($id);
    }
}

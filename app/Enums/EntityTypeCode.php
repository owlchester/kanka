<?php

namespace App\Enums;

use App\Http\Requests\StoreAbility;
use App\Http\Requests\StoreAttributeTemplate;
use App\Http\Requests\StoreBookmark;
use App\Http\Requests\StoreCalendar;
use App\Http\Requests\StoreCharacter;
use App\Http\Requests\StoreConversation;
use App\Http\Requests\StoreCreature;
use App\Http\Requests\StoreDiceRoll;
use App\Http\Requests\StoreEvent;
use App\Http\Requests\StoreFamily;
use App\Http\Requests\StoreItem;
use App\Http\Requests\StoreJournal;
use App\Http\Requests\StoreLocation;
use App\Http\Requests\StoreMap;
use App\Http\Requests\StoreNote;
use App\Http\Requests\StoreOrganisation;
use App\Http\Requests\StoreQuest;
use App\Http\Requests\StoreRace;
use App\Http\Requests\StoreTag;
use App\Http\Requests\StoreTimeline;
use App\Http\Requests\StoreWhiteboard;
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
use Illuminate\Foundation\Http\FormRequest;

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

    /**
     * @return class-string<FormRequest>
     */
    public function storeRequestClass(): string
    {
        return match ($this) {
            self::Character => StoreCharacter::class,
            self::Family => StoreFamily::class,
            self::Location => StoreLocation::class,
            self::Organisation => StoreOrganisation::class,
            self::Item => StoreItem::class,
            self::Note => StoreNote::class,
            self::Event => StoreEvent::class,
            self::Calendar => StoreCalendar::class,
            self::Race => StoreRace::class,
            self::Quest => StoreQuest::class,
            self::Journal => StoreJournal::class,
            self::Tag => StoreTag::class,
            self::DiceRoll => StoreDiceRoll::class,
            self::Conversation => StoreConversation::class,
            self::AttributeTemplate => StoreAttributeTemplate::class,
            self::Ability => StoreAbility::class,
            self::Map => StoreMap::class,
            self::Timeline => StoreTimeline::class,
            self::Bookmark => StoreBookmark::class,
            self::Creature => StoreCreature::class,
            self::Whiteboard => StoreWhiteboard::class,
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

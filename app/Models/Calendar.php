<?php

namespace App\Models;

use App\Enums\EntityTypeCode;
use App\Models\Concerns\Acl;
use App\Models\Concerns\HasCampaign;
use App\Models\Relations\CalendarRelations;
use App\Observers\CalendarObserver;
use App\Services\Calendars\CalendarChronology;
use App\Traits\ExportableTrait;
use App\ValueObjects\Calendars\CalendarDefinition;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Class Calendar
 *
 * @property string $date
 * @property int $start_offset
 * @property array $months
 * @property array $years
 * @property array $eras
 * @property array $weekdays
 * @property array $week_names
 * @property array $month_aliases
 * @property array $seasons
 * @property array $moons
 * @property ?array $leap_rules
 * @property string $reset
 * @property string $format
 * @property string $suffix
 * @property array $parameters
 * @property bool|int $skip_year_zero
 * @property bool|int $show_birthdays
 */
#[ObservedBy(CalendarObserver::class)]
class Calendar extends MiscModel
{
    use Acl;
    use CalendarRelations;
    use ExportableTrait;
    use HasCampaign;
    use HasFactory;

    protected $fillable = [
        'campaign_id',
        'start_offset',
        'is_private',
        'parameters',
        'months',
        'weekdays',
        'years',
        'eras',
        'seasons',
        'moons',
        'date',
        'suffix',
        'skip_year_zero',
        'epochs',
        'month_aliases',
        'week_names',
        'reset',
        'is_incrementing',
        'format',
        'show_birthdays',

        // Leap year
        'has_leap_year',
        'leap_year_amount', // Add X number of days
        'leap_year_month', // At the end of month X
        'leap_year_offset', // every X years
        'leap_year_start', // X year is a leap year
        'leap_rules',

    ];

    /** @var array<string, string> */
    public $casts = [
        'parameters' => 'array',
        'months' => 'array',
        'weekdays' => 'array',
        'years' => 'array',
        'eras' => 'array',
        'seasons' => 'array',
        'moons' => 'array',
        'week_names' => 'array',
        'month_aliases' => 'array',
        'leap_rules' => 'array',
    ];

    protected array $foreignExport = [
        'calendarWeather',
    ];

    protected array $cachedCurrentDate;

    protected ?CalendarDefinition $cachedDefinition = null;

    /** Format a year using its era when one matches. */
    public function yearName(int|string $year): string
    {
        $eraYear = $this->eraYearName($year);
        if ($eraYear !== null) {
            return $eraYear;
        }

        return Arr::get($this->years, $year) ?? ($year . ' ' . $this->suffix);
    }

    /** Format a year in its era, or return null when no era matches. */
    public function eraYearName(int|string $year): ?string
    {
        $era = $this->eraForYear($year);

        return $era !== null ? $era['number'] . ' ' . $era['suffix'] : null;
    }

    /**
     * Resolve the matching era details for a year, or null when no era matches.
     *
     * @return array{name: string, suffix: string, number: int}|null
     */
    public function eraForYear(int|string $year): ?array
    {
        $eras = $this->eras;
        if (! is_array($eras)) {
            return null;
        }

        $yearInt = (int) $year;

        foreach ($eras as $era) {
            if (! is_array($era) || ! is_string($era['suffix'] ?? null)) {
                continue;
            }

            $start = $era['start_year'] ?? null;
            $end = $era['end_year'] ?? null;
            if (($start === null || $yearInt >= $start) && ($end === null || $yearInt <= $end)) {
                $number = $start === null ? abs($yearInt) : $yearInt - $start + 1;

                return [
                    'name' => is_string($era['name'] ?? null) ? $era['name'] : '',
                    'suffix' => $era['suffix'],
                    'number' => $number,
                ];
            }
        }

        return null;
    }

    public function currentDate(?string $value = null): mixed
    {
        // If we have no date saved at all, skip this part. This happens when an entity was changed to the calendar
        // type and most fields are missing.
        if (empty($this->date)) {
            return null;
        }

        if ($value == 'year') {
            return $this->cacheCurrentDate()[0] ?? 0;
        } elseif ($value == 'month') {
            return $this->cacheCurrentDate()[1] ?? 1;
        } elseif ($value == 'date') {
            return $this->cacheCurrentDate()[2] ?? 1;
        }

        return null;
    }

    /**
     * Get the calendar's current date
     */
    public function currentYear(): int
    {
        return $this->cacheCurrentDate()[0] ?? 0;
    }

    /**
     * Get the calendar's current month
     */
    public function currentMonth(): int
    {
        return $this->cacheCurrentDate()[1] ?? 1;
    }

    /**
     * Get the calendar's current day
     */
    public function currentDay(): int
    {
        return $this->cacheCurrentDate()[2] ?? 1;
    }

    /**
     * Format a year, month, and day according to the calendar's custom format or default layout.
     */
    public function formatDate(int|string $year, int|string $month, int|string $day): string
    {
        $name = Arr::get($this->months, ((int) $month - 1) . '.name');
        $monthName = is_string($name) ? $name : (string) $month;

        if (empty($this->format)) {
            return $day . ' ' . $monthName . ', ' . $this->yearName($year);
        }

        $era = $this->eraForYear($year);
        $namedYear = is_array($this->years) ? Arr::get($this->years, $year) : null;
        $yearValue = $era !== null
            ? (string) $era['number']
            : (string) ($namedYear ?? $year);
        $suffix = $era !== null ? $era['suffix'] : (string) ($this->suffix ?? '');
        $eraSuffix = $era !== null ? $era['suffix'] : '';
        $eraName = $era !== null ? $era['name'] : '';

        $formatted = strtr($this->format, [
            'd' => (string) $day,
            'm' => (string) $month,
            'M' => $monthName,
            'y' => $yearValue,
            's' => $suffix,
            'e' => $eraSuffix,
            'E' => $eraName,
        ]);

        return trim((string) preg_replace('/\s{2,}/', ' ', $formatted));
    }

    /**
     * Get the calendar's nice date
     */
    public function niceDate(?string $date = null): string
    {
        if (empty($date)) {
            $date = $this->date;
        }
        if (empty($date)) {
            return '';
        }

        [$year, $month, $day] = $this->dateArray($date);

        return $this->formatDate($year, $month, $day);
    }

    /**
     * Get a list of months for select fields
     */
    public function monthList(): array
    {
        $months = [];
        $i = 1;
        foreach ($this->months ?? [] as $month) {
            $months[$i] = $month['name'];
            $i++;
        }

        return $months;
    }

    /**
     * Get the length as a data-property for each of the calendar's months
     */
    public function monthDataProperties(): array
    {
        $monthData = [];
        $i = 1;
        foreach ($this->months ?? [] as $month) {
            $monthData[$i] = ['data-length' => $month['length']];
            $i++;
        }

        return $monthData;
    }

    /**
     * Build the list of days for a month
     */
    public function dayList(?int $month = null): array
    {
        if (empty($month)) {
            $month = $this->currentMonth();
        }
        $monthId = $month - ($month > 0 ? 1 : 0);
        // if the current month no longer exists, reset it to the first month
        if ($monthId > (count($this->months ?? []) - 1)) {
            $monthId = 0;
        }
        $days = [];
        $currentMonth = ($this->months ?? [])[$monthId];
        for ($i = 1; $i <= $currentMonth['length']; $i++) {
            $days[$i] = $i;
        }

        $extraDays = 0;
        foreach ($this->resolvedLeapRules() as $rule) {
            if ($rule['month'] === (int) $month && $rule['amount'] > 0) {
                $extraDays += $rule['amount'];
            }
        }

        // We might be on a year with leap years, but the js is too complex so let's just assume
        $start = count($days);
        for ($i = 1; $i <= $extraDays; $i++) {
            $day = $start + $i;
            $days[$day] = $day;
        }

        return $days;
    }

    /**
     * Resolve leap rules from the JSON column or fall back to legacy single-rule columns.
     *
     * @return list<array{amount: int, month: int, interval: int, start: int}>
     */
    public function resolvedLeapRules(): array
    {
        if ($this->leap_rules !== null) {
            $rules = [];
            foreach ($this->leap_rules as $rule) {
                if (! is_array($rule)) {
                    continue;
                }
                $rules[] = [
                    'amount' => (int) ($rule['amount'] ?? 0),
                    'month' => (int) ($rule['month'] ?? 1),
                    'interval' => max(1, (int) ($rule['interval'] ?? 1)),
                    'start' => (int) ($rule['start'] ?? 0),
                ];
            }

            return $rules;
        }

        if (! (bool) $this->has_leap_year) {
            return [];
        }

        return [[
            'amount' => (int) $this->leap_year_amount,
            'month' => (int) $this->leap_year_month,
            'interval' => max(1, (int) $this->leap_year_offset),
            'start' => (int) $this->leap_year_start,
        ]];
    }

    /**
     * Detach children when moving this entity from one campaign to another
     */
    public function detach(): void
    {
        foreach ($this->calendarEvents as $child) {
            $child->delete();
        }
    }

    /**
     * Determine if the calendar configuration can be rendered successfully
     */
    public function missingDetails(): bool
    {
        $months = $this->months;
        $weekdays = $this->weekdays;
        if (! is_array($months) || $months === [] || ! is_array($weekdays) || count($weekdays) < 2) {
            return true;
        }

        try {
            $this->definition();
        } catch (InvalidArgumentException) {
            return true;
        }

        return false;
    }

    /**
     * Get the entity_type id from the entity_types table
     */
    public function entityTypeId(): int
    {
        return (int) EntityTypeCode::Calendar->id();
    }

    /**
     * Cache the current date explode method
     */
    protected function cacheCurrentDate(): array
    {
        if (isset($this->cachedCurrentDate)) {
            return $this->cachedCurrentDate;
        }

        $date = mb_ltrim($this->date, '-');
        $this->cachedCurrentDate = explode('-', $date);

        if (Str::startsWith($this->date, '-')) {
            $this->cachedCurrentDate[0] = '-' . $this->cachedCurrentDate[0];
        }

        return $this->cachedCurrentDate;
    }

    /**
     * Get the date as an array
     */
    public function dateArray(?string $date = null): array
    {
        if (empty($date)) {
            $date = $this->date;
        }

        $isNegativeYear = Str::startsWith($date, '-');
        $date = explode('-', mb_ltrim($date, '-'));

        if (count($date) !== 3) {
            return [1, 1, 1];
        }

        return [
            $isNegativeYear ? '-' . $date[0] : $date[0],
            max($date[1], 1),
            max($date[2], 1),
        ];
    }

    /**
     * Get the number of days in a year
     */
    public function daysInYear(): int
    {
        $days = 0;
        foreach ($this->months ?? [] as $month) {
            $days += Arr::get($month, 'length', 1);
        }

        return $days;
    }

    public function definition(): CalendarDefinition
    {
        return $this->cachedDefinition ??= CalendarDefinition::fromCalendar($this);
    }

    public function chronology(): CalendarChronology
    {
        return new CalendarChronology($this->definition());
    }

    /**
     * Default calendar layout
     */
    public function defaultLayout(): string
    {
        return $this->yearlyLayout() ? 'year' : 'month';
    }

    /**
     * Determine if the calendar defaults to a yearly layout
     */
    public function yearlyLayout(): bool
    {
        return Arr::get($this->parameters, 'layout') === 'yearly';
    }

    /**
     * Determine if the calendar skips year zero.
     */
    public function hasYearZero(): bool
    {
        return ! $this->skip_year_zero;
    }
}

<?php

namespace App\Renderers;

use App\Enums\EntityEventTypes;
use App\Models\Calendar;
use App\Models\Entity;
use App\Models\Post;
use App\Models\Reminder;
use App\Services\Calendars\CalendarChronology;
use App\Services\Calendars\DaysService;
use App\Services\Calendars\LegacyRecurrenceAdapter;
use App\Services\Calendars\MoonPhase;
use App\Services\Calendars\MoonService;
use App\Services\Calendars\OccurrenceEngine;
use App\Services\Calendars\SeasonService;
use App\Services\Calendars\WeatherService;
use App\Traits\CalendarAware;
use App\Traits\CampaignAware;
use App\Traits\RequestAware;
use App\ValueObjects\Calendars\CalendarDate;
use App\ValueObjects\Calendars\RecurrenceRule;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CalendarRenderer
{
    use CalendarAware;
    use CampaignAware;
    use RequestAware;

    /**
     * Segments of the date
     */
    protected bool $segments;

    /**
     * Current month
     */
    protected int $month;

    /**
     * Current Year
     */
    protected int $year;

    /**
     * Named Weeks
     */
    protected array $weeks = [];

    /**
     * Array of weirdly recurring events
     */
    protected array $recurring = [];

    /**
     * Layout option
     */
    protected string $layout = 'year';

    /**
     * Events displayed on the calendar view
     */
    protected array $events = [];

    /**
     * Start date of events displayed on the calendar view
     */
    protected array $eventStart = [];

    /**
     * End date of events displayed on the calendar view
     */
    protected array $eventEnd = [];

    protected array $dayData;

    protected array $remainingRecurring;

    private CalendarChronology $chronology;

    public function __construct(
        protected MoonService $moonService,
        protected SeasonService $seasonService,
        protected WeatherService $weatherService,
        protected DaysService $daysService,
        protected LegacyRecurrenceAdapter $recurrenceAdapter,
    ) {}

    public function prepare(): self
    {
        $this->buildCurrentSegments();

        return $this;
    }

    /**
     * Get previous month link
     */
    public function previous(bool $title = false): string
    {
        $month = $this->getMonth(-1);
        $year = $this->getYear();
        $months = $this->calendar->months ?? [];

        // Yearly navigation
        if ($this->isYearlyLayout()) {
            $year--;
            if (! $this->calendar->hasYearZero() && $year == 0) {
                $year--;
            }
            if ($title) {
                return (string) $year;
            } else {
                return route(
                    'entities.show',
                    [$this->campaign, 'entity' => $this->calendar->entity, 'layout' => 'year', 'year' => $year]
                );
            }
        }

        if ($month <= 0) {
            $year--;
            if (! $this->calendar->hasYearZero() && $year == 0) {
                $year--;
            }
            $month = count($months);
        }

        if ($title) {
            return $months[$month - 1]['name'] . " {$year}";
        }

        $routeOptions = [$this->campaign, 'entity' => $this->calendar->entity, 'month' => $month, 'year' => $year];
        if ($this->calendar->defaultLayout() === 'year') {
            // @phpstan-ignore-next-line
            $routeOptions['layout'] = $this->isYearlyLayout() ? 'year' : 'month';
        }

        return route(
            'entities.show',
            $routeOptions
        );
    }

    /**
     * Build a link to a year
     */
    public function linkToYear(bool $next = true): string
    {
        $month = $this->getMonth();
        $year = $this->getYear($next ? 1 : -1);
        if (! $this->calendar->hasYearZero() && $year == 0) {
            if ($next) {
                $year++;
            } else {
                $year--;
            }
        }

        $options = [
            'campaign' => $this->campaign,
            'entity' => $this->calendar->entity,
            'month' => $month,
            'year' => $year,
        ];
        if ($this->isYearlyLayout()) {
            if (! $this->calendar->yearlyLayout()) {
                $options['layout'] = 'year';
            }
            unset($options['month']);
        } elseif ($this->calendar->yearlyLayout()) {
            $options['layout'] = 'month';
        }

        return route(
            'entities.show',
            $options
        );
    }

    /**
     * Get the title to a year
     */
    public function titleToYear(bool $next = true): string
    {
        $month = $this->getMonth();
        $year = $this->getYear($next ? 1 : -1);
        if (! $this->calendar->hasYearZero() && $year == 0) {
            if ($next) {
                $year++;
            } else {
                $year--;
            }
        }

        if ($this->isYearlyLayout()) {
            return (string) $year;
        }

        $months = $this->calendar->months ?? [];

        return $months[$month - 1]['name'] . " {$year}";
    }

    /**
     * Get current year-month
     */
    public function currentMonthName(): string
    {
        $months = $this->calendar->months ?? [];
        $month = $months[$this->getMonth(-1)];
        $monthName = e(Arr::get($month, 'name', ''));
        $monthName = '' . $monthName . '';

        return $this->isYearlyLayout() ? '' : $monthName;
    }

    public function currentYearName(): string
    {
        // Year name
        $year = $this->getYear();
        $eraYear = $this->calendar->eraYearName($year);
        if ($eraYear !== null) {
            $yearText = e($eraYear);
        } elseif (isset(($this->calendar->years ?? [])[$year])) {
            $yearText = '<span title="' . e((string) $year) . '">' . e($this->calendar->years[$year]) . '</span>';
        } else {
            $yearText = (string) $year;
        }

        return $yearText;
    }

    public function monthAlias(): string
    {
        $months = $this->calendar->months ?? [];
        $month = $months[$this->getMonth(-1)];
        $alias = Arr::get($month, 'alias', '');

        if (empty($alias)) {
            return '';
        }

        // Month alias is already escaped on saving so let's skip it here
        return $alias;
    }

    /**
     * Get next month link
     */
    public function next($title = false): string
    {
        $month = $this->getMonth(1);
        $year = $this->getYear();
        $months = $this->calendar->months ?? [];

        // Yearly navigation
        if ($this->isYearlyLayout()) {
            $year++;
            if (! $this->calendar->hasYearZero() && $year == 0) {
                $year++;
            }
            if ($title) {
                return (string) $year;
            } else {
                return route(
                    'entities.show',
                    [$this->campaign, 'entity' => $this->calendar->entity, 'layout' => 'year', 'year' => $year]
                );
            }
        }

        if ($month > count($months)) {
            $year++;
            if (! $this->calendar->hasYearZero() && $year == 0) {
                $year++;
            }
            $month = 1;
        }

        if ($title) {
            return $months[$month - 1]['name'] . " {$year}";
        }

        $routeOptions = [$this->campaign, 'entity' => $this->calendar->entity, 'month' => $month, 'year' => $year];
        if ($this->calendar->yearlyLayout()) {
            // @phpstan-ignore-next-line
            $routeOptions['layout'] = $this->isYearlyLayout() ? 'year' : 'month';
        }

        return route(
            'entities.show',
            $routeOptions
        );
    }

    /**
     * Build the calendar events for a month view
     *
     * @return array
     */
    public function buildForMonth()
    {
        // Number of weeks in this month?
        $weekdays = $this->calendar->weekdays ?? [];
        $months = $this->calendar->months ?? [];
        $month = $months[$this->getMonth() - 1];
        $data = [];

        // If weeks reset on the first day of the week, skip the offset
        $offset = 0;
        if (empty($this->calendar->reset) || ($this->calendar->reset === 'year' && $this->getMonth() != 1)) {
            $offset = $this->weekStartoffset();

            if ($this->calendar->start_offset > 0) {
                $offset += $this->calendar->start_offset;
            } elseif ($this->calendar->start_offset < 0) {
                $offset += count($weekdays) + $this->calendar->start_offset;
            }
        }
        $events = $this->events();

        if (Arr::get($month, 'type') == 'intercalary') {
            $offset = 0;
        }

        // If the offset is higher than a week, let's scale it down a week to avoid an empty week row
        if ($offset >= count($weekdays)) {
            $offset -= count($weekdays);
        }

        // Define the week number from the start of the year
        $weekNumber = $this->startingWeekNumber();
        // dump("starting week number: " . $weekNumber);

        $monthLength = $this->chronology->daysInMonth($this->getYear(), $this->getMonth());
        $weekLength = 0;
        $week = [];
        $this->remainingRecurring = [];

        // Calc julian based on previous months
        $julian = 1;
        for ($passedMonth = 1; $passedMonth < $this->getMonth(); $passedMonth++) {
            $passedMonthData = $months[$passedMonth - 1];
            $julian += $passedMonthData['length'];
        }

        $ordinal = $monthLength > 0
            ? $this->chronology->toOrdinal(new CalendarDate($this->getYear(), $this->getMonth(), 1))
            : 0;

        for ($day = 1; $day <= $monthLength; $day++) {
            if ($offset > 0) {
                $week[] = null;
                $offset--;
                $day--;
            } else {
                $exact = $this->getYear() . '-' . $this->getMonth() . '-' . $day;
                $this->dayData = [
                    'day' => $day,
                    'year' => $this->getYear(),
                    'month' => $this->getMonth(),
                    'events' => [],
                    'date' => $exact,
                    'isToday' => false,
                    'julian' => $julian,
                ];

                if (isset($events[$exact])) {
                    $this->dayData['events'] = $events[$exact];
                }

                if ($exact == $this->calendar->date) {
                    $this->dayData['isToday'] = true;
                }

                if ($this->moonService->has($ordinal)) {
                    $this->dayData['moons'] = $this->moonService->get($ordinal);
                }

                if ($this->weatherService->has($exact)) {
                    $this->dayData['weather'] = $this->weatherService->get($exact);
                }

                $monthday = $this->getMonth() . '-' . $day;
                if ($this->seasonService->has($monthday)) {
                    $this->dayData['season'] = $this->seasonService->get($monthday);
                }

                // Add recurring events that span multiple days from the previous call
                if (! empty($this->remainingRecurring)) {
                    $this->recurringReminders();
                }
                if (! empty($this->recurring)) {
                    $this->addMoonReminders($day);
                }

                $week[] = $this->dayData;
                $julian++;
                $ordinal++;
            }

            $weekLength++;

            if (count($week) >= count($weekdays)) {
                $data[$weekNumber] = $week;
                $week = [];
                $weekNumber++;
            }
        }

        // Fill in the last week?
        $lastWeekDiff = count($week) - count($weekdays);
        if ($lastWeekDiff < 0) {
            if (abs($lastWeekDiff) >= count($weekdays)) {
                $lastWeekDiff += count($weekdays);
            }
            for ($day = $lastWeekDiff; $day < 0; $day++) {
                $week[] = null;
            }
        }

        $data[$weekNumber] = $week;

        return $data;
    }

    /**
     * Build the calendar for the yearly view
     */
    public function buildForYear(): array
    {
        // Number of weeks in this month?
        $weekdays = $this->calendar->weekdays ?? [];
        $months = $this->calendar->months ?? [];
        $julian = 1;
        $data = [];

        $events = $this->events();

        $offset = 0;
        if (empty($this->calendar->reset) || ($this->calendar->reset === 'year' && $this->getMonth() != 1)) {
            $offset = $this->weekStartoffset();

            if ($this->calendar->start_offset > 0) {
                $offset += $this->calendar->start_offset;
            } elseif ($this->calendar->start_offset < 0) {
                $offset += count($weekdays) + $this->calendar->start_offset;
            }
        }

        // Add empty days for the beginning of the year
        for ($i = $offset; $i > 0; $i--) {
            $data[] = null;
        }

        $weekLength = count($weekdays);
        $monthNumber = 1;
        $weekNumber = $offset > 0 && empty($this->calendar->reset) ? 2 : 1;
        // dump('Starting week number: ' . $weekNumber);
        $totalDay = 1;
        $weekday = 1;
        $ordinal = ! empty($months)
            ? $this->chronology->toOrdinal(new CalendarDate($this->getYear(), 1, 1))
            : 0;
        foreach ($months as $month) {
            // dump('Month: ' . $month['name']);
            // if ($weekNumber)
            $month = $months[$monthNumber - 1];
            $this->month = $monthNumber;

            $monthLength = $this->chronology->daysInMonth($this->getYear(), $monthNumber);
            $week = [];
            $currentPosition = 0;

            // If the month is intercalary, we need to offset to the "beginning" of the week
            if (Arr::get($month, 'type') == 'intercalary') {
                $totalDays = count($data);
                $emptyDaysToFill = $weekLength - ($totalDays % $weekLength);
                $currentPosition = $weekLength - $emptyDaysToFill; // On which week day we currently are

                // Don't fill a whole empty week
                if ($emptyDaysToFill == $weekLength) {
                    $emptyDaysToFill = 0;
                }

                for ($d = 0; $d < $emptyDaysToFill; $d++) {
                    $data[] = [];
                }
            }

            // Add each day of the month to the day thing
            $this->remainingRecurring = [];
            $endedWeek = false;
            $ordinal = $monthLength > 0
            ? $this->chronology->toOrdinal(new CalendarDate($this->getYear(), $this->getMonth(), 1))
            : 0;

            for ($day = 1; $day <= $monthLength; $day++) {
                $endedWeek = false;
                $exact = $this->getYear() . '-' . $monthNumber . '-' . $day;
                // if ($weekNumber < 13) dump('new day ' . $weekday . ', ' . $totalDay . ', ' . $exact);
                $this->dayData = [
                    'day' => $day,
                    'events' => [],
                    'date' => $exact,
                    'year' => $this->getYear(),
                    'julian' => $julian,
                    'isToday' => false,
                    'month' => $month['name'],
                    'week' => Arr::get($month, 'type') == 'intercalary' ? null : $weekNumber,
                ];

                if (isset($events[$exact])) {
                    $this->dayData['events'] = $events[$exact];
                }

                if ($exact == $this->calendar->date) {
                    $this->dayData['isToday'] = true;
                }

                if ($this->moonService->has($ordinal)) {
                    $this->dayData['moons'] = $this->moonService->get($ordinal);
                }
                if ($this->weatherService->has($exact)) {
                    $this->dayData['weather'] = $this->weatherService->get($exact);
                }

                if (! empty($this->remainingRecurring)) {
                    $this->recurringReminders();
                }
                if (! empty($this->recurring)) {
                    $this->addMoonReminders($day);
                }

                $monthday = $monthNumber . '-' . $day;
                if ($this->seasonService->has($monthday)) {
                    $this->dayData['season'] = $this->seasonService->get($monthday);
                }
                $data[] = $this->dayData;

                $totalDay++;
                $ordinal++;

                // If we're hitting the end of the week, go down
                if ($weekday % $weekLength == 0 && Arr::get($month, 'type') != 'intercalary') {
                    // if ($weekNumber < 13) dump('end of the week: week ' . $weekNumber . ' is over, going to ' . ($weekNumber+1));
                    $weekNumber++;
                    $endedWeek = true;
                    $weekday = 1;
                } else {
                    $weekday++;
                }

                // Increase the julian date by one
                $julian++;
            }

            // if ($weekNumber < 13) dump('finished the month. Did we end the week on the last day? ' . ($endedWeek ? 'yes' : 'no'));

            // If the month is intercalary, we need to fill out the rest of the "week" until where it starts again
            // Or iff we have resets on the end of the month, we need to fill in some empty days
            if (Arr::get($month, 'type') == 'intercalary' || $this->calendar->reset === 'month') {
                // if ($weekNumber < 13) dump('there is a reset going on here');
                $totalDays = count($data);
                $emptyDaysToFill = $weekLength - ($totalDays % $weekLength);

                // Don't fill a whole empty week
                if ($emptyDaysToFill == $weekLength) {
                    $emptyDaysToFill = 0;
                }

                for ($d = 0; $d < $emptyDaysToFill; $d++) {
                    $data[] = [];
                }

                // Fill out the next month beginning if needed
                // Only add at the beginning if we don't reset on first day of the week
                if (! $this->calendar->reset == 'month') {
                    for ($d = 0; $d < $currentPosition; $d++) {
                        $data[] = [];
                    }
                } elseif (! $endedWeek) {
                    // Only increase the week number if the reset didn't happen on the last day of the previous month,
                    // otherwise we are skipping a week number.
                    // if ($weekNumber < 13) dump('reset: week ' . $weekNumber . ' is over, going to ' . ($weekNumber+1));
                    $weekNumber++;
                    $weekday = 1;
                }
            }

            $monthNumber++;
        }

        return $data;
    }

    public function currentMonthId()
    {
        return $this->getMonth();
    }

    /**
     * Determine if the "today" button is disabled.
     */
    public function todayButtonIsDisabled(): bool
    {
        $calendarYear = $this->calendar->currentDate('year');
        $calendarMonth = $this->calendar->currentDate('month');

        return (bool) ($this->year == $calendarYear && $this->month == $calendarMonth);
    }

    public function isIntercalaryMonth(): bool
    {
        $month = $this->currentMonthId() - 1;
        foreach ($this->calendar->months ?? [] as $k => $m) {
            if ($k == $month && Arr::get($m, 'type') == 'intercalary') {
                return true;
            }
        }

        return false;
    }

    /**
     * Build the current month and year segments
     */
    protected function buildCurrentSegments(): void
    {
        if (isset($this->segments)) {
            return;
        }
        $this->segments = true;

        $segments = $this->splitDate($this->calendar->date);
        $this->setMonth((int) $segments[1])
            ->setYear($segments[0]);

        if (($month = $this->requestInteger('month')) !== null) {
            $this->setMonth($month);
        }
        if (($year = $this->requestInteger('year')) !== null) {
            $this->setYear($year);
        }

        if ($this->getMonth() < 1) {
            $this->setMonth(1);
        }

        // If the month is too big? Then use the max
        if ($this->getMonth() > count($this->calendar->months ?? [])) {
            $this->setMonth(count($this->calendar->months ?? []));
        }

        // Yearly layout does things a bit differently, reset month to first
        $this->layout = $this->request->get('layout', $this->calendar->defaultLayout()) ?? 'month';
        if ($this->isYearlyLayout()) {
            $this->setMonth(1);
        }

        $this->chronology = $this->calendar->chronology();
        $this->buildFullmoons();
        $this->buildSeasons();
        $this->buildWeeks();
        $this->buildWeather();
    }

    /**
     * Calculate the month starting offset
     */
    protected function weekStartOffset(): int
    {
        $totalDays = $this->daysToDate(false);
        $negativeYear = $totalDays < 0;
        $weekLength = count($this->calendar->weekdays ?? []);
        if ($weekLength == 0) {
            $weekLength = 1;
        }

        // If the calendar resets on the first day of the year, we can switch this around
        if ($this->calendar->reset == 'year') {
            $totalDays = $this->daysToDateForYear();
        }

        $totalDays = $negativeYear ? abs($totalDays) : $totalDays;
        $offset = (int) floor($totalDays % $weekLength);

        // If we are in a negative year, we need to reduce the offset from the week length, as we want the last
        // month before the calendar really "starts" to end on the last day of the week.
        return $negativeYear && $this->calendar->reset != 'year' ? $weekLength - $offset : $offset;
    }

    /**
     * Load events of the year and month
     */
    protected function events(): array
    {
        $this->events = [];
        $this->eventStart = [];
        $this->eventEnd = [];
        $this->recurring = [];
        $lastMonth = $this->isYearlyLayout() ? count($this->calendar->months ?? []) : $this->getMonth();
        $from = new CalendarDate($this->getYear(), $this->getMonth(), 1);
        $to = new CalendarDate($this->getYear(), $lastMonth, $this->chronology->daysInMonth($this->getYear(), $lastMonth));
        $engine = new OccurrenceEngine($this->chronology);

        $this->parseReminders($this->getReminders($this->calendar), $engine, $from, $to);

        $parent = $this->calendar->entity->parent?->child;
        if ($parent instanceof Calendar) {
            $this->parseReminders($this->getReminders($parent), $engine, $from, $to);
        }

        return $this->events;
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection
     */
    protected function getReminders(Calendar $calendar)
    {
        return $calendar->calendarEvents()
            ->whereHasMorph('remindable', [Entity::class, Post::class])
            ->with([
                'remindable' => function (MorphTo $morphTo) {
                    $morphTo->morphWith([
                        Entity::class => ['entityType', 'tags', 'image', 'child'],
                        Post::class => ['tags', 'entity'],
                    ]);
                },
                'death'])
            ->where(function ($query) {
                $query
                    // Where it's the current year , or current year and current month
                    ->where(function ($sub) {
                        $sub->where('year', $this->getYear());

                        if (! $this->isYearlyLayout()) {
                            $sub->where('month', $this->getMonth());
                        }
                    })
                    ->orWhere(function ($sub) {
                        if ($this->calendar->show_birthdays) {
                            $sub->where('year', '<=', $this->getYear())
                                ->whereIn('type_id', [EntityEventTypes::birth, EntityEventTypes::death]);
                            if (! $this->isYearlyLayout()) {
                                $sub->where('month', $this->getMonth());
                            }
                        }
                    })
                    // Events from previous year or month that spill over
                    ->orWhere(function ($sub) {
                        $previousYear = $this->getYear(-1);
                        if (! $this->calendar->hasYearZero() && $previousYear == 0) {
                            $previousYear--;
                        }
                        $sub->whereIn('year', [$previousYear, $this->getYear()])
                            ->where('length', '>', 1);
                    })
                    // Recurring events can have started outside this window.
                    ->orWhere(function ($sub) {
                        $sub->where('is_recurring', true);
                    });
            })
            ->get();
    }

    protected function parseReminders(Collection $reminders, OccurrenceEngine $engine, CalendarDate $from, CalendarDate $to): void
    {
        $totalMonths = count($this->calendar->months ?? []);
        if (! $this->isYearlyLayout()) {
            $totalMonths = $this->getMonth();
        }
        /** @var Reminder $event */
        foreach ($reminders as $event) {
            if ($event->isBirth() && $event->death && $event->death->isPastDate($this->getYear(), $event->month, $event->day)) {
                continue;
            }

            // Make sure the user can actually see the requested event.
            if (empty($event->remindable) || ($event->remindable instanceof Entity && $event->remindable->isMissingChild()) || ($event->remindable instanceof Post && ! $event->remindable->entity)) {
                continue;
            }

            // Birthdays and dates invalid in the displayed calendar keep their legacy interpretation.
            if (! $event->isBirth() && $this->expandOccurrences($event, $engine, $from, $to)) {
                continue;
            }

            $date = $event->year . '-' . $event->month . '-' . $event->day;

            // If the event is recurring, get the year to make sure it should start showing. This was previously
            // done in the query, but it didn't work on all systems.
            if ($event->is_recurring || $event->isBirth()) {
                if ($event->year > $this->getYear()) {
                    continue;
                }
                // Over max reoccurring year?
                if (! empty($event->recurring_until) && $event->recurring_until < $this->getYear()) {
                    continue;
                }
                $date = $this->getYear() . '-' . $event->month . '-' . $event->day;
            }

            if (! isset($this->events[$date])) {
                $this->events[$date] = [];
            }

            // If the event reoccurs each month, let's add it everywhere
            if ($event->recurringMonthly()) {
                $startingMonth = $event->year == $this->getYear() ? $event->month : 1;
                for ($month = $startingMonth; $month <= $totalMonths; $month++) {
                    $recurringDate = $this->getYear() . '-' . $month . '-' . $event->day;
                    $this->events[$recurringDate][] = $event;
                    $this->addMultidayEvent($event, $recurringDate);
                }
            } elseif ($event->is_recurring && $event->recurring_periodicity !== 'year') {
                // If we haven't passed the max date for this event, show it in the recurring blocks
                if (empty($event->recurring_until) || $this->getYear() < $event->recurring_until) {
                    $this->recurring[$event->recurring_periodicity][] = $event;
                }
            } else {
                // Only add it once
                $this->events[$date][] = $event;
                $this->addMultidayEvent($event, $date);
            }
        }
    }

    private function expandOccurrences(Reminder $event, OccurrenceEngine $engine, CalendarDate $from, CalendarDate $to): bool
    {
        try {
            $rule = $this->recurrenceAdapter->fromReminder($event);
            // The legacy grid treated the moon end year as exclusive.
            if ($rule?->frequency === RecurrenceRule::MOON_PHASE && ! empty($rule->untilYear) && $from->year >= $rule->untilYear) {
                return true;
            }
            $anchor = new CalendarDate((int) $event->year, (int) $event->month, (int) $event->day);
            $occurrences = $engine->occurrences($anchor, max(1, (int) $event->length), $rule, $from, $to);
        } catch (InvalidArgumentException) {
            return false;
        }

        $chronology = $this->chronology;
        $fromOrdinal = $chronology->toOrdinal($from);
        $toOrdinal = $chronology->toOrdinal($to);
        foreach ($occurrences as $occurrence) {
            $start = max($fromOrdinal, $chronology->toOrdinal($occurrence->start));
            $end = min($toOrdinal, $chronology->toOrdinal($occurrence->end));
            for ($day = $start; $day <= $end; $day++) {
                $this->events[(string) $chronology->fromOrdinal($day)][] = $event;
            }
            if ($occurrence->start->compare($occurrence->end) !== 0) {
                $this->eventStart[$event->id][] = (string) $occurrence->start;
                $this->eventEnd[$event->id][] = (string) $occurrence->end;
            }
        }

        return true;
    }

    /**
     * For multi-day event, add it to each day the event lasts
     */
    protected function addMultidayEvent(Reminder $reminder, string $date)
    {
        // Does the day go over a few days?
        if ($reminder->length == 1) {
            return;
        }
        // Flag this reminder's start date to show (start) in the UI
        $this->eventStart[$reminder->id][] = $date;

        // For each length of the reminder, add it to the UI
        $extraDate = $date;
        for ($extra = 1; $extra < $reminder->length; $extra++) {
            $extraDate = $this->addDay($extraDate);

            [$y, $m, $d] = $this->splitDate($extraDate);
            if (! $this->calendar->hasYearZero() && $y == 0) {
                $extraDate = '1-' . $m . '-' . $d;
            }
            $this->events[$extraDate][] = $reminder;
        }
        // Finished adding all the reminder's days, flag it to show (end) in the UI
        $this->eventEnd[$reminder->id][] = $extraDate;
    }

    /**
     * Add an extra day to a date.
     */
    protected function addDay(string $date): string
    {
        [$year, $month, $day] = $this->splitDate($date);

        try {
            return (string) $this->chronology->addDays(new CalendarDate($year, $month, $day), 1);
        } catch (InvalidArgumentException) {
            // Parent-calendar events can use a month that does not exist in the displayed calendar.
        }

        $day++;

        // Day longer than month?
        $months = $this->calendar->months ?? [];
        $monthKey = max($month - 1, 0);
        // If we're showing a reminder from the parent calendar, but the month doesn't exist in this calendar,
        // we need to do this dirty hack where we fake the previous month as being the last month of the previous year
        if (! isset($months[$monthKey])) {
            $monthKey = count($months) - 1;
            // $year;
            $day = 999999; // Force it to the last day of the previous month so that it can be incremented by one
        }
        $currentMonth = $months[$monthKey];
        // $previousMonth = $month > 1 ? $months[$month-1] : last($months);
        if ($day > $currentMonth['length']) {
            $day = 1;
            $month++;
        }

        // Month longer than max year?
        if ($month > count($months)) {
            $month = 1;
            $year++;
        }

        return "{$year}-{$month}-{$day}";
    }

    /**
     * Get the current year
     */
    protected function getYear(?int $add = 0): int
    {
        if (! $this->calendar->hasYearZero() && $this->year == 0) {
            return intval($this->year + 1 + $add);
        }

        // We need intval for people asking for a number that is > 32bit converting to floats
        return intval((int) $this->year + $add);
    }

    /**
     * Get the current month
     */
    protected function getMonth(?int $add = 0): int
    {
        return intval($this->month + $add);
    }

    protected function setYear(int $year): self
    {
        $this->year = $year;

        return $this;
    }

    protected function setMonth(int $month): self
    {
        $this->month = $month;

        return $this;
    }

    protected function requestInteger(string $key): ?int
    {
        $value = $this->request->input($key);
        if (! is_int($value) && ! is_string($value)) {
            return null;
        }
        if (! preg_match('/^-?\d+$/', (string) $value)) {
            return null;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);

        return is_int($integer) ? $integer : null;
    }

    /**
     * Split the date into segments. Handle negative years
     */
    protected function splitDate(string $date): array
    {
        $segments = explode('-', mb_ltrim($date, '-'));
        if (Str::startsWith($date, '-')) {
            $segments[0] = '-' . $segments[0];
        }

        return $segments;
    }

    public function isYearlyLayout(): bool
    {
        return $this->layout === 'year';
    }

    public function currentYear(): int
    {
        return (int) $this->year;
    }

    public function isNamedWeek(int $week): bool
    {
        return ! empty($this->weeks[$week]) && ! $this->isIntercalaryMonth();
    }

    public function namedWeek(int $week): string
    {
        return $this->weeks[$week] . '';
    }

    protected function buildFullmoons(): void
    {
        $startMonth = $this->isYearlyLayout() ? 1 : $this->getMonth();
        $endMonth = $this->isYearlyLayout() ? count($this->calendar->months ?? []) : $this->getMonth();
        $from = new CalendarDate($this->getYear(), $startMonth, 1);
        $to = new CalendarDate($this->getYear(), $endMonth, $this->chronology->daysInMonth($this->getYear(), $endMonth));
        $this->moonService
            ->calendar($this->calendar)
            ->buildForRange($from, $to);
    }

    /**
     * Build the weather for the year
     */
    public function buildWeather(): void
    {
        $this->weatherService
            ->calendar($this->calendar)
            ->currentYear($this->currentYear())
            ->build();
    }

    /**
     * Get the total number of days since the beginning
     *
     * @return float|int|mixed
     */
    protected function daysToDate(bool $includeIntercalary = true)
    {
        return $this->daysService
            ->calendar($this->calendar)
            ->intercalary($includeIntercalary)
            ->month($this->getMonth())
            ->year($this->getYear())
            ->daysToDate();
    }

    /**
     * Prepare each of the calendar's seasons
     */
    protected function buildSeasons(): void
    {
        $this->seasonService
            ->calendar($this->calendar)
            ->build();
    }

    /**
     * Prepare each of the calendar's yearly weeks
     */
    protected function buildWeeks(): void
    {
        foreach ($this->calendar->week_names ?? [] as $number => $week) {
            if ($number <= 0) {
                continue;
            }
            $this->weeks[$number] = $week;
        }
    }

    /**
     * Calculate the starting week number
     */
    protected function startingWeekNumber(): int
    {
        $months = $this->calendar->months ?? [];
        $weekdays = $this->calendar->weekdays ?? [];
        $daysInAYear = 0;
        $weekNumber = 1;
        $weekdaysCount = count($weekdays);

        foreach ($months as $monthNumber => $monthData) {
            // If we've reached the current month, break
            if ($monthNumber == $this->getMonth() - 1) {
                break;
            }
            if (Arr::get($monthData, 'type') == 'intercalary') {
                continue;
            }

            // If we reset months on the week, we need
            if ($this->calendar->reset === 'month') {
                // dump('month ' . $monthNumber . ' resets. length: ' . $monthData['length'] . ' / ' . $weekdaysCount . ' + 1');
                // dump('reset, adding ' . (ceil($monthData['length'] / $weekdaysCount)) . ' week');
                $weekNumber += ceil($monthData['length'] / $weekdaysCount);
            }
            $daysInAYear += $monthData['length'];
        }

        // If we reset months on the week, we need
        if ($this->calendar->reset === 'month') {
            return $weekNumber;
        }

        // We have the total number of days from the previous months, so we can figure out when the current
        // week starts
        $weekNumber = floor($daysInAYear / $weekdaysCount) + 1;

        return (int) $weekNumber;
    }

    /**
     * Get the number of days since the beginning of the year. This is used to calculate the month start offset on
     * calendars with first days resetting on the year.
     */
    protected function daysToDateForYear(): int
    {
        $offset = 0;

        $daysInAYear = $days = $leapDays = 0;
        foreach ($this->calendar->months ?? [] as $count => $month) {
            if (Arr::get($month, 'type') == 'intercalary') {
                continue;
            }
            $length = $month['length'];
            $daysInAYear += $length;

            // If the month has already passed, add it to the days for this year
            if ($count < $this->getMonth() - 1) {
                $days += $length;
            }
        }

        return $days;
    }

    /**
     * Checks if date is the start of an event
     */
    public function isEventStartDate(Reminder $reminder, string $date): bool
    {
        return isset($this->eventStart[$reminder->id]) && in_array($date, $this->eventStart[$reminder->id]);
    }

    /**
     * Checks if date is the end of an event
     */
    public function isEventEndDate(Reminder $reminder, string $date): bool
    {
        return isset($this->eventEnd[$reminder->id]) && in_array($date, $this->eventEnd[$reminder->id]);
    }

    protected function recurringReminders(): void
    {
        // Add recurring events that span multiple days from the previous call
        $newRemaining = [];
        foreach ($this->remainingRecurring as $recurring) {
            if ($recurring['remaining'] == 1) {
                $this->eventEnd[$recurring['event']->id][] = $this->dayData['date'];
            }
            $this->dayData['events'][] = $recurring['event'];
            if ($recurring['remaining'] > 1) {
                $newRemaining[] = ['remaining' => $recurring['remaining'] - 1, 'event' => $recurring['event']];
            }
        }
        $this->remainingRecurring = $newRemaining;
    }

    protected function addMoonReminders(int $day): void
    {
        // Add recurring events if the moon stuff fits
        if (empty($this->dayData['moons'])) {
            return;
        }
        foreach ($this->dayData['moons'] as $moon) {
            $key = $moon['id'] . '_' . MoonPhase::recurrenceSuffix($moon['phase']);
            if (! isset($this->recurring[$key])) {
                continue;
            }
            /** @var Reminder $event */
            // dump('found events for ' . $key);
            foreach ($this->recurring[$key] as $event) {
                if (! $event->isPastDate($this->getYear(), $this->getMonth(), $day)) {
                    continue;
                }
                $this->dayData['events'][] = $event;

                if ($event->length > 1) {
                    $this->eventStart[$event->id][] = $this->dayData['date'];
                    $this->remainingRecurring[] = ['remaining' => $event->length - 1, 'event' => $event];
                }
            }
        }
    }
}

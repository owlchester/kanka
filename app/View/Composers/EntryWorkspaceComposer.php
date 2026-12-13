<?php

namespace App\View\Composers;

use App\Models\Calendar;
use App\Models\Entity;
use App\Services\Calendars\RecurrenceOptionsService;
use App\Services\Entity\EntryDateService;
use Illuminate\View\View;

class EntryWorkspaceComposer
{
    public function __construct(private EntryDateService $dates) {}

    public function compose(View $view): void
    {
        $data = $view->getData();
        $campaign = $data['campaign'];
        $entityType = $data['entityType'];
        $creating = $data['creating'] ?? false;
        $entity = $creating ? null : ($data['entity'] ?? null);
        $dateEntity = $entity;
        $source = $data['source'] ?? null;
        if ($creating && $source instanceof Entity && $source->type_id === $entityType->id && auth()->user()->can('view', $source)) {
            $dateEntity = $source;
        }
        $calendars = collect();
        $rows = [];
        $dateTypes = EntryDateService::types($entityType->id);
        $hasCalendarReminder = $entityType->isStandardCode('quest') || $entityType->isStandardCode('journal') || $entityType->isStandardCode('event');
        if ($campaign->enabled('calendars') && ($dateTypes !== [] || $hasCalendarReminder)) {
            $calendars = Calendar::where('campaign_id', $campaign->id)->with('entity')->get()
                ->filter(fn (Calendar $calendar) => $calendar->entity && auth()->user()->can('update', $calendar->entity));
            $resolvedDates = $entity ? $this->dates->editableReminders($entity, $dateTypes) : [];
            foreach ($dateTypes as $key => $type) {
                $editable = $resolvedDates[$key]['editable'] ?? true;
                $reminder = $resolvedDates[$key]['reminder'] ?? null;
                $rows[$key] = [
                    'editable' => $editable,
                    'existing' => $reminder !== null,
                    'filled' => $reminder !== null,
                    'calendar_id' => old("entry_dates.$key.calendar_id", $reminder?->calendar_id !== null ? (string) $reminder->calendar_id : null),
                    'year' => old("entry_dates.$key.year", $reminder?->year !== null ? (string) $reminder->year : null),
                    'month' => old("entry_dates.$key.month", $reminder?->month !== null ? (string) $reminder->month : null),
                    'day' => old("entry_dates.$key.day", $reminder?->day !== null ? (string) $reminder->day : null),
                ];
            }
        }
        $recurrenceService = app(RecurrenceOptionsService::class);
        $options = $calendars->mapWithKeys(fn (Calendar $calendar) => [$calendar->id => [
            'months' => array_column($calendar->months ?? [], 'name'),
            'recurrence' => $recurrenceService->forSelect($calendar),
            'current' => empty($calendar->date) ? null : [
                'year' => $calendar->currentYear(),
                'month' => $calendar->currentMonth(),
                'day' => $calendar->currentDay(),
            ],
        ]]);
        $view->with('dateCalendars', $calendars)->with('dateRows', $rows)->with('dateCalendarOptions', $options);
        $calendarReminder = $dateEntity?->calendarReminder();
        $calendarLocked = (bool) ($dateEntity && ($dateEntity->hasCalendarButNoAccess() || ($calendarReminder && ! $calendars->contains('id', $calendarReminder->calendar_id))));
        $view->with('workspaceCalendarReminder', $calendarReminder)
            ->with('workspaceCalendarLocked', $calendarLocked);
    }
}

<?php

namespace App\Sanitizers;

use App\Observers\PurifiableTrait;
use Illuminate\Http\Request;

class CalendarSanitizer
{
    use PurifiableTrait;

    protected Request $request;

    protected array $data = [];

    protected int $monthCount = 0;

    public function request(Request $request): self
    {
        $this->request = $request;
        $this->data = [];
        $this->monthCount = 0;

        return $this;
    }

    public function sanitize(): array
    {
        // Handle months
        $months = $this->cleanMonths();

        $this
            ->cleanWeekdays()
            ->cleanYearNames()
            ->cleanEras()
            ->cleanWeekNames()
            ->cleanMoons()
            ->cleanSeasons()
            ->cleanDate();

        // Leap year
        $this->cleanLeap($months);

        return $this->data;
    }

    protected function cleanMonths(): array
    {
        $months = [];
        $monthNames = (array) $this->request->post('month_name', []);
        $monthLengths = (array) $this->request->post('month_length', []);
        $monthAliases = (array) $this->request->post('month_alias', []);
        $monthTypes = (array) $this->request->post('month_type', []);

        foreach ($monthNames as $name) {
            if (empty($name)) {
                continue;
            }

            // We want a month length of at least 1 day
            $length = (int) $monthLengths[$this->monthCount];
            $months[] = [
                'name' => $this->purify($name),
                'length' => max($length, 1),
                'type' => $monthTypes[$this->monthCount] ?? 'standard',
                'alias' => $this->purify($monthAliases[$this->monthCount] ?? ''),
            ];
            $this->monthCount++;
        }
        $this->data['months'] = $months;

        return $months;
    }

    protected function cleanWeekdays(): self
    {
        $weekdays = [];
        $weekdayNames = (array) $this->request->post('weekday', []);
        foreach ($weekdayNames as $name) {
            if (empty($name)) {
                continue;
            }

            $weekdays[] = $this->purify($name);
        }
        $this->data['weekdays'] = $weekdays;

        return $this;
    }

    protected function cleanYearNames(): self
    {
        $years = [];
        $yearCount = 0;
        $yearValues = (array) $this->request->post('year_number', []);
        $yearNames = (array) $this->request->post('year_name', []);
        if (! empty($yearValues)) {
            foreach ($yearValues as $year) {
                if (empty($year)) {
                    continue;
                }
                // Save the leap year
                $years[$year] = $this->purify($yearNames[$yearCount] ?? $year);
                $yearCount++;
            }
        }
        $this->data['years'] = $years;

        return $this;
    }

    protected function cleanEras(): self
    {
        if (! $this->request->hasAny(['eras', 'era_configured', 'era_name'])) {
            return $this;
        }

        $eras = [];
        if ($this->request->has('eras')) {
            foreach ((array) $this->request->post('eras', []) as $era) {
                if (! is_array($era)) {
                    continue;
                }
                $eras[] = [
                    'name' => $this->purify($era['name'] ?? ''),
                    'suffix' => $this->purify($era['suffix'] ?? ''),
                    'start_year' => ($era['start_year'] ?? '') === '' ? null : (int) $era['start_year'],
                    'end_year' => ($era['end_year'] ?? '') === '' ? null : (int) $era['end_year'],
                ];
            }
        } else {
            $names = (array) $this->request->post('era_name', []);
            $suffixes = (array) $this->request->post('era_suffix', []);
            $starts = (array) $this->request->post('era_start_year', []);
            $ends = (array) $this->request->post('era_end_year', []);
            foreach ($names as $i => $name) {
                if (empty($name)) {
                    continue;
                }
                $eras[] = [
                    'name' => $this->purify($name),
                    'suffix' => $this->purify($suffixes[$i] ?? ''),
                    'start_year' => ($starts[$i] ?? '') === '' ? null : (int) $starts[$i],
                    'end_year' => ($ends[$i] ?? '') === '' ? null : (int) $ends[$i],
                ];
            }
        }
        $this->data['eras'] = $eras;

        return $this;
    }

    protected function cleanWeekNames(): self
    {
        $weeks = [];
        $weekCount = 0;
        $weekValues = (array) $this->request->post('week_number', []);
        $weekNames = (array) $this->request->post('week_name', []);
        if (! empty($weekValues)) {
            foreach ($weekValues as $week) {
                if (empty($week)) {
                    continue;
                }
                // Save the leap year
                $weeks[$week] = $this->purify($weekNames[$weekCount]);
                $weekCount++;
            }
        }
        $this->data['week_names'] = $weeks;

        return $this;
    }

    protected function cleanMoons(): self
    {
        $moons = [];
        $moonCount = 0;
        $moonValues = (array) $this->request->post('moon_fullmoon', []);
        $moonNames = (array) $this->request->post('moon_name', []);
        $moonOffsets = (array) $this->request->post('moon_offset', []);
        $moonColours = (array) $this->request->post('moon_colour', []);
        $moonIds = (array) $this->request->post('moon_id', []);

        // Get the highest moon id
        $autoMoonId = 0;
        foreach ($moonIds as $id) {
            if (! empty($id) && $id > $autoMoonId) {
                $autoMoonId = $id;
            }
        }
        $autoMoonId++;

        if ($moonValues) {
            foreach ($moonValues as $moon) {
                if (empty($moon)) {
                    continue;
                }

                $moonId = $moonIds[$moonCount];
                if (empty($moonId)) {
                    $moonId = $autoMoonId;
                    $autoMoonId++;
                }

                $moons[] = [
                    'name' => $this->purify($moonNames[$moonCount]),
                    'fullmoon' => round((float) $moon, 10),
                    'offset' => (int) $moonOffsets[$moonCount],
                    'colour' => $this->purify($moonColours[$moonCount]),
                    'id' => (int) $moonId,
                ];
                $moonCount++;
            }
        }
        $this->data['moons'] = $moons;

        return $this;
    }

    protected function cleanSeasons(): self
    {
        $seasons = [];
        $seasonCount = 0;
        $seasonNames = (array) $this->request->post('season_name', []);
        $seasonMonths = (array) $this->request->post('season_month', []);
        $seasonDays = (array) $this->request->post('season_day', []);
        foreach ($seasonNames as $name) {
            if (empty($name)) {
                continue;
            }

            // We want a season length of at least 1 day
            $month = (int) $seasonMonths[$seasonCount];
            $day = (int) $seasonDays[$seasonCount];
            $seasons[] = [
                'name' => $this->purify($name),
                'month' => $month < 1 ? 1 : $month,
                'day' => $day,
            ];
            $seasonCount++;
        }
        $this->data['seasons'] = $seasons;

        return $this;
    }

    protected function cleanDate(): self
    {
        // Calculate date
        /** @var ?int $year */
        $year = $this->request->post('current_year', '1');
        $month = mb_ltrim($this->request->post('current_month', '1'), '0');
        $day = mb_ltrim($this->request->post('current_day', '1'), '0');
        $monthLengths = (array) $this->request->post('month_length', []);

        // Empty values and skipping year 0
        if ($year === null || ($this->request->skip_year_zero && $year == 0)) {
            $year = 1;
        }
        if (empty($month)) {
            $month = 1;
        }
        if (empty($day)) {
            $day = 1;
        }
        if ($month > ($this->monthCount)) {
            $month = $this->monthCount;
        }
        if (isset($monthLengths[$month - 1])) {
            if ($day > $monthLengths[$month - 1]) {
                $day = $monthLengths[$month - 1];
            }
        }

        $this->data['date'] = "{$year}-{$month}-{$day}";

        return $this;
    }

    protected function cleanLeap(array $months): self
    {
        if ($this->request->hasAny(['leap_rules', 'leap_rules_configured', 'leap_rule_amount'])) {
            $monthCount = max(1, count($months));
            $rules = [];

            if ($this->request->has('leap_rules')) {
                foreach ((array) $this->request->post('leap_rules', []) as $rule) {
                    if (! is_array($rule)) {
                        continue;
                    }
                    $rules[] = [
                        'amount' => (int) ($rule['amount'] ?? 0),
                        'month' => max(1, min($monthCount, (int) ($rule['month'] ?? 1))),
                        'interval' => max(1, (int) ($rule['interval'] ?? 1)),
                        'start' => (int) ($rule['start'] ?? 0),
                    ];
                }
            } else {
                $amounts = (array) $this->request->post('leap_rule_amount', []);
                $ruleMonths = (array) $this->request->post('leap_rule_month', []);
                $intervals = (array) $this->request->post('leap_rule_interval', []);
                $starts = (array) $this->request->post('leap_rule_start', []);
                $rowCount = max(count($amounts), count($ruleMonths), count($intervals), count($starts));

                for ($i = 0; $i < $rowCount; $i++) {
                    $amount = $amounts[$i] ?? null;
                    $month = $ruleMonths[$i] ?? null;
                    $interval = $intervals[$i] ?? null;
                    $start = $starts[$i] ?? null;

                    if (($amount === null || $amount === '')
                        && ($month === null || $month === '')
                        && ($interval === null || $interval === '')
                        && ($start === null || $start === '')) {
                        continue;
                    }

                    $rules[] = [
                        'amount' => (int) $amount,
                        'month' => max(1, min($monthCount, (int) $month)),
                        'interval' => max(1, (int) $interval),
                        'start' => (int) $start,
                    ];
                }
            }

            $this->data['leap_rules'] = $rules;

            if ($rules === []) {
                $this->data['has_leap_year'] = false;
                $this->data['leap_year_amount'] = null;
                $this->data['leap_year_month'] = null;
                $this->data['leap_year_offset'] = null;
                $this->data['leap_year_start'] = null;
            } else {
                $first = $rules[0];
                $this->data['has_leap_year'] = true;
                $this->data['leap_year_amount'] = $first['amount'];
                $this->data['leap_year_month'] = $first['month'] >= 1 && $first['month'] <= 255 ? $first['month'] : null;
                $this->data['leap_year_offset'] = $first['interval'] >= 1 && $first['interval'] <= 255 ? $first['interval'] : null;
                $this->data['leap_year_start'] = $first['start'] >= 0 && $first['start'] <= 255 ? $first['start'] : null;
            }

            return $this;
        }

        if (! $this->request->filled('has_leap_year')) {
            return $this;
        }

        $month = (int) $this->request->leap_year_month;
        if ($month < 1) {
            $month = 1;
            $this->data['leap_year_month'] = $month;
        } elseif ($month > count($months)) {
            $month = count($months);
            $this->data['leap_year_month'] = $month;
        }

        if ($this->request->boolean('has_leap_year')) {
            $this->data['leap_rules'] = [[
                'amount' => (int) $this->request->leap_year_amount,
                'month' => max(1, $month),
                'interval' => max(1, (int) $this->request->leap_year_offset),
                'start' => (int) $this->request->leap_year_start,
            ]];
        } else {
            $this->data['leap_rules'] = [];
        }

        return $this;
    }
}

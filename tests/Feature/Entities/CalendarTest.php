<?php

use App\Enums\Widget;
use App\Models\Calendar;
use App\Models\Campaign;
use App\Models\CampaignDashboardWidget;
use App\Models\Entity;
use App\Models\Event;
use App\Models\Reminder;
use App\Services\Campaign\Import\Mappers\CalendarMapper;
use App\Services\Entity\MoveService;
use Carbon\Carbon;

it('POSTS an invalid calendar form')
    ->asUser()
    ->withCampaign()
    ->postJson('/api/1.0/campaigns/1/calendars', [])
    ->assertStatus(422);

it('POSTS a new calendar')
    ->asUser()
    ->withCampaign()
    ->postJson('/api/1.0/campaigns/1/calendars', [
        'name' => 'Gregorian',
        'month_name' => ['first', 'last'],
        'month_length' => [1, 2],
        'weekday' => ['monday', 'sunday'],
        'eras' => [
            ['name' => 'The First Age', 'suffix' => '1A', 'start_year' => null, 'end_year' => 1000],
            ['name' => 'The Second Age', 'suffix' => '2A', 'start_year' => 1001, 'end_year' => null],
        ],
        'suffix' => 'AD',
        'has_leap_year' => 1,
        'leap_year_amount' => 1,
        'leap_year_month' => 2,
        'leap_year_offset' => 4,
        'leap_year_start' => 4,
        'skip_year_zero' => 1,
        'start_offset' => 5,
        'is_incrementing' => 1,
        'date' => Carbon::now()->toDateString(),
    ])
    ->assertStatus(201)
    ->assertJsonStructure([
        'data' => [
            'id',
            'entity_id',
        ],
    ])
    ->assertJsonPath('data.eras.0.name', 'The First Age')
    ->assertJsonPath('data.eras.1.suffix', '2A');

it('formats calendar years using era boundaries', function () {
    $calendar = Calendar::factory()->make([
        'eras' => [
            ['name' => 'The First Age', 'suffix' => '1A', 'start_year' => null, 'end_year' => 1000],
            ['name' => 'The Second Age', 'suffix' => '2A', 'start_year' => 1001, 'end_year' => null],
        ],
    ]);

    expect($calendar->yearName(1000))->toBe('1000 1A')
        ->and($calendar->yearName(1001))->toBe('1 2A')
        ->and($calendar->yearName(1005))->toBe('5 2A');
});

it('exposes eras in calendar API responses', function () {
    $this->asUser()
        ->withCampaign()
        ->withCalendars()
        ->get('/api/1.0/campaigns/1/calendars/1')
        ->assertSuccessful()
        ->assertJsonPath('data.eras', []);
});

it('formats negative years in an end-only era without a minus sign', function () {
    $calendar = Calendar::factory()->make([
        'eras' => [
            ['name' => 'Before Common Era', 'suffix' => 'BCE', 'start_year' => null, 'end_year' => -1],
            ['name' => 'Common Era', 'suffix' => 'CE', 'start_year' => 1, 'end_year' => null],
        ],
    ]);

    expect($calendar->yearName(-5))->toBe('5 BCE')
        ->and($calendar->yearName(-1))->toBe('1 BCE')
        ->and($calendar->yearName(1))->toBe('1 CE')
        ->and($calendar->niceDate('-5-1-1'))->toBe('1 January, 5 BCE');
});

it('round trips calendar configuration through native array casts', function (string $field, array $value) {
    $this->asUser()->withCampaign();
    $calendar = Calendar::factory()->create(['campaign_id' => 1, $field => $value]);

    expect($calendar->fresh()->{$field})->toBe($value)
        ->and(json_decode($calendar->getRawOriginal($field), true))->toBe($value);

    $calendar->{$field} = [];
    expect($calendar->{$field})->toBe([]);
    $calendar->save();
    expect($calendar->fresh()->{$field})->toBe([]);
})->with([
    'months' => ['months', [['name' => 'First', 'length' => 30]]],
    'weekdays' => ['weekdays', ['First', 'Second']],
    'years' => ['years', [0 => 'Origin', 1005 => 'Dragon']],
    'eras' => ['eras', [['name' => 'Common Era', 'suffix' => 'CE', 'start_year' => 1, 'end_year' => null]]],
    'seasons' => ['seasons', [['name' => 'Spring', 'month' => 1, 'day' => 1]]],
    'moons' => ['moons', [['name' => 'Luna', 'fullmoon' => 28]]],
    'week names' => ['week_names', [1 => 'First week']],
    'month aliases' => ['month_aliases', ['First']],
]);

it('reads existing calendar JSON without encoding it again', function () {
    $calendar = new Calendar;
    $calendar->setRawAttributes([
        'months' => '[{"name":"First","length":30}]',
        'years' => '{"0":"Origin","1005":"Dragon"}',
        'eras' => null,
    ]);

    expect($calendar->months)->toBe([['name' => 'First', 'length' => 30]])
        ->and($calendar->years)->toBe([0 => 'Origin', 1005 => 'Dragon'])
        ->and($calendar->eras)->toBeNull()
        ->and($calendar->eraYearName(1005))->toBeNull();
});

it('copies a calendar to another campaign without double-encoding its configuration', function () {
    $this->asUser()->withCampaign()->withCampaigns();
    $calendar = Calendar::factory()->create([
        'campaign_id' => 1,
        'date' => '2026-01-02',
        'years' => [2026 => 'Year of the Owl'],
    ]);

    app(MoveService::class)
        ->entity($calendar->entity)
        ->campaign($calendar->campaign)
        ->user(auth()->user())
        ->to(2)
        ->copy(true)
        ->validate()
        ->process();

    $copy = Calendar::where('campaign_id', 2)->sole();
    expect($copy->months)->toBe($calendar->months)
        ->and($copy->weekdays)->toBe($calendar->weekdays)
        ->and($copy->seasons)->toBe($calendar->seasons)
        ->and($copy->years)->toBe($calendar->years);

    $this->get(route('entities.show', [$copy->campaign, $copy->entity]))
        ->assertSuccessful()
        ->assertSee('2 January, Year of the Owl');
});

it('opens an existing calendar with double-encoded configuration', function () {
    $this->asUser()->withCampaign();
    $calendar = Calendar::factory()->create([
        'campaign_id' => 1,
        'date' => '2026-01-02',
        'months' => '[{"name":"January","length":31}]',
        'weekdays' => '["Monday","Tuesday"]',
        'years' => '{"2026":"Named year"}',
        'eras' => '[{"name":"Common Era","suffix":"CE","start_year":1}]',
    ]);

    $this->get(route('entities.show', [$calendar->campaign, $calendar->entity]))
        ->assertSuccessful()
        ->assertSee('02 01, 2026 AD')
        ->assertSee(__('calendars.show.missing_details'));
});

it('preserves named year maps as objects in the calendar API', function () {
    $this->asUser()->withCampaign();
    $calendar = Calendar::factory()->create(['campaign_id' => 1, 'years' => [0 => 'Origin']]);

    $response = $this->getJson('/api/1.0/campaigns/1/calendars/' . $calendar->id)
        ->assertSuccessful()
        ->assertJsonPath('data.years.0', 'Origin');

    expect(json_decode($response->getContent())->data->years)->toBeInstanceOf(stdClass::class);
});

it('imports calendar configuration from legacy strings and array exports', function (bool $legacy) {
    $this->asUser()->withCampaign();
    $months = [['name' => 'First', 'length' => 30]];
    $years = [0 => 'Origin', 1005 => 'Dragon'];

    app(CalendarMapper::class)
        ->campaign(Campaign::findOrFail(1))
        ->user(auth()->user())
        ->data([
            'id' => 123,
            'entity' => ['id' => 456, 'name' => 'Imported calendar'],
            'months' => $legacy ? json_encode($months) : $months,
            'years' => $legacy ? json_encode($years) : $years,
        ])
        ->first();

    $calendar = Calendar::firstOrFail();
    expect($calendar->months)->toBe($months)
        ->and($calendar->years)->toBe($years);
})->with(['legacy' => true, 'arrays' => false]);

it('GETS all calendars')
    ->asUser()
    ->withCampaign()
    ->withCalendars()
    ->get('/api/1.0/campaigns/1/calendars')
    ->assertStatus(200)
    ->assertJsonStructure([
        'data' => [
            [
                'id',
                'entity_id',
                'name',
                'is_private',
            ],
        ],
    ]);

it('GETS a specific calendar')
    ->asUser()
    ->withCampaign()
    ->withCalendars()
    ->get('/api/1.0/campaigns/1/calendars/1')
    ->assertStatus(200)
    ->assertJsonStructure([
        'data' => [
            'id',
            'name',
            'is_private',
        ],
    ]);

it('UPDATES a valid calendar')
    ->asUser()
    ->withCampaign()
    ->withCalendars()
    ->putJson('/api/1.0/campaigns/1/calendars/1', ['name' => 'Bob'])
    ->assertStatus(200)
    ->assertJsonFragment(['name' => 'Bob']);

it('UPDATES a valid calendar without a name')
    ->asUser()
    ->withCampaign()
    ->withCalendars()
    ->putJson('/api/1.0/campaigns/1/calendars/1', ['type' => 'Magic'])
    ->assertStatus(200)
    ->assertJsonFragment(['type' => 'Magic']);

it('saves supported weekly reset values', function (string $reset) {
    $this->asUser()->withCampaign();
    $calendar = Calendar::factory()->create(['campaign_id' => 1, 'reset' => 'month']);

    $this->putJson('/api/1.0/campaigns/1/calendars/' . $calendar->id, ['reset' => $reset])
        ->assertSuccessful();

    expect($calendar->fresh()->reset)->toBe($reset === '' ? null : $reset);
})->with(['month', 'year', 'None' => '']);

it('rejects an unsupported weekly reset value', function () {
    $this->asUser()->withCampaign();
    $calendar = Calendar::factory()->create(['campaign_id' => 1, 'reset' => 'month']);

    $this->putJson('/api/1.0/campaigns/1/calendars/' . $calendar->id, ['reset' => 'week'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('reset', 'fields');

    expect($calendar->fresh()->reset)->toBe('month');
});

it('DELETES a calendar')
    ->asUser()
    ->withCampaign()
    ->withCalendars()
    ->delete('/api/1.0/campaigns/1/calendars/1')
    ->assertStatus(204);

it('DELETES an invalid calendar')
    ->asUser()
    ->withCampaign()
    ->withCalendars()
    ->delete('/api/1.0/campaigns/1/calendars/100')
    ->assertStatus(404);

it('can GET a calendar as a player')
    ->asUser()
    ->withCampaign()
    ->withCalendars()
    ->asPlayer()
    ->get('/api/1.0/campaigns/1/calendars/1')
    ->assertStatus(200);

/**
 * This example showcases building a custom function in the test to avoid polluting the TestCase file with lots of
 * on-off function calls.
 */
it('can\'t GET a private calendar as a player', function () {
    $this->asUser()
        ->withCampaign();

    Calendar::factory()
        ->count(5)
        ->create(['campaign_id' => 1, 'is_private' => true]);

    $this->asPlayer();

    $response = $this->get('/api/1.0/campaigns/1/calendars/1');
    expect($response->status())
        ->toBe(403);
});

it('links the calendar overview today button to the calendar date', function () {
    $this->asUser()->withCampaign();

    $calendar = Calendar::factory()->create([
        'campaign_id' => 1,
        'date' => '3-5-10',
    ]);

    $todayUrl = route('entities.show', [
        $calendar->campaign,
        'entity' => $calendar->entity,
        'month' => 5,
        'year' => 3,
    ]);

    $viewedUrl = route('entities.show', [
        $calendar->campaign,
        'entity' => $calendar->entity,
        'month' => 2,
        'year' => 9,
    ]);

    $this->get($viewedUrl)
        ->assertSuccessful()
        ->assertSee('href="' . e($todayUrl) . '"', false);
});

it('ignores malformed calendar navigation parameters', function (string $property) {
    $this->asUser()->withCampaign();

    $calendar = Calendar::factory()->create([
        'campaign_id' => 1,
        'date' => '1-1-1',
    ]);
    $payload = "-5' UNION ALL SELECT NULL,'hizxaulzkpzgiclivxhovahfhvgfrcwu',NULL,NULL-- th22t0";
    $url = route('entities.show', [$calendar->campaign, $calendar->entity]) . '?' . http_build_query([
        $property => $payload,
    ]);

    $this->get($url)
        ->assertSuccessful()
        ->assertSee('data-date="1-1-1"', false);
})->with(['month', 'year']);

it('renders years before the first leap year consistently', function (string $layout) {
    $this->asUser()->withCampaign();

    $calendar = Calendar::factory()->create([
        'campaign_id' => 1,
        'date' => '1-1-1',
        'months' => [
            ['name' => 'First', 'length' => 30, 'type' => 'standard', 'alias' => ''],
        ],
        'seasons' => [],
        'leap_year_amount' => 1,
        'leap_year_month' => 1,
        'leap_year_offset' => 4,
        'leap_year_start' => 5,
    ]);

    $route = fn (int $year): string => route('entities.show', [
        $calendar->campaign,
        'entity' => $calendar->entity,
        'layout' => $layout,
        'month' => 1,
        'year' => $year,
    ]);

    $this->get($route(1))
        ->assertSuccessful()
        ->assertSee('data-date="1-1-30"', false)
        ->assertDontSee('data-date="1-1-31"', false);

    $this->get($route(5))
        ->assertSuccessful()
        ->assertSee('data-date="5-1-31"', false);
})->with(['month', 'year']);

it('renders calendars with subtractive leap years', function () {
    $this->asUser()->withCampaign();

    $calendar = Calendar::factory()->create([
        'campaign_id' => 1,
        'date' => '1-2-27',
        'leap_year_amount' => -1,
        'leap_year_month' => 2,
        'leap_year_offset' => 1,
        'leap_year_start' => 1,
    ]);

    $this->get(route('entities.show', [$calendar->campaign, $calendar->entity]))
        ->assertSuccessful()
        ->assertSee('data-date="1-2-27"', false)
        ->assertDontSee('data-date="1-2-28"', false);
});

it('warns about invalid leap rules instead of crashing', function () {
    $this->asUser()->withCampaign();

    $calendar = Calendar::factory()->create([
        'campaign_id' => 1,
        'leap_year_amount' => -28,
        'leap_year_month' => 2,
        'leap_year_offset' => 1,
        'leap_year_start' => 1,
    ]);

    $this->get(route('entities.show', [$calendar->campaign, $calendar->entity]))
        ->assertSuccessful()
        ->assertSee(__('calendars.show.missing_details'));
});

it('renders a recurring intermediate moon phase reminder on its phase date', function () {
    $this->asUser()->withCampaign();
    $calendar = Calendar::factory()->create([
        'campaign_id' => 1,
        'date' => '1-1-3',
        'moons' => [
            ['id' => 1, 'name' => 'Luna', 'fullmoon' => 16, 'offset' => 0, 'colour' => 'grey'],
        ],
    ]);
    $event = Event::factory()->create(['campaign_id' => 1, 'name' => 'Lunar gathering']);
    Reminder::factory()->create([
        'calendar_id' => $calendar->id,
        'year' => 1,
        'month' => 1,
        'day' => 1,
        'is_recurring' => true,
        'recurring_periodicity' => '1_waning_gibbous',
        'remindable_id' => $event->entity->id,
        'remindable_type' => Entity::class,
    ]);

    $this->get(route('entities.show', [$calendar->campaign, $calendar->entity]))
        ->assertSuccessful()
        ->assertSee('Luna waning gibbous', false)
        ->assertSee('Lunar gathering');
});

it('renders an inherited multi-day reminder spilling into the next year without a year zero', function (string $layout) {
    $this->asUser()->withCampaign();
    $parent = Calendar::factory()->create(['campaign_id' => 1, 'date' => '-1-12-31']);
    $calendar = Calendar::factory()->create(['campaign_id' => 1, 'date' => '1-1-1']);
    $calendar->entity->update(['parent_id' => $parent->entity->id]);
    $event = Event::factory()->create(['campaign_id' => 1, 'name' => 'Year-end festival']);
    Reminder::factory()->create([
        'calendar_id' => $parent->id,
        'year' => -1,
        'month' => 12,
        'day' => 31,
        'length' => 2,
        'is_recurring' => false,
        'remindable_id' => $event->entity->id,
        'remindable_type' => Entity::class,
    ]);

    $this->get(route('entities.show', [$calendar->campaign, $calendar->entity, 'layout' => $layout]))
        ->assertOk()
        ->assertSeeInOrder(['data-date="1-1-1"', 'Year-end festival', __('calendars.events.end')], false);
})->with(['month', 'year']);

it('formats calendar and reminder dates using custom format strings', function () {
    $calendar = Calendar::factory()->make([
        'date' => '2026-1-5',
        'suffix' => 'AD',
        'format' => 'd M, y s',
    ]);
    $reminder = Reminder::factory()->make(['year' => 2026, 'month' => 1, 'day' => 5]);
    $reminder->setRelation('calendar', $calendar);

    expect($calendar->niceDate())->toBe('5 January, 2026 AD')
        ->and($reminder->readableDate())->toBe('5 January, 2026 AD');

    $calendar->format = 'y-m-d';
    expect($calendar->niceDate())->toBe('2026-1-5');

    $calendar->format = 'M d, y';
    expect($calendar->niceDate())->toBe('January 5, 2026');

    $calendar->format = 'd M, y s';
    $calendar->suffix = '';
    expect($calendar->niceDate())->toBe('5 January, 2026');
});

it('formats era tokens s, e, and E for start-bounded, end-only, and non-era years', function () {
    $calendar = Calendar::factory()->make([
        'suffix' => 'AD',
        'eras' => [
            ['name' => 'Before Common Era', 'suffix' => 'BCE', 'start_year' => null, 'end_year' => -1],
            ['name' => 'The Second Age', 'suffix' => '2A', 'start_year' => 1001, 'end_year' => null],
        ],
    ]);

    $calendar->format = 'd M, y s';
    expect($calendar->niceDate('1005-1-5'))->toBe('5 January, 5 2A')
        ->and($calendar->niceDate('-5-1-5'))->toBe('5 January, 5 BCE')
        ->and($calendar->niceDate('500-1-5'))->toBe('5 January, 500 AD');

    $calendar->format = 'd M, y e';
    expect($calendar->niceDate('1005-1-5'))->toBe('5 January, 5 2A')
        ->and($calendar->niceDate('-5-1-5'))->toBe('5 January, 5 BCE')
        ->and($calendar->niceDate('500-1-5'))->toBe('5 January, 500');

    $calendar->format = 'd M, y E';
    expect($calendar->niceDate('1005-1-5'))->toBe('5 January, 5 The Second Age')
        ->and($calendar->niceDate('-5-1-5'))->toBe('5 January, 5 Before Common Era')
        ->and($calendar->niceDate('500-1-5'))->toBe('5 January, 500');
});

it('does not corrupt month, year, or era names containing format token letters', function () {
    $calendar = Calendar::factory()->make([
        'date' => '2026-1-5',
        'months' => [
            ['name' => 'Midsummer', 'length' => 30, 'type' => 'standard', 'alias' => ''],
        ],
        'years' => [2026 => 'Year of the Dragon'],
        'suffix' => 'AD',
        'format' => 'd M, y s',
    ]);
    $reminder = Reminder::factory()->make(['year' => 2026, 'month' => 1, 'day' => 5]);
    $reminder->setRelation('calendar', $calendar);

    expect($calendar->niceDate())->toBe('5 Midsummer, Year of the Dragon AD')
        ->and($reminder->readableDate())->toBe('5 Midsummer, Year of the Dragon AD');

    $calendar->eras = [
        ['name' => 'Second Age', 'suffix' => 'SA', 'start_year' => 2000, 'end_year' => null],
    ];
    $calendar->format = 'd M, y E e';
    expect($calendar->niceDate('2026-1-5'))->toBe('5 Midsummer, 27 Second Age SA');
});

it('validates custom calendar format tokens via API', function (string $format, int $status) {
    $this->asUser()->withCampaign();
    $calendar = Calendar::factory()->create(['campaign_id' => 1]);

    $response = $this->putJson('/api/1.0/campaigns/1/calendars/' . $calendar->id, [
        'format' => $format,
    ])->assertStatus($status);

    if ($status === 422) {
        $response->assertJsonValidationErrors('format', 'fields');
    } else {
        expect($calendar->fresh()->format)->toBe($format);
    }
})->with([
    'era name token' => ['d M, y E', 200],
    'era suffix token' => ['e y-m-d', 200],
    'invalid character' => ['d M, y X', 422],
]);

it('displays custom formatted date on calendar page and dashboard widget', function () {
    $this->asUser()->withCampaign();
    $calendar = Calendar::factory()->create([
        'campaign_id' => 1,
        'date' => '1005-1-5',
        'format' => 'M d, y E',
        'eras' => [
            ['name' => 'The Second Age', 'suffix' => '2A', 'start_year' => 1001, 'end_year' => null],
        ],
    ]);

    $this->get(route('entities.show', [$calendar->campaign, $calendar->entity]))
        ->assertSuccessful()
        ->assertSee('January 5, 5 The Second Age');

    $widget = CampaignDashboardWidget::create([
        'campaign_id' => 1,
        'entity_id' => $calendar->entity->id,
        'widget' => Widget::Calendar,
    ]);

    $this->get('/w/test-campaign/dashboard/widgets/' . $widget->id . '/render')
        ->assertSuccessful()
        ->assertSee('January 5, 5 The Second Age');
});

it('exposes legacy single leap rule via resolvedLeapRules and API without breaking existing calendars', function () {
    $this->asUser()->withCampaign();
    $calendar = Calendar::factory()->create([
        'campaign_id' => 1,
        'has_leap_year' => 1,
        'leap_year_amount' => 1,
        'leap_year_month' => 2,
        'leap_year_offset' => 4,
        'leap_year_start' => 4,
        'leap_rules' => null,
    ]);

    expect($calendar->resolvedLeapRules())->toBe([
        ['amount' => 1, 'month' => 2, 'interval' => 4, 'start' => 4],
    ]);

    $this->getJson('/api/1.0/campaigns/1/calendars/' . $calendar->id)
        ->assertSuccessful()
        ->assertJsonPath('data.leap_rules.0', [
            'amount' => 1,
            'month' => 2,
            'interval' => 4,
            'start' => 4,
        ]);
});

it('creates and updates a calendar with multiple leap rules via API including intervals above 255', function () {
    $this->asUser()->withCampaign();

    $response = $this->postJson('/api/1.0/campaigns/1/calendars', [
        'name' => 'Gregorian',
        'month_name' => ['January', 'February', 'March'],
        'month_length' => [31, 28, 31],
        'weekday' => ['Monday', 'Tuesday'],
        'leap_rules' => [
            ['amount' => 1, 'month' => 2, 'interval' => 400, 'start' => 400],
            ['amount' => 1, 'month' => 2, 'interval' => 4, 'start' => 4],
            ['amount' => -1, 'month' => 2, 'interval' => 100, 'start' => 100],
        ],
    ])->assertStatus(201);

    $calendar = Calendar::findOrFail($response->json('data.id'));

    expect($calendar->leap_rules)->toHaveCount(3)
        ->and($calendar->leap_year_offset)->toBeNull()
        ->and($calendar->leap_year_start)->toBeNull()
        ->and($calendar->chronology()->daysInMonth(1900, 2))->toBe(28)
        ->and($calendar->chronology()->daysInMonth(2000, 2))->toBe(29)
        ->and($calendar->dayList(2))->toHaveCount(30);

    $this->putJson('/api/1.0/campaigns/1/calendars/' . $calendar->id, [
        'name' => 'Gregorian Legacy Update',
        'month_name' => ['January', 'February', 'March'],
        'month_length' => [31, 28, 31],
        'weekday' => ['Monday', 'Tuesday'],
        'has_leap_year' => 1,
        'leap_year_amount' => 2,
        'leap_year_month' => 2,
        'leap_year_offset' => 8,
        'leap_year_start' => 8,
    ])->assertSuccessful();

    expect($calendar->fresh()->resolvedLeapRules())->toBe([
        ['amount' => 2, 'month' => 2, 'interval' => 8, 'start' => 8],
    ]);
});

it('rejects combined negative leap rules that reduce a month below one day', function () {
    $this->asUser()->withCampaign();

    $this->postJson('/api/1.0/campaigns/1/calendars', [
        'name' => 'Broken',
        'month_name' => ['January', 'February'],
        'month_length' => [31, 10],
        'weekday' => ['Monday', 'Tuesday'],
        'leap_rules' => [
            ['amount' => -6, 'month' => 2, 'interval' => 4, 'start' => 4],
            ['amount' => -4, 'month' => 2, 'interval' => 100, 'start' => 100],
        ],
    ])->assertStatus(422)
        ->assertJsonValidationErrors('leap_rules', 'fields');
});

it('saves multiple leap rules from the web form and renders Gregorian leap years', function () {
    $this->asUser()->withCampaign();
    $calendar = Calendar::factory()->create([
        'campaign_id' => 1,
        'date' => '2000-2-28',
        'months' => [
            ['name' => 'January', 'length' => 31, 'type' => 'standard', 'alias' => ''],
            ['name' => 'February', 'length' => 28, 'type' => 'standard', 'alias' => ''],
            ['name' => 'March', 'length' => 31, 'type' => 'standard', 'alias' => ''],
        ],
    ]);

    $this->patch(route('entities.update', [$calendar->campaign, $calendar->entity]), [
        'name' => $calendar->entity->name,
        'month_name' => ['January', 'February', 'March'],
        'month_length' => [31, 28, 31],
        'weekday' => ['Monday', 'Tuesday'],
        'leap_rules_configured' => 1,
        'leap_rule_amount' => [1, -1, 1],
        'leap_rule_month' => [2, 2, 2],
        'leap_rule_interval' => [4, 100, 400],
        'leap_rule_start' => [4, 100, 400],
    ])->assertRedirect();

    $calendar->refresh();
    expect($calendar->leap_rules)->toBe([
        ['amount' => 1, 'month' => 2, 'interval' => 4, 'start' => 4],
        ['amount' => -1, 'month' => 2, 'interval' => 100, 'start' => 100],
        ['amount' => 1, 'month' => 2, 'interval' => 400, 'start' => 400],
    ]);

    $this->get(route('entities.show', [$calendar->campaign, $calendar->entity, 'month' => 2, 'year' => 1900]))
        ->assertSuccessful()
        ->assertDontSee('data-date="1900-2-29"', false);

    $this->get(route('entities.show', [$calendar->campaign, $calendar->entity, 'month' => 2, 'year' => 2000]))
        ->assertSuccessful()
        ->assertSee('data-date="2000-2-29"', false);
});

it('imports calendars with json-encoded leap_rules via CalendarMapper', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);

    app(CalendarMapper::class)
        ->campaign($campaign)
        ->user(auth()->user())
        ->data([
            'id' => 999,
            'entity' => ['id' => 456, 'name' => 'Imported Calendar'],
            'date' => '2000-1-1',
            'months' => json_encode([
                ['name' => 'January', 'length' => 31, 'type' => 'standard', 'alias' => ''],
                ['name' => 'February', 'length' => 28, 'type' => 'standard', 'alias' => ''],
            ]),
            'weekdays' => json_encode(['Monday', 'Tuesday']),
            'leap_rules' => json_encode([
                ['amount' => 1, 'month' => 2, 'interval' => 4, 'start' => 4],
                ['amount' => -1, 'month' => 2, 'interval' => 100, 'start' => 100],
            ]),
        ])
        ->first();

    $imported = Calendar::firstOrFail();
    expect($imported->leap_rules)->toBe([
        ['amount' => 1, 'month' => 2, 'interval' => 4, 'start' => 4],
        ['amount' => -1, 'month' => 2, 'interval' => 100, 'start' => 100],
    ]);
});

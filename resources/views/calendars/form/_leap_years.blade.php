<?php /** @var \App\Models\Calendar $model */ ?>
<?php
$leapRules = [];
$oldAmounts = old('leap_rule_amount');
if (is_array($oldAmounts)) {
    $oldMonths = (array) old('leap_rule_month', []);
    $oldIntervals = (array) old('leap_rule_interval', []);
    $oldStarts = (array) old('leap_rule_start', []);
    foreach (array_keys($oldAmounts) as $i) {
        if (($oldAmounts[$i] ?? '') === ''
            && ($oldMonths[$i] ?? '') === ''
            && ($oldIntervals[$i] ?? '') === ''
            && ($oldStarts[$i] ?? '') === '') {
            continue;
        }
        $leapRules[] = [
            'amount' => $oldAmounts[$i] ?? '',
            'month' => $oldMonths[$i] ?? '',
            'interval' => $oldIntervals[$i] ?? '',
            'start' => $oldStarts[$i] ?? '',
        ];
    }
} elseif (isset($model)) {
    $leapRules = $model->resolvedLeapRules();
} elseif (isset($source) && isset($source->child)) {
    $leapRules = $source->child->resolvedLeapRules();
}
?>
<x-grid type="1/1">
    <input type="hidden" name="leap_rules_configured" value="1" />
    <p class="text-neutral-content m-0">{{ __('calendars.helpers.leap_rules') }}</p>

    <button class="btn2 btn-sm btn-outline dynamic-row-add" data-template="template_leap_rule" data-target="calendar-leap-rules" title="{{ __('calendars.actions.add_leap_rule') }}">
        <x-icon class="plus" /> {{ __('calendars.actions.add_leap_rule') }}
    </button>

    <div class="calendar-leap-rules flex flex-col gap-2">
        <div class="hidden md:grid md:grid-cols-4 gap-2 text-sm font-medium">
            <div>{{ __('calendars.parameters.leap_rule.amount') }}</div>
            <div>{{ __('calendars.parameters.leap_rule.month') }}</div>
            <div>{{ __('calendars.parameters.leap_rule.interval') }}</div>
            <div>{{ __('calendars.parameters.leap_rule.start') }}</div>
        </div>
        @foreach ($leapRules as $rule)
            <div class="parent-delete-row grid grid-cols-1 gap-2 md:grid-cols-4">
                <input type="number" name="leap_rule_amount[]" value="{{ $rule['amount'] ?? '' }}" min="-128" max="128" placeholder="{{ __('calendars.placeholders.leap_year_amount') }}" aria-label="{{ __('calendars.parameters.leap_rule.amount') }}" class="w-full" />
                <input type="number" name="leap_rule_month[]" value="{{ $rule['month'] ?? '' }}" min="1" placeholder="{{ __('calendars.placeholders.leap_year_month') }}" aria-label="{{ __('calendars.parameters.leap_rule.month') }}" class="w-full" />
                <input type="number" name="leap_rule_interval[]" value="{{ $rule['interval'] ?? '' }}" min="1" max="1000000" placeholder="{{ __('calendars.placeholders.leap_year_offset') }}" aria-label="{{ __('calendars.parameters.leap_rule.interval') }}" class="w-full" />
                <div class="flex gap-2">
                    <input type="number" name="leap_rule_start[]" value="{{ $rule['start'] ?? '' }}" placeholder="{{ __('calendars.placeholders.leap_year_start') }}" aria-label="{{ __('calendars.parameters.leap_rule.start') }}" class="w-full" />
                    <button type="button" class="dynamic-row-delete btn2 btn-error btn-outline btn-sm" title="{{ __('crud.remove') }}"><x-icon class="trash" /><span class="sr-only">{{ __('crud.remove') }}</span></button>
                </div>
            </div>
        @endforeach
    </div>
</x-grid>

@section('modals')
    @parent
    <template id="template_leap_rule">
        <div class="parent-delete-row grid grid-cols-1 gap-2 md:grid-cols-4">
            <input type="number" name="leap_rule_amount[]" min="-128" max="128" placeholder="{{ __('calendars.placeholders.leap_year_amount') }}" aria-label="{{ __('calendars.parameters.leap_rule.amount') }}" class="w-full" />
            <input type="number" name="leap_rule_month[]" min="1" placeholder="{{ __('calendars.placeholders.leap_year_month') }}" aria-label="{{ __('calendars.parameters.leap_rule.month') }}" class="w-full" />
            <input type="number" name="leap_rule_interval[]" min="1" max="1000000" placeholder="{{ __('calendars.placeholders.leap_year_offset') }}" aria-label="{{ __('calendars.parameters.leap_rule.interval') }}" class="w-full" />
            <div class="flex gap-2">
                <input type="number" name="leap_rule_start[]" placeholder="{{ __('calendars.placeholders.leap_year_start') }}" aria-label="{{ __('calendars.parameters.leap_rule.start') }}" class="w-full" />
                <button type="button" class="dynamic-row-delete btn2 btn-error btn-outline btn-sm" title="{{ __('crud.remove') }}"><x-icon class="trash" /><span class="sr-only">{{ __('crud.remove') }}</span></button>
            </div>
        </div>
    </template>
@endsection

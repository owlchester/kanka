<section class="rounded-2xl bg-indigo-50/60 p-5 md:p-8 grid items-center gap-6 md:grid-cols-2">
    <div class="flex flex-col gap-4">
        <h2 class="text-2xl leading-tight">{{ __('users/profile.activity.title') }}</h2>
        <dl class="grid grid-cols-3 gap-3">
            @foreach (['active', 'current', 'longest'] as $stat)
                <div class="flex flex-col-reverse justify-end gap-1">
                    <dt class="text-sm text-slate-600">{{ __('users/profile.activity.' . $stat) }}</dt>
                    <dd class="font-bold text-lg md:text-2xl leading-tight tabular-nums">
                        {{ $stat === 'active' ? $activity[$stat] : trans_choice('calendars.fields.length_days', $activity[$stat]) }}
                    </dd>
                </div>
            @endforeach
        </dl>
        <p class="text-sm text-slate-600">{{ __('users/profile.activity.hint') }}</p>
    </div>
    <figure data-profile-activity class="flex min-w-0 flex-col items-center gap-2 text-xs text-slate-600 md:w-max md:max-w-full md:justify-self-end">
        <figcaption>
            {{ \Carbon\Carbon::parse($activity['start'])->isoFormat('ll') }} – {{ \Carbon\Carbon::parse($activity['end'])->isoFormat('ll') }}
        </figcaption>
        <div class="flex w-full justify-center gap-0.5 sm:gap-1">
            @foreach ($activity['weeks'] as $week)
                <div class="flex w-5 min-w-0 flex-col gap-0.5 sm:gap-1">
                    @foreach ($week as $date => $count)
                        @if ($count === null)
                            <span class="aspect-square w-full"></span>
                        @else
                            <button type="button" tabindex="{{ $date === $activity['end'] ? 0 : -1 }}"
                                  aria-label="{{ $date }} · {{ trans_choice('users/profile.activity.changes', $count) }}"
                                  @class(['aspect-square w-full rounded-xs sm:rounded-sm cursor-pointer hover:ring-1 hover:ring-indigo-950 focus:ring-2 focus:ring-indigo-950',
                                      'bg-indigo-100' => !$count,
                                      'bg-indigo-300' => $count > 0 && $count < 3,
                                      'bg-indigo-500' => $count >= 3 && $count < 10,
                                      'bg-indigo-800' => $count >= 10,
                                  ])></button>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </div>
        <span class="flex items-center gap-1">
            {{ __('users/profile.activity.less') }}
            <span class="size-2.5 rounded-xs bg-indigo-100"></span>
            <span class="size-2.5 rounded-xs bg-indigo-300"></span>
            <span class="size-2.5 rounded-xs bg-indigo-500"></span>
            <span class="size-2.5 rounded-xs bg-indigo-800"></span>
            {{ __('users/profile.activity.more') }}
        </span>
    </figure>
</section>

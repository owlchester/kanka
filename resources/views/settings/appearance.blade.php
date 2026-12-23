@extends('layouts.app', [
    'title' => __('settings.layout.title'),
    'breadcrumbs' => false,
    'sidebar' => 'settings',
    'centered' => true,
])
@php
    $user = auth()->user();
    $sectionClass = 'bg-base-100 rounded-2xl p-4 shadow-xs flex flex-col gap-4';
    $highlightClass = 'ring-2 ring-primary';
    $cardClass = 'group relative flex flex-col gap-3 border border-base-300 rounded-xl p-3 cursor-pointer transition-all hover:border-primary/50 has-[:checked]:border-primary has-[:checked]:ring-1 has-[:checked]:ring-primary has-[:checked]:bg-primary/5 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-primary';
    $sampleDate = now();

    $themes = [
        '' => [
            'label' => __('profiles.theme.themes.default'),
            'bg' => '#f6f6f6',
            'sidebar' => '#ffffff',
            'card' => '#ffffff',
            'border' => '#e2e4e9',
            'primary' => '#185aa5',
            'accent' => '#dea830',
            'text' => '#181a2b',
        ],
        'dark' => [
            'label' => __('profiles.theme.themes.dark'),
            'bg' => '#1e1e2e',
            'sidebar' => '#181825',
            'card' => '#181825',
            'border' => '#313244',
            'primary' => '#cba6f7',
            'accent' => '#1fb8a6',
            'text' => '#cdd6f4',
        ],
        'midnight' => [
            'label' => __('profiles.theme.themes.midnight'),
            'bg' => '#070a12',
            'sidebar' => '#0a111a',
            'card' => '#0a111a',
            'border' => '#1e293b',
            'primary' => '#38bdf8',
            'accent' => '#1fb8a6',
            'text' => '#c8cad0',
        ],
    ];

    $dateFormats = [
        '' => [
            'pattern' => 'Month d, Y',
            'example' => $sampleDate->format('F d, Y'),
        ],
        'Y-m-d' => [
            'pattern' => 'Y-m-d',
            'example' => $sampleDate->format('Y-m-d'),
        ],
        'd.m.Y' => [
            'pattern' => 'd.m.Y',
            'example' => $sampleDate->format('d.m.Y'),
        ],
        'd-m-y' => [
            'pattern' => 'd-m-y',
            'example' => $sampleDate->format('d-m-y'),
        ],
        'm/d/Y' => [
            'pattern' => 'm/d/Y',
            'example' => $sampleDate->format('m/d/Y'),
        ],
    ];

    $campaignOrderOptions = [
        '' => [
            'label' => __('settings/appearance.campaign-switcher.date_created'),
            'icon' => 'fa-regular fa-clock-rotate-left',
        ],
        'r_date_created' => [
            'label' => __('settings/appearance.campaign-switcher.r_date_created'),
            'icon' => 'fa-regular fa-clock',
        ],
        'alphabetical' => [
            'label' => __('settings/appearance.campaign-switcher.alphabetical'),
            'icon' => 'fa-regular fa-arrow-down-a-z',
        ],
        'r_alphabetical' => [
            'label' => __('settings/appearance.campaign-switcher.r_alphabetical'),
            'icon' => 'fa-regular fa-arrow-down-z-a',
        ],
        'date_joined' => [
            'label' => __('settings/appearance.campaign-switcher.date_joined'),
            'icon' => 'fa-regular fa-calendar-plus',
        ],
        'r_date_joined' => [
            'label' => __('settings/appearance.campaign-switcher.r_date_joined'),
            'icon' => 'fa-regular fa-calendar-check',
        ],
    ];

    $currentTheme = (string) ($user->theme ?? '');
    $currentDateFormat = (string) ($user->date_format ?? '');
    $currentCampaignOrder = (string) ($user->campaignSwitcherOrderBy ?? '');
    $currentEntryFormLayout = old('entry_form_layout', $user->entry_form_layout);
    $currentEditor = (string) ($user->editor ?? '');
    $currentMentions = $user->alwaysAdvancedMentions() ? '1' : '0';
@endphp

@section('content')
    <x-hero>
        <x-slot name="title">{{ __('settings.menu.appearance') }}</x-slot>
        <x-slot name="subtitle">{{ __('settings/appearance.dismissible.main') }}</x-slot>
    </x-hero>

    <form
        action="{{ route('settings.appearance.update') }}"
        method="POST"
        class="flex flex-col gap-6"
        data-appearance-settings
        data-theme-urls='@json($themeUrls)'
        data-saving-label="{{ __('settings/appearance.status.saving') }}"
        data-saved-label="{{ __('settings/appearance.status.saved') }}"
        data-error-message="{{ __('settings/appearance.status.error') }}"
        data-reload-message="{{ __('settings/appearance.status.reload') }}"
    >
        @csrf
        @method('PATCH')

        @if (!empty($from))
            <input type="hidden" name="from" value="{{ $from }}" />
        @endif

        {{-- Theme --}}
        <section class="{{ $sectionClass }} {{ $highlight === 'dark' ? $highlightClass : '' }}" data-setting-section>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-medium flex items-center gap-2">
                        <x-icon class="fa-regular fa-moon-over-sun" />
                        <span>{{ __('settings/appearance.fields.theme') }}</span>
                    </h2>
                    <p class="text-sm text-base-content/70 mt-1">
                        {{ __('settings/appearance.helpers.theme') }} {{ __('settings/appearance.helpers.overridable') }}
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="hidden text-xs font-medium px-2 py-0.5 rounded-full bg-base-200 text-base-content/70" data-setting-status aria-live="polite"></span>
                    <a href="https://docs.kanka.io/en/latest/account/appearance.html#theme" target="_blank" class="text-link text-sm inline-flex items-center gap-1" data-tooltip data-title="{{ __('settings/appearance.actions.learn-more') }}">
                        <x-icon class="fa-regular fa-arrow-up-right-from-square" />
                        <span>{{ __('general.learn-more') }}</span>
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3" role="radiogroup" aria-label="{{ __('settings/appearance.fields.theme') }}">
                @foreach ($themes as $value => $themeOption)
                    <label class="{{ $cardClass }}">
                        <input
                            type="radio"
                            name="theme"
                            value="{{ $value }}"
                            class="sr-only peer"
                            @checked($currentTheme === $value)
                        />
                        <div class="rounded-lg border p-2.5 flex gap-2 h-20 overflow-hidden" style="background-color: {{ $themeOption['bg'] }}; border-color: {{ $themeOption['border'] }};">
                            <div class="w-1/4 rounded-md p-1.5 flex flex-col gap-1.5" style="background-color: {{ $themeOption['sidebar'] }}; border: 1px solid {{ $themeOption['border'] }};">
                                <span class="h-1.5 w-3/4 rounded-full opacity-70" style="background-color: {{ $themeOption['text'] }};"></span>
                                <span class="h-1.5 w-full rounded-full opacity-35" style="background-color: {{ $themeOption['text'] }};"></span>
                                <span class="h-1.5 w-2/3 rounded-full opacity-35" style="background-color: {{ $themeOption['text'] }};"></span>
                            </div>
                            <div class="flex-1 flex flex-col gap-1.5">
                                <div class="h-3 rounded-sm flex items-center justify-between px-1.5" style="background-color: {{ $themeOption['card'] }}; border: 1px solid {{ $themeOption['border'] }};">
                                    <span class="h-1 w-8 rounded-full opacity-50" style="background-color: {{ $themeOption['text'] }};"></span>
                                    <span class="h-1.5 w-3 rounded-full" style="background-color: {{ $themeOption['accent'] }};"></span>
                                </div>
                                <div class="flex-1 rounded-md p-1.5 flex flex-col justify-between" style="background-color: {{ $themeOption['card'] }}; border: 1px solid {{ $themeOption['border'] }};">
                                    <span class="h-1.5 w-2/3 rounded-full opacity-60" style="background-color: {{ $themeOption['text'] }};"></span>
                                    <div class="flex justify-end">
                                        <span class="h-2.5 w-7 rounded-sm" style="background-color: {{ $themeOption['primary'] }};"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-medium text-sm">{{ $themeOption['label'] }}</span>
                            <span class="inline-flex items-center justify-center size-4 rounded-full border border-base-content/25 text-primary opacity-0 peer-checked:opacity-100 peer-checked:border-primary transition-opacity">
                                <x-icon class="fa-solid fa-check text-[10px]" />
                            </span>
                        </div>
                    </label>
                @endforeach
            </div>
        </section>

        {{-- Entry forms --}}
        <section class="{{ $sectionClass }}" data-setting-section>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-medium flex items-center gap-2">
                        <x-icon class="fa-regular fa-pen-to-square" />
                        <span>{{ __('settings/appearance.fields.entry-forms') }}</span>
                    </h2>
                    <p class="text-sm text-base-content/70 mt-1">
                        {{ __('settings/appearance.helpers.entry-forms') }}
                    </p>
                </div>
                <span class="hidden text-xs font-medium px-2 py-0.5 rounded-full bg-base-200 text-base-content/70" data-setting-status aria-live="polite"></span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" role="radiogroup" aria-label="{{ __('settings/appearance.fields.entry-forms') }}">
                <label class="{{ $cardClass }}">
                    <input
                        type="radio"
                        name="entry_form_layout"
                        value="modern"
                        class="sr-only peer"
                        @checked($currentEntryFormLayout === 'modern')
                    />
                    <div class="rounded-lg bg-base-200 border border-base-300 p-2.5 h-20 flex gap-2">
                        <div class="flex-1 rounded-md bg-base-100 border border-base-300 p-2 flex flex-col gap-1.5">
                            <span class="h-2 w-1/2 rounded-sm bg-base-content/25"></span>
                            <span class="h-1.5 w-full rounded-sm bg-base-content/10"></span>
                            <span class="h-1.5 w-5/6 rounded-sm bg-base-content/10"></span>
                        </div>
                        <div class="w-1/3 rounded-md bg-base-100 border border-base-300 p-1.5 flex flex-col gap-1.5">
                            <span class="h-1.5 w-full rounded-sm bg-primary/40"></span>
                            <span class="h-1.5 w-3/4 rounded-sm bg-base-content/15"></span>
                            <span class="h-1.5 w-2/3 rounded-sm bg-base-content/15"></span>
                        </div>
                    </div>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-medium text-sm">{{ __('settings/appearance.entry-forms.modern') }}</div>
                            <p class="text-xs text-base-content/70 mt-0.5">{{ __('settings/appearance.entry-forms.helpers.modern') }}</p>
                        </div>
                        <span class="inline-flex shrink-0 items-center justify-center size-4 rounded-full border border-base-content/25 text-primary opacity-0 peer-checked:opacity-100 peer-checked:border-primary transition-opacity mt-0.5">
                            <x-icon class="fa-solid fa-check text-[10px]" />
                        </span>
                    </div>
                </label>

                <label class="{{ $cardClass }}">
                    <input
                        type="radio"
                        name="entry_form_layout"
                        value="legacy"
                        class="sr-only peer"
                        @checked($currentEntryFormLayout === 'legacy')
                    />
                    <div class="rounded-lg bg-base-200 border border-base-300 p-2.5 h-20 flex flex-col gap-1.5">
                        <div class="flex gap-1.5">
                            <span class="h-2 w-10 rounded-sm bg-primary/40"></span>
                            <span class="h-2 w-10 rounded-sm bg-base-300"></span>
                            <span class="h-2 w-10 rounded-sm bg-base-300"></span>
                        </div>
                        <div class="flex-1 rounded-md bg-base-100 border border-base-300 p-2 flex flex-col justify-between">
                            <span class="h-2 w-full rounded-sm bg-base-200"></span>
                            <span class="h-2 w-full rounded-sm bg-base-200"></span>
                        </div>
                    </div>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-medium text-sm">{{ __('settings/appearance.entry-forms.legacy') }}</div>
                            <p class="text-xs text-base-content/70 mt-0.5">{{ __('settings/appearance.entry-forms.helpers.legacy') }}</p>
                        </div>
                        <span class="inline-flex shrink-0 items-center justify-center size-4 rounded-full border border-base-content/25 text-primary opacity-0 peer-checked:opacity-100 peer-checked:border-primary transition-opacity mt-0.5">
                            <x-icon class="fa-solid fa-check text-[10px]" />
                        </span>
                    </div>
                </label>
            </div>
        </section>

        {{-- Text editor --}}
        @if (!empty($editorOptions))
            <section class="{{ $sectionClass }}" data-setting-section>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-medium flex items-center gap-2">
                            <x-icon class="fa-regular fa-typewriter" />
                            <span>{{ __('settings/appearance.fields.editor') }}</span>
                        </h2>
                        <p class="text-sm text-base-content/70 mt-1">
                            {{ __('settings/appearance.helpers.editors') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="hidden text-xs font-medium px-2 py-0.5 rounded-full bg-base-200 text-base-content/70" data-setting-status aria-live="polite"></span>
                        <a href="https://docs.kanka.io/en/latest/account/appearance.html#text-editor" target="_blank" class="text-link text-sm inline-flex items-center gap-1" data-tooltip data-title="{{ __('settings/appearance.actions.learn-more') }}">
                            <x-icon class="fa-regular fa-arrow-up-right-from-square" />
                            <span>{{ __('general.learn-more') }}</span>
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-1 {{ count($editorOptions) > 2 ? 'md:grid-cols-3' : 'md:grid-cols-2' }} gap-3" role="radiogroup" aria-label="{{ __('settings/appearance.fields.editor') }}">
                    @foreach ($editorOptions as $value => $label)
                        <label class="{{ $cardClass }}">
                            <input
                                type="radio"
                                name="editor"
                                value="{{ $value }}"
                                class="sr-only peer"
                                @checked($currentEditor === (string) $value)
                            />

                            @if ($value === 'tiptap')
                                <div class="rounded-lg bg-base-200 border border-base-300 p-2.5 h-20 flex flex-col justify-between">
                                    <div class="flex items-center gap-1.5">
                                        <span class="h-1.5 w-12 rounded-full bg-base-content/30"></span>
                                    </div>
                                    <div class="rounded-md bg-base-100 border border-base-300 px-2 py-1 flex items-center gap-1.5 w-fit shadow-2xs">
                                        <span class="text-[10px] font-mono font-semibold text-primary">/</span>
                                        <span class="text-[10px] text-base-content/70">Heading</span>
                                    </div>
                                </div>
                            @elseif ($value === '')
                                <div class="rounded-lg bg-base-200 border border-base-300 p-2.5 h-20 flex flex-col gap-1.5">
                                    <div class="flex items-center gap-2 rounded-sm bg-base-100 border border-base-300 px-2 py-1 text-[10px] font-semibold text-base-content/70">
                                        <span>B</span>
                                        <span class="italic">I</span>
                                        <span class="underline">U</span>
                                    </div>
                                    <div class="flex-1 rounded-sm bg-base-100 border border-base-300 p-1.5 flex flex-col gap-1">
                                        <span class="h-1.5 w-3/4 rounded-full bg-base-content/20"></span>
                                        <span class="h-1.5 w-1/2 rounded-full bg-base-content/15"></span>
                                    </div>
                                </div>
                            @else
                                <div class="rounded-lg bg-base-200 border border-base-300 p-2.5 h-20 flex flex-col gap-1">
                                    <div class="flex flex-col gap-1 rounded-sm bg-base-100 border border-base-300 p-1">
                                        <div class="flex gap-1">
                                            <span class="h-1.5 w-5 rounded-xs bg-base-300"></span>
                                            <span class="h-1.5 w-5 rounded-xs bg-base-300"></span>
                                            <span class="h-1.5 w-5 rounded-xs bg-base-300"></span>
                                        </div>
                                        <div class="flex gap-1">
                                            <span class="h-1.5 w-4 rounded-xs bg-base-300"></span>
                                            <span class="h-1.5 w-4 rounded-xs bg-base-300"></span>
                                        </div>
                                    </div>
                                    <div class="flex-1 rounded-sm bg-base-100 border border-base-300 p-1.5">
                                        <span class="block h-1.5 w-2/3 rounded-full bg-base-content/15"></span>
                                    </div>
                                </div>
                            @endif

                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="font-medium text-sm">{{ $label }}</div>
                                    <p class="text-xs text-base-content/70 mt-0.5">
                                        @if ($value === 'tiptap')
                                            {{ __('settings/appearance.editors.helpers.tiptap') }}
                                        @elseif ($value === '')
                                            {{ __('settings/appearance.editors.helpers.summernote') }}
                                        @else
                                            {{ __('settings/appearance.editors.helpers.legacy') }}
                                        @endif
                                    </p>
                                    @if ($value === 'tiptap')
                                        <a href="https://docs.google.com/forms/d/e/1FAIpQLSccG0m-Ka1uTNHunCqOeSyhHq84iVxQO8z2hzOT0ALsjUPdMw/viewform?usp=publish-editor" target="_blank" class="text-link text-xs inline-flex items-center gap-1 mt-1.5">
                                            <span>{{ __('settings/appearance.editors.helpers.feedback') }}</span>
                                        </a>
                                    @endif
                                </div>
                                <span class="inline-flex shrink-0 items-center justify-center size-4 rounded-full border border-base-content/25 text-primary opacity-0 peer-checked:opacity-100 peer-checked:border-primary transition-opacity mt-0.5">
                                    <x-icon class="fa-solid fa-check text-[10px]" />
                                </span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Date formatting --}}
        <section class="{{ $sectionClass }}" data-setting-section>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-medium flex items-center gap-2">
                        <x-icon class="fa-regular fa-calendar" />
                        <span>{{ __('settings/appearance.fields.date-format') }}</span>
                    </h2>
                    <p class="text-sm text-base-content/70 mt-1">
                        {{ __('settings/appearance.helpers.date-format') }}
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="hidden text-xs font-medium px-2 py-0.5 rounded-full bg-base-200 text-base-content/70" data-setting-status aria-live="polite"></span>
                    <a href="https://docs.kanka.io/en/latest/account/appearance.html#date-formatting" target="_blank" class="text-link text-sm inline-flex items-center gap-1" data-tooltip data-title="{{ __('settings/appearance.actions.learn-more') }}">
                        <x-icon class="fa-regular fa-arrow-up-right-from-square" />
                        <span>{{ __('general.learn-more') }}</span>
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3" role="radiogroup" aria-label="{{ __('settings/appearance.fields.date-format') }}">
                @foreach ($dateFormats as $value => $format)
                    <label class="{{ $cardClass }}">
                        <input
                            type="radio"
                            name="date_format"
                            value="{{ $value }}"
                            class="sr-only peer"
                            @checked($currentDateFormat === (string) $value)
                        />
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <div class="font-medium text-sm">{{ $format['example'] }}</div>
                                <div class="text-xs font-mono text-base-content/60 mt-0.5">{{ $format['pattern'] }}</div>
                            </div>
                            <span class="inline-flex shrink-0 items-center justify-center size-4 rounded-full border border-base-content/25 text-primary opacity-0 peer-checked:opacity-100 peer-checked:border-primary transition-opacity">
                                <x-icon class="fa-solid fa-check text-[10px]" />
                            </span>
                        </div>
                    </label>
                @endforeach
            </div>
        </section>

        {{-- Campaign list order --}}
        <section class="{{ $sectionClass }} {{ $highlight === 'campaign-switcher' ? $highlightClass : '' }}" data-setting-section>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-medium flex items-center gap-2">
                        <x-icon class="fa-regular fa-arrow-down-a-z" />
                        <span>{{ __('settings/appearance.fields.campaign-order') }}</span>
                    </h2>
                    <p class="text-sm text-base-content/70 mt-1">
                        {{ __('settings/appearance.helpers.campaign-order') }}
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="hidden text-xs font-medium px-2 py-0.5 rounded-full bg-base-200 text-base-content/70" data-setting-status aria-live="polite"></span>
                    <a href="https://docs.kanka.io/en/latest/account/appearance.html#campaign-order" target="_blank" class="text-link text-sm inline-flex items-center gap-1" data-tooltip data-title="{{ __('settings/appearance.actions.learn-more') }}">
                        <x-icon class="fa-regular fa-arrow-up-right-from-square" />
                        <span>{{ __('general.learn-more') }}</span>
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3" role="radiogroup" aria-label="{{ __('settings/appearance.fields.campaign-order') }}">
                @foreach ($campaignOrderOptions as $value => $orderOption)
                    <label class="{{ $cardClass }}">
                        <input
                            type="radio"
                            name="campaign_switcher_order_by"
                            value="{{ $value }}"
                            class="sr-only peer"
                            @checked($currentCampaignOrder === (string) $value)
                        />
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 text-sm font-medium">
                                <x-icon class="{{ $orderOption['icon'] }} text-base-content/70" />
                                <span>{{ $orderOption['label'] }}</span>
                            </div>
                            <span class="inline-flex shrink-0 items-center justify-center size-4 rounded-full border border-base-content/25 text-primary opacity-0 peer-checked:opacity-100 peer-checked:border-primary transition-opacity">
                                <x-icon class="fa-solid fa-check text-[10px]" />
                            </span>
                        </div>
                    </label>
                @endforeach
            </div>
        </section>

        {{-- Mentions --}}
        <section class="{{ $sectionClass }}" data-setting-section>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-medium flex items-center gap-2">
                        <x-icon class="fa-regular fa-at" />
                        <span>{{ __('settings/appearance.fields.mentions') }}</span>
                    </h2>
                    <p class="text-sm text-base-content/70 mt-1">
                        {!! __('settings/appearance.helpers.advanced-mentions') !!}
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="hidden text-xs font-medium px-2 py-0.5 rounded-full bg-base-200 text-base-content/70" data-setting-status aria-live="polite"></span>
                    <a href="https://docs.kanka.io/en/latest/account/appearance.html#mentions" target="_blank" class="text-link text-sm inline-flex items-center gap-1" data-tooltip data-title="{{ __('settings/appearance.actions.learn-more') }}">
                        <x-icon class="fa-regular fa-arrow-up-right-from-square" />
                        <span>{{ __('general.learn-more') }}</span>
                    </a>
                </div>
            </div>

            <div class="note-editing-area grid grid-cols-1 sm:grid-cols-2 gap-3" role="radiogroup" aria-label="{{ __('settings/appearance.fields.mentions') }}">
                <label class="{{ $cardClass }}">
                    <input
                        type="radio"
                        name="advanced_mentions"
                        value="0"
                        class="sr-only peer"
                        @checked($currentMentions === '0')
                    />
                    <div class="rounded-lg bg-base-200 border border-base-300 px-3 py-2.5 text-sm">
                        {!! __('settings/appearance.mentions.preview', ['mention' => '<span class="mention">Entity</span>']) !!}
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-medium text-sm">{!! __('settings/appearance.mentions.default', ['mention' => '<span class="mention">Entity</span>']) !!}</span>
                        <span class="inline-flex shrink-0 items-center justify-center size-4 rounded-full border border-base-content/25 text-primary opacity-0 peer-checked:opacity-100 peer-checked:border-primary transition-opacity">
                            <x-icon class="fa-solid fa-check text-[10px]" />
                        </span>
                    </div>
                </label>

                <label class="{{ $cardClass }}">
                    <input
                        type="radio"
                        name="advanced_mentions"
                        value="1"
                        class="sr-only peer"
                        @checked($currentMentions === '1')
                    />
                    <div class="rounded-lg bg-base-200 border border-base-300 px-3 py-2.5 text-sm">
                        {!! __('settings/appearance.mentions.preview', ['mention' => '<code>[entity:123]</code>']) !!}
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-medium text-sm">{!! __('settings/appearance.mentions.advanced', ['code' => '<code>[entity:123]</code>']) !!}</span>
                        <span class="inline-flex shrink-0 items-center justify-center size-4 rounded-full border border-base-content/25 text-primary opacity-0 peer-checked:opacity-100 peer-checked:border-primary transition-opacity">
                            <x-icon class="fa-solid fa-check text-[10px]" />
                        </span>
                    </div>
                </label>
            </div>
        </section>
    </form>
@endsection

@section('scripts')
    @parent
    @vite('resources/js/settings.js')
@endsection

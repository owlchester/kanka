@extends('layouts.' . (request()->ajax() ? 'ajax' : 'app'), [
    'title' => __('campaigns/builder.title') . ' - ' . $campaign->name,
    'breadcrumbs' => [
        ['url' => route('campaign_styles.index', $campaign), 'label' => __('campaigns.show.tabs.styles')],
        __('campaigns/builder.title')
    ],
    'mainTitle' => '',
    'sidebar' => 'campaign',
])

@section('content')

    <div class="max-w-4xl">
        <x-grid type="1/1">
            <x-alert type="info">
                <p class="m-0">
                    {!! __('campaigns/builder.help', [
                    'campaign' => e($campaign->name),
                    'docs' => '<a target="_blank" href="https://docs.kanka.io/en/latest/features/campaigns/theme-builder.html">' . __('footer.documentation') . '</a>'
                ]) !!}
            </x-alert>

            <x-form :action="['campaign_styles.builder-save', $campaign]" id="theme-builder">

            @include('partials.errors')
            <x-box>
                <div class="grid grid-cols-2 gap-4">
                    <div class="grid gap-2">
                        <div class="flex items-center gap-2">
                            <input type="text" class="picker rounded flex-none h-6 w-6 cursor-pointer border !bg-primary" data-toggle="tooltip" data-title="Click me to change the colour" data-target="p" />
                            Primary
                        </div>
                        <div class="flex items-center gap-2 ">
                            <input type="text" class="picker rounded flex-none h-6 w-6 cursor-pointer border !bg-secondary" data-toggle="tooltip" data-title="Click me to change the colour" data-target="s" />
                            Secondary
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="text" class="picker rounded flex-none h-6 w-6 cursor-pointer border !bg-accent" data-toggle="tooltip" data-title="Click me to change the colour" data-target="a" />
                            Accent
                        </div>
                        <div class="flex gap-2">
                            <input type="text" class="picker rounded flex-none h-6 w-6 cursor-pointer border !bg-neutral" data-toggle="tooltip" data-title="Click me to change the colour" data-target="n" />
                            <div class="wrap-break-word">
                                <p class="m-0">Neutral </p>
                                <x-helper>
                                    <p>Used for tooltips, default tags and calendar weather</p>
                                </x-helper>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <input type="text" class="picker rounded flex-none h-6 w-6 cursor-pointer border !bg-base-100" data-toggle="tooltip" data-title="Click me to change the colour" data-target="b" />
                            <div class="wrap-break-word">
                                <p class="m-0">Content </p>
                                <x-helper>
                                    <p>Used for menus, boxes, panels, forms. Its contrast is used as the main text colour.</p>
                                </x-helper>
                            </div>
                        </div>
                    </div>
                    <div class="grid gap-2">
                        <div class="flex items-center gap-2">
                            <input type="text" class="picker rounded flex-none h-6 w-6 cursor-pointer border !bg-info" data-toggle="tooltip" data-title="Click me to change the colour" id="picker-info" data-target="in" />
                            Information alert
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="text" class="picker rounded flex-none h-6 w-6 cursor-pointer border !bg-success" data-toggle="tooltip" data-title="Click me to change the colour" data-target="su" />
                            Success alert
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="text" class="picker rounded flex-none h-6 w-6 cursor-pointer border !bg-warning" data-toggle="tooltip" data-title="Click me to change the colour" data-target="wa" />
                            Warning alert
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="text" class="picker rounded flex-none h-6 w-6 cursor-pointer border !bg-error" data-toggle="tooltip" data-title="Click me to change the colour" data-target="er" />
                            Error alert
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="text" class="picker rounded flex-none h-6 w-6 cursor-pointer border bg-wrapper" data-toggle="tooltip" data-title="Click me to change the colour" data-target="w" />
                            Main background colour
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="text" class="picker rounded flex-none h-6 w-6 cursor-pointer border bg-sidebar" data-toggle="tooltip" data-title="Click me to change the colour" data-target="si" />
                            Campaign sidebar
                        </div>
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <x-forms.field field="font_size" :label="__('campaigns/builder.font_size.label')">
                        <select id="font_size" class="w-full" data-font-size-picker>
                            <option value="default">{{ __('campaigns/builder.font_size.default') }}</option>
                            <option value="16px">{{ __('campaigns/builder.font_size.medium') }}</option>
                            <option value="18px">{{ __('campaigns/builder.font_size.large') }}</option>
                        </select>
                    </x-forms.field>

                    <x-forms.field field="radius" :label="__('campaigns/builder.radius.label')">
                        <select id="radius" class="w-full" data-radius-picker>
                            <option value="default">{{ __('campaigns/builder.radius.default') }}</option>
                            <option value="sharp">{{ __('campaigns/builder.radius.sharp') }}</option>
                            <option value="rounded">{{ __('campaigns/builder.radius.rounded') }}</option>
                        </select>
                    </x-forms.field>
                </div>

                <div class="mt-5 flex gap-2 md:gap-5">
                    <div class="grow">
                        @if (request()->ajax())
                            <button type="button" class="btn2 btn-ghost btn-full" data-dismiss="modal">
                                {{ __('crud.cancel') }}
                            </button>
                        @else
                            <a href="{{ (!empty($cancel) ? $cancel : url()->previous()) }}" class="btn2 btn-ghost">
                                {{ __('crud.cancel') }}
                            </a>
                        @endif

                        @if (!empty($config))
                            <x-button.delete-confirm target="#delete-reset" :text="__('crud.actions.reset')" />
                        @endif
                    </div>
                    @if ($campaign->boosted())
                        <button class="btn2 btn-primary join-item" id="form-submit-main">
                            {{ __('crud.save') }}
                        </button>
                    @endif
                </div>
            </x-box>


            <div class="hidden">
                <textarea id="field-theme" name="config">{!! $config !!}</textarea>
            </div>
            </x-form>

            @if(!empty($config))
                <x-form method="DELETE" :action="['campaign_styles.builder-reset', $campaign]" id="delete-reset" />
            @endif

            @include('campaigns.styles._preview')
        </div>
    </x-grid>
@endsection


@section('scripts')
    @parent
    @vite('resources/js/campaigns/theme-builder.js')
@endsection

@section('styles')
    @parent
    <style>
        .box-default {
            --tw-border-opacity: 1;
            border-color:hsl(var(--b2)/var(--tw-border-opacity));
            --tw-bg-opacity: 1;
            background-color:hsl(var(--b2)/var(--tw-bg-opacity));
            color:hsl(var(--bc)/var(--tw-text-opacity));
        }
        .box-primary {
            --tw-border-opacity: 1;
            border-color:hsl(var(--pf)/var(--tw-border-opacity));
            --tw-bg-opacity: 1;
            background-color:hsl(var(--pf)/var(--tw-bg-opacity));
            color:hsl(var(--pc)/var(--tw-text-opacity));
        }
        .box-accent {
            --tw-border-opacity: 1;
            border-color:hsl(var(--af)/var(--tw-border-opacity));
            --tw-bg-opacity: 1;
            background-color:hsl(var(--af)/var(--tw-bg-opacity));
            color:hsl(var(--ac)/var(--tw-text-opacity));
        }
    </style>
@endsection

@extends('layouts.app', [
    'title' => __('campaigns/import.title') . ' - ' . $campaign->name,
    'breadcrumbs' => [
        __('campaigns.show.tabs.import')
    ],
    'canonical' => true,
    'mainTitle' => false,
    'sidebar' => 'campaign',
    'centered' => true,
])

@section('content')
    <div class="flex gap-5 flex-col">
        @include('ads.top')
        @include('partials.errors')

        <x-campaigns.page-header
            :title="__('campaigns/import.title')"
            learn-more-url="features/campaigns/import.html"
            :lead="__('campaigns/import.description_v2', ['campaign' => e($campaign->name)])"
        />

        @if($token->isPrepared())
            <form id="campaign-import-form"
                  class="p-4 rounded-xl bg-base-100"
                  data-presign-url="{{ route('campaign.import.presign', [$campaign, $token]) }}"
                  data-confirm-url="{{ route('campaign.import.confirm', [$campaign, $token]) }}">
                {{ csrf_field() }}
                <x-grid type="1/1">
                    <h2 class="text-lg font-light">{{ __('campaigns/import.form') }}</h2>

                    <div class="field flex flex-col gap-2">
                        <label>{{ __('campaigns/import.fields.type') }}</label>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <label class="flex flex-col gap-1 p-3 rounded-lg border border-base-300 cursor-pointer has-[:checked]:border-primary has-[:checked]:bg-base-200/50">
                                <div class="flex items-center gap-2">
                                    <input type="radio" name="import_type" value="markdown" checked class="radio radio-primary radio-sm" />
                                    <span class="font-semibold">{{ __('campaigns/import.types.markdown.title') }}</span>
                                </div>
                                <p class="text-xs opacity-75">{{ __('campaigns/import.types.markdown.description') }}</p>
                            </label>

                            <label class="flex flex-col gap-1 p-3 rounded-lg border border-base-300 cursor-pointer has-[:checked]:border-primary has-[:checked]:bg-base-200/50">
                                <div class="flex items-center gap-2">
                                    <input type="radio" name="import_type" value="csv" class="radio radio-primary radio-sm" />
                                    <span class="font-semibold">{{ __('campaigns/import.types.csv.title') }}</span>
                                </div>
                                <p class="text-xs opacity-75">{{ __('campaigns/import.types.csv.description') }}</p>
                            </label>

                            <label class="flex flex-col gap-1 p-3 rounded-lg border border-base-300 {{ $canImportBackup ? 'cursor-pointer has-[:checked]:border-primary has-[:checked]:bg-base-200/50' : 'opacity-60' }}">
                                <div class="flex items-center gap-2">
                                    <input type="radio" name="import_type" value="backup" class="radio radio-primary radio-sm" {{ $canImportBackup ? '' : 'disabled' }} />
                                    <span class="font-semibold">{{ __('campaigns/import.types.backup.title') }}</span>
                                </div>
                                <p class="text-xs opacity-75">
                                    {{ __('campaigns/import.types.backup.description') }}
                                    @unless($canImportBackup)
                                        <a href="{{ route('settings.subscription', ['f' => 'cta', 'w' => $campaign->id]) }}" class="text-link underline ml-1">
                                            {{ __('callouts.actions.subscription') }}
                                        </a>
                                    @endunless
                                </p>
                            </label>
                        </div>
                    </div>

                    <div class="field field-entities flex flex-col gap-1">
                        <label>{{ __('campaigns/import.fields.file_v2') }}</label>

                        <input type="file" name="file" class="w-full" id="export-files" accept=".zip" />
                        <x-helper>
                            <p
                                id="import-limitation-text"
                                data-limitation-markdown="{{ __('campaigns/import.limitation_markdown', ['size' => '50 MiB', 'count' => config('imports.markdown_max_files', 500)]) }}"
                                data-limitation-csv="{{ __('campaigns/import.limitation_csv', ['size' => '50 MiB']) }}"
                                data-limitation-backup="{{ __('campaigns/import.limitation_backup', ['size' => '512 MiB']) }}"
                            >{{ __('campaigns/import.limitation_markdown', ['size' => '50 MiB', 'count' => config('imports.markdown_max_files', 500)]) }}</p>
                        </x-helper>
                    </div>

                    <button type="submit" class="btn2 btn-primary">
                        {{ __('campaigns/import.actions.import') }}
                    </button>

                    <input type="hidden" name="campaign" value="{{ $campaign->id }}" />
                    <input type="hidden" name="token" value="{{ $token->id }}" />
                </x-grid>
            </form>

            <div class="progress w-full bg-gray hidden">
                <div class="text-center text-2xl py-4">
                    <x-icon class="load" />
                    <p class="progress-uploading">
                        {{ __('campaigns/import.progress.uploading') }} <span class="progress-percent">0</span>%
                    </p>
                    <p class="progress-validating hidden">
                        {{ __('campaigns/import.status.validating') }}
                    </p>
                </div>
                <div class="h-0.5 bg-aqua" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" style="width: 0%">
                    <span class="sr-only"></span>
                </div>
            </div>
        @endif

        <div id="datagrid-parent" class="table-responsive">
            @include('layouts.datagrid._table')
        </div>
    </div>
@endsection

@section('modals')

@endsection

@section('scripts')
    @parent
    @vite('resources/js/campaigns/import.js')
@endsection

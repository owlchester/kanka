@extends('layouts.' . (request()->ajax() ? 'ajax' : 'app'), [
    'title' => __($langKey . '.create.new_title'),
    'breadcrumbs' => [
        ['url' => Breadcrumb::campaign($campaign)->index($name), 'label' => __('entities.relations')],
        __('crud.create'),
    ],
    'centered' => true,
])


@section('content')
    @include('cruds.forms._errors')
    <x-form files :action="['relations.store', $campaign]" class="entity-form " id="entity-form" unload :direct="request()->get('from') === 'web'">
        @if(request()->get('from'))
            <input type="hidden" name="from" value="{{ request()->get('from') }}" />
        @endif
        @if (request()->ajax())
            @include('partials.forms.form', [
                'title' => __('entities/relations.create.new_title'),
                'content' => 'entities.pages.relations.full-form._entry',
            ])
        @else
            <div class="nav-tabs-custom bg-base-100 p-4 rounded-xl flex flex-col gap-6 relative">
                <div class="flex gap-2 items-center justify-between sticky z-10 bg-base-100 top-12">
                    <div class="overflow-x-auto">
                        <ul class="nav-tabs flex items-stretch w-full" role="tablist">
                            <x-tab.tab target="entry" :default="true" :title="__('crud.tabs.overview')"></x-tab.tab>
                        </ul>
                    </div>
                    <div data-form-footer>
                        @include('cruds.fields.save', ['disableCancel' => true, 'target' => 'entity-form'])
                    </div>
                </div>

                <div class="tab-content">
                    <div class="tab-pane {{ (request()->get('tab') == null ? ' active' : '') }}" id="form-entry">
                        @include('entities.pages.relations.full-form._entry', ['source' => $source])
                    </div>
                </div>
            </div>
        @endif
    </x-form>
@endsection

@include('editors.editor')

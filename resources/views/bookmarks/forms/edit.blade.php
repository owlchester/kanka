@extends('layouts.app', [
    'title' => __('crud.titles.editing', ['name' => $model->name])  . ' - ' . __('entities.' . $name),
    'breadcrumbs' => [
        ['url' => Breadcrumb::campaign($campaign)->index($name), 'label' => __('entities.' . $name)],
        __('crud.edit'),
    ],
    'mainTitle' => false,
    'centered' => true,
])



@section('content')
    <x-form
        method="PATCH"
        :action="['bookmarks.update', $campaign, $model]"
        unsaved
        class="entity-form"
        id="entity-form"
        :extra="['data-max-fields' => ini_get('max_input_vars')]">

        <x-grid type="1/1" class="">
            @include('cruds.forms._errors')

            <h1 class="truncate m-0 text-2xl">{{ __('bookmarks.edit.title', ['name' => $model->name]) }}</h1>

            @include('bookmarks.forms._entry')

            <div class="flex items-center justify-end ">
                @include('cruds.fields.save', ['disableCancel' => true, 'target' => 'entity-form', 'disableCopy' => true])
            </div>
        </x-grid>
    </x-form>
@endsection

@include('editors.editor')

@section('scripts')
    @parent
    @vite('resources/js/bookmarks.js')
@endsection

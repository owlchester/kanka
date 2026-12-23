<div class="option flex gap-2">

    @include('entities.creator.selection._main', [
        'singular' => 'organisation',
        'plural' => 'organisations',
        'id' => module('organisation')->id(),
    ])

    @include('entities.creator.selection._full', ['key' => 'organisations'])
</div>

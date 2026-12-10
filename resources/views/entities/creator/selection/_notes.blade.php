<div class="option flex gap-2">

    @include('entities.creator.selection._main', [
        'singular' => 'note',
        'plural' => 'notes',
        'id' => module('note')->id(),
    ])
    @include('entities.creator.selection._full', ['key' => 'notes'])
</div>

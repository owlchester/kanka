<div class="option flex gap-2">

    @include('entities.creator.selection._main', [
        'singular' => 'journal',
        'plural' => 'journals',
        'id' => module('journal')->id(),
    ])
    @include('entities.creator.selection._full', ['key' => 'journals'])
</div>

<div class="option flex gap-2">

    @include('entities.creator.selection._main', [
        'singular' => 'item',
        'plural' => 'items',
        'id' => module('item')->id(),
    ])
    @include('entities.creator.selection._full', ['key' => 'items'])
</div>

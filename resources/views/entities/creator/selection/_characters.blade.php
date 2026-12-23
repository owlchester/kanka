<div class="option flex gap-2">

    @include('entities.creator.selection._main', [
        'singular' => 'character',
        'plural' => 'characters',
        'id' => module('character')->id(),
    ])
    @include('entities.creator.selection._full', ['key' => 'characters'])
</div>

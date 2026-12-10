<div class="option flex gap-2">

    @include('entities.creator.selection._main', [
        'singular' => 'race',
        'plural' => 'races',
        'id' => module('race')->id(),
    ])
    @include('entities.creator.selection._full', ['key' => 'races'])
</div>

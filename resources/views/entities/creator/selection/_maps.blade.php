<div class="option flex gap-2">

    @include('entities.creator.selection._main', [
        'singular' => 'map',
        'plural' => 'maps',
        'id' => module('map')->id(),
    ])
    @include('entities.creator.selection._full', ['key' => 'maps'])
</div>

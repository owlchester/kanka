<div class="option flex gap-2">

    @include('entities.creator.selection._main', [
        'singular' => 'creature',
        'plural' => 'creatures',
        'id' => module('creature')->id(),
    ])
    @include('entities.creator.selection._full', ['key' => 'creatures'])
</div>

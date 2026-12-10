<div class="option flex gap-2">

    @include('entities.creator.selection._main', [
        'singular' => 'family',
        'plural' => 'families',
        'id' => module('family')->id(),
    ])

    @include('entities.creator.selection._full', ['key' => 'families'])
</div>

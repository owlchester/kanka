<div class="option flex gap-2">

    @include('entities.creator.selection._main', [
        'singular' => 'event',
        'plural' => 'events',
        'id' => module('event')->id(),
    ])
    @include('entities.creator.selection._full', ['key' => 'events'])
</div>

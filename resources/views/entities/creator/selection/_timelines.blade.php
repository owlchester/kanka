<div class="option flex gap-2">

    @include('entities.creator.selection._main', [
        'singular' => 'timeline',
        'plural' => 'timelines',
        'id' => module('timeline')->id(),
    ])
    @include('entities.creator.selection._full', ['key' => 'timelines'])
</div>

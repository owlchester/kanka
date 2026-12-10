<div class="option flex gap-2">

    @include('entities.creator.selection._main', [
        'singular' => 'tag',
        'plural' => 'tags',
        'id' => module('tag')->id(),
    ])
    @include('entities.creator.selection._full', ['key' => 'tags'])
</div>

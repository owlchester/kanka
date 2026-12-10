<div class="option flex gap-2">

    @include('entities.creator.selection._main', [
        'singular' => 'location',
        'plural' => 'locations',
        'id' => module('location')->id(),
    ])

    @include('entities.creator.selection._full', ['key' => 'locations'])
</div>

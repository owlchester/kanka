<div class="option flex gap-2">

    @include('entities.creator.selection._main', [
        'singular' => 'conversation',
        'plural' => 'conversations',
        'id' => module('conversation')->id(),
    ])
    @include('entities.creator.selection._full', ['key' => 'conversations'])
</div>

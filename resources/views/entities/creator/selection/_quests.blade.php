<div class="option flex gap-2">

    @include('entities.creator.selection._main', [
        'singular' => 'quest',
        'plural' => 'quests',
        'id' => module('quest')->id(),
    ])
    @include('entities.creator.selection._full', ['key' => 'quests'])
</div>

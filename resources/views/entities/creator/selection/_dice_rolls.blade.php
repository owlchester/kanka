<div class="option flex gap-2">

    @include('entities.creator.selection._main', [
        'singular' => 'dice_roll',
        'plural' => 'dice_rolls',
        'id' => module('dice_roll')->id(),
    ])
    @include('entities.creator.selection._full', ['key' => 'dice_rolls'])
</div>

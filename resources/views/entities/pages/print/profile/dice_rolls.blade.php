<?php /** @var \App\Models\DiceRoll $model */?>
@if ($model->parameters)
| {{ __('dice_rolls.fields.parameters') }} | {{ $model->parameters }} |
@endif
@if ($model->character)
| {!! module('character')->singular() !!} | {!! $model->character->entity->name !!} |
@endif

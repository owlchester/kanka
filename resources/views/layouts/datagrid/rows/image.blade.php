<?php /** @var \App\Models\MiscModel|\App\Models\Entity $model */?>
@if ($model instanceof \App\Models\Entity)
    <x-entities.thumbnail :entity="$model" :title="$model->name"></x-entities.thumbnail>
@elseif ($model instanceof \App\Models\Character)
    <x-entities.thumbnail :entity="$model->entity" :title="$model->entity->name"></x-entities.thumbnail>
@elseif ($model instanceof \App\Models\MiscModel || $model instanceof \App\Models\Post)
    <x-entities.thumbnail :entity="$model->entity" :title="$model->entity->name"></x-entities.thumbnail>
@elseif ($model instanceof \App\Models\Reminder && $model->isPost())
    <x-entities.thumbnail :entity="$model->remindable->entity" :title="$model->remindable->name"></x-entities.thumbnail>
@elseif ($model instanceof \App\Models\Reminder && $model->isEntity())
    <x-entities.thumbnail :entity="$model->remindable" :title="$model->remindable->name"></x-entities.thumbnail>
@elseif ($model instanceof \App\Models\MapLayer && $model->hasImage())
    <span class="w-10 h-10 entity-image cover-background"
       style="background-image: url('{{ $model->thumbnail(40) }}');"
       title="{{ $model->name }}"
    ></span>
@elseif (!empty($with))
    @php $target = \Illuminate\Support\Arr::get($with, 'target', false); @endphp
    <x-entities.thumbnail :entity="$model->$target->entity" :title="$model->$target->name" />
@endif

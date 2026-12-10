<?php /** @var \App\Models\Location $model */?>
@include('entities.pages.print.profile._type')
@include('entities.pages.print.profile._events')
@if (!$model->maps->isEmpty())
@php $counter = 0; @endphp
| {!! module('map')->singular() !!} | @foreach ($model->maps as $map) {!! $map->entity->name !!} @if ($counter > $model->maps->count() - 1) @php $counter++ @endphp, @endif @endforeach |
@endif

<?php /** @var \App\Models\Family $model */?>
@if (!empty($model->family))
| {!! module('family')->singular() !!} | {!! $model->family->entity->name !!} |
@endif
@include('entities.pages.print.profile._type')
@include('entities.pages.print.profile._events')

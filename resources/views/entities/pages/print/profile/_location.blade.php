@if ($campaign->enabled('locations') && !empty($model->location))
| {!! module('location')->singular() !!} | {!! $model->location->entity->name !!} |
@endif

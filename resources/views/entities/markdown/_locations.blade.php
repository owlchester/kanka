@if ($campaign->enabled('locations') && $entity->locations->isNotEmpty())
- **{!! module('location')->plural() !!}:** {!! implode(', ', $entityData['locations']) !!}
@endif

@if ($campaign->enabled('locations') && !empty($child->location) && $child->location->entity)
    <div class="element profile-location">
        <div class="title text-uppercase text-xs">{!! module('location')->singular() !!}</div>
        <x-entity-link
            :entity="$child->location->entity"
            :campaign="$campaign" />
    </div>
@endif

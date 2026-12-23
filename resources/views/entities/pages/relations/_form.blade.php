<x-forms.relation-form :campaign="$campaign" :entity="$entity" :relation="$relation ?? null" />
@if (!empty($mode))
    <input type="hidden" name="mode" value="{{ $mode }}" />
@endif

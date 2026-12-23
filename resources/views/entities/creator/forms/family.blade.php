<x-grid>
    @include('cruds.fields.type', ['base' => \App\Models\Timeline::class, 'trans' => 'families'])
    @include('cruds.fields.parent')
    @include('cruds.fields.locations', ['dynamicNew' => auth()->user()->can('create', [$campaign->getEntityTypes()->where('id', module('location')->id())->first(), $campaign])])
</x-grid>

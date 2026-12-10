@extends('layouts.app', [
    'title' => $entity->name . ' - ' . module('character')->plural(),
    'breadcrumbs' => false,
    'mainTitle' => false,
])

@section('content')
    @include('entities.pages.subpage', [
        'active' => 'members',
        'view' => 'families.panels._members',
    ])
@endsection

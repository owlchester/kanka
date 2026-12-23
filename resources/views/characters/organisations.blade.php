@php
$plural = module('organisation')->plural();
@endphp
@extends('layouts.app', [
    'title' => $entity->name . ' - ' . $plural,
    'breadcrumbs' => false,
    'mainTitle' => false,
])


@section('entity-header-actions')
    @include('characters.panels._buttons')
@endsection

@section('content')
    @include('entities.pages.subpage', [
        'active' => 'organisations',
        'view' => 'characters.panels.organisations',
    ])
@endsection

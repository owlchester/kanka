<?php /** @var \App\Renderers\Layouts\Header $header */?>
@if ($header->bulk())
    <th>
        <input type="checkbox" name="all" id="datagrid-select-all" aria-label="{{ __('general.select_all') }}" />
    </th>
@else
    <th class="{{ $header->css() }}">{!! $header !!}</th>
@endif

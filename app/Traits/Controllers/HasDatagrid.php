<?php

namespace App\Traits\Controllers;

use App\Facades\Datagrid;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

trait HasDatagrid
{
    protected LengthAwarePaginator $rows;

    protected function datagridAjax(): JsonResponse
    {
        return Datagrid::ajaxResponse($this->rows, $this->campaign);
    }
}

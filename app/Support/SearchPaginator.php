<?php

namespace App\Support;

use Illuminate\Pagination\LengthAwarePaginator;

final class SearchPaginator extends LengthAwarePaginator
{
    /**
     * Whether more results match than the total counts.
     *
     * @var bool $hasUncountedResults
     */
    public bool $hasUncountedResults = false;
}

<?php

namespace App\Traits\Model;

use App\Services\TitleMergeService;
use Illuminate\Database\Eloquent\Model;

trait RedirectsMergedEntries
{
    /**
     * Retrieve the model for a bound value, or redirect a merged entry to the one that stays.
     *
     * @param mixed       $value
     * @param string|null $field
     *
     * @return Model|null
     */
    public function resolveRouteBinding($value, $field = null): ?Model
    {
        return parent::resolveRouteBinding($value, $field) ?? $this->redirectMergedEntry($value, $field);
    }

    /**
     * Redirect a web request for a merged entry to the entry it was merged into.
     *
     * @param mixed       $value
     * @param string|null $field
     *
     * @return null
     */
    private function redirectMergedEntry(mixed $value, ?string $field): null
    {
        $isAPIRequest = request()->wantsJson() || (request()->route()?->middleware()[0] ?? null) === 'api';

        if ($isAPIRequest || ($field ?? $this->getRouteKeyName()) !== $this->getKeyName() || !ctype_digit((string) $value)) {
            return null;
        }

        $duplicate = $this->newQueryWithoutScopes()->find((int) $value);
        $keeper = $duplicate === null ? null : app(TitleMergeService::class)->mergedInto($duplicate);

        if ($keeper === null) {
            return null;
        }

        $segments = request()->segments();
        $index = array_search((string) $value, $segments, true);

        if ($index !== false) {
            $segments[$index] = (string) $keeper->getRouteKey();
        }

        $target = '/' . implode('/', $segments);

        if ($queryString = request()->getQueryString()) {
            $target .= '?' . $queryString;
        }

        abort(redirect($target, 301));
    }
}

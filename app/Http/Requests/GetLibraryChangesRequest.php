<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class GetLibraryChangesRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'account' => ['bail', 'required', 'string'],
            'version' => ['bail', 'required', 'integer', 'min:0'],
            'since' => ['bail', 'array'],
            'since.*' => ['bail', 'integer', 'min:1'],
            'schedules' => ['bail', 'boolean'],
        ];
    }

    /**
     * The time a library of a kind was last synced.
     *
     * @param int $kind
     *
     * @return Carbon|null
     */
    public function since(int $kind): ?Carbon
    {
        $since = $this->validated('since')[$kind] ?? null;

        return $since === null ? null : Carbon::createFromTimestamp($since);
    }
}

<?php

namespace App\Http\Requests;

use App\Models\ReconciliationRow;
use Illuminate\Validation\Rule;

class GetReconciliationRowsRequest extends GetPaginatedRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'status' => ['bail', 'required', Rule::in([ReconciliationRow::STATUS_MISSING, ReconciliationRow::STATUS_ORPHAN, ReconciliationRow::STATUS_PRESENT])],
            'page' => ['bail', 'nullable', 'integer', 'min:1'],
        ]);
    }
}

<?php

namespace App\Traits\Request;

use App\Support\LibraryEdits;
use Illuminate\Support\Carbon;

trait DatesLibraryEdits
{
    /**
     * Returns the rules of the edit's age.
     *
     * @return array
     */
    protected function ageRules(): array
    {
        return [
            'age' => ['bail', 'nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * Returns when an edit that waited on the device was made.
     *
     * @return Carbon|null
     */
    public function editedAt(): ?Carbon
    {
        $age = min((int) $this->validated('age'), LibraryEdits::MAXIMUM_AGE);

        return $age < LibraryEdits::MARGIN ? null : now()->subSeconds($age);
    }
}

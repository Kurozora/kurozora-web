<?php

namespace App\Http\Requests;

use App\Enums\LockScope;
use App\Traits\Request\ConfirmsIdentity;
use Illuminate\Foundation\Http\FormRequest;

class LockFieldRequest extends FormRequest
{
    use ConfirmsIdentity {
        after as identityAfter;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'field' => ['nullable', 'string', 'max:255'],
            'blocks' => ['bail', 'required', 'integer', 'min:1', 'max:' . (LockScope::Importers | LockScope::Contributors)],
            'reason' => ['bail', 'required', 'string', 'max:255'],
        ] + ($this->locksWholeEntry() ? $this->identityRules() : []);
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array
     */
    public function after(): array
    {
        return $this->locksWholeEntry() ? $this->identityAfter() : [];
    }

    /**
     * Whether the lock covers the whole entry.
     *
     * @return bool
     */
    private function locksWholeEntry(): bool
    {
        return !$this->filled('field');
    }
}

<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\StaffAccountService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStaffAccountRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        $user = User::findOrFail((int) $this->route('user'));
        $rules = app(StaffAccountService::class)->accountRules($user);

        return [
            'username' => $rules['username'],
            'email' => $rules['email'],
            'biography' => $rules['biography'],
            'subscribedAt' => $rules['subscribed_at'],
            'flags' => ['sometimes', 'array'],
            ...collect($rules)->only(array_keys(app(StaffAccountService::class)->accountFlagNames()))->mapWithKeys(fn (array $flagRules, string $flag) => ['flags.' . $flag => $flagRules])->all(),
        ];
    }

    /**
     * The validated values keyed by account field.
     *
     * @return array
     */
    public function accountValues(): array
    {
        $data = $this->validated();
        $values = collect($data)->only(['username', 'email', 'biography'])->all();

        if (array_key_exists('subscribedAt', $data)) {
            $values['subscribed_at'] = $data['subscribedAt'];
        }

        return [...$values, ...($data['flags'] ?? [])];
    }
}

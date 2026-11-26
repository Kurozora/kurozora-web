<?php

namespace App\Traits\Request;

use App\Helpers\AppleIdentityToken;
use Hash;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\Validator;

trait ConfirmsIdentity
{
    /**
     * Returns the rules of the credential that confirms the user's identity.
     *
     * @return array
     */
    protected function identityRules(): array
    {
        if (empty($this->user()->siwa_id)) {
            return [
                'password' => ['bail', 'required', 'string'],
            ];
        }

        return [
            'siwa_token' => ['bail', 'required', 'string'],
        ];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $user = $this->user();

                if (empty($user->siwa_id)) {
                    if (!Hash::check($this->input('password'), $user->password)) {
                        $validator->errors()->add('password', __('This password does not match our records.'));
                    }

                    return;
                }

                try {
                    $subject = AppleIdentityToken::decode($this->input('siwa_token'))->sub ?? null;
                } catch (AuthenticationException) {
                    $subject = null;
                }

                if ($subject !== $user->siwa_id) {
                    $validator->errors()->add('siwa_token', __('This Apple Account isn’t linked to your Kurozora account.'));
                }
            }
        ];
    }
}

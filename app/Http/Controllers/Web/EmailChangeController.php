<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailChangeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class EmailChangeController extends Controller
{
    /**
     * Confirms a change of email address from one of the two addresses.
     *
     * @param EmailChangeService $emailChange
     * @param string             $id
     * @param string             $address
     * @param string             $hash
     *
     * @return RedirectResponse
     */
    public function confirm(EmailChangeService $emailChange, string $id, string $address, string $hash): RedirectResponse
    {
        $user = User::where('id', $id)->firstOrFail();

        try {
            $isChanged = $emailChange->confirm($user, $address, $hash);
        } catch (ValidationException $exception) {
            return $this->redirect($user)
                ->with('error', $exception->validator->errors()->first('email'));
        }

        if ($isChanged) {
            return $this->redirect($user)
                ->with('success', __('Your email address has been changed.'));
        }

        return $this->redirect($user)
            ->with('success', $address === EmailChangeService::CurrentAddress
                ? __('Change confirmed. Open the link sent to your new email address to finish.')
                : __('Email address verified. Open the link sent to your current email address to finish.'));
    }

    /**
     * Returns the redirect after a confirmation.
     *
     * @param User $user
     *
     * @return RedirectResponse
     */
    protected function redirect(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return to_route('profile.settings.account.personal-information');
        }

        return to_route('home');
    }
}

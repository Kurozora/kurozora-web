<?php

namespace App\Traits\Livewire;

use App\Services\AccountSwitcherService;
use Closure;

trait ActsAsAccount
{
    /**
     * Runs the callback as another account that is signed in on this browser.
     *
     * @param string|null $slug
     * @param string      $title
     * @param Closure     $callback
     * @param mixed       $default
     *
     * @return mixed
     */
    protected function actingAs(?string $slug, string $title, Closure $callback, mixed $default = null): mixed
    {
        $guard = auth()->guard('web');
        $currentUser = $guard->user();

        if ($currentUser === null || $slug === null || $slug === $currentUser->slug) {
            return $callback();
        }

        $account = app(AccountSwitcherService::class)->signedInAccounts()->firstWhere('slug', '=', $slug);

        if ($account === null) {
            $this->presentAlert(title: $title, message: __('You’ve been signed out of this account. Sign in again to post with it.'));
            return $default;
        }

        if ($account->isTimedOut()) {
            $this->presentAlert(title: $title, message: __('You can’t post while your account is timed out.'));
            return $default;
        }

        $guard->setUser($account);

        try {
            return $callback();
        } finally {
            $guard->setUser($currentUser);
        }
    }
}

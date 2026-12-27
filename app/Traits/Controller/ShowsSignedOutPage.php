<?php

namespace App\Traits\Controller;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

trait ShowsSignedOutPage
{
    /**
     * Show guests why a page needs an account, and bring them back to it after signing in.
     *
     * @param string      $title
     * @param string      $icon
     * @param string      $heading
     * @param string      $description
     * @param string|null $appArgument
     *
     * @return Application|Factory|View
     */
    protected function signedOutPage(string $title, string $icon, string $heading, string $description, ?string $appArgument = null): Application|Factory|View
    {
        redirect()->setIntendedUrl(url()->current());

        return view('auth.signed-out', [
            'title' => $title,
            'icon' => $icon,
            'heading' => $heading,
            'description' => $description,
            'appArgument' => $appArgument,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Web\Auth;

use App\Http\Controllers\Controller;
use App\Models\APIClientToken;
use App\Services\AccountSwitcherService;
use App\Services\AuthorizationCodeService;
use App\Services\ImpersonationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AuthorizationController extends Controller
{
    /**
     * Show the page that signs a client in to an account.
     *
     * @param Request                  $request
     * @param AuthorizationCodeService $authorizationCodeService
     * @param AccountSwitcherService   $accountSwitcherService
     * @param ImpersonationService     $impersonationService
     *
     * @return View
     */
    public function create(Request $request, AuthorizationCodeService $authorizationCodeService, AccountSwitcherService $accountSwitcherService, ImpersonationService $impersonationService): View
    {
        abort_if($impersonationService->isImpersonating(), 403);

        $client = $this->client($request);
        $codeChallenge = $request->query('code_challenge');

        if (!$authorizationCodeService->isCodeChallenge($codeChallenge)) {
            return $this->show($request, 'failed');
        }

        if (auth()->guest()) {
            $accountSwitcherService->startAddingAccount(route('oauth.authorize', [
                'client_id' => $client->identifier,
                'code_challenge' => $codeChallenge,
            ]));
        }

        return view('auth.authorize', [
            'client' => $client,
            'codeChallenge' => $codeChallenge,
        ]);
    }

    /**
     * Show how signing a client in went.
     *
     * @param Request $request
     * @param string  $status
     *
     * @return View
     */
    public function show(Request $request, string $status): View
    {
        return view('auth.authorize-status', [
            'client' => $this->client($request),
            'status' => $status,
        ]);
    }

    /**
     * Returns the client that asks to be signed in.
     *
     * @param Request $request
     *
     * @return APIClientToken
     */
    private function client(Request $request): APIClientToken
    {
        $clientID = $request->query('client_id');

        abort_unless(is_string($clientID), 404);

        return APIClientToken::where('identifier', '=', $clientID)->firstOrFail();
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\APIClientToken;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateDiscordBot
{
    /**
     * The identifier of the bot's API client.
     *
     * @var string
     */
    private const string CLIENT_IDENTIFIER = 'app.kurozora.discord';

    /**
     * Handle an incoming request.
     *
     * @param Request                      $request
     * @param Closure(Request): (Response) $next
     *
     * @return Response
     * @throws AuthenticationException
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->header('X-API-Key');

        $isBot = is_string($token) && $token !== '' && APIClientToken::where('identifier', '=', self::CLIENT_IDENTIFIER)
            ->where('token', '=', $token)
            ->exists();

        if (!$isBot) {
            throw new AuthenticationException(__('The request wasn’t accepted due to an issue with the credentials.'));
        }

        return $next($request);
    }
}

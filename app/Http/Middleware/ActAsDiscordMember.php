<?php

namespace App\Http\Middleware;

use App\Models\DiscordConnection;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ActAsDiscordMember
{
    /**
     * Handles the request as the user who connected the Discord account in the URL.
     *
     * @param Request                      $request
     * @param Closure(Request): (Response) $next
     *
     * @return Response
     * @throws AuthorizationException
     */
    public function handle(Request $request, Closure $next): Response
    {
        $discordConnection = DiscordConnection::with(['user'])
            ->where('discord_user_id', '=', (string) $request->route('discordUserID'))
            ->first();

        if ($discordConnection?->user === null) {
            throw new AuthorizationException(__('This Discord account isn’t connected.'));
        }

        auth()->setUser($discordConnection->user);
        $request->attributes->set('tvRating', $discordConnection->user->tv_rating);

        // The controllers behind this route take no Discord user ID.
        $request->route()->forgetParameter('discordUserID');

        return $next($request);
    }
}

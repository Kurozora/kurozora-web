<?php

namespace App\Http\Middleware;

use App\Models\LibraryEmbed;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class HttpContentSecurityPolicy
{
    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param Closure(Request): (Response|RedirectResponse) $next
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next): mixed
    {
        $response = $next($request);
        $rules = [];

        if ($request->routeIs('embed.songs') || $request->routeIs('embed.episodes')) {
            $rules[] = 'frame-ancestors *';
        } else if ($request->routeIs('embed.library.card')) {
            $rules[] = "default-src 'none'";
            $rules[] = 'img-src data:';
            $rules[] = "style-src 'unsafe-inline'";
        } else if ($request->routeIs('embed.library')) {
            $libraryEmbed = $request->route('libraryEmbed');
            $rules[] = 'frame-ancestors ' . ($libraryEmbed instanceof LibraryEmbed ? $libraryEmbed->frameAncestors() : "'none'");
        }

        $cspRules = collect($rules)->join('; ');
        $response->withHeaders([
            'Content-Security-Policy' => $cspRules
        ]);

        return $response;
    }
}

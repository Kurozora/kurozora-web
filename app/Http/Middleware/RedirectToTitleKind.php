<?php

namespace App\Http\Middleware;

use App\Enums\UserLibraryKind;
use App\Models\Manga;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectToTitleKind
{
    /**
     * Redirect a title's page to the address of the kind the title belongs to.
     *
     * @param Request $request
     * @param Closure $next
     *
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $manga = $request->route('manga');

        if (!$manga instanceof Manga) {
            return $next($request);
        }

        $segments = $request->segments();
        $titleSegment = match ($manga->libraryKind()) {
            UserLibraryKind::Manga => 'manga',
            UserLibraryKind::Novel => 'novels',
        };

        if ($segments[0] === $titleSegment) {
            return $next($request);
        }

        $segments[0] = $titleSegment;
        $target = '/' . implode('/', $segments);

        if ($queryString = $request->getQueryString()) {
            $target .= '?' . $queryString;
        }

        // Titles can change kinds.
        return redirect($target, 301)
            ->header('Cache-Control', 'no-cache');
    }
}

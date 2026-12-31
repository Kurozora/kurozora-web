<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\GetLibraryCardTitlesRequest;
use App\Http\Requests\ShareCardRequest;
use App\Http\Requests\UpdateLibraryCardRequest;
use App\Support\LibraryCard;
use App\Support\LibraryCardTitles;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

class ShareCardController extends Controller
{
    /**
     * Show every look of the card for a page.
     *
     * @param ShareCardRequest $request
     *
     * @return Application|Factory|View
     */
    public function show(ShareCardRequest $request): Application|Factory|View
    {
        $content = $request->content();
        $user = $request->user();

        if ($user !== null) {
            $content->showEntry($user);
        }

        return view('cards.show', [
            'item' => $request->string('item')->value(),
            'lineKeys' => $request->lineKeys(),
            'content' => $content,
            'canCustomize' => $content->library !== null && $content->library->user->is($user),
        ]);
    }

    /**
     * Show the titles the user can put on their library card.
     *
     * @param GetLibraryCardTitlesRequest $request
     *
     * @return Application|Factory|View
     */
    public function titles(GetLibraryCardTitlesRequest $request): Application|Factory|View
    {
        $kind = (int) $request->validated('kind');
        $status = $request->validated('status');

        return view('cards.titles', [
            'kind' => $kind,
            'titles' => LibraryCardTitles::paginate($request->user(), $kind, $status === null ? null : (int) $status, (string) $request->validated('query')),
        ]);
    }

    /**
     * Remembers what the user picked for their library card.
     *
     * @param UpdateLibraryCardRequest $request
     *
     * @return Response
     */
    public function update(UpdateLibraryCardRequest $request): Response
    {
        ['kind' => $kind, 'choice' => $choice] = LibraryCard::parse($request->validated('library'));
        LibraryCard::remember($request->user(), $kind, $choice);

        return response()->noContent();
    }
}

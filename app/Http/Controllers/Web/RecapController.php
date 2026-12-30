<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Support\RecapCards;
use App\Support\RecapDeck;
use App\Support\RecapPeriod;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RecapController extends Controller
{
    /**
     * Show the recap of the selected period.
     *
     * @param Request $request
     *
     * @return Application|Factory|View
     */
    public function index(Request $request): Application|Factory|View
    {
        $year = $request->filled('year') && ctype_digit($request->string('year')->value())
            ? $request->integer('year')
            : now()->year;
        $month = $request->filled('month') && ctype_digit($request->string('month')->value())
            ? $request->integer('month')
            : null;

        if ($month !== null && ($month < 0 || $month > 12)) {
            $month = null;
        }

        $period = new RecapPeriod($request->user(), $year, $month);

        return view('recap.index', [
            'period' => $period,
            'post' => null,
            'deck' => new RecapDeck($request->user(), $period->year, $period->month, $period),
        ]);
    }

    /**
     * Show the Re:CAP a post links to.
     *
     * @param Request $request
     * @param Post    $post
     *
     * @return Application|Factory|View|RedirectResponse
     */
    public function post(Request $request, Post $post): Application|Factory|View|RedirectResponse
    {
        $postRecap = $post->recap()->firstOrFail();

        if ($post->user->is($request->user())) {
            return to_route('recap.index', ['year' => $postRecap->year, 'month' => $postRecap->month]);
        }

        return view('recap.index', [
            'period' => new RecapPeriod($post->user, $postRecap->year, $postRecap->month, true),
            'post' => $post,
        ]);
    }

    /**
     * Returns what the Re:CAP cards of a post show.
     *
     * @param Post $post
     *
     * @return JsonResponse
     */
    public function postCards(Post $post): JsonResponse
    {
        $postRecap = $post->recap()->firstOrFail();
        $deck = $postRecap->deck($post->user);

        return response()->json([
            'summary' => $deck->summary(),
            'cards' => $deck->cards($postRecap->cards),
        ]);
    }

    /**
     * Returns what the cards of the given period show.
     *
     * @param Request $request
     * @param int     $year
     * @param int     $month
     *
     * @return JsonResponse
     */
    public function cards(Request $request, int $year, int $month): JsonResponse
    {
        return response()->json((new RecapCards($request->user(), $year, $month))->cards());
    }
}

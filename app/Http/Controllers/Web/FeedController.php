<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\FeedMessage;
use App\Models\Hashtag;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class FeedController extends Controller
{
    /**
     * The list of valid activity tabs.
     */
    private const array ACTIVITY_TABS = ['quotes', 'reshares'];

    /**
     * The list of valid activity sorts.
     */
    private const array ACTIVITY_SORTS = ['top', 'recent'];

    /**
     * Show the feed.
     *
     * @return Application|Factory|View
     */
    public function index(): Application|Factory|View
    {
        return view('feed.index');
    }

    /**
     * Show a feed message with its replies.
     *
     * @param Request     $request
     * @param FeedMessage $feedMessage
     *
     * @return Application|Factory|View
     */
    public function show(Request $request, FeedMessage $feedMessage): Application|Factory|View
    {
        $authUser = $request->user();

        $feedMessage->loadMissing(FeedMessage::lockupEagerLoads($authUser))
            ->loadCount(['replies', 'reShares']);

        if ($authUser !== null) {
            $feedMessage->loadExists([
                'simpleReShares as isReShared' => function ($query) use ($authUser) {
                    $query->where('user_id', '=', $authUser->id);
                },
            ]);
        }

        return view('feed.show', [
            'feedMessage' => $feedMessage,
            'title' => __(':author on :app: ":content" :url', [
                'author' => $feedMessage->user->username,
                'app' => config('app.name'),
                'content' => $feedMessage->content,
                'url' => url()->current(),
            ]),
        ]);
    }

    /**
     * Show the feed messages tagged with the given hashtag.
     *
     * @param Hashtag $hashtag
     *
     * @return Application|Factory|View
     */
    public function tag(Hashtag $hashtag): Application|Factory|View
    {
        return view('feed.tag', [
            'hashtag' => $hashtag,
            'title' => __('#:tag on :app', ['tag' => $hashtag->name, 'app' => config('app.name')]),
        ]);
    }

    /**
     * Show the quotes and re-shares of a feed message.
     *
     * @param Request     $request
     * @param FeedMessage $feedMessage
     *
     * @return Application|Factory|View
     */
    public function activity(Request $request, FeedMessage $feedMessage): Application|Factory|View
    {
        $authUser = $request->user();
        $tab = $request->string('tab')->value();
        $sort = $request->string('sort')->value();

        if (!in_array($tab, self::ACTIVITY_TABS, true)) {
            $tab = 'quotes';
        }

        if (!in_array($sort, self::ACTIVITY_SORTS, true)) {
            $sort = 'recent';
        }

        if ($authUser !== null) {
            $feedMessage->loadExists([
                'simpleReShares as isReShared' => function ($query) use ($authUser) {
                    $query->where('user_id', '=', $authUser->id);
                },
            ]);
        }

        $hasActivity = $tab === 'reshares'
            ? $feedMessage->simpleReShares()->exists()
            : $feedMessage->quoteReShares()->exists();

        return view('feed.activity', [
            'feedMessage' => $feedMessage,
            'tab' => $tab,
            'sort' => $sort,
            'hasActivity' => $hasActivity,
        ]);
    }
}

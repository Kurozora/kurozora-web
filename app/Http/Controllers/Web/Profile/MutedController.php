<?php

namespace App\Http\Controllers\Web\Profile;

use App\Http\Controllers\Controller;
use App\Models\FeedMessage;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MutedController extends Controller
{
    /**
     * Show the accounts the signed-in user has muted.
     *
     * @param Request $request
     *
     * @return Application|Factory|View
     */
    public function users(Request $request): Application|Factory|View
    {
        $user = $request->user();

        return view('profile.settings.muted-users', [
            'user' => $user,
            'hasMutedUsers' => $user->userMutes()->exists(),
        ]);
    }

    /**
     * Show the words the signed-in user has muted.
     *
     * @param Request $request
     *
     * @return Application|Factory|View
     */
    public function words(Request $request): Application|Factory|View
    {
        return view('profile.settings.muted-words', [
            'words' => $request->user()
                ->mutedWords()
                ->latest('id')
                ->pluck('word')
                ->map(fn (string $word) => ['word' => $word, 'muted' => true]),
        ]);
    }

    /**
     * Show the conversations the signed-in user has muted.
     *
     * @param Request $request
     *
     * @return Application|Factory|View
     */
    public function conversations(Request $request): Application|Factory|View
    {
        return view('profile.settings.muted-conversations', [
            'conversations' => $request->user()
                ->mutedFeedMessages()
                ->with('user.media')
                ->orderByPivot('id', 'desc')
                ->get()
                ->map(fn (FeedMessage $feedMessage) => [
                    'feedMessage' => $feedMessage,
                    'excerpt' => Str::limit($feedMessage->plainContent(), 140),
                ]),
        ]);
    }
}

<?php

namespace App\Livewire\Components;

use App\Models\FeedMessage;
use App\Models\Hashtag;
use App\Models\User;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

class FeedMessages extends Component
{
    use WithPagination;
    use WithoutUrlPagination;

    /**
     * The number of messages loaded at a time.
     *
     * @var int
     */
    const int PER_PAGE = 25;

    /**
     * The message whose replies are listed.
     *
     * @var FeedMessage|null $parentMessage
     */
    #[Locked]
    public ?FeedMessage $parentMessage = null;

    /**
     * The user whose messages are listed.
     *
     * @var User|null $user
     */
    #[Locked]
    public ?User $user = null;

    /**
     * The hashtag whose messages are listed.
     *
     * @var Hashtag|null $hashtag
     */
    #[Locked]
    public ?Hashtag $hashtag = null;

    /**
     * Whether only messages from followed users are listed.
     *
     * @var bool $following
     */
    #[Locked]
    public bool $following = false;

    /**
     * Prepare the component.
     *
     * @param FeedMessage|null $parentMessage
     * @param User|null        $user
     * @param Hashtag|null     $hashtag
     * @param bool             $following
     *
     * @return void
     */
    public function mount(?FeedMessage $parentMessage = null, ?User $user = null, ?Hashtag $hashtag = null, bool $following = false): void
    {
        $this->parentMessage = $parentMessage;
        $this->user = $user;
        $this->hashtag = $hashtag;
        $this->following = $following;
    }

    /**
     * The markup shown until a deferred list has loaded.
     *
     * @return View
     */
    public function placeholder(): View
    {
        return view('livewire.components.feed-messages-placeholder');
    }

    /**
     * Loads the messages after the given cursor.
     *
     * @param string $cursor
     *
     * @return void
     */
    public function loadMore(string $cursor): void
    {
        $this->setPage($cursor, 'fmc');
    }

    /**
     * The page of messages loaded last.
     *
     * @return CursorPaginator
     */
    #[Computed]
    public function feedMessages(): CursorPaginator
    {
        $authUser = auth()->user();

        $query = match (true) {
            $this->parentMessage !== null => $this->parentMessage->replies()
                ->orderBy('created_at', 'desc'),
            $this->user !== null => $this->user->feedMessages()
                ->orderBy('is_pinned', 'desc')
                ->orderBy('created_at', 'desc'),
            $this->hashtag !== null => $this->hashtag->feedMessages()
                ->orderBy('created_at', 'desc'),
            default => FeedMessage::where('is_reply', '=', false)
                ->when($this->following && $authUser, fn ($query) => $query->followedBy($authUser))
                ->orderByDesc('id'),
        };

        return $query->with(FeedMessage::lockupEagerLoads($authUser))
            ->withCount(['replies', 'reShares'])
            ->when($authUser, function ($query, $user) {
                $query->withExists(['simpleReShares as isReShared' => function ($query) use ($user) {
                    $query->where('user_id', '=', $user->id);
                }]);
            })
            ->cursorPaginate(self::PER_PAGE, ['*'], 'fmc')
            ->withPath(Livewire::originalUrl());
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.feed-messages');
    }
}

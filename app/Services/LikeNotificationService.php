<?php

namespace App\Services;

use App\Enums\MediaCollection;
use App\Events\Notifications\NotificationDeleted;
use App\Models\Notification;
use App\Models\Post;
use App\Models\User;
use App\Notifications\NewFeedMessageLike;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class LikeNotificationService
{
    /**
     * The number of people whose pictures a notification shows.
     */
    private const int SHOWN_PEOPLE = 5;

    /**
     * The days in which one person's likes share a notification.
     */
    private const int PERSON_WINDOW_DAYS = 7;

    /**
     * The length of the post shown in a notification.
     */
    private const int EXCERPT_LENGTH = 140;

    /**
     * Adds a like to the author's notifications.
     *
     * @param User $liker
     * @param Post $post
     *
     * @return void
     */
    public function add(User $liker, Post $post): void
    {
        $author = $post->user;

        if ($author === null || $author->is($liker) || !$author->canInteractWith($liker)) {
            return;
        }

        if ($author->hasMuted($liker) || $author->hasMutedConversation($post)) {
            return;
        }

        [$notification, $isNews] = $this->locked($author, function () use ($author, $liker, $post) {
            $notifications = $this->notificationsOf($author);
            $likerID = (string) $liker->id;
            $postID = (string) $post->id;

            if ($notifications->contains(fn (Notification $notification) => $this->covers($notification, $likerID, $postID))) {
                return [null, false];
            }

            $notification = $this->groupFor($notifications, $likerID, $postID);
            $wasUnread = $notification?->isUnread() ?? false;
            $notification ??= $author->notifications()->make([
                'id' => (string) Str::uuid(),
                'type' => NewFeedMessageLike::class,
                'data' => [],
            ]);

            $this->fill(
                $notification,
                collect([$likerID, ...$notification->getData('userIDs') ?? []])->unique(),
                collect([$postID, ...$notification->getData('feedMessageIDs') ?? []])->unique()
            );

            // Liking the same post again isn't news.
            $isNew = Cache::add(implode(':', ['feed:like-notified', $likerID, $postID]), true, now()->addDay());

            if ($isNew || !$notification->exists) {
                $notification->forceFill(['created_at' => now(), 'read_at' => null]);
            }

            $notification->save();

            return [$isNew ? $notification : null, !$wasUnread];
        });

        if ($notification !== null) {
            $author->notifyNow(new NewFeedMessageLike($notification, $isNews));
        }
    }

    /**
     * Takes a like out of the author's notifications.
     *
     * @param User $liker
     * @param Post $post
     *
     * @return void
     */
    public function remove(User $liker, Post $post): void
    {
        $likerID = (string) $liker->id;
        $postID = (string) $post->id;

        $this->withdraw(
            $post->user,
            fn (Notification $notification) => $this->covers($notification, $likerID, $postID),
            $postID,
            $likerID
        );
    }

    /**
     * Takes a deleted post out of its author's notifications.
     *
     * @param Post $post
     *
     * @return void
     */
    public function forget(Post $post): void
    {
        $postID = (string) $post->id;

        $this->withdraw(
            $post->user,
            fn (Notification $notification) => in_array($postID, $notification->getData('feedMessageIDs') ?? [], true),
            $postID
        );
    }

    /**
     * Removes a post or liker from the matching notifications.
     *
     * @param User|null   $author
     * @param Closure     $matches
     * @param string      $postID
     * @param string|null $likerID
     *
     * @return void
     */
    private function withdraw(?User $author, Closure $matches, string $postID, ?string $likerID = null): void
    {
        if ($author === null) {
            return;
        }

        $deletedIDs = $this->locked($author, function () use ($author, $matches, $postID, $likerID) {
            $deletedIDs = [];

            foreach ($this->notificationsOf($author)->filter($matches) as $notification) {
                $likerIDs = collect($notification->getData('userIDs'));
                $postIDs = collect($notification->getData('feedMessageIDs'));

                if ($likerID !== null && $postIDs->count() === 1) {
                    $likerIDs = $likerIDs->reject($likerID);
                } else {
                    $postIDs = $postIDs->reject($postID);
                }

                if ($likerIDs->isEmpty() || $postIDs->isEmpty()) {
                    $deletedIDs[] = $notification->id;
                    $notification->delete();
                    continue;
                }

                $this->fill($notification, $likerIDs, $postIDs);
                $notification->save();
            }

            return $deletedIDs;
        });

        if ($deletedIDs !== []) {
            broadcast(new NotificationDeleted($author->id, $deletedIDs));
        }
    }

    /**
     * Runs the callback while no other like changes the author's notifications.
     *
     * @param User    $author
     * @param Closure $callback
     *
     * @return mixed
     */
    private function locked(User $author, Closure $callback): mixed
    {
        return Cache::lock('feed:like-notifications:' . $author->id, 15)->block(10, $callback);
    }

    /**
     * The author's like notifications, newest first.
     *
     * @param User $author
     *
     * @return Collection
     */
    private function notificationsOf(User $author): Collection
    {
        return $author->notifications()
            ->where('type', '=', NewFeedMessageLike::class)
            ->get();
    }

    /**
     * Whether the notification already includes the like.
     *
     * @param Notification $notification
     * @param string       $likerID
     * @param string       $postID
     *
     * @return bool
     */
    private function covers(Notification $notification, string $likerID, string $postID): bool
    {
        return in_array($likerID, $notification->getData('userIDs') ?? [], true)
            && in_array($postID, $notification->getData('feedMessageIDs') ?? [], true);
    }

    /**
     * The notification a new like belongs to.
     *
     * @param Collection $notifications
     * @param string     $likerID
     * @param string     $postID
     *
     * @return Notification|null
     */
    private function groupFor(Collection $notifications, string $likerID, string $postID): ?Notification
    {
        $ofPost = $notifications->first(
            fn (Notification $notification) => $notification->getData('feedMessageIDs') === [$postID]
        );

        return $ofPost ?? $notifications->first(
            fn (Notification $notification) => $notification->getData('userIDs') === [$likerID]
                && $notification->created_at->isAfter(now()->subDays(self::PERSON_WINDOW_DAYS))
        );
    }

    /**
     * Fills the notification with the latest people and posts.
     *
     * @param Notification $notification
     * @param Collection   $likerIDs
     * @param Collection   $postIDs
     *
     * @return void
     */
    private function fill(Notification $notification, Collection $likerIDs, Collection $postIDs): void
    {
        $shownIDs = $likerIDs->take(self::SHOWN_PEOPLE);
        $people = User::with('media')
            ->whereKey($shownIDs)
            ->get()
            ->sortBy(fn (User $user) => $shownIDs->search((string) $user->id))
            ->map(fn (User $user) => [
                'userID' => (string) $user->id,
                'username' => $user->username,
                'profileImageURL' => $user->getFirstMediaFullUrl(MediaCollection::Profile()),
            ])
            ->values();

        $notification->data = [
            ...$people->first() ?? [],
            'feedMessageID' => $postIDs->first(),
            'excerpt' => Str::limit(Post::find($postIDs->first())?->plainContent() ?? '', self::EXCERPT_LENGTH),
            'people' => $people->all(),
            'userIDs' => $likerIDs->values()->all(),
            'feedMessageIDs' => $postIDs->values()->all(),
        ];
    }
}

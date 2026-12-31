<?php

namespace App\Models;

use App\Enums\ContributionReviewOutcome;
use App\Enums\UserLibraryKind;
use App\Notifications\AchievementUnlocked;
use App\Notifications\ContributionReviewed;
use App\Notifications\LibraryImportFinished;
use App\Notifications\LibraryImportUnsupported;
use App\Notifications\LocalLibraryImportFinished;
use App\Notifications\NewDigest;
use App\Notifications\NewEpisode;
use App\Notifications\NewEpisodes;
use App\Notifications\NewFeedMessageLike;
use App\Notifications\NewFeedMessageReply;
use App\Notifications\NewFeedMessageReShare;
use App\Notifications\NewFollower;
use App\Notifications\NewLiveActionEpisode;
use App\Notifications\NewSession;
use App\Notifications\NewUserMention;
use App\Notifications\SubscriptionStatus;
use App\Notifications\UserTimedOut;
use App\Notifications\UserTimeoutExpired;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Staudenmeir\EloquentJsonRelations\HasJsonRelationships;

class Notification extends DatabaseNotification
{
    use HasJsonRelationships,
        MassPrunable;

    // Table name
    const string TABLE_NAME = 'notifications';
    protected $table = self::TABLE_NAME;

    /**
     * Get the prunable model query.
     *
     * @return Builder
     */
    public function prunable(): Builder
    {
        return static::whereNotNull('read_at')
            ->where('read_at', '<=', now()->subWeeks(2));
    }

    /**
     * Returns the body string that describes the notification.
     *
     * @return string
     */
    public function getDescriptionAttribute(): string
    {
        switch ($this->type) {
            // Session notifications
            case NewSession::class:
                return self::hasData('ip_address')
                    ? __('A new client has logged in to your account. (IP: :ipAddress)', ['ipAddress' => self::getData('ip_address')])
                    : __('A new client has logged in to your account.');
            // Follower notifications
            case NewFollower::class:
                return self::hasData('username')
                    ? __(':username has started following you.', ['username' => self::getData('username')])
                    : __('Someone has started following you.');
            // Feed notifications
            case NewFeedMessageReply::class:
                return self::hasData('username')
                    ? __(':username replied to your post.', ['username' => self::getData('username')])
                    : __('Someone replied to your post.');
            case NewFeedMessageReShare::class:
                return self::hasData('username')
                    ? __(':username reposted your post.', ['username' => self::getData('username')])
                    : __('Someone reposted your post.');
            case NewFeedMessageLike::class:
                return $this->likeDescription();
            // Anime import notifications
            case LibraryImportFinished::class:
                $isMangaImport = self::getData('library') === UserLibraryKind::Manga()->description;
                $messages = [$isMangaImport
                    ? __('Your ":service" manga import request has been processed.', ['service' => self::getData('service')])
                    : __('Your ":service" anime import request has been processed.', ['service' => self::getData('service')])];

                if (self::hasData('successful_count')) {
                    $messages[] = $isMangaImport
                        ? trans_choice('{1} :count Manga successfully imported.|[2,*] :count Manga successfully imported.', (int) self::getData('successful_count'))
                        : trans_choice('{1} :count Anime successfully imported.|[2,*] :count Anime successfully imported.', (int) self::getData('successful_count'));
                }

                if (self::hasData('failure_count')) {
                    $messages[] = trans_choice('{1} :count failed import.|[2,*] :count failed imports.', (int) self::getData('failure_count'));
                }

                return implode(' ', array_map('trim', $messages));
            // Subscription notifications
            case SubscriptionStatus::class:
                return self::getData('message') ?? '';
            // Local library import notifications
            case LocalLibraryImportFinished::class:
                $messages = [__('Your Local Library import was processed. Come check it out!')];

                if (self::hasData('successful_count')) {
                    $messages[] = trans_choice('{1} :count successfully imported.|[2,*] :count successfully imported.', (int) self::getData('successful_count'));
                }

                if (self::hasData('failure_count')) {
                    $messages[] = trans_choice('{1} :count failed import.|[2,*] :count failed imports.', (int) self::getData('failure_count'));
                }

                return implode(' ', array_map('trim', $messages));
            // Unsupported library import notifications
            case LibraryImportUnsupported::class:
                return __('The file structure you submitted is not supported. Please reach out so we can fix this for you.');
            // Mention notifications
            case NewUserMention::class:
                return self::getData('title') ?? __('Someone mentioned you.');
            // Timeout notifications
            case UserTimedOut::class:
                $reason = self::getData('reasonLabel');

                if (self::getData('isPermanent')) {
                    return $reason !== null
                        ? __('Your account has been permanently suspended for :reason.', ['reason' => $reason])
                        : __('Your account has been permanently suspended.');
                }

                $expiry = self::hasData('expiresAt')
                    ? Carbon::createFromTimestamp(self::getData('expiresAt'))->translatedFormat('j M Y')
                    : null;

                if ($expiry !== null) {
                    return $reason !== null
                        ? __('Your account has been suspended until :expiry for :reason.', ['expiry' => $expiry, 'reason' => $reason])
                        : __('Your account has been suspended until :expiry.', ['expiry' => $expiry]);
                }

                return $reason !== null
                    ? __('Your account has been suspended for :reason.', ['reason' => $reason])
                    : __('Your account has been suspended.');
            case UserTimeoutExpired::class:
                return __('Your account suspension has ended. Welcome back!');
            // New episode notifications
            case NewEpisode::class:
                return __('Episode :number of :title is out now.', [
                    'number' => self::getData('number'),
                    'title' => self::getData('animeTitle'),
                ]);
            case NewEpisodes::class:
                $count = (int) self::getData('count');

                return trans_choice('{1} :count new episode of :title is out now.|[2,*] :count new episodes of :title are out now.', $count, [
                    'count' => $count,
                    'title' => self::getData('animeTitle'),
                ]);
            case NewLiveActionEpisode::class:
                return self::getData('isPremiere')
                    ? __(':title premieres today.', ['title' => self::getData('liveActionTitle')])
                    : __('A new episode of :title airs today.', ['title' => self::getData('liveActionTitle')]);
            // Digest notifications
            case NewDigest::class:
                return __('Your weekly digest is ready. See what dropped on your list.');
            // Contribution notifications
            case ContributionReviewed::class:
                $count = (int) self::getData('changeCount');
                $replacements = ['count' => $count, 'title' => self::getData('title')];

                return match ((int) self::getData('outcome')) {
                    ContributionReviewOutcome::Approved => trans_choice('{1} Your change to :title is live.|[2,*] Your :count changes to :title are live.', $count, $replacements),
                    ContributionReviewOutcome::Rejected => self::hasData('reason')
                        ? trans_choice('{1} Your change to :title wasn’t accepted: :reason|[2,*] Your :count changes to :title weren’t accepted: :reason', $count, $replacements + ['reason' => self::getData('reason')])
                        : trans_choice('{1} Your change to :title wasn’t accepted.|[2,*] Your :count changes to :title weren’t accepted.', $count, $replacements),
                    ContributionReviewOutcome::Expired => trans_choice('{1} Your change to :title expired before it was reviewed. You can suggest it again.|[2,*] Your :count changes to :title expired before they were reviewed. You can suggest them again.', $count, $replacements),
                    default => trans_choice('{1} Your change to :title was reverted.|[2,*] Your :count changes to :title were reverted.', $count, $replacements),
                };
            // Achievement notifications
            case AchievementUnlocked::class:
                return __('You unlocked :achievement.', ['achievement' => self::getData('name')]);
        }

        // Fallback for any type not handled above.
        return self::getData('description')
            ?? self::getData('message')
            ?? self::getData('title')
            ?? __('You have a new notification.');
    }

    /**
     * Returns the sentence naming who liked which posts.
     *
     * @return string
     */
    protected function likeDescription(): string
    {
        $people = $this->getData('people') ?? [];
        $likerCount = count($this->getData('userIDs') ?? []);
        $postCount = count($this->getData('feedMessageIDs') ?? []);

        if ($people === []) {
            return __('Someone liked your post.');
        }

        if ($postCount > 1) {
            return __(':username liked :count of your posts.', ['username' => $people[0]['username'], 'count' => $postCount]);
        }

        if ($likerCount === 1) {
            return __(':username liked your post.', ['username' => $people[0]['username']]);
        }

        if ($likerCount === 2 && isset($people[1])) {
            return __(':username and :otherUsername liked your post.', ['username' => $people[0]['username'], 'otherUsername' => $people[1]['username']]);
        }

        return trans_choice('{1} :username and :count other liked your post.|[2,*] :username and :count others liked your post.', $likerCount - 1, ['username' => $people[0]['username']]);
    }

    /**
     * Return a localized string representation of the notification type.
     *
     * @return string
     */
    public function getLocalizedTypeAttribute(): string
    {
        return match ($this->type) {
            NewSession::class => __('New Session'),
            NewFollower::class => __('Follower'),
            NewFeedMessageReply::class, NewFeedMessageReShare::class => __('Post'),
            NewFeedMessageLike::class => __('Like'),
            LibraryImportFinished::class, LocalLibraryImportFinished::class, LibraryImportUnsupported::class => __('Library Import'),
            NewUserMention::class => __('Mention'),
            SubscriptionStatus::class => __('Subscription Update'),
            UserTimedOut::class, UserTimeoutExpired::class => __('Moderation'),
            NewEpisode::class, NewEpisodes::class, NewLiveActionEpisode::class => __('New Episode'),
            NewDigest::class => __('Your week'),
            ContributionReviewed::class => __('Contributions'),
            AchievementUnlocked::class => __('Achievement'),
            default => __('Other')
        };
    }

    /**
     * The name of the notification type's icon in `images/icons`.
     *
     * @return string
     */
    public function getIconAssetAttribute(): string
    {
        return match ($this->type) {
            NewFollower::class => 'person.2.fill',
            NewFeedMessageReply::class,
            NewFeedMessageReShare::class,
            NewUserMention::class => 'message',
            NewFeedMessageLike::class => 'heart.fill',
            NewSession::class => 'session',
            LibraryImportFinished::class,
            LocalLibraryImportFinished::class,
            LibraryImportUnsupported::class => 'rectangle.stack.fill',
            SubscriptionStatus::class => 'unlock',
            UserTimedOut::class, UserTimeoutExpired::class => 'shield.checkered',
            NewEpisode::class, NewEpisodes::class, NewLiveActionEpisode::class => 'tv.sparkle',
            NewDigest::class => 'library.chart.bar.xaxis.ascending.badge.clock',
            AchievementUnlocked::class => 'rosette.star.fill',
            default => 'notifications',
        };
    }

    /**
     * The visual cell shape the notification should render with.
     *
     * @return string
     */
    public function getCellKindAttribute(): string
    {
        return match ($this->type) {
            NewFollower::class,
            NewFeedMessageReply::class,
            NewFeedMessageReShare::class => 'icon',
            NewFeedMessageLike::class => 'people',
            default => 'basic',
        };
    }

    /**
     * Resolves a web URL the notification should navigate to when clicked.
     *
     * @return string|null
     */
    public function getDestinationUrlAttribute(): ?string
    {
        switch ($this->type) {
            case NewFollower::class:
                return $this->notifier ? route('profile.details', $this->notifier) : null;
            case NewFeedMessageReply::class:
            case NewFeedMessageReShare::class:
            case NewFeedMessageLike::class:
                $postID = self::getData('feedMessageID');
                return $postID !== null ? route('feed.details', $postID) : null;
            case NewUserMention::class:
                $link = self::getData('link');

                if ($link === null || str_contains($link, '/api/')) {
                    return null;
                }

                return $link;
            case NewSession::class:
                return route('profile.settings.sessions');
            case SubscriptionStatus::class:
                return route('profile.settings');
            case NewEpisode::class:
            case NewEpisodes::class:
                $episodeID = self::getData('episodeID');
                return $episodeID !== null ? route('episodes.details', $episodeID) : null;
            case NewLiveActionEpisode::class:
                $liveActionSlug = self::getData('liveActionSlug');
                return $liveActionSlug !== null ? route('live-action.details', $liveActionSlug) : null;
            case NewDigest::class:
                return route('digest.index');
            case ContributionReviewed::class:
                return route('profile.settings.contributions.yours');
            case AchievementUnlocked::class:
                return $this->notifiable ? route('profile.achievements', $this->notifiable) : null;
            case LibraryImportFinished::class:
            case LibraryImportUnsupported::class:
            case LocalLibraryImportFinished::class:
            default:
                return null;
        }
    }

    /**
     * Whether the notification is unread.
     *
     * @return bool
     */
    public function isUnread(): bool
    {
        return $this->read_at === null;
    }

    /**
     * Whether the notification has been read.
     *
     * @return bool
     */
    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    /**
     * The user that caused the notification to be sent.
     *
     * @return HasOne
     */
    public function notifier(): HasOne
    {
        return $this->hasOne(User::class, 'id', 'data->userID');
    }

    /**
     * Checks whether the notification has data under the key value.
     *
     * @param string $key
     * @return bool
     */
    function hasData(string $key): bool
    {
        return isset($this->data[$key]);
    }

    /**
     * Gets a data variable from the notification or return null when
     * it doesn't exist.
     *
     * @param string $key
     * @return mixed
     */
    function getData(string $key): mixed
    {
        return self::hasData($key) ? $this->data[$key] : null;
    }
}

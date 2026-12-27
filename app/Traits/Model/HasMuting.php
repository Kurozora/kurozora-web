<?php

namespace App\Traits\Model;

use App\Models\FeedMessage;
use App\Models\FeedMessageMute;
use App\Models\User;
use App\Models\UserMute;
use App\Models\UserMutedWord;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

trait HasMuting
{
    /**
     * The mutes of other users.
     *
     * @return HasMany
     */
    public function userMutes(): HasMany
    {
        return $this->hasMany(UserMute::class);
    }

    /**
     * The mutes of conversations.
     *
     * @return HasMany
     */
    public function conversationMutes(): HasMany
    {
        return $this->hasMany(FeedMessageMute::class);
    }

    /**
     * The words the user muted.
     *
     * @return HasMany
     */
    public function mutedWords(): HasMany
    {
        return $this->hasMany(UserMutedWord::class);
    }

    /**
     * The users the user muted.
     *
     * @return BelongsToMany
     */
    public function mutedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, UserMute::TABLE_NAME, 'user_id', 'muted_user_id')
            ->withPivot('id')
            ->withTimestamps();
    }

    /**
     * The messages whose conversations the user muted.
     *
     * @return BelongsToMany
     */
    public function mutedFeedMessages(): BelongsToMany
    {
        return $this->belongsToMany(FeedMessage::class, FeedMessageMute::TABLE_NAME)
            ->withPivot('id')
            ->withTimestamps();
    }

    /**
     * The regular expression matching the user's muted words.
     *
     * @return string|null
     */
    public function mutedWordsPattern(): ?string
    {
        return UserMutedWord::pattern($this->loadMissing('mutedWords')->mutedWords->pluck('word'));
    }

    /**
     * Whether the user muted the given user.
     *
     * @param User $user
     *
     * @return bool
     */
    public function hasMuted(User $user): bool
    {
        return $this->loadMissing('userMutes')
            ->userMutes
            ->contains('muted_user_id', '=', $user->id);
    }

    /**
     * Whether the user muted the conversation the message belongs to.
     *
     * @param FeedMessage $feedMessage
     *
     * @return bool
     */
    public function hasMutedConversation(FeedMessage $feedMessage): bool
    {
        $mutes = $this->loadMissing('conversationMutes')->conversationMutes;

        return $mutes->isNotEmpty() && $mutes->contains('feed_message_id', '=', $feedMessage->conversationID());
    }

    /**
     * Whether the user muted the message's author, conversation or words.
     *
     * @param FeedMessage $feedMessage
     *
     * @return bool
     */
    public function silences(FeedMessage $feedMessage): bool
    {
        if ($this->hasMuted($feedMessage->user) || $this->hasMutedConversation($feedMessage)) {
            return true;
        }

        $pattern = $this->mutedWordsPattern();

        return $pattern !== null && preg_match("/$pattern/iu", (string) $feedMessage->content) === 1;
    }

    /**
     * Mutes or unmutes the given user.
     *
     * @param User $user
     *
     * @return bool Whether the user is muted after the toggle.
     */
    public function toggleMute(User $user): bool
    {
        $isMuted = $this->mutedUsers()->toggle($user)['attached'] !== [];
        $this->unsetRelation('userMutes');

        return $isMuted;
    }

    /**
     * Mutes or unmutes the conversation the message belongs to.
     *
     * @param FeedMessage $feedMessage
     * @param bool        $isMuted
     *
     * @return void
     */
    public function setConversationMuted(FeedMessage $feedMessage, bool $isMuted): void
    {
        $conversationID = $feedMessage->conversationID();

        if ($isMuted) {
            $this->mutedFeedMessages()->syncWithoutDetaching([$conversationID]);
        } else {
            $this->mutedFeedMessages()->detach($conversationID);
        }

        $this->unsetRelation('conversationMutes');
    }

    /**
     * Mutes the given word unless the user reached the limit.
     *
     * @param string $word
     *
     * @return UserMutedWord|null
     */
    public function muteWord(string $word): ?UserMutedWord
    {
        $word = UserMutedWord::normalize($word);
        $this->unsetRelation('mutedWords');
        $mutedWord = $this->mutedWords()->firstWhere('word', '=', $word);

        if ($mutedWord !== null || $this->mutedWords()->count() >= UserMutedWord::MAX_COUNT) {
            return $mutedWord;
        }

        return $this->mutedWords()->createOrFirst(['word' => $word]);
    }
}

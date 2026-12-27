<?php

namespace App\Traits\Model;

use App\Models\Post;
use App\Models\User;
use App\Models\UserMute;
use App\Models\UserMutedWord;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasMuting
{
    /**
     * The user's mutes.
     *
     * @return HasMany
     */
    public function userMutes(): HasMany
    {
        return $this->hasMany(UserMute::class);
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
     * @return MorphToMany
     */
    public function mutedUsers(): MorphToMany
    {
        return $this->morphedByMany(User::class, 'muteable', UserMute::TABLE_NAME)
            ->withPivot('id')
            ->withTimestamps();
    }

    /**
     * The posts whose conversations the user muted.
     *
     * @return MorphToMany
     */
    public function mutedPosts(): MorphToMany
    {
        return $this->morphedByMany(Post::class, 'muteable', UserMute::TABLE_NAME)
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
            ->where('muteable_type', '=', $user->getMorphClass())
            ->contains('muteable_id', '=', $user->id);
    }

    /**
     * Whether the user muted the conversation the post belongs to.
     *
     * @param Post $post
     *
     * @return bool
     */
    public function hasMutedConversation(Post $post): bool
    {
        $mutes = $this->loadMissing('userMutes')
            ->userMutes
            ->where('muteable_type', '=', $post->getMorphClass());

        return $mutes->isNotEmpty() && $mutes->contains('muteable_id', '=', $post->conversationID());
    }

    /**
     * Whether the user muted the post's author, conversation or words.
     *
     * @param Post $post
     *
     * @return bool
     */
    public function silences(Post $post): bool
    {
        if ($this->hasMuted($post->user) || $this->hasMutedConversation($post)) {
            return true;
        }

        $pattern = $this->mutedWordsPattern();

        return $pattern !== null && preg_match("/$pattern/iu", (string) $post->content) === 1;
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
     * Mutes or unmutes the conversation the post belongs to.
     *
     * @param Post $post
     * @param bool $isMuted
     *
     * @return void
     */
    public function setConversationMuted(Post $post, bool $isMuted): void
    {
        $conversationID = $post->conversationID();

        if ($isMuted) {
            $this->mutedPosts()->syncWithoutDetaching([$conversationID]);
        } else {
            $this->mutedPosts()->detach($conversationID);
        }

        $this->unsetRelation('userMutes');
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

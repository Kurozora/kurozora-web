<?php

namespace App\Parsers;

use App\Enums\MentionableType;
use App\Models\Mention;
use App\Models\Post;
use App\Models\User;
use App\Notifications\NewUserMention;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MentionParser
{
    /**
     * The model the parsed mentions will be attached to.
     *
     * @var Model
     */
    private Model $model;

    /**
     * The client-supplied mentionable candidates indexed by lowercase slug.
     *
     * @var array
     */
    private array $candidatesBySlug;

    /**
     * Creates a new mention parser for the given model.
     *
     * @param Model $model
     * @param array $candidates
     */
    public function __construct(Model $model, array $candidates = [])
    {
        $this->model = $model;
        $this->candidatesBySlug = $this->resolveCandidates($candidates);
    }

    /**
     * Parses mentions out of the given text and returns the text with markdown links in their place.
     *
     * @param string|null $input
     *
     * @return string|null
     */
    public function parse(?string $input): ?string
    {
        if (empty($input)) {
            return $input;
        }

        $replacements = [];

        foreach ($this->findMatches($input, '@', User::MAXIMUM_SLUG_LENGTH) as $match) {
            $replacement = $this->resolveUserMention($match);

            if ($replacement !== null) {
                $replacements[$match] = $replacement;
            }
        }

        foreach ($this->findBracketMatches($input) as $fullMatch => $slug) {
            $replacement = $this->resolveCandidateMention($slug);

            if ($replacement !== null) {
                $replacements[$fullMatch] = $replacement;
            }
        }

        return $replacements === [] ? $input : strtr($input, $replacements);
    }

    /**
     * Returns the distinct trigger-prefixed spans found in the text.
     *
     * @param string $input
     * @param string $character
     * @param int    $maxLength
     *
     * @return array
     */
    private function findMatches(string $input, string $character, int $maxLength): array
    {
        $pattern = '/' . preg_quote($character, '/') . '[A-Za-z0-9\-_]{1,' . $maxLength . '}/';

        preg_match_all($pattern, $input, $matches);

        return array_unique($matches[0]);
    }

    /**
     * Returns the bracketed candidate slugs found in the text.
     *
     * @param string $input
     *
     * @return array
     */
    private function findBracketMatches(string $input): array
    {
        $pairs = [
            ['[[', ']]'],
            ['『', '』'],
            ['《', '》'],
        ];

        $matches = [];

        foreach ($pairs as [$open, $close]) {
            $pattern = '/' . preg_quote($open, '/') . '([A-Za-z0-9\-_]{1,100})' . preg_quote($close, '/') . '/u';

            preg_match_all($pattern, $input, $found, PREG_SET_ORDER);

            foreach ($found as $match) {
                $matches[$match[0]] = $match[1];
            }
        }

        return $matches;
    }

    /**
     * Resolves an `@` match against the users table and records the mention.
     *
     * @param string $match
     *
     * @return string|null
     */
    private function resolveUserMention(string $match): ?string
    {
        $slug = substr($match, 1);

        $user = User::query()
            ->whereRaw('LOWER(slug) = ?', [Str::lower($slug)])
            ->first();

        if ($user === null || $user->getKey() === $this->model->user?->getKey()) {
            return null;
        }

        $this->recordMention($user, MentionableType::User());

        return "[{$match}](" . MentionableType::User()->url($user) . ')';
    }

    /**
     * Resolves a bracketed slug against the client-supplied candidates and records the mention.
     *
     * @param string $slug
     *
     * @return string|null
     */
    private function resolveCandidateMention(string $slug): ?string
    {
        $candidate = $this->candidatesBySlug[Str::lower($slug)] ?? null;

        if ($candidate === null) {
            return null;
        }

        [$type, $recipient] = [$candidate['type'], $candidate['model']];

        $this->recordMention($recipient, $type);

        $title = $type->displayName($recipient);
        $link = $type->url($recipient);

        return "[{$title}]({$link})";
    }

    /**
     * Creates the mention row and notifies the recipient when it's a user.
     *
     * @param Model           $recipient
     * @param MentionableType $type
     *
     * @return void
     */
    private function recordMention(Model $recipient, MentionableType $type): void
    {
        $mention = Mention::query()->firstOrCreate([
            'model_type' => $this->model->getMorphClass(),
            'model_id' => $this->model->getKey(),
            'recipient_type' => $recipient->getMorphClass(),
            'recipient_id' => $recipient->getKey(),
        ]);

        if (!$mention->wasRecentlyCreated || !$type->is(MentionableType::User)) {
            return;
        }

        if ($this->model instanceof Post && !$this->model->isVisibleTo($recipient)) {
            return;
        }

        DB::afterCommit(fn () => $recipient->notify(new NewUserMention($this->model)));
    }

    /**
     * Fetches the client-supplied candidates and indexes them by lowercase slug.
     *
     * @param array $candidates
     *
     * @return array
     */
    private function resolveCandidates(array $candidates): array
    {
        $idsByType = [];

        foreach ($candidates as $candidate) {
            $type = MentionableType::fromWireKey((string) ($candidate['type'] ?? ''));

            if ($type === null || $type->is(MentionableType::User)) {
                continue;
            }

            $idsByType[$type->value][] = (int) $candidate['id'];
        }

        $candidatesBySlug = [];

        foreach ($idsByType as $typeValue => $ids) {
            $type = MentionableType::fromValue($typeValue);
            $modelClass = $type->model();
            $instance = new $modelClass();
            $query = $instance->withoutGlobalScopesExceptSoftDeletes($modelClass::query());

            foreach ($query->whereKey($ids)->get() as $model) {
                $candidatesBySlug[Str::lower($model->slug)] = [
                    'type' => $type,
                    'model' => $model,
                ];
            }
        }

        return $candidatesBySlug;
    }
}

<?php

namespace App\Parsers;

use App\Models\FeedMessageHashtag;
use App\Models\Hashtag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class HashtagParser
{
    /**
     * The model the parsed hashtags will be attached to.
     *
     * @var Model
     */
    private Model $model;

    /**
     * Creates a new hashtag parser for the given model.
     *
     * @param Model $model
     */
    public function __construct(Model $model)
    {
        $this->model = $model;
    }

    /**
     * Parses hashtags out of the given text and records them against the model.
     *
     * @param string|null $input
     *
     * @return void
     */
    public function parse(?string $input): void
    {
        if (empty($input)) {
            return;
        }

        preg_match_all('/#([\p{L}\p{N}_]+)/u', $input, $matches, PREG_OFFSET_CAPTURE);

        foreach ($matches[0] as $index => [$fullMatch, $byteOffset]) {
            $tag = $matches[1][$index][0];
            $startIndex = mb_strlen(substr($input, 0, $byteOffset), 'UTF-8');
            $endIndex = $startIndex + mb_strlen($fullMatch, 'UTF-8');

            $this->recordHashtag($tag, $startIndex, $endIndex);
        }
    }

    /**
     * Creates the hashtag and feed message hashtag rows, and bumps the hashtag's usage.
     *
     * @param string $tag
     * @param int    $startIndex
     * @param int    $endIndex
     *
     * @return void
     */
    private function recordHashtag(string $tag, int $startIndex, int $endIndex): void
    {
        $hashtag = Hashtag::query()->firstOrCreate(['name' => Str::lower($tag)]);

        $feedMessageHashtag = FeedMessageHashtag::query()->firstOrCreate([
            'feed_message_id' => $this->model->getKey(),
            'hashtag_id' => $hashtag->getKey(),
            'start_index' => $startIndex,
            'end_index' => $endIndex,
        ]);

        if ($feedMessageHashtag->wasRecentlyCreated) {
            $hashtag->increment('usage_count');
            $hashtag->update(['last_used_at' => now()]);
        }
    }
}

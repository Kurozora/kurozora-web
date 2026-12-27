<?php

namespace App\Parsers;

use App\Models\Hashtag;
use App\Models\Hashtaggable;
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
        $input ??= '';
        $recordedIDs = [];

        preg_match_all('/#([\p{L}\p{N}_]+)/u', $input, $matches, PREG_OFFSET_CAPTURE);

        foreach ($matches[0] as $index => [$fullMatch, $byteOffset]) {
            $tag = $matches[1][$index][0];
            $startIndex = mb_strlen(substr($input, 0, $byteOffset), 'UTF-8');
            $endIndex = $startIndex + mb_strlen($fullMatch, 'UTF-8');

            $recordedIDs[] = $this->recordHashtag($tag, $startIndex, $endIndex)->id;
        }

        $this->removeHashtags($recordedIDs);
    }

    /**
     * Removes the model's hashtags that are no longer in the text.
     *
     * @param int[] $recordedIDs
     *
     * @return void
     */
    private function removeHashtags(array $recordedIDs): void
    {
        $removed = Hashtaggable::whereMorphedTo('hashtaggable', $this->model)
            ->whereNotIn('id', $recordedIDs)
            ->get();

        if ($removed->isEmpty()) {
            return;
        }

        foreach ($removed->countBy('hashtag_id') as $hashtagID => $uses) {
            Hashtag::whereKey($hashtagID)
                ->where('usage_count', '>=', $uses)
                ->decrement('usage_count', $uses);
        }

        Hashtaggable::whereKey($removed->modelKeys())->delete();
    }

    /**
     * Records the hashtag and its place in the text, and bumps its usage.
     *
     * @param string $tag
     * @param int    $startIndex
     * @param int    $endIndex
     *
     * @return Hashtaggable
     */
    private function recordHashtag(string $tag, int $startIndex, int $endIndex): Hashtaggable
    {
        $hashtag = Hashtag::query()->firstOrCreate(['name' => Str::lower($tag)]);

        $hashtaggable = Hashtaggable::query()->firstOrCreate([
            'hashtaggable_type' => $this->model->getMorphClass(),
            'hashtaggable_id' => $this->model->getKey(),
            'hashtag_id' => $hashtag->getKey(),
            'start_index' => $startIndex,
            'end_index' => $endIndex,
        ]);

        if ($hashtaggable->wasRecentlyCreated) {
            $hashtag->increment('usage_count');
            $hashtag->update(['last_used_at' => now()]);
        }

        return $hashtaggable;
    }
}

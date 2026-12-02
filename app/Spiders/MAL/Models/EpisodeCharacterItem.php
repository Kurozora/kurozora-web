<?php

namespace App\Spiders\MAL\Models;

use RoachPHP\ItemPipeline\AbstractItem;

final class EpisodeCharacterItem extends AbstractItem
{
    /**
     * The MAL ID of the anime.
     *
     * @var string $id
     */
    public readonly string $id;

    /**
     * The number of the episode on MAL.
     *
     * @var int $episodeNumber
     */
    public readonly int $episodeNumber;

    /**
     * The characters and voice actors of the episode.
     *
     * @var array $cast
     */
    public readonly array $cast;

    /**
     * The staff of the episode.
     *
     * @var array $staff
     */
    public readonly array $staff;

    /**
     * Create a new episode character item.
     *
     * @param string $id
     * @param int    $episodeNumber
     * @param array  $cast
     * @param array  $staff
     */
    public function __construct(string $id, int $episodeNumber, array $cast, array $staff)
    {
        $this->id = $id;
        $this->episodeNumber = $episodeNumber;
        $this->cast = $cast;
        $this->staff = $staff;
    }
}

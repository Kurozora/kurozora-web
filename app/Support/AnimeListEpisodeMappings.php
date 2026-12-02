<?php

namespace App\Support;

use Illuminate\Support\Collection;
use SimpleXMLElement;

final class AnimeListEpisodeMappings
{
    /**
     * Read the TVDB episode mappings of every anime-list entry.
     *
     * @param string $file
     *
     * @return Collection
     */
    public static function fromFile(string $file): Collection
    {
        $entries = collect();

        foreach (simplexml_load_file($file)->anime as $anime) {
            $tvdbID = (string) $anime['tvdbid'];
            $defaultSeason = (string) $anime['defaulttvdbseason'];

            if (!ctype_digit($tvdbID) || !ctype_digit($defaultSeason) || (int) $defaultSeason < 1) {
                continue;
            }

            $entries->put((int) $anime['anidbid'], [
                'tvdb_id' => (int) $tvdbID,
                'tvdb_season' => (int) $defaultSeason,
                'offset' => (int) $anime['episodeoffset'],
                'map' => self::episodeMap($anime),
            ]);
        }

        return $entries;
    }

    /**
     * Map each excepted TVDB episode to its broadcast episode number.
     *
     * @param SimpleXMLElement $anime
     *
     * @return array<string, int|null>
     */
    private static function episodeMap(SimpleXMLElement $anime): array
    {
        $map = [];

        if (!isset($anime->{'mapping-list'})) {
            return $map;
        }

        foreach ($anime->{'mapping-list'}->mapping as $mapping) {
            $tvdbSeason = (int) $mapping['tvdbseason'];
            $isRegular = (int) $mapping['anidbseason'] === 1;

            if ($tvdbSeason < 1) {
                continue;
            }

            if (isset($mapping['start'], $mapping['end'])) {
                for ($episode = (int) $mapping['start']; $episode <= (int) $mapping['end']; $episode++) {
                    $map[$tvdbSeason . ':' . ($episode + (int) $mapping['offset'])] = $isRegular ? $episode : null;
                }
            }

            foreach (array_filter(explode(';', (string) $mapping)) as $pair) {
                [$episode, $tvdbEpisodes] = array_pad(explode('-', $pair, 2), 2, '');

                foreach (explode('+', $tvdbEpisodes) as $index => $tvdbEpisode) {
                    if (!ctype_digit($tvdbEpisode) || (int) $tvdbEpisode === 0) {
                        continue;
                    }

                    $map[$tvdbSeason . ':' . (int) $tvdbEpisode] = $isRegular ? (int) $episode : null;
                }
            }
        }

        return $map;
    }
}

<?php

namespace App\Spiders\MAL;

use App\Processors\MAL\EpisodeCharacterProcessor;
use App\Spiders\MAL\Middleware\BackoffMiddleware;
use App\Spiders\MAL\Middleware\CircuitBreakerMiddleware;
use App\Spiders\MAL\Middleware\RateLimitMiddleware;
use App\Spiders\MAL\Models\EpisodeCharacterItem;
use Generator;
use RoachPHP\Downloader\Middleware\RequestDeduplicationMiddleware;
use RoachPHP\Downloader\Middleware\UserAgentMiddleware;
use RoachPHP\Extensions\LoggerExtension;
use RoachPHP\Extensions\StatsCollectorExtension;
use RoachPHP\Http\Response;
use RoachPHP\Spider\BasicSpider;
use RoachPHP\Spider\ParseResult;
use Symfony\Component\DomCrawler\Crawler;

class EpisodeSpider extends BasicSpider
{
    /**
     * The number of episodes on each page of an episode list.
     *
     * @var int
     */
    private const int EPISODES_PER_PAGE = 100;

    public array $startUrls = [
        //
    ];

    public array $downloaderMiddleware = [
        RequestDeduplicationMiddleware::class,
        CircuitBreakerMiddleware::class,
        BackoffMiddleware::class,
        RateLimitMiddleware::class,
        [
            UserAgentMiddleware::class,
            ['userAgent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'],
        ]
    ];

    public array $spiderMiddleware = [
        //
    ];

    public array $itemProcessors = [
        EpisodeCharacterProcessor::class,
    ];

    public array $extensions = [
        LoggerExtension::class,
        StatsCollectorExtension::class,
    ];

    /**
     * How many requests are allowed to be sent concurrently.
     *
     * @var int $concurrency
     */
    public int $concurrency = 2;

    /**
     * The delay in seconds between request batches.
     *
     * @var int $requestDelay
     */
    public int $requestDelay = 4;

    /**
     * Parses the episode list of an anime and requests its episodes.
     *
     * @param Response $response
     *
     * @return Generator<ParseResult>
     */
    public function parse(Response $response): Generator
    {
        $uri = $response->getUri();

        if ($response->getStatus() >= 400) {
            logger()->channel('stderr')->error('❌ [' . $uri . '] Episode list returned status ' . $response->getStatus());
            return;
        }

        $page = $response->filter('body');

        foreach ($this->episodeUrls($page) as $episodeUrl) {
            yield $this->request('GET', $episodeUrl, 'parseEpisode');
        }

        if (!str($uri)->contains('offset=')) {
            foreach ($this->listPageUrls($page, $uri) as $listPageUrl) {
                yield $this->request('GET', $listPageUrl);
            }
        }
    }

    /**
     * Parses the characters, voice actors, and staff of an episode.
     *
     * @param Response $response
     *
     * @return Generator<ParseResult>
     */
    public function parseEpisode(Response $response): Generator
    {
        $uri = $response->getUri();

        if (!preg_match('#/anime/(\d+)/[^/]+/episode/(\d+)#', $uri, $matches)) {
            return;
        }

        [, $malID, $episodeNumber] = $matches;

        if ($response->getStatus() >= 400) {
            logger()->channel('stderr')->error('❌ [MAL_ID:ANIME:' . $malID . ':EPISODE:' . $episodeNumber . '] Episode returned status ' . $response->getStatus());
            return;
        }

        logger()->channel('stderr')->debug('🕷 [MAL_ID:ANIME:' . $malID . ':EPISODE:' . $episodeNumber . '] Parsing episode response');

        $page = $response->filter('body');

        yield $this->item(new EpisodeCharacterItem($malID, (int) $episodeNumber, $this->episodeCast($page), $this->episodeStaff($page)));
    }

    /**
     * Get the episode URLs on an episode list page.
     *
     * @param Crawler $page
     *
     * @return string[]
     */
    public function episodeUrls(Crawler $page): array
    {
        return collect($page->filter('table.episode_list td.episode-title > a')
            ->each(fn (Crawler $link) => $link->attr('href')))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Get the URLs of the remaining pages of an episode list.
     *
     * @param Crawler $page
     * @param string  $uri
     *
     * @return string[]
     */
    public function listPageUrls(Crawler $page, string $uri): array
    {
        $lastOffset = collect($page->filter('div.pagination a.link')
            ->each(fn (Crawler $link) => (int) str($link->attr('href', ''))->match('/offset=(\d+)/')->value()))
            ->max() ?? 0;

        if ($lastOffset < self::EPISODES_PER_PAGE) {
            return [];
        }

        return collect(range(self::EPISODES_PER_PAGE, $lastOffset, self::EPISODES_PER_PAGE))
            ->map(fn (int $offset) => $uri . '?offset=' . $offset)
            ->all();
    }

    /**
     * Get the characters and voice actors of an episode page.
     *
     * @param Crawler $page
     *
     * @return array
     */
    public function episodeCast(Crawler $page): array
    {
        $section = $this->section($page, 'Characters');

        if ($section === null) {
            return [];
        }

        return collect($section->filter('table')
            ->each(function (Crawler $table) {
                $characterLink = $table->filter('a.fw-b[href*="/character/"]');

                if ($characterLink->count() === 0) {
                    return null;
                }

                $actors = $table->filter('a[href*="/people/"]')
                    ->each(fn (Crawler $actorLink) => [
                        'id' => str($actorLink->attr('href', ''))->match('/people\/(\d+)/')->value(),
                        'name' => trim($actorLink->text('')),
                        'language' => $this->parenthesizedText($actorLink),
                    ]);

                return [
                    'character' => [
                        'id' => str($characterLink->attr('href', ''))->match('/character\/(\d+)/')->value(),
                        // MAL lists the cast as "Family, Given".
                        'name' => str($characterLink->text(''))->trim()->explode(', ', 2)->implode(' '),
                    ],
                    'cast_role' => $this->parenthesizedText($characterLink),
                    'actors' => collect($actors)
                        ->filter(fn (array $actor) => !empty($actor['id']))
                        ->values()
                        ->all(),
                ];
            }))
            ->filter(fn (?array $entry) => !empty($entry['character']['id']))
            ->values()
            ->all();
    }

    /**
     * Get the staff of an episode page.
     *
     * @param Crawler $page
     *
     * @return array
     */
    public function episodeStaff(Crawler $page): array
    {
        $section = $this->section($page, 'Staff');

        if ($section === null) {
            return [];
        }

        return collect($section->filter('table')
            ->each(function (Crawler $table) {
                $personLink = $table->filter('a.fw-b[href*="/people/"]');

                if ($personLink->count() === 0) {
                    return null;
                }

                return [
                    'id' => str($personLink->attr('href', ''))->match('/people\/(\d+)/')->value(),
                    'name' => trim($personLink->text('')),
                    'role' => trim($table->filter('p')->text('')),
                ];
            }))
            ->filter(fn (?array $member) => !empty($member['id']))
            ->values()
            ->all();
    }

    /**
     * Get the table cell holding the episode section with the given heading.
     *
     * @param Crawler $page
     * @param string  $heading
     *
     * @return Crawler|null
     */
    private function section(Crawler $page, string $heading): ?Crawler
    {
        $title = $page->filter('h2.h2_overwrite:contains("' . $heading . '")');

        return $title->count() === 0 ? null : $title->closest('td');
    }

    /**
     * Get the parenthesized text after a link.
     *
     * @param Crawler $link
     *
     * @return string
     */
    private function parenthesizedText(Crawler $link): string
    {
        return str($link->getNode(0)?->nextSibling?->textContent ?? '')
            ->after('(')
            ->beforeLast(')')
            ->trim()
            ->value();
    }
}

<?php

namespace App\Spiders\AnimePlanet;

use App\Processors\AnimePlanet\EntryIDProcessor;
use App\Spiders\AnimePlanet\Models\EntryIDsItem;
use App\Spiders\MAL\Middleware\BackoffMiddleware;
use App\Spiders\MAL\Middleware\RateLimitMiddleware;
use Generator;
use RoachPHP\Downloader\DownloaderMiddlewareInterface;
use RoachPHP\Downloader\Middleware\RequestMiddlewareInterface;
use RoachPHP\Downloader\Middleware\ResponseMiddlewareInterface;
use RoachPHP\Extensions\ExtensionInterface;
use RoachPHP\Extensions\LoggerExtension;
use RoachPHP\Extensions\StatsCollectorExtension;
use RoachPHP\Http\Request;
use RoachPHP\Http\Response;
use RoachPHP\ItemPipeline\Processors\ItemProcessorInterface;
use RoachPHP\Spider\BasicSpider;
use RoachPHP\Spider\ParseResult;
use RoachPHP\Spider\SpiderMiddlewareInterface;

class EntryIDSpider extends BasicSpider
{
    /**
     * The list of start urls.
     *
     * @var list<string> $startUrls
     */
    public array $startUrls = [
        //
    ];

    /**
     * The downloader middleware that should be used for runs of this spider.
     *
     * @var list<class-string<DownloaderMiddlewareInterface|RequestMiddlewareInterface|ResponseMiddlewareInterface>> $downloaderMiddleware
     */
    public array $downloaderMiddleware = [
        BackoffMiddleware::class,
        [
            RateLimitMiddleware::class,
            [
                'key' => 'scraper:animeplanet',
                'max_attempts' => 30,
                'decay_seconds' => 60,
                'max_wait_seconds' => 300,
            ],
        ],
    ];

    /**
     * The spider middleware that should be used for runs of this spider.
     *
     * @var list<class-string<SpiderMiddlewareInterface>> $spiderMiddleware
     */
    public array $spiderMiddleware = [
        //
    ];

    /**
     * The item processors that emitted items will be sent through.
     *
     * @var list<class-string<ItemProcessorInterface>> $itemProcessors
     */
    public array $itemProcessors = [
        EntryIDProcessor::class,
    ];

    /**
     * The extensions that should be used for runs of this spider.
     *
     * @var list<class-string<ExtensionInterface>> $extensions
     */
    public array $extensions = [
        LoggerExtension::class,
        StatsCollectorExtension::class,
    ];

    /**
     * How many requests are allowed to be sent concurrently.
     *
     * @var int $concurrency
     */
    public int $concurrency = 1;

    /**
     * The delay (in seconds) between requests.
     *
     * @var int $requestDelay
     */
    public int $requestDelay = 1;

    /**
     * Build the catalog or entry page requests for the run.
     *
     * @return array<array-key, Request>
     */
    protected function initialRequests(): array
    {
        $type = $this->context['type'];

        if ($this->context['catalog'] ?? false) {
            return [
                new Request('GET', $this->catalogUrl($type, 1), [$this, 'parseCatalog']),
            ];
        }

        $urlTemplate = config('scraper.domains.animeplanet.' . $type);
        $requests = [];

        foreach ($this->context['slugs'] ?? [] as $slug => $modelID) {
            $slug = (string) $slug;
            $url = str($urlTemplate)->replace(':x', rawurlencode($slug))->value();

            $requests[] = new Request('GET', $url, [$this, 'parse'])
                ->withMeta('slug', $slug)
                ->withMeta('modelID', $modelID);
        }

        return $requests;
    }

    /**
     * Parse an entry page into its entry ID.
     *
     * @param Response $response
     *
     * @return Generator<ParseResult>
     */
    public function parse(Response $response): Generator
    {
        $type = $this->context['type'];
        $slug = $response->getRequest()->getMeta('slug');

        if ($response->getStatus() >= 400) {
            logger()->error('AnimePlanet: ' . $type . '/' . $slug . ';status:' . $response->getStatus());
            return;
        }

        $myListBar = $response->filter('form.myListBar[data-mode="' . $type . '"][data-id]');

        if (!$myListBar->count()) {
            logger()->error('AnimePlanet: ' . $type . '/' . $slug . ';missing-entry-id');
            return;
        }

        $entryID = (int) $myListBar->first()->attr('data-id');

        logger()->channel('stderr')->debug('🪐 [AnimePlanet:' . $slug . '] Parsed entry ID ' . $entryID);

        yield $this->item(new EntryIDsItem($this->context['modelClass'], [
            $response->getRequest()->getMeta('modelID') => $entryID,
        ]));
    }

    /**
     * Parse a catalog page into the entry IDs of known slugs.
     *
     * @param Response $response
     *
     * @return Generator<ParseResult>
     */
    public function parseCatalog(Response $response): Generator
    {
        $type = $this->context['type'];
        $slugs = $this->context['slugs'] ?? [];
        $page = (int) ($response->getRequest()->getMeta('page') ?? 1);

        if ($response->getStatus() >= 400) {
            logger()->error('AnimePlanet: ' . $type . '/all?page=' . $page . ';status:' . $response->getStatus());
            return;
        }

        if ($page === 1) {
            $lastPage = $this->lastPage($response);

            for ($nextPage = 2; $nextPage <= $lastPage; $nextPage++) {
                yield ParseResult::fromValue(
                    new Request('GET', $this->catalogUrl($type, $nextPage), [$this, 'parseCatalog'])
                        ->withMeta('page', $nextPage)
                );
            }
        }

        $entryIDs = [];
        $pathPrefix = '/' . $type . '/';

        $response->filter('li.card[data-type="' . $type . '"][data-id]')
            ->each(function ($card) use ($slugs, $pathPrefix, &$entryIDs) {
                $link = $card->filter('a[href^="' . $pathPrefix . '"]')->first();

                if (!$link->count()) {
                    return;
                }

                $slug = str($link->attr('href'))->after($pathPrefix)->value();

                if (isset($slugs[$slug])) {
                    $entryIDs[$slugs[$slug]] = (int) $card->attr('data-id');
                }
            });

        logger()->channel('stderr')->debug('🪐 [AnimePlanet:' . $type . '/all?page=' . $page . '] Matched ' . count($entryIDs) . ' entry ID(s)');

        if (!empty($entryIDs)) {
            yield $this->item(new EntryIDsItem($this->context['modelClass'], $entryIDs));
        }
    }

    /**
     * The catalog URL for the given page, oldest additions first.
     *
     * @param string $type
     * @param int    $page
     *
     * @return string
     */
    private function catalogUrl(string $type, int $page): string
    {
        return config('scraper.domains.animeplanet.' . $type . '_all') . '?' . http_build_query([
            'sort' => 'recent',
            'order' => 'asc',
            'page' => $page,
        ]);
    }

    /**
     * The last page number in the catalog pagination.
     *
     * @param Response $response
     *
     * @return int
     */
    private function lastPage(Response $response): int
    {
        $pages = $response->filter('a[href*="page="]')
            ->each(function ($link) {
                parse_str((string) parse_url($link->attr('href'), PHP_URL_QUERY), $query);

                return (int) ($query['page'] ?? 0);
            });

        return max([1, ...$pages]);
    }
}

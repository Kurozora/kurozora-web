<?php

namespace App\Services;

use App\Enums\EpisodeFillerKind;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Song;
use App\Models\StoreProduct;
use App\Models\Studio;
use App\Models\User;
use App\Models\UserReceipt;
use App\Models\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SiteStatsService
{
    /**
     * The seconds a figure stays fresh, and the seconds its older copy is still shown.
     *
     * @var int[]
     */
    const array CACHE_SECONDS = [300, 900];

    /**
     * The days a figure counts as recent.
     *
     * @var int
     */
    const int RECENT_DAYS = 30;

    /**
     * The months the additions chart covers.
     *
     * @var int
     */
    const int MONTHS = 12;

    /**
     * The tables of the catalog kinds counted.
     *
     * @var string[]
     */
    const array CATALOG_TABLES = [
        'anime' => Anime::TABLE_NAME,
        'manga' => Manga::TABLE_NAME,
        'games' => Game::TABLE_NAME,
        'live-action' => LiveAction::TABLE_NAME,
        'episodes' => Episode::TABLE_NAME,
        'characters' => Character::TABLE_NAME,
        'people' => Person::TABLE_NAME,
        'studios' => Studio::TABLE_NAME,
        'songs' => Song::TABLE_NAME,
    ];

    /**
     * The names of the catalog kinds counted.
     *
     * @return array
     */
    public function kindNames(): array
    {
        return [
            'anime' => __('Anime'),
            'manga' => __('Manga'),
            'games' => __('Games'),
            'live-action' => __('Live Action'),
            'episodes' => __('Episodes'),
            'characters' => __('Characters'),
            'people' => __('People'),
            'studios' => __('Studios'),
            'songs' => __('Songs'),
        ];
    }

    /**
     * The short names of the months the additions chart covers.
     *
     * @return array
     */
    public function monthLabels(): array
    {
        return collect(array_keys($this->monthlyAdditions()['anime'] ?? []))
            ->mapWithKeys(fn (string $month) => [$month => Carbon::createFromFormat('Y-m', $month)->isoFormat('MMM')])
            ->all();
    }

    /**
     * The short names of the days the new users chart covers.
     *
     * @param array $daily
     *
     * @return array
     */
    public function dayLabels(array $daily): array
    {
        return collect($daily)
            ->keys()
            ->mapWithKeys(fn (string $day) => [$day => Carbon::parse($day)->isoFormat('MMM D')])
            ->all();
    }

    /**
     * The number of entries of each catalog kind, all time and recently added.
     *
     * @return array
     */
    public function catalogTotals(): array
    {
        return Cache::flexible('site-stats.catalog-totals', self::CACHE_SECONDS, function () {
            $since = now()->subDays(self::RECENT_DAYS);

            return collect(self::CATALOG_TABLES)
                ->map(fn (string $table) => (array) $this->live($table)
                    ->selectRaw('COUNT(*) as total, SUM(created_at >= ?) as recent', [$since])
                    ->first())
                ->map(fn (array $counts) => ['total' => (int) $counts['total'], 'recent' => (int) $counts['recent']])
                ->all();
        });
    }

    /**
     * The number of entries added each month for the main catalog kinds.
     *
     * @return array The counts by kind and month.
     */
    public function monthlyAdditions(): array
    {
        return Cache::flexible('site-stats.monthly-additions', self::CACHE_SECONDS, function () {
            $firstMonth = now()->startOfMonth()->subMonths(self::MONTHS - 1);
            $months = collect(range(0, self::MONTHS - 1))
                ->mapWithKeys(fn (int $offset) => [$firstMonth->copy()->addMonths($offset)->format('Y-m') => 0]);

            return collect(['anime', 'manga', 'games', 'episodes'])
                ->mapWithKeys(fn (string $kind) => [$kind => $months->merge(
                    $this->live(self::CATALOG_TABLES[$kind])
                        ->where('created_at', '>=', $firstMonth)
                        ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as total")
                        ->groupBy('month')
                        ->pluck('total', 'month')
                        ->map(fn (mixed $total) => (int) $total)
                )->all()])
                ->all();
        });
    }

    /**
     * The number of titles of each kind and how many of them are for mature audiences.
     *
     * @return array
     */
    public function matureShares(): array
    {
        return Cache::flexible('site-stats.mature-shares', self::CACHE_SECONDS, function () {
            return collect(['anime', 'manga', 'games'])
                ->mapWithKeys(fn (string $kind) => [$kind => (array) $this->live(self::CATALOG_TABLES[$kind])
                    ->selectRaw('COUNT(*) as total, SUM(is_nsfw = 1) as mature')
                    ->first()])
                ->map(fn (array $counts) => ['total' => (int) $counts['total'], 'mature' => (int) $counts['mature']])
                ->all();
        });
    }

    /**
     * The number of episodes of each filler kind.
     *
     * @return array
     */
    public function fillerSplit(): array
    {
        return Cache::flexible('site-stats.filler-split', self::CACHE_SECONDS, function () {
            $counts = $this->live(Episode::TABLE_NAME)
                ->selectRaw('filler_kind, COUNT(*) as total')
                ->groupBy('filler_kind')
                ->pluck('total', 'filler_kind');

            return collect(EpisodeFillerKind::getValues())
                ->mapWithKeys(fn (int $kind) => [$kind => (int) ($counts[$kind] ?? 0)])
                ->all();
        });
    }

    /**
     * The account and page view figures everyone sees.
     *
     * @return array
     */
    public function community(): array
    {
        return Cache::flexible('site-stats.community', self::CACHE_SECONDS, function () {
            $since = now()->subDays(self::RECENT_DAYS - 1)->startOfDay();
            $days = collect(range(0, self::RECENT_DAYS - 1))
                ->mapWithKeys(fn (int $offset) => [$since->copy()->addDays($offset)->toDateString() => 0]);
            $counts = (array) DB::table(User::TABLE_NAME)
                ->selectRaw('COUNT(*) as total, SUM(created_at >= ?) as recent', [$since])
                ->first();

            return [
                'total' => (int) $counts['total'],
                'recent' => (int) $counts['recent'],
                'daily' => $days->merge(
                    DB::table(User::TABLE_NAME)
                        ->where('created_at', '>=', $since)
                        ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
                        ->groupBy('day')
                        ->pluck('total', 'day')
                        ->map(fn (mixed $total) => (int) $total)
                )->all(),
                'views' => DB::table(View::TABLE_NAME)->where('created_at', '>=', now()->subDays(self::RECENT_DAYS))->count(),
            ];
        });
    }

    /**
     * The account figures only the owner sees.
     *
     * @return array
     */
    public function accounts(): array
    {
        return Cache::flexible('site-stats.owner-accounts', self::CACHE_SECONDS, function () {
            $counts = (array) DB::table(User::TABLE_NAME)
                ->selectRaw('SUM(is_pro = 1) as pro, SUM(is_subscribed = 1) as subscribed, SUM(email_verified_at IS NULL) as unconfirmed')
                ->first();

            return [
                'pro' => (int) $counts['pro'],
                'subscribed' => (int) $counts['subscribed'],
                'unconfirmed' => (int) $counts['unconfirmed'],
                'plans' => $this->planCounts(),
            ];
        });
    }

    /**
     * The number of people who bought each product, most bought first.
     *
     * @return array The counts by product name.
     */
    private function planCounts(): array
    {
        $names = StoreProduct::pluck('name', 'product_id');

        return DB::table(UserReceipt::TABLE_NAME)
            ->selectRaw('product_id, COUNT(DISTINCT user_id) as total')
            ->groupBy('product_id')
            ->orderByDesc('total')
            ->pluck('total', 'product_id')
            ->mapWithKeys(fn (mixed $total, ?string $productID) => [(string) ($names[$productID] ?? $productID ?? __('Unknown')) => (int) $total])
            ->all();
    }

    /**
     * A query of a table's entries that aren't deleted.
     *
     * @param string $table
     *
     * @return Builder
     */
    private function live(string $table): Builder
    {
        return DB::table($table)->whereNull('deleted_at');
    }
}

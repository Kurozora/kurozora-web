<?php

namespace Tests\Unit\Support;

use App\Enums\UserLibraryStatus;
use App\Models\Manga;
use App\Models\UserLibrary;
use App\Support\SearchCriteria;
use App\Support\SearchIndex;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestUser;

class LibraryReadingOrderTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestUser;

    /**
     * The last read order stays out of the search engine.
     *
     * @return void
     */
    #[Test]
    public function the_last_read_order_stays_out_of_the_search_engine(): void
    {
        $criteria = $this->criteria('desc');

        $this->assertFalse($criteria->needsSearch());
        $this->assertSame([], $criteria->engineOrders());
        $this->assertSame([['column' => 'last_read_at', 'direction' => 'desc']], $criteria->libraryOrders());
    }

    /**
     * A manga library can be sorted by what was read last.
     *
     * @return void
     */
    #[Test]
    public function a_manga_library_can_be_sorted_by_what_was_read_last(): void
    {
        $mangas = Manga::factory(3)->create(['tv_rating_id' => 2]);

        foreach ($mangas as $index => $manga) {
            $this->user->track($manga, UserLibraryStatus::InProgress());
            UserLibrary::where('trackable_id', '=', $manga->id)
                ->update(['last_read_at' => [now()->subDays(2), null, now()][$index]]);
        }

        $this->assertSame([$mangas[2]->id, $mangas[0]->id, $mangas[1]->id], $this->libraryIDs('desc'));
        $this->assertSame([$mangas[0]->id, $mangas[2]->id, $mangas[1]->id], $this->libraryIDs('asc'));
    }

    /**
     * Last read ordering still applies when a filter or search query is active.
     *
     * @return void
     */
    #[Test]
    public function a_manga_library_keeps_last_read_order_when_filtered(): void
    {
        $mangas = Manga::factory(3)->create(['tv_rating_id' => 2]);

        foreach ($mangas as $index => $manga) {
            $this->user->track($manga, UserLibraryStatus::InProgress());
            UserLibrary::where('trackable_id', '=', $manga->id)
                ->update(['last_read_at' => [now()->subDays(2), null, now()][$index]]);
        }

        $criteria = SearchCriteria::fromRequest(
            new Request([
                'q' => 'manga',
                'order' => ['last_read_at' => 'desc'],
            ]),
            orders: Manga::webLibraryOrders(),
        );
        $this->assertTrue($criteria->needsSearch());

        $engine = new class ($mangas->pluck('id')->all()) extends \Laravel\Scout\Engines\NullEngine
        {
            public function __construct(private readonly array $ids) {}

            public function search(\Laravel\Scout\Builder $builder): array
            {
                return [
                    'hits' => array_map(fn (int $id) => ['id' => $id], $this->ids),
                ];
            }
        };
        app(\Laravel\Scout\EngineManager::class)->extend('null', fn () => $engine);
        app(\Laravel\Scout\EngineManager::class)->forgetDrivers();

        $ids = (new SearchIndex(Manga::class, $criteria))
            ->library($this->user, [UserLibraryStatus::InProgress])
            ->paginate()
            ->pluck('id')
            ->all();

        $this->assertSame([$mangas[2]->id, $mangas[0]->id, $mangas[1]->id], $ids);
    }

    /**
     * The IDs of the test user's reading list in the given order.
     *
     * @param string $direction
     *
     * @return array
     */
    protected function libraryIDs(string $direction): array
    {
        return (new SearchIndex(Manga::class, $this->criteria($direction)))
            ->library($this->user, [UserLibraryStatus::InProgress])
            ->paginate()
            ->pluck('id')
            ->all();
    }

    /**
     * Search criteria ordering a manga library by what was read last.
     *
     * @param string $direction
     *
     * @return SearchCriteria
     */
    protected function criteria(string $direction): SearchCriteria
    {
        return SearchCriteria::fromRequest(
            new Request(['order' => ['last_read_at' => $direction]]),
            orders: Manga::webLibraryOrders(),
        );
    }
}

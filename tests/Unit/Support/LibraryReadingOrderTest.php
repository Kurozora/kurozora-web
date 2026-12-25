<?php

namespace Tests\Unit\Support;

use App\Enums\UserLibraryStatus;
use App\Models\Manga;
use App\Models\UserLibrary;
use App\Support\OrderOptions;
use App\Support\SearchCriteria;
use App\Support\SearchIndex;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;
use Laravel\Scout\Builder;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\NullEngine;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestUser;

class LibraryReadingOrderTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestUser;

    /**
     * A manga library can be sorted by what was read last.
     *
     * @return void
     */
    #[Test]
    public function a_manga_library_can_be_sorted_by_what_was_read_last(): void
    {
        $mangas = $this->readMangas();

        $this->assertSame([$mangas[2]->id, $mangas[0]->id, $mangas[1]->id], $this->libraryIDs(['order' => ['last_read_at' => 'desc']]));
        $this->assertSame([$mangas[0]->id, $mangas[2]->id, $mangas[1]->id], $this->libraryIDs(['order' => ['last_read_at' => 'asc']]));
    }

    /**
     * Last read ordering still applies when a search query is active.
     *
     * @return void
     */
    #[Test]
    public function a_manga_library_keeps_last_read_order_when_searched(): void
    {
        $mangas = $this->readMangas();

        $engine = new class extends NullEngine {
            /**
             * The IDs every search finds.
             *
             * @var array $ids
             */
            public array $ids = [];

            /**
             * Finds the IDs.
             *
             * @param Builder $builder
             *
             * @return array
             */
            public function search(Builder $builder): array
            {
                return ['hits' => array_map(fn (int $id) => ['id' => $id], $this->ids)];
            }

            /**
             * The IDs in the given results.
             *
             * @param mixed $results
             *
             * @return SupportCollection
             */
            public function mapIds($results): SupportCollection
            {
                return collect($results['hits'])->pluck('id');
            }
        };
        $engine->ids = $mangas->modelKeys();
        app(EngineManager::class)->extend('null', fn () => $engine);
        app(EngineManager::class)->forgetDrivers();

        $this->assertSame([$mangas[2]->id, $mangas[0]->id, $mangas[1]->id], $this->libraryIDs([
            'q' => 'manga',
            'order' => ['last_read_at' => 'desc'],
        ]));
    }

    /**
     * Three manga in the test user's reading list, the second without a read.
     *
     * @return Collection
     */
    protected function readMangas(): Collection
    {
        $mangas = Manga::factory(3)->create(['tv_rating_id' => 2]);

        foreach ($mangas as $index => $manga) {
            $this->user->track($manga, UserLibraryStatus::InProgress());
            UserLibrary::where('trackable_id', '=', $manga->id)
                ->update(['last_read_at' => [now()->subDays(2), null, now()][$index]]);
        }

        return $mangas;
    }

    /**
     * The IDs of the test user's reading list for the given query.
     *
     * @param array $query
     *
     * @return array
     */
    protected function libraryIDs(array $query): array
    {
        $criteria = SearchCriteria::fromRequest(new Request($query), orders: OrderOptions::library(Manga::class));

        return (new SearchIndex(Manga::class, $criteria))
            ->library($this->user, [UserLibraryStatus::InProgress])
            ->paginate()
            ->pluck('id')
            ->all();
    }
}

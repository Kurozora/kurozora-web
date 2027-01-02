<?php

namespace Tests\Feature\Services;

use App\Enums\UserRole;
use App\Models\Chapter;
use App\Models\Manga;
use App\Models\TitleMerge;
use App\Models\User;
use App\Models\Volume;
use App\Services\TitleMergeService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestManga;

class MangaEditionMergeTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestManga;

    /**
     * Editions move to a manga that has its own catalog, and undoing puts them back.
     *
     * @return void
     */
    #[Test]
    public function editions_always_move_to_the_manga_that_stays(): void
    {
        $this->manga->update(['tv_rating_id' => 2, 'is_nsfw' => false]);
        $owner = User::factory()->create([
            'role_flags' => UserRole::Admin | UserRole::SuperAdmin,
            'two_factor_secret' => encrypt('secret'),
            'two_factor_confirmed_at' => now(),
        ]);
        $keeper = Manga::factory()->create(['tv_rating_id' => 2])->fresh();
        $keeperVolumes = collect([1, 2])->map(fn (int $number) => Volume::factory()->for($keeper)->create(['number' => $number]));
        $keeperChapter = Chapter::factory()->for($keeper)->create(['number' => 1]);
        $volume = Volume::factory()->for($this->manga)->create(['number' => 1]);
        $service = app(TitleMergeService::class);

        $plan = $service->plan($this->manga->fresh(), $keeper);
        $this->assertSame(1, $plan['counts']['volumes']);
        $this->assertContains('1 volume moves.', TitleMergeService::planLines($plan, 'manga'));

        $merge = $service->scheduleMerge($this->manga->fresh(), $keeper, $owner, 'Same manga.');

        $this->assertSame($keeper->id, $volume->fresh()->manga_id);
        $this->assertSame($keeper->id, $volume->fresh()->edition()->sole()->manga_id);
        $this->assertFalse($volume->fresh()->trashed());
        $this->assertSame($keeper->id, $keeperChapter->fresh()->manga_id);
        $this->assertSame($keeperVolumes->pluck('id')->all(), $keeper->volumes()->pluck('id')->all());

        $service->undoMerge(TitleMerge::findOrFail($merge->id), $owner, 'Not the same.');

        $this->assertSame($this->manga->id, $volume->fresh()->manga_id);
    }
}

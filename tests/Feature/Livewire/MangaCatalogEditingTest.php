<?php

namespace Tests\Feature\Livewire;

use App\Enums\ContributionStatus;
use App\Enums\TitleType;
use App\Enums\UserRole;
use App\Livewire\Chapter\EditForm as ChapterEditForm;
use App\Livewire\Manga\EditForm as MangaEditForm;
use App\Livewire\Volume\EditForm as VolumeEditForm;
use App\Models\Chapter;
use App\Models\Contribution;
use App\Models\Volume;
use App\Support\ContributionFormatter;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestManga;
use Tests\Traits\ProvidesTestUser;

class MangaCatalogEditingTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestUser, ProvidesTestManga;

    /**
     * The manga's volume.
     *
     * @var Volume
     */
    protected Volume $volume;

    /**
     * Give the manga a volume with a chapter.
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->manga->update(['media_type_id' => TitleType::MangaManga, 'tv_rating_id' => 2, 'is_nsfw' => false]);
        $this->volume = Volume::factory()->for($this->manga)->create(['number' => 1, 'page_count' => 200, 'title' => 'First Volume'])->fresh();
        Chapter::factory()->for($this->manga)->for($this->volume)->create(['number' => 1]);
        $this->user->forceFill(['email_verified_at' => now()])->save();
    }

    /**
     * Make the user an editor whose changes go live.
     *
     * @return void
     */
    protected function makeEditor(): void
    {
        $this->user->forceFill([
            'role_flags' => UserRole::Editor,
            'two_factor_secret' => encrypt('secret'),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $this->actingAs($this->user->fresh());
    }

    /**
     * A change to a volume is sent for review.
     *
     * @return void
     */
    #[Test]
    public function a_change_to_a_volume_is_sent_for_review(): void
    {
        $this->actingAs($this->user);

        Livewire::test(VolumeEditForm::class, ['volume' => $this->volume])
            ->set('values.page_count', 212)
            ->set('sourceURL', 'https://www.shueisha.co.jp/')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('volumes.details', $this->volume));

        $contribution = Contribution::where('user_id', $this->user->id)->sole();
        $this->assertSame(Volume::class, $contribution->model_type);
        $this->assertTrue($contribution->status->is(ContributionStatus::Pending));
        $this->assertSame(200, $this->volume->fresh()->page_count);
    }

    /**
     * An editor's change to a volume goes live.
     *
     * @return void
     */
    #[Test]
    public function an_editors_change_to_a_volume_goes_live(): void
    {
        $this->makeEditor();

        Livewire::test(VolumeEditForm::class, ['volume' => $this->volume])
            ->set('values.isbn', '978-4-08-872509-2')
            ->set('values.translations.en.title', 'Romance Dawn')
            ->set('values.translations.en.synopsis', 'A boy sets out to sea.')
            ->set('sourceURL', 'https://www.shueisha.co.jp/')
            ->call('save')
            ->assertHasNoErrors();

        $volume = Volume::withoutGlobalScopes()->with('translations')->find($this->volume->id);
        $this->assertSame('9784088725092', $volume->isbn);
        $this->assertSame('Romance Dawn', $volume->translations->firstWhere('locale', 'en')->title);
        $this->assertSame('A boy sets out to sea.', $volume->translations->firstWhere('locale', 'en')->synopsis);
    }

    /**
     * Volume numbers can't repeat within a manga, and ISBNs must be ISBN-13s.
     *
     * @return void
     */
    #[Test]
    public function volume_values_are_validated(): void
    {
        $this->actingAs($this->user);
        $other = Volume::factory()->for($this->manga)->create(['number' => 2])->fresh();
        $contributionCount = Contribution::count();

        Livewire::test(VolumeEditForm::class, ['volume' => $other])
            ->set('values.number', 1)
            ->set('values.isbn', '12345')
            ->set('sourceURL', 'https://www.shueisha.co.jp/')
            ->call('save')
            ->assertHasErrors(['values.number', 'values.isbn']);

        $this->assertSame($contributionCount, Contribution::count());
    }

    /**
     * A new chapter of a volume starts after the last one and is created once an editor submits it.
     *
     * @return void
     */
    #[Test]
    public function an_editor_can_add_a_chapter_to_a_volume(): void
    {
        $this->makeEditor();

        Livewire::test(ChapterEditForm::class, ['manga' => $this->manga, 'volume' => $this->volume])
            ->assertSet('values.number', 2)
            ->assertSet('values.volume_id', $this->volume->id)
            ->set('values.translations.en.title', 'The Next One')
            ->set('values.translations.en.synopsis', 'The crew meets a clown.')
            ->set('sourceURL', 'https://www.shueisha.co.jp/')
            ->call('save')
            ->assertHasNoErrors();

        $chapter = Chapter::withoutGlobalScopes()->with('translations')->where('number', 2)->sole();
        $this->assertSame($this->volume->id, $chapter->volume_id);
        $this->assertSame($this->manga->id, $chapter->manga_id);
        $this->assertSame('The Next One', $chapter->translations->firstWhere('locale', 'en')->title);
        $this->assertSame('The crew meets a clown.', $chapter->translations->firstWhere('locale', 'en')->synopsis);
        $this->assertGreaterThan(Chapter::withoutGlobalScopes()->where('number', 1)->value('sort_index'), $chapter->sort_index);
    }

    /**
     * A new chapter of an earlier volume goes right after that volume's last chapter.
     *
     * @return void
     */
    #[Test]
    public function a_new_chapter_of_an_earlier_volume_goes_after_its_last_chapter(): void
    {
        $this->actingAs($this->user);
        $secondVolume = Volume::factory()->for($this->manga)->create(['number' => 2]);
        $nextChapter = Chapter::factory()->for($this->manga)->for($secondVolume)->create(['number' => 5]);
        $lastSortIndex = Chapter::withoutGlobalScopes()->where('number', 1)->value('sort_index');

        $component = Livewire::test(ChapterEditForm::class, ['manga' => $this->manga, 'volume' => $this->volume])
            ->assertSet('values.number', 2)
            ->assertSet('values.volume_id', $this->volume->id);

        $sortIndex = (int) $component->get('values.sort_index');
        $this->assertGreaterThan($lastSortIndex, $sortIndex);
        $this->assertLessThan($nextChapter->sort_index, $sortIndex);

        Chapter::factory()->for($this->manga)->create(['number' => 2]);
        session()->flush(); // Drop the draft the first form kept.

        Livewire::test(ChapterEditForm::class, ['manga' => $this->manga, 'volume' => $this->volume])
            ->assertSet('values.number', '');
    }

    /**
     * A chapter can only go in a volume of its own manga.
     *
     * @return void
     */
    #[Test]
    public function a_chapter_only_goes_in_its_own_mangas_volume(): void
    {
        $this->actingAs($this->user);
        $chapter = Chapter::withoutGlobalScopes()->sole();
        $otherVolume = Volume::factory()->create();

        Livewire::test(ChapterEditForm::class, ['chapter' => $chapter])
            ->set('values.volume_id', $otherVolume->id)
            ->set('sourceURL', 'https://www.shueisha.co.jp/')
            ->call('save')
            ->assertHasErrors(['values.volume_id']);
    }

    /**
     * The manga form lists the volumes and the chapters not in one.
     *
     * @return void
     */
    #[Test]
    public function the_manga_form_lists_volumes_and_loose_chapters(): void
    {
        $this->actingAs($this->user);
        Chapter::factory()->for($this->manga)->create(['number' => 2, 'title' => 'Loose Chapter']);

        $children = Livewire::test(MangaEditForm::class, ['manga' => $this->manga])->instance()->children();

        $this->assertSame(['First Volume', 'Loose Chapter'], array_column($children['items'], 'label'));
        $this->assertSame(route('manga.volumes.create', $this->manga), $children['newURL']);
    }

    /**
     * Contributions name the volume and the manga it belongs to.
     *
     * @return void
     */
    #[Test]
    public function contributions_name_the_volume_and_its_manga(): void
    {
        $this->actingAs($this->user);

        Livewire::test(VolumeEditForm::class, ['volume' => $this->volume])
            ->set('values.page_count', 212)
            ->set('sourceURL', 'https://www.shueisha.co.jp/')
            ->call('save');

        $contributions = Contribution::where('user_id', $this->user->id)->with(['fieldChanges.contribution'])->get();
        $formatter = ContributionFormatter::forContributions($contributions);
        $contribution = $contributions->sole();

        $this->assertSame($this->manga->title . ' · Volume 1', $formatter->entryName($contribution));
        $this->assertSame(route('volumes.details', $this->volume), $formatter->titleUrl($contribution));
    }

    /**
     * The edit pages answer.
     *
     * @return void
     */
    #[Test]
    public function the_edit_pages_answer(): void
    {
        $this->actingAs($this->user);
        $chapter = Chapter::withoutGlobalScopes()->sole();

        $this->get(route('volumes.edit', $this->volume))->assertOk();
        $this->get(route('chapters.edit', $chapter))->assertOk();
        $this->get(route('manga.volumes.create', $this->manga))->assertOk();
        $this->get(route('manga.chapters.create', $this->manga))->assertOk();
        $this->get(route('volumes.chapters.create', $this->volume))->assertOk();
    }

    /**
     * Volume number uniqueness validates against the submitted kind, not the old one.
     *
     * @return void
     */
    #[Test]
    public function volume_uniqueness_uses_the_submitted_kind(): void
    {
        $this->makeEditor();

        Livewire::test(VolumeEditForm::class, ['manga' => $this->manga])
            ->set('values.kind', \App\Enums\VolumeKind::Special)
            ->set('values.number', 1)
            ->set('values.sort_index', 20)
            ->set('sourceURL', 'https://www.shueisha.co.jp/')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(VolumeEditForm::class, ['manga' => $this->manga])
            ->set('values.kind', \App\Enums\VolumeKind::Special)
            ->set('values.number', 1)
            ->set('values.sort_index', 30)
            ->set('sourceURL', 'https://www.shueisha.co.jp/')
            ->call('save')
            ->assertHasErrors(['values.number']);
    }
}

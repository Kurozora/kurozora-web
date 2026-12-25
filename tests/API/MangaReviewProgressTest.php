<?php

namespace Tests\API;

use App\Enums\ReviewRecommendation;
use App\Enums\UserLibraryStatus;
use App\Models\MediaRating;
use App\Models\UserLibrary;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestManga;
use Tests\Traits\ProvidesTestUser;

class MangaReviewProgressTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestUser, ProvidesTestManga;

    /**
     * Keep the manga visible to the test user.
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->manga->update(['tv_rating_id' => 2]);
    }

    /**
     * A manga review remembers the chapter the reader was on.
     *
     * @return void
     */
    #[Test]
    public function a_manga_review_remembers_the_chapter_the_reader_was_on(): void
    {
        $this->user->track($this->manga, UserLibraryStatus::InProgress());
        UserLibrary::query()->update(['chapters_read' => 41]);

        $response = $this->auth()->postJson(route('api.manga.rate', $this->manga->id), [
            'rating' => 4,
            'recommendation' => ReviewRecommendation::Recommended,
            'description' => 'The tournament arc finally pays off and every fight lands with real weight.',
        ]);

        $response->assertSuccessfulAPIResponse();
        $this->assertSame(41, MediaRating::withoutGlobalScopes()->sole()->progress);
    }

    /**
     * A manga review without a chapter keeps no progress.
     *
     * @return void
     */
    #[Test]
    public function a_manga_review_without_a_chapter_keeps_no_progress(): void
    {
        $this->user->track($this->manga, UserLibraryStatus::InProgress());

        $response = $this->auth()->postJson(route('api.manga.rate', $this->manga->id), [
            'rating' => 4,
            'recommendation' => ReviewRecommendation::Recommended,
            'description' => 'The tournament arc finally pays off and every fight lands with real weight.',
        ]);

        $response->assertSuccessfulAPIResponse();
        $this->assertNull(MediaRating::withoutGlobalScopes()->sole()->progress);
    }

    /**
     * Manga review and revision resources include chapter_count as progressTotal.
     *
     * @return void
     */
    #[Test]
    public function manga_review_and_revision_resources_include_progress_total(): void
    {
        $this->artisan('love:reaction-type-add --name=Helpful --mass=1');
        $this->artisan('love:reaction-type-add --name=Unhelpful --mass=-1');
        $this->manga->update(['chapter_count' => 120]);
        $this->user->track($this->manga, UserLibraryStatus::InProgress());
        UserLibrary::query()->update(['chapters_read' => 41]);

        $this->auth()->postJson(route('api.manga.rate', $this->manga->id), [
            'rating' => 4,
            'recommendation' => ReviewRecommendation::Recommended,
            'description' => 'The tournament arc finally pays off and every fight lands with real weight.',
        ])->assertSuccessfulAPIResponse();

        $rating = MediaRating::withoutGlobalScopes()->with('model')->sole();
        $request = \Illuminate\Http\Request::create('/');

        $basic = \App\Http\Resources\MediaRatingResourceBasic::make($rating)->toArray($request);
        $this->assertSame(120, $basic['attributes']['progressTotal']);

        $rating->revisions()->create([
            'rating' => 4,
            'description' => 'The tournament arc finally pays off and every fight lands with real weight.',
            'is_spoiler' => false,
            'recommendation' => ReviewRecommendation::Recommended,
            'progress' => 41,
            'written_at' => now()->subDay(),
        ]);

        $response = $this->auth()->getJson(route('api.reviews.revisions', $rating));
        $response->assertSuccessfulAPIResponse();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.attributes.progressTotal', 120);
    }
}

<?php

namespace Tests\API;

use App\Enums\ViewingSource;
use App\Services\MangaReadingService;
use App\Enums\ChapterKind;
use App\Enums\TitleType;
use App\Http\Resources\LiteratureResource;
use App\Models\APIClientToken;
use App\Models\Chapter;
use App\Models\Volume;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tests\Traits\ProvidesTestManga;
use Tests\Traits\ProvidesTestUser;

class MangaCatalogTest extends TestCase
{
    use DatabaseMigrations, ProvidesTestUser, ProvidesTestManga;

    /**
     * The manga's volumes.
     *
     * @var Volume[]
     */
    protected array $volumes = [];

    /**
     * The manga's chapters by number.
     *
     * @var Chapter[]
     */
    protected array $chapters = [];

    /**
     * Give the manga volumes of chapters 1–2 and 3–4, a deleted volume with chapter 5, and an unvolumed extra.
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->manga->update(['media_type_id' => TitleType::MangaManga, 'tv_rating_id' => 2, 'is_nsfw' => false]);

        foreach ([1, 2, 3] as $number) {
            $this->volumes[$number] = Volume::factory()->for($this->manga)->create(['number' => $number, 'title' => 'Volume Title ' . $number]);
        }

        foreach ([1 => 1, 2 => 1, 3 => 2, 4 => 2, 5 => 3] as $number => $volume) {
            $this->chapters[$number] = Chapter::factory()->for($this->manga)->for($this->volumes[$volume])->create(['number' => $number, 'title' => 'Chapter Title ' . $number]);
        }

        $this->chapters['extra'] = Chapter::factory()->for($this->manga)->create(['number' => null, 'kind' => ChapterKind::Extra]);
        $this->volumes[3]->delete();
    }

    /**
     * Send requests as an app that nobody signed in to.
     *
     * @return $this
     */
    protected function signedOut(): static
    {
        $apiClientToken = APIClientToken::factory()->create(['user_id' => $this->user->id]);

        return $this->withHeader('X-API-Key', $apiClientToken->token)
            ->withHeader('User-Agent', config('app.name') . '/' . config('app.version') . ' (' . $apiClientToken->identifier . '; build:9999; macOS 26) libcurl/' . curl_version()['version']);
    }

    /**
     * The volumes list in order without deleted ones, with what the reader read.
     *
     * @return void
     */
    #[Test]
    public function volumes_list_in_order_with_what_the_reader_read(): void
    {
        app(MangaReadingService::class)->markVolumesRead($this->user, [$this->volumes[1]->id], ViewingSource::Manual());

        $response = $this->auth()->getJson(route('api.manga.volumes', $this->manga->id));

        $response->assertSuccessfulAPIResponse();
        $data = $response->json('data');
        $this->assertSame([$this->volumes[1]->public_id, $this->volumes[2]->public_id], array_column($data, 'id'));
        $this->assertSame('volumes', $data[0]['type']);
        $this->assertSame('Volume Title 1', $data[0]['attributes']['title']);
        $this->assertSame(2, $data[0]['attributes']['chapterCount']);
        $this->assertTrue($data[0]['attributes']['isRead']);
        $this->assertFalse($data[1]['attributes']['isRead']);
        $this->assertSame((string) $this->manga->id, $data[0]['relationships']['literature']['data'][0]['id']);
    }

    /**
     * Without a library entry, nothing is read; signed out, the question isn't asked.
     *
     * @return void
     */
    #[Test]
    public function read_state_needs_a_library_entry(): void
    {
        $this->auth()->getJson(route('api.manga.volumes', $this->manga->id))
            ->assertJsonPath('data.0.attributes.isRead', null);
    }

    /**
     * Signed out, read state isn't part of the answer.
     *
     * @return void
     */
    #[Test]
    public function signed_out_there_is_no_read_state(): void
    {
        $response = $this->signedOut()->getJson(route('api.manga.volumes', $this->manga->id));

        $response->assertSuccessfulAPIResponse();
        $this->assertArrayNotHasKey('isRead', $response->json('data.0.attributes'));
    }

    /**
     * The chapters list in order, and a deleted volume's chapters show without a volume.
     *
     * @return void
     */
    #[Test]
    public function chapters_list_in_order(): void
    {
        $response = $this->signedOut()->getJson(route('api.manga.chapters', $this->manga->id));

        $response->assertSuccessfulAPIResponse();
        $data = $response->json('data');
        $this->assertEquals([1, 2, 3, 4, 5, null], array_column(array_column($data, 'attributes'), 'number'));
        $this->assertSame($this->volumes[1]->public_id, $data[0]['relationships']['volume']['data'][0]['id']);
        $this->assertSame([], $data[4]['relationships']['volume']['data']);
        $this->assertSame('Extra', $data[5]['attributes']['kind']);

        $unvolumed = $this->getJson(route('api.manga.chapters', [$this->manga->id, 'unvolumed' => 1]))->json('data');
        $this->assertSame([$this->chapters[5]->public_id, $this->chapters['extra']->public_id], array_column($unvolumed, 'id'));
    }

    /**
     * The chapters page through.
     *
     * @return void
     */
    #[Test]
    public function chapters_page_through(): void
    {
        $first = $this->signedOut()->getJson(route('api.manga.chapters', [$this->manga->id, 'limit' => 4]))->json();

        $this->assertCount(4, $first['data']);
        $this->assertNotNull($first['next']);

        $second = $this->getJson($first['next'])->json();
        $this->assertSame([$this->chapters[5]->public_id, $this->chapters['extra']->public_id], array_column($second['data'], 'id'));
        $this->assertNull($second['next']);
    }

    /**
     * A volume, its chapters and a chapter have their own endpoints.
     *
     * @return void
     */
    #[Test]
    public function a_volume_and_a_chapter_have_their_own_endpoints(): void
    {
        $this->volumes[2]->update(['synopsis' => 'The crew grows.']);
        $this->chapters[3]->update(['synopsis' => 'A new port.']);

        $this->signedOut()->getJson(route('api.volumes.details', $this->volumes[2]))
            ->assertOk()
            ->assertJsonPath('data.0.attributes.label', 'Volume 2')
            ->assertJsonPath('data.0.attributes.synopsis', 'The crew grows.');

        $chapters = $this->getJson(route('api.volumes.chapters', $this->volumes[2]))->json('data');
        $this->assertSame([$this->chapters[3]->public_id, $this->chapters[4]->public_id], array_column($chapters, 'id'));

        $this->getJson(route('api.chapters.details', $this->chapters[3]))
            ->assertOk()
            ->assertJsonPath('data.0.attributes.title', 'Chapter Title 3')
            ->assertJsonPath('data.0.attributes.synopsis', 'A new port.')
            ->assertJsonPath('data.0.relationships.volume.data.0.id', $this->volumes[2]->public_id);
    }

    /**
     * A deleted volume isn't found.
     *
     * @return void
     */
    #[Test]
    public function a_deleted_volume_is_not_found(): void
    {
        $this->signedOut()->getJson(route('api.volumes.details', $this->volumes[3]))->assertNotFound();
    }

    /**
     * The manga includes its volumes on request.
     *
     * @return void
     */
    #[Test]
    public function the_manga_includes_its_volumes(): void
    {
        // The manga endpoint records views with SQL that SQLite doesn't run, so this asks the resource itself.
        $request = Request::create('/', 'GET', ['include' => 'volumes']);
        $resource = LiteratureResource::make($this->manga->fresh())->toArray($request);

        $this->assertSame([$this->volumes[1]->public_id, $this->volumes[2]->public_id], array_column(json_decode(json_encode($resource['relationships']['volumes']['data']), true), 'id'));
    }

    /**
     * Unvolumed pagination keeps its filter and limit on the next page.
     *
     * @return void
     */
    #[Test]
    public function unvolumed_chapters_pagination_keeps_filter_and_limit(): void
    {
        $extra = Chapter::factory()->for($this->manga)->create(['number' => 10, 'volume_id' => null]);

        $first = $this->signedOut()->getJson(route('api.manga.chapters', [
            $this->manga->id,
            'unvolumed' => 1,
            'limit' => 2,
        ]))->json();

        $this->assertCount(2, $first['data']);
        $this->assertNotNull($first['next']);

        $second = $this->getJson($first['next'])->json();
        $this->assertSame([$extra->public_id], array_column($second['data'], 'id'));
        $this->assertNull($second['next']);
    }

    /**
     * List endpoints and include=volumes respect the viewer's TV rating.
     *
     * @return void
     */
    #[Test]
    public function catalog_lists_and_volume_include_respect_tv_rating(): void
    {
        $this->user->update(['tv_rating' => 2]);
        $r18Volume = Volume::factory()->for($this->manga)->create(['number' => 99, 'tv_rating_id' => 4, 'is_nsfw' => true]);
        $r18Chapter = Chapter::factory()->for($this->manga)->create(['number' => 99, 'volume_id' => $this->volumes[1]->id, 'tv_rating_id' => 4, 'is_nsfw' => true]);

        $volumes = $this->auth()->getJson(route('api.manga.volumes', $this->manga->id))->json('data');
        $this->assertNotContains($r18Volume->public_id, array_column($volumes, 'id'));
        $vol1 = collect($volumes)->firstWhere('id', $this->volumes[1]->public_id);
        $this->assertSame(2, $vol1['attributes']['chapterCount']);

        $chapters = $this->auth()->getJson(route('api.manga.chapters', $this->manga->id))->json('data');
        $this->assertNotContains($r18Chapter->public_id, array_column($chapters, 'id'));

        $request = Request::create('/', 'GET', ['include' => 'volumes']);
        $request->attributes->set('tvRating', 2);
        $resource = LiteratureResource::make($this->manga->fresh())->toArray($request);
        $this->assertNotContains($r18Volume->public_id, array_column(json_decode(json_encode($resource['relationships']['volumes']['data']), true), 'id'));
    }
}

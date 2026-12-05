<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserLibraryKind;
use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Game;
use App\Models\Language;
use App\Models\Manga;
use App\Models\MediaCast;
use App\Traits\Controller\ResolvesTitle;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class TitleCastController extends Controller
{
    use ResolvesTitle;

    /**
     * Show the cast of a title.
     *
     * @param Request    $request
     * @param Anime|null $anime
     * @param Manga|null $manga
     * @param Game|null  $game
     *
     * @return Application|Factory|View
     */
    public function index(Request $request, ?Anime $anime = null, ?Manga $manga = null, ?Game $game = null): Application|Factory|View
    {
        $kind = $this->kind($request);
        $title = $this->title($request, $anime, $manga, $game)
            ->loadMissing(['media', 'translation']);

        $castLanguages = $kind === UserLibraryKind::Manga ? collect() : $title->castLanguages()->get();
        $castLanguage = $castLanguages->firstWhere('code', '=', $request->string('language')->toString()) ?? $castLanguages->first();
        $cast = $kind === UserLibraryKind::Manga ? $title->cast() : $title->castIn($castLanguage);

        $eagerLoads = match ($kind) {
            UserLibraryKind::Manga => [
                'character' => function ($query) {
                    $query->with(['media', 'translation']);
                },
                'castRole',
            ],
            default => [
                'person' => function ($query) {
                    $query->with(['media']);
                },
                'character' => function ($query) {
                    $query->with(['media', 'translation']);
                },
                'castRole',
                'language',
            ],
        };

        return view('title.cast', $this->titleViewData($kind, $title) + [
            'cast' => $cast->with($eagerLoads)
                ->paginate(25)
                ->withQueryString(),
            'castLanguages' => $castLanguages,
            'castLanguage' => $castLanguage,
            'canonicalUrl' => match ($kind) {
                UserLibraryKind::Anime => route('anime.cast', $title),
                UserLibraryKind::Manga => route('manga.cast', $title),
                UserLibraryKind::Game => route('games.cast', $title),
            },
            'pageTitle' => match ($kind) {
                UserLibraryKind::Manga => __(':x Characters', ['x' => $title->title]),
                default => __(':x Cast & Voice Actors', ['x' => $title->title]),
            },
            'metaDescription' => $this->metaDescription($kind, $title),
        ]);
    }

    /**
     * The meta description of a title's cast page.
     *
     * @param int              $kind
     * @param Anime|Manga|Game $title
     *
     * @return string
     */
    protected function metaDescription(int $kind, Anime|Manga|Game $title): string
    {
        $characterViewCount = Character::withoutGlobalScopes()
            ->select('view_count')
            ->whereColumn(Character::TABLE_NAME . '.id', Casting::TABLE_NAME . '.character_id');

        if ($kind === UserLibraryKind::Manga) {
            $characterNames = $this->nameList($title->cast()
                ->join(Casting::TABLE_NAME, Casting::TABLE_NAME . '.id', '=', MediaCast::TABLE_NAME . '.casting_id')
                ->select(MediaCast::TABLE_NAME . '.*')
                ->with(['character.translation'])
                ->orderBy('cast_role_id')
                ->orderByDesc($characterViewCount)
                ->limit(self::META_NAME_LIMIT + 1)
                ->get()
                ->map(fn (MediaCast $castEntry) => $castEntry->character?->name));

            return $characterNames === ''
                ? __('Discover all cast of :x only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $title->title, 'y' => config('app.name')])
                : __('The characters of :x include :y. See every character on :app.', ['x' => $title->title, 'y' => $characterNames, 'app' => config('app.name')]);
        }

        $originLanguageID = Language::where('code', '=', origin_language($title->country_id))
            ->value('id');
        $castNames = $this->nameList($title->cast()
            ->join(Casting::TABLE_NAME, Casting::TABLE_NAME . '.id', '=', MediaCast::TABLE_NAME . '.casting_id')
            ->select(MediaCast::TABLE_NAME . '.*')
            ->with(['person', 'character.translation'])
            ->whereNotNull(Casting::TABLE_NAME . '.person_id')
            ->when($originLanguageID, function ($query, $originLanguageID) {
                $query->orderByRaw(Casting::TABLE_NAME . '.language_id = ? desc', [$originLanguageID]);
            })
            ->orderBy('cast_role_id')
            ->orderByDesc($characterViewCount)
            ->limit(25)
            ->get()
            ->unique(fn (MediaCast $castEntry) => $castEntry->character?->id)
            ->map(function (MediaCast $castEntry) {
                if ($castEntry->person === null || $castEntry->character === null) {
                    return null;
                }

                return __(':x as :y', ['x' => $castEntry->person->natural_name, 'y' => $castEntry->character->name]);
            }));

        return $castNames === ''
            ? __('Discover all cast of :x only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $title->title, 'y' => config('app.name')])
            : __('The cast of :x includes :y. See every character and voice actor on :app.', ['x' => $title->title, 'y' => $castNames, 'app' => config('app.name')]);
    }
}

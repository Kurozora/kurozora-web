<?php

namespace App\Support;

use App\Enums\UserLibraryKind;
use App\Models\LiveAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ClientKinds
{
    /**
     * The header listing the library kinds a client can show.
     *
     * @var string
     */
    const string HEADER = 'X-Library-Kinds';

    /**
     * The kinds of a client that doesn't list any.
     *
     * @var int[]
     */
    const array DEFAULT_KINDS = [UserLibraryKind::Anime, UserLibraryKind::Manga, UserLibraryKind::Game];

    /**
     * The library kinds the client of the request can show.
     *
     * @param Request|null $request
     *
     * @return int[]
     */
    public static function of(?Request $request = null): array
    {
        $request ??= request();

        if (!$request->routeIs('api.*')) {
            return UserLibraryKind::getValues();
        }

        $header = $request->header(self::HEADER);

        if (blank($header)) {
            return self::DEFAULT_KINDS;
        }

        return array_values(array_intersect(
            UserLibraryKind::getValues(),
            array_map(intval(...), array_filter(array_map(trim(...), explode(',', $header)), is_numeric(...)))
        ));
    }

    /**
     * Whether the client of the request can show the given kind.
     *
     * @param int          $kind
     * @param Request|null $request
     *
     * @return bool
     */
    public static function includes(int $kind, ?Request $request = null): bool
    {
        return in_array($kind, self::of($request), true);
    }

    /**
     * Whether the client of the request can show live action titles.
     *
     * @param Request|null $request
     *
     * @return bool
     */
    public static function includesLiveAction(?Request $request = null): bool
    {
        return self::includes(UserLibraryKind::LiveAction, $request);
    }

    /**
     * Whether the client of the request can show the given record.
     *
     * @param Model|null $record
     *
     * @return bool
     */
    public static function canShow(?Model $record): bool
    {
        return !$record instanceof LiveAction || self::includesLiveAction();
    }
}

<?php

namespace App\Support;

use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use Illuminate\Http\Request;

/**
 * Where the browser left off in its libraries.
 */
final class LibraryPlace
{
    /**
     * The name of the cookie that keeps the last library and the last status of each library.
     *
     * @var string COOKIE_NAME
     */
    const string COOKIE_NAME = 'library_place';

    /**
     * The name of the header with the page each status was left at.
     *
     * @var string PAGES_HEADER_NAME
     */
    const string PAGES_HEADER_NAME = 'X-Library-Pages';

    /**
     * The kind of the last library.
     *
     * @var int $kind
     */
    public int $kind = UserLibraryKind::Anime;

    /**
     * The last status of each library.
     *
     * @var int[] $statuses
     */
    protected array $statuses = [];

    /**
     * The page each status was left at.
     *
     * @var int[] $pages
     */
    protected array $pages = [];

    /**
     * The place the browser sends along with a request.
     *
     * @param Request $request
     *
     * @return self
     */
    public static function fromRequest(Request $request): self
    {
        $place = new self;
        $cookie = $request->cookie(self::COOKIE_NAME);

        if (is_string($cookie) && preg_match('/^(\d)((?:\.\d:\d)*)$/', $cookie, $matches)) {
            $kind = (int) $matches[1];

            $place->kind = UserLibraryKind::hasValue($kind) ? $kind : $place->kind;
            $place->statuses = self::numbers($matches[2], '.');
        }

        $place->pages = self::numbers($request->header(self::PAGES_HEADER_NAME, ''), ',');

        return $place;
    }

    /**
     * The last status of a library.
     *
     * @param int $kind
     *
     * @return UserLibraryStatus
     */
    public function status(int $kind): UserLibraryStatus
    {
        $status = $this->statuses[$kind] ?? null;

        return UserLibraryStatus::hasValue($status)
            ? UserLibraryStatus::fromValue($status)
            : UserLibraryStatus::InProgress();
    }

    /**
     * The page a status was left at.
     *
     * @param int $status
     *
     * @return int
     */
    public function page(int $status): int
    {
        return max(1, $this->pages[$status] ?? 1);
    }

    /**
     * The numbers in a list by their keys.
     *
     * @param string $list
     * @param string $separator
     *
     * @return int[]
     */
    protected static function numbers(string $list, string $separator): array
    {
        $separator = preg_quote($separator, '/');

        preg_match_all("/(?:^|$separator)(\d):(\d{1,5})(?=$separator|$)/", $list, $matches);

        return array_map(intval(...), array_combine($matches[1], $matches[2]));
    }
}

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

            preg_match_all('/\.(\d):(\d)/', $matches[2], $statuses);
            $place->statuses = array_map(intval(...), array_combine($statuses[1], $statuses[2]));
        }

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
}

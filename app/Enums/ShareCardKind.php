<?php

namespace App\Enums;

use App\Models\Season;
use BenSampo\Enum\Enum;
use Illuminate\Database\Eloquent\Model;

/**
 * @method static ShareCardKind Anime()
 * @method static ShareCardKind Manga()
 * @method static ShareCardKind Game()
 * @method static ShareCardKind Character()
 * @method static ShareCardKind Person()
 * @method static ShareCardKind Studio()
 * @method static ShareCardKind User()
 * @method static ShareCardKind Song()
 * @method static ShareCardKind Episode()
 * @method static ShareCardKind Season()
 */
final class ShareCardKind extends Enum
{
    const int Anime = SidebarPinKind::Anime;
    const int Manga = SidebarPinKind::Manga;
    const int Game = SidebarPinKind::Game;
    const int Character = SidebarPinKind::Character;
    const int Person = SidebarPinKind::Person;
    const int Studio = SidebarPinKind::Studio;
    const int User = SidebarPinKind::User;
    const int Song = SidebarPinKind::Song;
    const int Episode = SidebarPinKind::Episode;
    const int Season = 13;

    /**
     * Returns the page with the given key.
     *
     * @param string $key
     *
     * @return Model
     */
    public function find(string $key): Model
    {
        if ($this->value === self::Season) {
            return Season::where('public_id', '=', $key)->firstOrFail();
        }

        $pinKind = SidebarPinKind::fromValue($this->value);

        return $pinKind->modelClass()::where($pinKind->keyColumn(), '=', $key)->firstOrFail();
    }
}

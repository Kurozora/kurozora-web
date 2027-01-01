<?php

namespace App\Support;

use App\Enums\StickerEffect;
use App\Models\User;
use App\Models\UserGlyph;

class GlyphPreferences
{
    /**
     * The user's favorites and the effects they last gave their stickers.
     *
     * @param User $user
     *
     * @return array
     */
    public static function of(User $user): array
    {
        $glyphs = UserGlyph::select(['token', 'effect', 'favorited_at'])
            ->where('user_id', '=', $user->id)
            ->orderByDesc('favorited_at')
            ->get();

        return [
            'favorites' => $glyphs->whereNotNull('favorited_at')
                ->pluck('token')
                ->all(),
            'effects' => $glyphs->reject(fn (UserGlyph $glyph) => $glyph->effect->is(StickerEffect::Original))
                ->map(fn (UserGlyph $glyph) => ['token' => $glyph->token, 'effect' => $glyph->effect->name()])
                ->values()
                ->all(),
        ];
    }

    /**
     * Saves the given preferences of a sticker or emoji.
     *
     * @param User  $user
     * @param array $preferences
     *
     * @return array
     */
    public static function save(User $user, array $preferences): array
    {
        $glyph = UserGlyph::firstOrNew(['user_id' => $user->id, 'token' => $preferences['token']]);

        if (isset($preferences['isFavorite'])) {
            $glyph->favorited_at = $preferences['isFavorite'] ? $glyph->favorited_at ?? now() : null;
        }

        if (isset($preferences['effect'])) {
            $glyph->effect = StickerEffect::named($preferences['effect']);
        }

        $glyph->save();

        return static::of($user);
    }
}

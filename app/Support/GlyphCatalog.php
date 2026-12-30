<?php

namespace App\Support;

use App\Enums\EmojiPackType;
use App\Enums\StickerPackType;
use App\Models\Emoji;
use App\Models\EmojiPack;
use App\Models\Sticker;
use App\Models\StickerPack;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

class GlyphCatalog
{
    /**
     * The cache key of the catalog.
     */
    private const string CACHE_KEY = 'feed:glyph-catalog';

    /**
     * The stickers the given user can post.
     *
     * @param User|null $user
     *
     * @return array
     */
    public static function stickersFor(?User $user): array
    {
        return static::available(static::packs()['stickers'], fn () => $user?->stickerPacks()->pluck(StickerPack::TABLE_NAME . '.id')->all());
    }

    /**
     * The custom emoji the given user can post.
     *
     * @param User|null $user
     *
     * @return array
     */
    public static function emojiFor(?User $user): array
    {
        return static::available(static::packs()['emoji'], fn () => $user?->emojiPacks()->pluck(EmojiPack::TABLE_NAME . '.id')->all());
    }

    /**
     * The stickers and custom emoji matching the given tokens.
     *
     * @param array $tokens
     *
     * @return array
     */
    public static function find(array $tokens): array
    {
        $packs = static::packs();

        return collect([...$packs['stickers'], ...$packs['emoji']])
            ->flatMap(fn (array $pack) => $pack['glyphs'])
            ->whereIn('token', $tokens)
            ->keyBy('token')
            ->all();
    }

    /**
     * The stickers and custom emoji a text uses, by token.
     *
     * @param string|null $text
     *
     * @return array
     */
    public static function usedIn(?string $text): array
    {
        preg_match_all('/:([\w+\-]+):/', (string) $text, $matches);

        $tokens = array_unique($matches[1]);

        if ($tokens === []) {
            return [];
        }

        return array_map(
            fn (array $glyph) => Arr::only($glyph, ['url', 'alt', 'staticUrl']),
            static::find($tokens)
        );
    }

    /**
     * The stickers and custom emoji a text uses, for the API.
     *
     * @param string|null $text
     *
     * @return array
     */
    public static function attributesFor(?string $text): array
    {
        return collect(static::usedIn($text))
            ->map(fn (array $glyph, string $token) => ['token' => $token] + $glyph)
            ->values()
            ->all();
    }

    /**
     * The glyphs of the free packs and the packs the user owns.
     *
     * @param array    $packs
     * @param callable $ownedPackIDs
     *
     * @return array
     */
    private static function available(array $packs, callable $ownedPackIDs): array
    {
        $owned = collect($packs)->every('isFree') ? [] : ($ownedPackIDs() ?? []);

        return collect($packs)
            ->filter(fn (array $pack) => $pack['isFree'] || in_array($pack['id'], $owned))
            ->flatMap(fn (array $pack) => $pack['glyphs'])
            ->values()
            ->all();
    }

    /**
     * Every sticker and emoji pack.
     *
     * @return array
     */
    private static function packs(): array
    {
        return Cache::remember(static::CACHE_KEY, now()->addMinutes(10), fn () => [
            'stickers' => StickerPack::with('stickers.media')
                ->orderBy('sort_order')
                ->get()
                ->map(fn (StickerPack $pack) => [
                    'id' => $pack->id,
                    'isFree' => $pack->type->is(StickerPackType::Free),
                    'glyphs' => $pack->stickers->map(fn (Sticker $sticker) => static::glyph($pack, $sticker))->all(),
                ])
                ->all(),
            'emoji' => EmojiPack::with('emoji.media')
                ->orderBy('sort_order')
                ->get()
                ->map(fn (EmojiPack $pack) => [
                    'id' => $pack->id,
                    'isFree' => $pack->type->is(EmojiPackType::Free),
                    'glyphs' => $pack->emoji->map(fn (Emoji $emoji) => static::glyph($pack, $emoji))->all(),
                ])
                ->all(),
        ]);
    }

    /**
     * The client's representation of a sticker or emoji.
     *
     * @param StickerPack|EmojiPack $pack
     * @param Sticker|Emoji         $glyph
     *
     * @return array
     */
    private static function glyph(StickerPack|EmojiPack $pack, Sticker|Emoji $glyph): array
    {
        return [
            'token' => $pack->slug . '-' . $glyph->slug,
            'url' => $glyph->imageUrl(),
            'staticUrl' => $glyph->staticImageUrl(),
            'alt' => $glyph->accessibility_text,
            'tags' => $glyph->emoji_tags ?? [],
        ];
    }
}

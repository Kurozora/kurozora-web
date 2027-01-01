<?php

namespace App\Support;

use App\Enums\EmojiPackType;
use App\Enums\StickerEffect;
use App\Enums\StickerPackType;
use App\Models\Emoji;
use App\Models\EmojiPack;
use App\Models\Sticker;
use App\Models\StickerPack;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class GlyphCatalog
{
    /**
     * The cache key of the catalog.
     */
    private const string CACHE_KEY = 'feed:glyph-packs';

    /**
     * The ending of the name of a sticker attached as an image.
     */
    private const string LARGE_SUFFIX = 'large';

    /**
     * The pattern of a line with a sticker attached as an image.
     */
    const string LARGE_STICKER_PATTERN = '/^\h*:[\w+\-]+\+large:\h*$/m';

    /**
     * Every sticker, with those the user can't post.
     *
     * @return array
     */
    public static function stickers(): array
    {
        return collect(static::packs()['stickers'])
            ->flatMap(fn (array $pack) => $pack['glyphs'])
            ->all();
    }

    /**
     * The stickers the picker of the given user shows.
     *
     * @param User|null $user
     *
     * @return array
     */
    public static function stickersFor(?User $user): array
    {
        return static::available(static::packs()['stickers'], $user, fn () => $user?->stickerPacks()->pluck(StickerPack::TABLE_NAME . '.id')->all());
    }

    /**
     * The custom emoji the picker of the given user shows.
     *
     * @param User|null $user
     *
     * @return array
     */
    public static function emojiFor(?User $user): array
    {
        return static::available(static::packs()['emoji'], $user, fn () => $user?->emojiPacks()->pluck(EmojiPack::TABLE_NAME . '.id')->all());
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
     * The stickers and custom emoji a text uses, by the name written in the text.
     *
     * @param string|null $text
     *
     * @return array
     */
    public static function usedIn(?string $text): array
    {
        preg_match_all('/:([\w+\-]+):/', (string) $text, $matches);

        $names = array_unique($matches[1]);

        if ($names === []) {
            return [];
        }

        $glyphs = static::find(array_map(fn (string $name) => strtok($name, '+'), $names));

        return collect($names)
            ->mapWithKeys(fn (string $name) => [$name => static::written($name, $glyphs)])
            ->filter()
            ->all();
    }

    /**
     * The sticker or custom emoji with the effect and size in the given name.
     *
     * @param string $name
     * @param array  $glyphs
     *
     * @return array|null
     */
    private static function written(string $name, array $glyphs): ?array
    {
        $endings = explode('+', $name);
        $glyph = $glyphs[array_shift($endings)] ?? null;

        if ($glyph === null || ($endings !== [] && !$glyph['isSticker'])) {
            return null;
        }

        $isLarge = end($endings) === self::LARGE_SUFFIX;
        $effect = StickerEffect::named($endings[0] ?? '');
        $isShown = $effect !== null && !$effect->is(StickerEffect::Original) && ($isLarge || $effect->isInline());

        return Arr::except($glyph, ['token', 'tags']) + [
            'effect' => $isShown ? $effect->name() : null,
            'isLarge' => $isLarge,
        ];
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
     * What the subscription sheet says about premium stickers and emoji.
     *
     * @return array
     */
    public static function subscriptionSheet(): array
    {
        return [
            'title' => __('Premium Stickers'),
            'message' => __('Use premium stickers and emoji in your posts and comments.'),
            'tipJarEnabled' => true,
        ];
    }

    /**
     * Why the given user can't post a text with the stickers and emoji it uses.
     *
     * @param string|null $text
     * @param User|null   $user
     * @param string|null $previousText
     *
     * @return string|null
     */
    public static function refusal(?string $text, ?User $user, ?string $previousText = null): ?string
    {
        $glyphs = array_diff_key(static::mentionedIn($text), static::mentionedIn($previousText));

        if ($glyphs === []) {
            return null;
        }

        $usableTokens = collect([...static::stickersFor($user), ...static::emojiFor($user)])
            ->where('isLocked', '=', false)
            ->pluck('token')
            ->all();
        $refusedGlyph = collect($glyphs)->except($usableTokens)->first();

        if ($refusedGlyph === null) {
            return null;
        }

        return $refusedGlyph['isPremium']
            ? __('“:x” is premium. Get Kurozora+ to use it.', ['x' => $refusedGlyph['name']])
            : __('You haven’t unlocked “:x” yet.', ['x' => $refusedGlyph['name']]);
    }

    /**
     * The stickers and custom emoji named in a text.
     *
     * @param string|null $text
     *
     * @return array
     */
    private static function mentionedIn(?string $text): array
    {
        preg_match_all('/:([\w\-]+)(?:\+[\w+\-]+)?:/', (string) $text, $matches);

        return $matches[1] === [] ? [] : static::find($matches[1]);
    }

    /**
     * The glyphs the user can post and the premium ones they can't.
     *
     * @param array     $packs
     * @param User|null $user
     * @param callable  $ownedPackIDs
     *
     * @return array
     */
    private static function available(array $packs, ?User $user, callable $ownedPackIDs): array
    {
        $owned = collect($packs)->every('isFree') ? [] : ($ownedPackIDs() ?? []);
        $hasPremium = $user?->is_subscribed || $user?->is_pro;

        return collect($packs)
            ->map(fn (array $pack) => $pack + [
                'isLocked' => !$pack['isFree'] && !($pack['isPremium'] && $hasPremium) && !in_array($pack['id'], $owned),
            ])
            ->filter(fn (array $pack) => !$pack['isLocked'] || $pack['isPremium'])
            ->sortBy('isLocked')
            ->flatMap(fn (array $pack) => array_map(fn (array $glyph) => $glyph + ['isLocked' => $pack['isLocked']], $pack['glyphs']))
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
                    'isPremium' => $pack->type->is(StickerPackType::Purchasable),
                    'glyphs' => $pack->stickers->map(fn (Sticker $sticker) => static::glyph($pack, $sticker))->all(),
                ])
                ->all(),
            'emoji' => EmojiPack::with('emoji.media')
                ->orderBy('sort_order')
                ->get()
                ->map(fn (EmojiPack $pack) => [
                    'id' => $pack->id,
                    'isFree' => $pack->type->is(EmojiPackType::Free),
                    'isPremium' => $pack->type->is(EmojiPackType::Purchasable),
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
            'name' => Str::headline($glyph->slug),
            'packName' => $pack->name,
            'isSticker' => $glyph instanceof Sticker,
            'isPremium' => $pack->type->value === StickerPackType::Purchasable,
        ];
    }
}

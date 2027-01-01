<?php

namespace App\Models;

use App\Enums\DiscordActivityName;
use App\Enums\DiscordPresenceImage;
use App\Enums\KTheme;
use App\Enums\RatingStyle;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class UserSetting extends KModel
{
    // Table name
    const string TABLE_NAME = 'user_settings';
    protected $table = self::TABLE_NAME;

    /**
     * The theme store target that picks the theme of a profile.
     *
     * @var string
     */
    const string PROFILE_THEME_TARGET = 'profile';

    /**
     * The settings of a new account.
     *
     * @var array
     */
    protected $attributes = [
        'scrobble_threshold' => 90,
        'discord_rich_presence_enabled' => true,
        'discord_presence_image' => DiscordPresenceImage::Poster,
        'discord_activity_name' => DiscordActivityName::Title,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'rating_style' => RatingStyle::class,
            'completes_titles' => 'boolean',
            'discord_rich_presence_enabled' => 'boolean',
            'episode_posts_prompt_enabled' => 'boolean',
            'danmaku_enabled' => 'boolean',
            'sidebar_pins' => 'array',
            'library_cards' => 'array',
        ];
    }

    /**
     * The user the settings belong to.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The Discord account connected by the user the settings belong to.
     *
     * @return HasOne
     */
    public function discordConnection(): HasOne
    {
        return $this->hasOne(DiscordConnection::class, 'user_id', 'user_id');
    }

    /**
     * The look of the comments that cross a video.
     *
     * @return array<string, int>
     */
    public function danmakuLook(): array
    {
        return [
            'size' => (int) ($this->danmaku_size ?? 100),
            'speed' => (int) ($this->danmaku_speed ?? 100),
            'opacity' => (int) ($this->danmaku_opacity ?? 100),
        ];
    }

    /**
     * The identifier a profile stores for the given theme.
     *
     * @param string $theme
     * @param User   $user
     *
     * @return string|null
     */
    public static function profileThemeIdentifierFrom(string $theme, User $user): ?string
    {
        if (!str_starts_with($theme, UserAppTheme::IDENTIFIER_PREFIX)) {
            return LibraryEmbed::themeIdentifierFrom($theme);
        }

        $userAppTheme = $user->customAppThemes()
            ->whereKey(substr($theme, strlen(UserAppTheme::IDENTIFIER_PREFIX)))
            ->first();

        return $userAppTheme?->identifier();
    }

    /**
     * Whether only pro and subscribed users can pick the given theme.
     *
     * @param string $theme
     *
     * @return bool
     */
    public static function isPremiumProfileTheme(string $theme): bool
    {
        return str_starts_with($theme, UserAppTheme::IDENTIFIER_PREFIX) || LibraryEmbed::isPremiumTheme($theme);
    }

    /**
     * The theme other people see on the user's profile.
     *
     * @return UserAppTheme|null
     */
    public function profileTheme(): ?UserAppTheme
    {
        $theme = $this->profile_theme;

        return match (true) {
            $theme === null => null,
            str_starts_with($theme, UserAppTheme::IDENTIFIER_PREFIX) => UserAppTheme::where('user_id', '=', $this->user_id)
                ->find(substr($theme, strlen(UserAppTheme::IDENTIFIER_PREFIX))),
            ctype_digit($theme) => AppTheme::find($theme)?->toUserAppTheme(),
            KTheme::hasValue($theme) => KTheme::fromValue($theme)->toUserAppTheme(),
            default => null,
        };
    }
}

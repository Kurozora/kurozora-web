<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static FeedMessageReplyPermission Everyone()
 * @method static FeedMessageReplyPermission Following()
 * @method static FeedMessageReplyPermission FollowingNetwork()
 * @method static FeedMessageReplyPermission Mentioned()
 * @method static FeedMessageReplyPermission Verified()
 */
final class FeedMessageReplyPermission extends Enum
{
    const int Everyone         = 0;
    const int Following        = 1;
    const int FollowingNetwork = 2;
    const int Mentioned        = 3;
    const int Verified         = 4;

    /**
     * Returns the localized name of the permission.
     *
     * @return string
     */
    public function title(): string
    {
        return match ($this->value) {
            self::Following => __('Accounts you follow'),
            self::FollowingNetwork => __('Accounts you follow and who they follow'),
            self::Mentioned => __('Only accounts you mention'),
            self::Verified => __('Verified accounts'),
            default => __('Everyone'),
        };
    }

    /**
     * Returns the localized sentence that says who can reply.
     *
     * @return string
     */
    public function summary(): string
    {
        return match ($this->value) {
            self::Following => __('Accounts you follow can reply'),
            self::FollowingNetwork => __('Accounts you follow and who they follow can reply'),
            self::Mentioned => __('Only accounts you mention can reply'),
            self::Verified => __('Verified accounts can reply'),
            default => __('Everyone can reply'),
        };
    }

    /**
     * Returns the localized sentence that tells other people who can reply.
     *
     * @return string
     */
    public function audienceSummary(): string
    {
        return match ($this->value) {
            self::Following => __('Accounts the author follows can reply'),
            self::FollowingNetwork => __('Accounts the author follows and who they follow can reply'),
            self::Mentioned => __('Only accounts the author mentions can reply'),
            default => $this->summary(),
        };
    }

    /**
     * Returns the name of the permission's symbol.
     *
     * @return string
     */
    public function symbol(): string
    {
        return match ($this->value) {
            self::Following, self::FollowingNetwork => 'person_fill',
            self::Mentioned => 'at',
            self::Verified => 'checkmark_seal_fill',
            default => 'globe',
        };
    }
}

<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ContributorTier Newcomer()
 * @method static ContributorTier Contributor()
 * @method static ContributorTier Trusted()
 */
final class ContributorTier extends Enum
{
    const int Newcomer    = 0;
    const int Contributor = 1;
    const int Trusted     = 2;

    /**
     * The number of uploaded images someone in the tier can hold before sending them.
     *
     * @return int
     */
    public function uploadCap(): int
    {
        return match ($this->value) {
            self::Newcomer => 10,
            self::Contributor => 20,
            default => 30,
        };
    }

    /**
     * The number of changes someone in the tier can have waiting for review at once.
     *
     * @return int|null
     */
    public function pendingCap(): ?int
    {
        return match ($this->value) {
            self::Newcomer => 25,
            self::Contributor => 100,
            default => null,
        };
    }

    /**
     * The highest risk of a change that goes live without review.
     *
     * @return int|null
     */
    public function maxLiveRisk(): ?int
    {
        return match ($this->value) {
            self::Contributor => ContributionRisk::Low,
            self::Trusted => ContributionRisk::Medium,
            default => null,
        };
    }

    /**
     * The age in days an account needs to hold the tier.
     *
     * @return int
     */
    public function minimumAccountDays(): int
    {
        return match ($this->value) {
            self::Contributor => 14,
            self::Trusted => 30,
            default => 0,
        };
    }

    /**
     * The number of approved changes needed to reach the tier.
     *
     * @return int
     */
    public function minimumAcceptedChanges(): int
    {
        return match ($this->value) {
            self::Contributor => 10,
            self::Trusted => 100,
            default => 0,
        };
    }

    /**
     * What changes the tier lets people make.
     *
     * @return string
     */
    public function summary(): string
    {
        return match ($this->value) {
            self::Contributor => __('Descriptions, taglines, and other names go live right away, and you can review other people’s changes.'),
            self::Trusted => __('Titles, dates, schedules, and details go live right away too.'),
            default => __('Every change is reviewed by staff.'),
        };
    }

    /**
     * What the tier asks for.
     *
     * @return string|null
     */
    public function requirement(): ?string
    {
        if ($this->value === self::Newcomer) {
            return null;
        }

        return __(':count accepted changes and an account :days days old.', ['count' => $this->minimumAcceptedChanges(), 'days' => $this->minimumAccountDays()]);
    }
}

<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ScheduledNotificationType NewEpisode()
 * @method static ScheduledNotificationType NewLiveActionEpisode()
 */
final class ScheduledNotificationType extends Enum
{
    const int NewEpisode = 0;
    const int NewLiveActionEpisode = 1;
}

<?php

namespace App\Services;

use App\Console\Commands\Refreshers\AppStore\RefreshAppleRootCerts;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

class AppleRootCertificateService
{
    /**
     * The certificate files the server pins.
     *
     * @var string[]
     */
    const array FILES = ['AppleRootCA-G2.cer', 'AppleRootCA-G3.cer'];

    /**
     * The hours after which the last check counts as old.
     *
     * @var int
     */
    const int STALE_HOURS = 36;

    /**
     * The state of the pinned certificates from the last check.
     *
     * @return array The state is `unknown`, `stale`, `failed` or `ok`.
     */
    public function status(): array
    {
        $status = Cache::get(RefreshAppleRootCerts::STATUS_CACHE_KEY);
        $checkedAt = is_array($status) && isset($status['checked_at']) ? Carbon::parse($status['checked_at']) : null;
        $state = match (true) {
            !is_array($status) => 'unknown',
            $checkedAt === null || $checkedAt->diffInHours() > self::STALE_HOURS => 'stale',
            !($status['ok'] ?? false) => 'failed',
            default => 'ok',
        };

        return [
            'state' => $state,
            'title' => match ($state) {
                'unknown' => __('Not checked yet'),
                'stale' => __('The last check is old'),
                'failed' => __('A certificate changed'),
                default => __('Every certificate matches Apple’s'),
            },
            'checkedAt' => $checkedAt,
            'files' => array_map(function (string $fileName) use ($status) {
                $file = is_array($status) ? ($status['files'][$fileName] ?? null) : null;
                [$fileState, $message] = match (true) {
                    !is_array($file) => ['unknown', __('No data yet')],
                    !($file['disk_ok'] ?? false) => ['failed', __('The committed certificate doesn’t match its pin')],
                    !($file['remote_reachable'] ?? false) => ['stale', __('apple.com couldn’t be reached, and the pin on disk is intact')],
                    !($file['remote_ok'] ?? false) => ['failed', __('apple.com serves a different certificate')],
                    default => ['ok', __('Matches the pin on disk and apple.com')],
                };

                return ['name' => $fileName, 'state' => $fileState, 'message' => $message];
            }, self::FILES),
        ];
    }

    /**
     * Checks the pinned certificates against apple.com again.
     *
     * @return void
     */
    public function refresh(): void
    {
        Artisan::call('refresh:apple_root_certs');
    }
}

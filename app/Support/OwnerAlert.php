<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class OwnerAlert
{
    /**
     * Send an alert to the owner once the current transaction commits.
     *
     * @param string $message
     * @param array  $context
     *
     * @return void
     */
    public static function send(string $message, array $context = []): void
    {
        DB::afterCommit(function () use ($message, $context) {
            self::sendNow($message, $context);
        });
    }

    /**
     * Send an alert to the owner at once, whether or not the current transaction commits.
     *
     * @param string $message
     * @param array  $context
     *
     * @return void
     */
    public static function sendNow(string $message, array $context = []): void
    {
        try {
            Log::warning($message, $context);
        } catch (Throwable $throwable) {
            Log::channel('single')->error('An owner alert couldn’t be sent.', [
                'alert' => $message,
                'error' => $throwable->getMessage(),
            ]);
        }
    }
}

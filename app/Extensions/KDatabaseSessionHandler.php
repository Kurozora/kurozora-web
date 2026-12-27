<?php

namespace App\Extensions;

use App\Models\Session;
use Illuminate\Database\Query\Builder;
use Illuminate\Session\DatabaseSessionHandler as BaseDatabaseSessionHandler;

class KDatabaseSessionHandler extends BaseDatabaseSessionHandler
{
    /**
     * The number of minutes a signed-in session lasts without activity.
     *
     * @var int
     */
    const int SIGNED_IN_LIFETIME_MINUTES = 576000;

    /**
     * {@inheritdoc}
     *
     * @return bool
     */
    protected function expired($session): bool
    {
        if (isset($session->user_id)) {
            return $session->last_activity < now()->subMinutes(self::SIGNED_IN_LIFETIME_MINUTES)->getTimestamp();
        }

        return parent::expired($session);
    }

    /**
     * {@inheritdoc}
     *
     * @return int
     */
    public function gc($lifetime): int
    {
        return $this->getQuery()
            ->where('last_activity', '<=', $this->currentTime() - $lifetime)
            ->where(fn (Builder $query) => $query->whereNull('user_id')
                ->orWhere('last_activity', '<=', $this->currentTime() - self::SIGNED_IN_LIFETIME_MINUTES * 60))
            ->delete();
    }

    /**
     * {@inheritdoc}
     *
     * @return bool
     */
    #[\ReturnTypeWillChange]
    public function write($sessionId, $data): bool
    {
        if (request()?->attributes->get('bot', false) === true) {
            return true;
        }

        return parent::write($sessionId, $data);
    }

    /**
     * {@inheritdoc}
     *
     * @return bool
     */
    #[\ReturnTypeWillChange]
    public function destroy($sessionId): bool
    {
        Session::firstWhere('id', $sessionId)?->delete();

        return true;
    }
}

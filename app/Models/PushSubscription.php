<?php

namespace App\Models;

use Illuminate\Auth\Recaller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use NotificationChannels\WebPush\PushSubscription as BasePushSubscription;

class PushSubscription extends BasePushSubscription
{
    use MassPrunable;

    // Table name
    const string TABLE_NAME = 'push_subscriptions';
    protected $table = self::TABLE_NAME;

    /**
     * The session key holding the browser's push subscription and the sign-in it was linked with.
     *
     * @var string
     */
    const string SESSION_KEY = 'push_subscription';

    /**
     * The sign-in of the browser making the request.
     *
     * @param Request $request
     *
     * @return array
     */
    public static function signIn(Request $request): array
    {
        $user = $request->user();

        return [
            'session_id' => $request->session()->getId(),
            'password_fingerprint' => self::fingerprint($user->getAuthPassword()),
            'remember_fingerprint' => self::staysSignedIn($request) ? self::fingerprint($user->getRememberToken()) : null,
        ];
    }

    /**
     * Whether the browser's push subscription is linked with its current sign-in.
     *
     * @param Request $request
     *
     * @return bool
     */
    public static function isLinked(Request $request): bool
    {
        $link = $request->session()->get(self::SESSION_KEY);

        return $link !== null && Arr::except($link, 'endpoint') === self::signIn($request);
    }

    /**
     * Whether the browser making the request stays signed in after its session ends.
     *
     * @param Request $request
     *
     * @return bool
     */
    private static function staysSignedIn(Request $request): bool
    {
        $guard = auth()->guard('web');
        $recaller = new Recaller((string) $request->cookies->get($guard->getRecallerName()));
        $rememberToken = $request->user()->getRememberToken();

        return $recaller->valid()
            && filled($rememberToken)
            && hash_equals($rememberToken, $recaller->token())
            && hash_equals($guard->hashPasswordForCookie($request->user()->getAuthPassword()), $recaller->hash());
    }

    /**
     * The keyed hash a sign-in secret is compared by.
     *
     * @param string $secret
     *
     * @return string
     */
    private static function fingerprint(string $secret): string
    {
        return hash_hmac('sha256', $secret, config('app.key'));
    }

    /**
     * Scope the query to the subscriptions of the user's browsers that are still signed in.
     *
     * @param Builder $query
     * @param User    $user
     *
     * @return Builder
     */
    public function scopeSignedIn(Builder $query, User $user): Builder
    {
        $liveSessionIDs = Session::where('user_id', '=', $user->id)
            ->where('last_activity', '>=', now()->subMinutes(config('session.lifetime'))->getTimestamp())
            ->select('id');
        $rememberToken = $user->getRememberToken();

        return $query->where('password_fingerprint', '=', self::fingerprint($user->getAuthPassword()))
            ->where(function (Builder $query) use ($liveSessionIDs, $rememberToken) {
                $query->whereIn('session_id', $liveSessionIDs)
                    ->when(filled($rememberToken), fn (Builder $query) => $query->orWhere('remember_fingerprint', '=', self::fingerprint($rememberToken)));
            });
    }

    /**
     * Get the prunable model query.
     *
     * @return Builder
     */
    public function prunable(): Builder
    {
        return static::whereNull('remember_fingerprint')
            ->whereNotIn('session_id', Session::select('id'));
    }
}

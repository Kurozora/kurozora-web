<?php

namespace App\Services;

use App\Enums\RoomAccess;
use App\Models\Room;
use App\Models\User;
use App\Support\RoomPass;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Broadcast;
use Pusher\Pusher;
use SodiumException;
use Throwable;

class RoomService
{
    /**
     * The most rooms the list shows.
     *
     * @var int
     */
    const int MAX_LISTED_ROOMS = 50;

    /**
     * Returns the reason a person can't join the room.
     *
     * @param Room      $room
     * @param User|null $user
     *
     * @return string|null
     */
    public function refusal(Room $room, ?User $user): ?string
    {
        if ($room->ended_at !== null) {
            return __('This room has ended.');
        }

        if ($user !== null && $user->id === $room->user_id) {
            return null;
        }

        return match (true) {
            $room->is_locked => __('This room is locked.'),
            $user === null => $room->access->is(RoomAccess::Friends) ? __('Sign in to join this room.') : null,
            $user->isTimedOut() => __('You can’t join rooms while your account is timed out.'),
            $user->hasBlocked($room->user),
            $room->user->hasBlocked($user),
            $room->removals()->where('user_id', '=', $user->id)->exists() => __('You can’t join this room.'),
            $room->access->is(RoomAccess::Friends) && !($user->hasFollowed($room->user) && $room->user->hasFollowed($user)) => __('Only friends of :x can join this room.', ['x' => $room->user->username]),
            default => null,
        };
    }

    /**
     * Lets a person into the room.
     *
     * @param Room        $room
     * @param User|null   $user
     * @param string|null $name
     * @param string      $publicKey
     *
     * @return array
     * @throws AuthorizationException
     * @throws SodiumException
     */
    public function join(Room $room, ?User $user, ?string $name, string $publicKey): array
    {
        $refusal = $this->refusal($room, $user);

        if ($refusal !== null) {
            throw new AuthorizationException($refusal);
        }

        $pass = RoomPass::issue($room, $user, $user->username ?? $name ?? __('Guest'), $publicKey);
        $room->touch();

        return [
            'pass' => $pass,
            'passKey' => RoomPass::publicKey(),
            'token' => RoomPass::token($pass),
        ];
    }

    /**
     * Returns the contents of a pass presented by its holder.
     *
     * @param Room   $room
     * @param string $pass
     * @param string $token
     *
     * @return array
     * @throws AuthorizationException
     * @throws SodiumException
     */
    public function holder(Room $room, string $pass, string $token): array
    {
        $contents = hash_equals(RoomPass::token($pass), $token) ? RoomPass::read($pass, $room) : null;

        return $contents ?? throw new AuthorizationException(__('You aren’t in this room.'));
    }

    /**
     * Makes sure a pass belongs to the owner of the room.
     *
     * @param Room   $room
     * @param string $pass
     * @param string $token
     *
     * @return void
     * @throws AuthorizationException
     * @throws SodiumException
     */
    public function ensureOwner(Room $room, string $pass, string $token): void
    {
        if ($this->holder($room, $pass, $token)['isOwner'] !== true) {
            throw new AuthorizationException(__('Only the owner of the room can do this.'));
        }
    }

    /**
     * Lets someone in the room listen for people who join.
     *
     * @param Room   $room
     * @param string $pass
     * @param string $token
     * @param string $socketID
     *
     * @return array
     * @throws AuthorizationException
     * @throws SodiumException
     */
    public function connect(Room $room, string $pass, string $token, string $socketID): array
    {
        $contents = $this->holder($room, $pass, $token);
        $isRemoved = $contents['user'] !== null && $room->removals()->where('user_id', '=', $contents['user'])->exists();

        if ($isRemoved || $room->ended_at !== null) {
            throw new AuthorizationException(__('You can’t join this room.'));
        }

        $authorization = json_decode($this->pusher()->authorizeChannel($room->channelName(), $socketID), true);

        return [
            'auth' => $authorization['auth'],
            'channelName' => $room->channelName(),
        ];
    }

    /**
     * Removes a person from the room for good.
     *
     * @param Room $room
     * @param User $user
     *
     * @return void
     */
    public function remove(Room $room, User $user): void
    {
        if ($user->id !== $room->user_id) {
            $room->removals()->firstOrCreate(['user_id' => $user->id]);
        }
    }

    /**
     * Returns the rooms anyone can join that have people in them.
     *
     * @param User|null $user
     *
     * @return Collection
     */
    public function listed(?User $user): Collection
    {
        return Room::with(Room::eagerLoads())
            ->open()
            ->where('access', '=', RoomAccess::Everyone)
            ->where('is_locked', '=', false)
            ->whereIn('public_id', $this->occupiedRoomIDs())
            ->when($user !== null, fn ($query) => $query
                ->whereNotIn('user_id', $user->blocked()->select('blocked_user_id'))
                ->whereNotIn('user_id', $user->blockedBy()->select('user_id')))
            ->whereHas('episode')
            ->latest()
            ->limit(self::MAX_LISTED_ROOMS)
            ->get();
    }

    /**
     * Returns the IDs of the rooms with people in them.
     *
     * @return string[]
     */
    private function occupiedRoomIDs(): array
    {
        $prefix = 'private-rooms.';

        try {
            $channels = (array) $this->pusher()->getChannels(['filter_by_prefix' => $prefix])->channels;
        } catch (Throwable $exception) {
            report($exception);
            return [];
        }

        return array_map(fn (string $channel) => substr($channel, strlen($prefix)), array_keys($channels));
    }

    /**
     * Returns the client of the live messaging server.
     *
     * @return Pusher
     */
    private function pusher(): Pusher
    {
        return Broadcast::connection('reverb')->getPusher();
    }
}

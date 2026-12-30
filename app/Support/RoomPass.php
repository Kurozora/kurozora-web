<?php

namespace App\Support;

use App\Enums\MediaCollection;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Str;
use SodiumException;

class RoomPass
{
    /**
     * Returns a signed pass that proves who someone in a room is.
     *
     * @param Room      $room
     * @param User|null $user
     * @param string    $name
     * @param string    $publicKey
     *
     * @return string
     * @throws SodiumException
     */
    public static function issue(Room $room, ?User $user, string $name, string $publicKey): string
    {
        $payload = json_encode([
            'room' => $room->public_id,
            'member' => (string) Str::ulid(),
            'user' => $user === null ? null : (string) $user->id,
            'name' => $name,
            'image' => $user?->getFirstMediaFullUrl(MediaCollection::Profile()),
            'isOwner' => $user !== null && $user->id === $room->user_id,
            'key' => $publicKey,
            'issuedAt' => now()->getTimestampMs(),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $signature = sodium_crypto_sign_detached($payload, sodium_crypto_sign_secretkey(static::keyPair()));

        return static::encode($payload) . '.' . static::encode($signature);
    }

    /**
     * Returns the contents of a pass this server signed for the room.
     *
     * @param string $pass
     * @param Room   $room
     *
     * @return array|null
     * @throws SodiumException
     */
    public static function read(string $pass, Room $room): ?array
    {
        [$payload, $signature] = array_map(static::decode(...), array_pad(explode('.', $pass, 2), 2, ''));
        $publicKey = sodium_crypto_sign_publickey(static::keyPair());

        if (strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return null;
        }

        if (!sodium_crypto_sign_verify_detached($signature, $payload, $publicKey)) {
            return null;
        }

        $contents = json_decode($payload, true);

        return ($contents['room'] ?? null) === $room->public_id ? $contents : null;
    }

    /**
     * Returns the secret that proves a pass is someone's own.
     *
     * @param string $pass
     *
     * @return string
     */
    public static function token(string $pass): string
    {
        return hash_hmac('sha256', 'room-token|' . $pass, (string) config('app.key'));
    }

    /**
     * Returns the key others check a pass with.
     *
     * @return string
     * @throws SodiumException
     */
    public static function publicKey(): string
    {
        return static::encode(sodium_crypto_sign_publickey(static::keyPair()));
    }

    /**
     * Returns the keys passes are signed with.
     *
     * @return string
     * @throws SodiumException
     */
    private static function keyPair(): string
    {
        return sodium_crypto_sign_seed_keypair(hash_hmac('sha256', 'room-pass', (string) config('app.key'), true));
    }

    /**
     * Returns the text as URL safe base64.
     *
     * @param string $text
     *
     * @return string
     */
    private static function encode(string $text): string
    {
        return rtrim(strtr(base64_encode($text), '+/', '-_'), '=');
    }

    /**
     * Returns the text of URL safe base64.
     *
     * @param string $text
     *
     * @return string
     */
    private static function decode(string $text): string
    {
        return (string) base64_decode(strtr($text, '-_', '+/'), true);
    }
}

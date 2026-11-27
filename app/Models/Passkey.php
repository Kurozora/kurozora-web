<?php

namespace App\Models;

use Laravel\Passkeys\Passkey as BasePasskey;

class Passkey extends BasePasskey
{
    // Table name
    const string TABLE_NAME = 'passkeys';
    protected $table = self::TABLE_NAME;
}

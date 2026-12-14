<?php

namespace Kreatif\StatamicCognito\Tests;

use Illuminate\Foundation\Auth\User as Authenticatable;

/** User-Modell wie im Projekt nach „php please auth:migration“ (Statamic-Doku „Storing Users in a Database“). */
class DatabaseUserModel extends Authenticatable
{
    protected $table = 'users';

    protected $guarded = [];

    protected $casts = [
        'preferences' => 'json',
        'super' => 'boolean',
        'last_login' => 'datetime',
    ];
}

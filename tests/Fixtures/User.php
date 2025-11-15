<?php

declare(strict_types=1);

namespace Aegis\\Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Aegis\\Traits\HasSecurityTokens;

class User extends Authenticatable
{
    use HasSecurityTokens;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];
}


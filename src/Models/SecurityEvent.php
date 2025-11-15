<?php

declare(strict_types=1);

namespace Aegis\\Models;

use Illuminate\Database\Eloquent\Model;

class SecurityEvent extends Model
{
    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'meta' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'type',
        'ip_address',
        'user_agent',
        'ja3',
        'ja4',
        'path',
        'method',
        'user_id',
        'score',
        'meta',
    ];

    /**
     * Boot the model.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($event) {
            $event->created_at = $event->created_at ?? now();
        });
    }
}


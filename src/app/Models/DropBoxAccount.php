<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;

class DropBoxAccount extends Model
{
    /** @use HasFactory<\Database\Factories\DropBoxAccountFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid',
        'created_by_uuid',
        'company_uuid',
        'api_key',
        'api_secret',
        'access_token',
        'refresh_token',
        'dropbox_email',
        'is_active',
        'token_expires_at'
    ];

    protected $casts = [
        'api_key'   => 'encrypted',
        'api_secret'   => 'encrypted',
        'access_token'   => 'encrypted',
        'refresh_token'   => 'encrypted',
        'token_expires_at' => 'datetime',
        'last_sync_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = Uuid::uuid4()->toString();
            }
        });
    }

    public function getRouteKeyName()
    {
        return 'uuid';
    }
}

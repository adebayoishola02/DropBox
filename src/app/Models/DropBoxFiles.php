<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;

class DropBoxFiles extends Model
{
    /** @use HasFactory<\Database\Factories\DropBoxFilesFactory> */
    use HasFactory;

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'company_uuid',
        'created_by_uuid',
        'account_uuid',
        'dropbox_file_id',
        'path_display',
        'name',
        'extension',
        'size',
        'mime_type',
        'client_modified',
        'server_modified',
        'is_folder',
        'is_deleted',
    ];

    protected $casts = [
        'size'          => 'integer',
        'is_folder'     => 'boolean',
        'is_deleted'    => 'boolean',
        'client_modified' => 'datetime',
        'server_modified' => 'datetime',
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

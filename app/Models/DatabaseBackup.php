<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DatabaseBackup extends Model
{
    protected $fillable = [
        'id',
        'created_by',
        'file_path',
        'sha256',
        'template_count',
        'field_count',
        'file_size_bytes',
        'verified_at',
        'backup_type',
        'created_at',
    ];

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'template_count' => 'integer',
            'field_count' => 'integer',
            'file_size_bytes' => 'integer',
            'verified_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

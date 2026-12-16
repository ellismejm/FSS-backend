<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CropTemplateVersion extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'template_id',
        'version',
        'name',
        'crop_establishment',
        'schedule',
        'change_summary',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return ['schedule' => 'array', 'created_at' => 'immutable_datetime'];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(CropTemplate::class, 'template_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

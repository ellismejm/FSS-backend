<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CropTemplateRevision extends Model
{
    protected $fillable = [
        'crop_template_id',
        'version',
        'name',
        'crop_establishment',
        'schedule',
        'created_by',
    ];

    protected function casts(): array
    {
        return ['schedule' => 'array'];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(CropTemplate::class, 'crop_template_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

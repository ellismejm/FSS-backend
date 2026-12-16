<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class FieldSetup extends Model
{
    protected $fillable = [
        'id',
        'user_id',
        'field_name',
        'researcher_name',
        'variety',
        'seed_class',
        'block',
        'plot',
        'crop_establishment',
        'crop_id',
        'crop_template_version',
        'area',
        'sowing_date',
        'season',
        'season_year',
        'study',
        'crop_maturity',
        'field_worker_id',
        'field_supervisor_id',
        'project_code',
        'activity_status',
        'activity_schedule',
    ];

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'area' => 'decimal:3',
            'sowing_date' => 'immutable_datetime',
            'activity_status' => 'array',
            'activity_schedule' => 'array',
        ];
    }

    public function cropTemplate(): BelongsTo
    {
        return $this->belongsTo(CropTemplate::class, 'crop_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fieldWorker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'field_worker_id');
    }

    public function fieldSupervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'field_supervisor_id');
    }

    public function researchers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'field_setup_researcher')->withTimestamps();
    }
}

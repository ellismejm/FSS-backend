<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CropTemplate extends Model
{
    protected static function booted(): void
    {
        static::created(function (CropTemplate $template): void {
            if (! $template->revisions()->exists()) {
                $template->revisions()->create([
                    'version' => (int) ($template->current_version ?: 1),
                    'name' => $template->name,
                    'crop_establishment' => $template->crop_establishment ?? 'direct_seeded',
                    'schedule' => $template->schedule,
                    'change_summary' => 'Initial template version.',
                    'created_by' => auth()->id(),
                    'created_at' => now(),
                ]);
            }
        });
    }

    protected $fillable = ['id', 'name', 'crop_establishment', 'schedule', 'current_version'];

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['schedule' => 'array', 'current_version' => 'integer'];
    }

    public function fieldSetups(): HasMany
    {
        return $this->hasMany(FieldSetup::class, 'crop_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(CropTemplateVersion::class, 'template_id')->orderByDesc('version');
    }
}

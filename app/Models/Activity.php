<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Activity extends Model
{
    public const STATUSES = [
        'belum_mulai' => 'Belum Mulai',
        'berjalan' => 'Berjalan',
        'selesai' => 'Selesai',
        'tertunda' => 'Tertunda',
    ];

    /**
     * Kontribusi status terhadap progres (0-1).
     */
    public const PROGRESS_WEIGHTS = [
        'belum_mulai' => 0.0,
        'berjalan' => 0.5,
        'tertunda' => 0.25,
        'selesai' => 1.0,
    ];

    protected $fillable = [
        'project_id',
        'name',
        'description',
        'duration',
        'status',
        'es',
        'ef',
        'ls',
        'lf',
        'total_float',
        'is_critical',
        'start_date',
        'end_date',
    ];

    protected function casts(): array
    {
        return [
            'duration' => 'integer',
            'es' => 'integer',
            'ef' => 'integer',
            'ls' => 'integer',
            'lf' => 'integer',
            'total_float' => 'integer',
            'is_critical' => 'boolean',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Aktivitas yang harus selesai sebelum aktivitas ini (predecessor).
     */
    public function predecessors(): BelongsToMany
    {
        return $this->belongsToMany(
            Activity::class,
            'activity_dependencies',
            'successor_id',
            'predecessor_id'
        )->withTimestamps();
    }

    /**
     * Aktivitas yang bergantung pada aktivitas ini (successor).
     */
    public function successors(): BelongsToMany
    {
        return $this->belongsToMany(
            Activity::class,
            'activity_dependencies',
            'predecessor_id',
            'successor_id'
        )->withTimestamps();
    }

    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class, 'activity_resource')->withTimestamps();
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getProgressWeightAttribute(): float
    {
        return self::PROGRESS_WEIGHTS[$this->status] ?? 0.0;
    }
}

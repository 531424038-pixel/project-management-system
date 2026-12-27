<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Project extends Model
{
    public const STATUSES = [
        'perencanaan' => 'Perencanaan',
        'berjalan' => 'Berjalan',
        'selesai' => 'Selesai',
        'ditunda' => 'Ditunda',
    ];

    protected $fillable = [
        'user_id',
        'name',
        'code',
        'description',
        'start_date',
        'end_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class)->orderBy('id');
    }

    /**
     * Semua dependensi antaraktivitas milik proyek ini (predecessor ada di proyek ini).
     */
    public function dependencies(): HasManyThrough
    {
        return $this->hasManyThrough(
            ActivityDependency::class,
            Activity::class,
            'project_id',
            'predecessor_id',
            'id',
            'id'
        );
    }

    /**
     * Durasi proyek menurut CPM = EF terbesar (hari).
     */
    public function getCpmDurationAttribute(): int
    {
        $activities = $this->relationLoaded('activities') ? $this->activities : $this->activities()->get();

        return (int) $activities->max('ef');
    }

    /**
     * Tanggal selesai menurut perhitungan CPM.
     */
    public function getCpmEndDateAttribute(): ?\Carbon\Carbon
    {
        $duration = $this->getCpmDurationAttribute();

        if ($duration <= 0 || ! $this->start_date) {
            return null;
        }

        return $this->start_date->copy()->addDays($duration - 1);
    }

    /**
     * Progres proyek (0-100), dihitung dari status aktivitas berbobot durasi.
     */
    public function getProgressAttribute(): int
    {
        $activities = $this->relationLoaded('activities') ? $this->activities : $this->activities()->get();

        $totalDuration = (int) $activities->sum('duration');
        if ($totalDuration === 0) {
            return 0;
        }

        $done = $activities->sum(fn (Activity $a) => $a->duration * $a->progress_weight);

        return (int) round(($done / $totalDuration) * 100);
    }

    /**
     * Jumlah aktivitas kritis.
     */
    public function getCriticalCountAttribute(): int
    {
        $activities = $this->relationLoaded('activities') ? $this->activities : $this->activities()->get();

        return $activities->where('is_critical', true)->count();
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}

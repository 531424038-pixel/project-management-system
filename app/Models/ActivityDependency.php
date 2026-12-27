<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityDependency extends Model
{
    protected $fillable = [
        'predecessor_id',
        'successor_id',
        'type',
    ];

    public function predecessor(): BelongsTo
    {
        return $this->belongsTo(Activity::class, 'predecessor_id');
    }

    public function successor(): BelongsTo
    {
        return $this->belongsTo(Activity::class, 'successor_id');
    }
}

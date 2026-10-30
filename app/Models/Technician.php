<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Technician extends Model
{
    protected $fillable = ['user_id', 'region_id', 'availability', 'max_active_tasks'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
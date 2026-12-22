<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    protected $fillable = ['title', 'body', 'region_id', 'created_by', 'is_published', 'published_at', 'expires_at'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'published_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_published', true)->whereNotNull('published_at')
            // Compare timestamps using the database session clock so MySQL's
            // TIMESTAMP timezone conversion stays consistent with CURRENT_TIMESTAMP.
            ->whereRaw('published_at <= CURRENT_TIMESTAMP')
            // The admin form captures an expiry date, so the whole date is eligible.
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhereRaw('DATE(expires_at) >= CURRENT_DATE'));
    }
}

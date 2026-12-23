<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Technician extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'region_id',
        'is_active',
        'is_available',
        'availability',
        'max_active_tasks',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_available' => 'boolean',
            'max_active_tasks' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ReportAssignment::class);
    }

    public function activeAssignments(): HasMany
    {
        return $this->hasMany(ReportAssignment::class)
            ->where('status', ReportAssignment::STATUS_ACTIVE);
    }

    public function activeTasksCount(): int
    {
        if (array_key_exists('active_assignments_count', $this->attributes)) {
            return (int) $this->attributes['active_assignments_count'];
        }

        return $this->activeAssignments()->count();
    }

    public function maxActiveTasks(): int
    {
        return (int) ($this->max_active_tasks ?: 3);
    }

    public function isAvailableForAssignment(): bool
    {
        $userActive = $this->relationLoaded('user')
            ? ($this->user?->is_active ?? true)
            : ($this->user()->value('is_active') ?? true);

        return (bool) $this->is_active
            && (bool) $this->is_available
            && $this->availability === 'available'
            && (bool) $userActive;
    }

    public function hasReachedTaskLimit(): bool
    {
        return $this->activeTasksCount() >= $this->maxActiveTasks();
    }

    public function canReceiveAssignment(): bool
    {
        return $this->isAvailableForAssignment() && ! $this->hasReachedTaskLimit();
    }
}

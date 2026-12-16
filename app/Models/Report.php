<?php

namespace App\Models;

use App\Enums\ReportStatus;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    protected $fillable = [
        'ticket_number',
        'resident_id',
        'region_id',
        'category_id',
        'title',
        'description',
        'detailed_address',
        'address',
        'reporter_name',
        'reporter_phone',
        'status',
        'priority',
        'photo_path',
        'video_path',
        'verified_by',
        'verified_at',
        'rejection_reason',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    public function getStatusAttribute($value)
    {
        if ($value instanceof ReportStatus) {
            return $value;
        }

        return ReportStatus::tryFrom($value) ?? $value;
    }

    /**
     * Get the resident who submitted the report.
     *
     * @return BelongsTo<User, $this>
     */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resident_id');
    }

    /**
     * Get the region of the disruption.
     *
     * @return BelongsTo<Region, $this>
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /**
     * Get the disruption category.
     *
     * @return BelongsTo<IssueCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(IssueCategory::class, 'category_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Get the status changes shown on the report's progress timeline.
     *
     * @return HasMany<ReportStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(ReportStatusHistory::class);
    }

    /**
     * Get the resident feedback and reopen requests for the report.
     *
     * @return HasMany<Feedback, $this>
     */
    public function feedback(): HasMany
    {
        return $this->hasMany(Feedback::class);
    }

    /**
     * Determine whether no officer has verified the report yet.
     */
    public function isAwaitingVerification(): bool
    {
        $status = $this->status instanceof ReportStatus ? $this->status->value : $this->status;

        return $status === ReportStatus::Pending->value || $status === 'New';
    }
}

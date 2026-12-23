<?php

namespace App\Models;

use App\Enums\ReportStatus;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
        'technician_id',
        'repair_notes',
        'repair_photo_path',
        'repair_photo_name',
        'completed_at',
        'postpone_reason',
        'postponed_at',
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
            'completed_at' => 'datetime',
            'postponed_at' => 'datetime',
        ];
    }

    public function getStatusAttribute($value)
    {
        if ($value instanceof ReportStatus) {
            return $value;
        }

        return $value === 'New' ? ReportStatus::Pending : (ReportStatus::tryFrom($value) ?? $value);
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
     * Get the technician the repair task is assigned to.
     *
     * @return BelongsTo<User, $this>
     */
    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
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

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function reportNotifications(): HasMany
    {
        return $this->hasMany(ReportNotification::class, 'report_id');
    }

    /**
     * Get all technician assignments for this report.
     *
     * @return HasMany<ReportAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(ReportAssignment::class)->latest('assigned_at');
    }

    /**
     * Get the currently active technician assignment for this report.
     *
     * @return HasOne<ReportAssignment, $this>
     */
    public function activeAssignment(): HasOne
    {
        return $this->hasOne(ReportAssignment::class)
            ->where('status', ReportAssignment::STATUS_ACTIVE)
            ->latestOfMany('id');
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

    public const VERIFICATION_STATUSES = [ReportStatus::Pending->value, 'New', ReportStatus::Reopened->value];

    public function locationAddress(): ?string
    {
        return $this->detailed_address ?: $this->address;
    }

    public function canBeVerified(): bool
    {
        return $this->isAwaitingVerification() || $this->status === ReportStatus::Reopened;
    }

    /**
     * Determine whether no officer has verified the report yet.
     */
    public function isAwaitingVerification(): bool
    {
        $status = $this->status instanceof ReportStatus ? $this->status->value : $this->status;

        return $status === ReportStatus::Pending->value || $status === 'New';
    }

    /**
     * Determine whether the repair is currently being handled by the technician.
     */
    public function isInProgress(): bool
    {
        $status = $this->status instanceof ReportStatus ? $this->status->value : $this->status;

        return $status === ReportStatus::InProgress->value;
    }

    /**
     * Determine whether the technician has finished the repair.
     */
    public function isCompleted(): bool
    {
        $status = $this->status instanceof ReportStatus ? $this->status->value : $this->status;

        return in_array($status, [ReportStatus::Completed->value, ReportStatus::Closed->value], true);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    protected $fillable = [
        'report_code', 'title', 'category', 'region', 'city', 'reporter_name',
        'description', 'address', 'photo_url', 'received_at', 'status',
        'priority', 'rejection_reason', 'verified_by', 'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}

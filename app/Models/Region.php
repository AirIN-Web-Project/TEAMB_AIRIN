<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Region extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'code',
        'name',
        'level',
        'province',
    ];

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }

    // Parent region (e.g., Sub-district -> District)
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'parent_id');
    }

    /**
     * Get the region name with its parent, e.g. "Cilodong › Sukamaju".
     */
    public function label(): string
    {
        return $this->parent ? $this->parent->name.' › '.$this->name : $this->name;
    }

    // Child regions (e.g., District -> Sub-districts)
    public function children(): HasMany
    {
        return $this->hasMany(Region::class, 'parent_id');
    }

    // Users residing in this region
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'region_id');
    }

    // Technicians assigned to this region
    public function technicians(): HasMany
    {
        return $this->hasMany(Technician::class);
    }

    // Helper for Indonesian UI badge/label
    public function getLevelLabelAttribute(): string
    {
        return match ($this->level) {
            'district' => 'Kecamatan',
            'sub_district' => 'Kelurahan',
            'neighborhood_unit' => 'RT/RW',
            default => (string) $this->level,
        };
    }

    // PBI-04: Check if region has children or is referenced by reports/users/technicians/announcements
    public function isUsed(): bool
    {
        if ($this->children()->exists() || $this->users()->exists()) {
            return true;
        }

        if (Schema::hasTable('reports') && DB::table('reports')->where('region_id', $this->id)->exists()) {
            return true;
        }

        if (Schema::hasTable('technicians') && DB::table('technicians')->where('region_id', $this->id)->exists()) {
            return true;
        }

        if (Schema::hasTable('announcements') && DB::table('announcements')->where('region_id', $this->id)->exists()) {
            return true;
        }

        return false;
    }

    // Menghitung jumlah laporan jika tabel reports sudah ada
    public function getReportsCountAttribute(): int
    {
        if (Schema::hasTable('reports')) {
            return DB::table('reports')->where('region_id', $this->id)->count();
        }

        return 0;
    }
}

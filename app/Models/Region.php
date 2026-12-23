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

    // Helper for English UI badge/label
    public function getLevelLabelAttribute(): string
    {
        return match ($this->level) {
            'district' => 'District',
            'sub_district' => 'Sub-district',
            'neighborhood_unit' => 'RT/RW',
            default => $this->level ? ucfirst(str_replace('_', ' ', (string) $this->level)) : 'Unspecified',
        };
    }

    // PBI-04: Check if region has children or is referenced by reports/users/technicians/announcements
    public function isUsed(): bool
    {
        $hasChildren = array_key_exists('children_count', $this->attributes)
            ? (int) $this->attributes['children_count'] > 0
            : $this->children()->exists();

        if ($hasChildren) {
            return true;
        }

        $hasUsers = array_key_exists('users_count', $this->attributes)
            ? (int) $this->attributes['users_count'] > 0
            : $this->users()->exists();

        if ($hasUsers) {
            return true;
        }

        $hasReports = array_key_exists('reports_count', $this->attributes)
            ? (int) $this->attributes['reports_count'] > 0
            : (Schema::hasTable('reports') && DB::table('reports')->where('region_id', $this->id)->exists());

        if ($hasReports) {
            return true;
        }

        $hasTechnicians = array_key_exists('technicians_count', $this->attributes)
            ? (int) $this->attributes['technicians_count'] > 0
            : (Schema::hasTable('technicians') && DB::table('technicians')->where('region_id', $this->id)->exists());

        if ($hasTechnicians) {
            return true;
        }

        if (Schema::hasTable('announcements') && DB::table('announcements')->where('region_id', $this->id)->exists()) {
            return true;
        }

        return false;
    }

    // Get the number of reports referencing this region (reusing eager-loaded counts when available)
    public function getReportsCountAttribute(): int
    {
        if (array_key_exists('reports_count', $this->attributes)) {
            return (int) $this->attributes['reports_count'];
        }

        if (Schema::hasTable('reports')) {
            return DB::table('reports')->where('region_id', $this->id)->count();
        }

        return 0;
    }
}

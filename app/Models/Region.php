<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    protected $fillable = ['name', 'province'];

    public function technicians(): HasMany
    {
        return $this->hasMany(Technician::class);
    }
}

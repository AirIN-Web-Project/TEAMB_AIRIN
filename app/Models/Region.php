<?php

namespace App\Models;

use Database\Factories\RegionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['parent_id', 'code', 'name', 'level'])]
class Region extends Model
{
    /** @use HasFactory<RegionFactory> */
    use HasFactory;
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentOrigin extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['metadata' => 'array', 'fetched_at' => 'datetime'];
}

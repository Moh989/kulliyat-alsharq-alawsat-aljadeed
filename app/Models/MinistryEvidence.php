<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MinistryEvidence extends Model
{
    protected $table = 'ministry_evidence';
    protected $guarded = ['id'];
    protected $casts = ['reviewed_at' => 'datetime'];
}

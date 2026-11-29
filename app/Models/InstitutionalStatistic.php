<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstitutionalStatistic extends Model
{
    protected $guarded = ['id'];

    public function department()
    {
        return $this->belongsTo(Depart::class, 'department_id');
    }
}

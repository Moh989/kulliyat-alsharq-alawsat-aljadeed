<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstitutionalResource extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['metadata' => 'array', 'published_at' => 'date', 'reviewed_at' => 'datetime', 'show_on_home'=>'boolean', 'sort_order'=>'integer', 'department_id'=>'integer'];

    public function department()
    {
        return $this->belongsTo(Depart::class, 'department_id');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderByDesc('published_at')->orderByDesc('id');
    }

    public function scopeFeatured($query)
    {
        return $query->published()->where('show_on_home',true)->ordered();
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')->whereNotNull('reviewed_at');
    }
}

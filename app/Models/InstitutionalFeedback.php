<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstitutionalFeedback extends Model
{
    protected $table = 'institutional_feedback';
    protected $guarded = ['id'];
    protected $casts = [
        'name' => 'encrypted', 'email' => 'encrypted', 'phone' => 'encrypted',
        'message' => 'encrypted', 'internal_notes'=>'encrypted', 'answers' => 'encrypted:array',
        'privacy_consent' => 'boolean', 'due_at' => 'datetime',
        'acknowledged_at' => 'datetime', 'resolved_at' => 'datetime',
    ];
}

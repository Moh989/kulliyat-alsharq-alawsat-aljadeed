<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ContentRevision extends Model
{
    public $timestamps=false;
    protected $dateFormat='Y-m-d H:i:s.u';
    protected $guarded=['id'];
    protected $casts=['before'=>'array','after'=>'array','created_at'=>'immutable_datetime'];
    protected static function booted(){static::updating(fn()=>throw new \LogicException('Revision records are append-only.'));static::deleting(fn()=>throw new \LogicException('Revision records are append-only.'));}
}

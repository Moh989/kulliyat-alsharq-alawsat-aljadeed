<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ContentChangeRequest extends Model
{
    protected $guarded=['id'];
    protected $casts=['before'=>'array','proposed'=>'array','files'=>'array','created_at'=>'immutable_datetime','updated_at'=>'immutable_datetime','decided_at'=>'immutable_datetime','requester_seen_at'=>'immutable_datetime'];
    protected $dateFormat='Y-m-d H:i:s.u';
}

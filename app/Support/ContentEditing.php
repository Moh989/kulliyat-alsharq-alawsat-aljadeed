<?php

namespace App\Support;

use App\Models\ContentOrigin;
use Illuminate\Database\Eloquent\Model;

final class ContentEditing
{
    public static function protect(Model $model): void
    {
        $origin=ContentOrigin::where('local_table',$model->getTable())->where('local_id',$model->getKey())->first();
        if (!$origin)return;
        $meta=$origin->metadata??[];
        $meta['manual_override']=true;$meta['edited_at']=now()->toIso8601String();
        $origin->metadata=$meta;$origin->save();
    }
}

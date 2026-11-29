<?php
namespace App\Observers;
use App\Models\{Post,dynamicPages,InstitutionalResource};
use App\Support\{ContentAudit,Editorial};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

final class ContentObserver
{
    public function saving(Model $model): void
    {
        if(!array_key_exists(Editorial::type($model),Editorial::TYPES)||!Schema::hasColumn($model->getTable(),'editorial_locked_at'))return;
        $dirty=array_diff(array_keys($model->getDirty()),['visitors','updated_at']);
        $publisher=Editorial::publisher()||(!auth('admin')->check()&&auth('author')->check());
        if($model->exists&&$publisher&&$dirty){
            abort_unless(!$model->getRawOriginal('editorial_locked_at')&&$model instanceof InstitutionalResource&&Editorial::own($model)&&$model->getRawOriginal('status')==='draft',403,'بعد النشر يجب تقديم طلب تعديل إلى المدقق.');
        }
        if(!$model->exists&&$model instanceof InstitutionalResource&&auth('admin')->check())$model->editorial_owner_id=auth('admin')->id();
        if(!$model->editorial_locked_at&&(!$model instanceof InstitutionalResource||$model->status==='published'))$model->editorial_locked_at=now('UTC')->format('Y-m-d H:i:s.u');
        if($model->exists&&$model->getRawOriginal('editorial_locked_at'))$model->editorial_locked_at=$model->getRawOriginal('editorial_locked_at');
        if($model->exists&&$publisher){
            if($model->isDirty('editorial_owner_id'))$model->editorial_owner_id=$model->getRawOriginal('editorial_owner_id');
        }
    }
    public function updating(Model $model): void
    {
        if(array_diff(array_keys($model->getDirty()),['visitors','updated_at','editorial_locked_at']))app(ContentAudit::class)->capture($model);
    }
    public function created(Model $model): void{app(ContentAudit::class)->created($model);}
    public function updated(Model $model): void{app(ContentAudit::class)->changed($model);}
    public function deleting(Model $model): void
    {
        if(Editorial::publisher())abort(403,'حذف المحتوى متاح للمدير والمدقق فقط.');
        app(ContentAudit::class)->capture($model,'deleted');
    }
    public function deleted(Model $model): void{app(ContentAudit::class)->deleted($model);}
}

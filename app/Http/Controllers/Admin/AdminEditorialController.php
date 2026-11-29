<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{ContentChangeRequest,ContentRevision};
use App\Support\{Editorial,ContentAudit,InstitutionHtml,ContentEditing};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage,File};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminEditorialController extends Controller
{
    public function index()
    {
        $q=ContentChangeRequest::query();if(!Editorial::reviewer())$q->where('requester_id',auth('admin')->id());
        return view('admin.editorial.index',['pending'=>(clone $q)->where('status','pending')->count(),'approved'=>(clone $q)->where('status','approved')->count(),'rejected'=>(clone $q)->where('status','rejected')->count()]);
    }
    public function notifications()
    {
        $q=ContentChangeRequest::query();
        $count=Editorial::reviewer()?$q->where('status','pending')->count():$q->where('requester_id',auth('admin')->id())->whereIn('status',['approved','rejected'])->whereNull('requester_seen_at')->count();
        return response()->json(['count'=>$count])->header('Cache-Control','private, no-store');
    }
    public function requests(Request $request)
    {
        $request->validate(['status'=>['nullable',Rule::in(['pending','approved','rejected'])]]);
        $q=ContentChangeRequest::query();if(!Editorial::reviewer())$q->where('requester_id',auth('admin')->id());
        if($request->filled('status'))$q->where('status',$request->status);
        return view('admin.editorial.requests',['items'=>$q->latest('id')->paginate(25)->withQueryString()]);
    }
    public function create(string $type,int $id)
    {
        $model=Editorial::resolve($type,$id);abort_unless(Editorial::reviewer()||Editorial::own($model),403);
        if($model instanceof \App\Models\InstitutionalResource&&$model->kind==='faculty')return redirect()->route('admin_faculty_edit',[$model,'request'=>1]);
        return view('admin.editorial.request-form',['type'=>$type,'item'=>$model,'snapshot'=>app(ContentAudit::class)->snapshot($model),'baseHash'=>app(ContentAudit::class)->fingerprint($model)]);
    }
    public function store(Request $request,string $type,int $id)
    {
        $model=Editorial::resolve($type,$id);abort_unless(Editorial::reviewer()||Editorial::own($model),403);
        $fields=Editorial::fields($type);$fileFields=Editorial::fileFields($type);
        $rules=['kind'=>['required',Rule::in(['text','attachment','both'])],'reason'=>['required','string','max:3000'],'base_hash'=>['required','string','size:64'],
            'proposed'=>['sometimes','array:'.implode(',',array_keys($fields))],'files'=>['sometimes','array:'.implode(',',array_keys($fileFields))]];
        foreach($fields as $field=>$label)$rules['proposed.'.$field]=['nullable','string',str_contains($field,'title')?($type==='page'?'max:255':'max:250'):'max:200000'];
        foreach($fileFields as $field=>$label){
            $rules['files.'.$field]=in_array($field,['document','document_en'],true)
                ?['nullable','file',($field==='document_en'||\App\Support\ResourceDocuments::organization($model)?'mimes:pdf,jpg,jpeg,png,webp':'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,csv,txt,jpg,jpeg,png,webp'),'max:32768']
                :($field==='attachment'?['nullable','file','mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt','max:32768']:['nullable','image','mimes:jpg,jpeg,png,webp','max:5120']);
        }
        $data=$request->validate($rules);
        abort_unless(hash_equals(app(ContentAudit::class)->fingerprint($model),$data['base_hash']),409,'تغيّر المحتوى منذ فتح النموذج. أعد تحميله قبل تقديم الطلب.');
        if(ContentChangeRequest::where('entity_type',$type)->where('entity_id',$id)->where('requester_id',auth('admin')->id())->where('status','pending')->exists())throw \Illuminate\Validation\ValidationException::withMessages(['reason'=>'يوجد طلب معلّق لهذه المادة. انتظر قرار المدقق.']);
        $before=app(ContentAudit::class)->snapshot($model);$proposed=[];$files=[];
        if($data['kind']!=='attachment')foreach($fields as $field=>$label)if(array_key_exists($field,$data['proposed']??[])){
            $value=in_array($field,['post_detail','post_detail_en','page_detail','page_detail_en','body_ar','body_en'],true)?InstitutionHtml::clean($data['proposed'][$field]??''):trim($data['proposed'][$field]??'');
            if($value!==($before[$field]??''))$proposed[$field]=$value;
        }
        foreach($proposed as $field=>$value)if(in_array($field,['post_title','page_title','title_ar','title_en'],true)&&trim($value)==='')throw \Illuminate\Validation\ValidationException::withMessages(['proposed.'.$field=>'لا يمكن إفراغ العنوان.']);
        if(in_array($data['kind'],['text','both'],true)&&!$proposed)throw \Illuminate\Validation\ValidationException::withMessages(['proposed'=>'أدخل تغييراً فعلياً في النص.']);
        if(in_array($data['kind'],['attachment','both'],true)&&!array_filter(array_keys($fileFields),fn($field)=>$request->hasFile('files.'.$field)))throw \Illuminate\Validation\ValidationException::withMessages(['files'=>'اختر ملفاً أو صورة بديلة.']);
        try{
            if($data['kind']!=='text')foreach($fileFields as $field=>$label)if($upload=$request->file('files.'.$field)){
                $path=$upload->storeAs('editorial-proposals',Str::uuid().'.'.$upload->extension(),'local');
                @chmod(Storage::disk('local')->path($path),0600);
                $files[$field]=['path'=>$path,'name'=>mb_substr(basename($upload->getClientOriginalName()),0,240),'sha256'=>hash_file('sha256',Storage::disk('local')->path($path)),'mime'=>$upload->getMimeType(),'size'=>$upload->getSize()];
            }
            $change=ContentChangeRequest::create(['entity_type'=>$type,'entity_id'=>$id,'requester_id'=>auth('admin')->id(),'requester_name'=>auth('admin')->user()->name,'kind'=>$data['kind'],'reason'=>$data['reason'],'before'=>$before,'proposed'=>$proposed,'base_hash'=>$data['base_hash'],'files'=>$files]);
        }catch(\Throwable $e){foreach($files as $file)Storage::disk('local')->delete($file['path']);throw $e;}
        return redirect()->route('admin_editorial_request_show',$change)->with('success','وصل الطلب إلى قائمة المدقق. المحتوى المنشور باقٍ كما هو حتى الموافقة.');
    }
    private function accessible(ContentChangeRequest $change): void{abort_unless(Editorial::reviewer()||(int)$change->requester_id===(int)auth('admin')->id(),403);}
    public function show(ContentChangeRequest $change)
    {
        $this->accessible($change);
        $class=Editorial::TYPES[$change->entity_type]??null;$model=$class?$class::find($change->entity_id):null;
        $stale=!$model||!hash_equals($change->base_hash,app(ContentAudit::class)->fingerprint($model));
        if((int)$change->requester_id===(int)auth('admin')->id()&&$change->status!=='pending'&&!$change->requester_seen_at){$change->requester_seen_at=now('UTC');$change->save();}
        return view('admin.editorial.request-show',['item'=>$change,'target'=>$model,'stale'=>$stale]);
    }
    public function decide(Request $request,ContentChangeRequest $change)
    {
        abort_unless(Editorial::reviewer(),403);
        abort_if(auth('admin')->user()->user_type!=='admin'&&(int)$change->requester_id===(int)auth('admin')->id(),403,'المدقق لا يعتمد طلبه بنفسه.');
        $data=$request->validate(['decision'=>['required',Rule::in(['approve','reject'])],'decision_reason'=>['nullable','required_if:decision,reject','string','max:3000']]);
        $newFiles=[];
        try{
            DB::transaction(function()use($change,$data,&$newFiles){
                $locked=ContentChangeRequest::whereKey($change->id)->lockForUpdate()->firstOrFail();
                abort_unless($locked->status==='pending',409,'تم البت بهذا الطلب سابقاً.');
                if($data['decision']==='approve'){
                    $model=Editorial::resolve($locked->entity_type,$locked->entity_id);$model=$model->newQuery()->whereKey($model->id)->lockForUpdate()->firstOrFail();
                    abort_unless(hash_equals($locked->base_hash,app(ContentAudit::class)->fingerprint($model)),409,'تغيّر المنشور بعد تقديم الطلب. راجع النسخة الحالية وارفض الطلب مع توضيح إعادة تقديمه؛ لم يُطبق التعديل القديم.');
                    app(ContentAudit::class)->requestId=$locked->id;app(ContentAudit::class)->capture($model);
                    foreach($locked->proposed as $field=>$value){
                        $faculty=$model instanceof \App\Models\InstitutionalResource&&$model->kind==='faculty'&&in_array($field,\App\Support\FacultyEditor::FIELDS,true);
                        abort_unless(array_key_exists($field,Editorial::fields($locked->entity_type))||$faculty,422);
                        if($faculty&&in_array($field,['image','document'],true))abort_unless($value===null,422);
                        $model->$field=$value;
                    }
                    foreach($locked->files??[]as $field=>$file){
                        abort_unless(array_key_exists($field,Editorial::fileFields($locked->entity_type)),422);
                        $path=Storage::disk('local')->path($file['path']);abort_unless(is_file($path)&&hash_equals($file['sha256'],hash_file('sha256',$path)),409,'تعذر التحقق من سلامة الملف المقترح.');
                        $ext=strtolower(pathinfo($path,PATHINFO_EXTENSION));$name='editorial-'.Str::uuid().'.'.$ext;
                        if(in_array($field,['document','document_en','attachment'],true)){
                            $destination=($field==='attachment'?'post-attachments/':'institutional-documents/').$name;Storage::disk('local')->copy($file['path'],$destination);$newFiles[]=['private',$destination];
                            $model->$field=$destination;if($field==='attachment')$model->attachment_name=$file['name'];
                        }else{
                            File::ensureDirectoryExists(public_path('uploads'));File::copy($path,public_path('uploads/'.$name));$newFiles[]=['public','uploads/'.$name];
                            $model->$field=$field==='image'?'uploads/'.$name:$name;
                        }
                    }
                    $model->save();ContentEditing::protect($model);
                    $locked->status='approved';
                }else $locked->status='rejected';
                $locked->reviewer_id=auth('admin')->id();$locked->reviewer_name=auth('admin')->user()->name;$locked->decision_reason=$data['decision_reason']??null;$locked->decided_at=now('UTC');$locked->save();
            });
        }catch(\Throwable $e){foreach($newFiles as [$disk,$path]){if($disk==='private')Storage::disk('local')->delete($path);else File::delete(public_path($path));}throw $e;}
        return redirect()->route('admin_editorial_request_show',$change)->with('success',$data['decision']==='approve'?'تم اعتماد التعديل وتطبيقه وحفظ النسختين في سجل التعديلات.':'تم رفض الطلب وحفظ سبب الرفض وإبلاغ الناشر داخل اللوحة.');
    }
    public function requestFile(Request $request,ContentChangeRequest $change,string $field)
    {
        $this->accessible($change);$file=($change->files??[])[$field]??null;abort_unless($file&&preg_match('~^editorial-proposals/[A-Za-z0-9._-]+$~',$file['path'])&&Storage::disk('local')->exists($file['path']),404);
        return $this->fileResponse($request,$file);
    }
    public function beforeFile(Request $request,ContentChangeRequest $change,int $index)
    {
        $this->accessible($change);$assets=array_values($change->before['_assets']??[]);$file=$assets[$index]??null;
        abort_unless($file&&preg_match('~^editorial-archive/[a-f0-9]{64}\.[a-z0-9]{1,8}$~',$file['path'])&&Storage::disk('local')->exists($file['path']),404);
        return $this->fileResponse($request,$file);
    }
    public function revisions(Request $request)
    {
        $request->validate(['type'=>['nullable','string','max:60'],'entity_id'=>['nullable','integer','min:1'],'q'=>['nullable','string','max:150']]);
        abort_unless(Editorial::reviewer(),403);$q=ContentRevision::query();
        if($request->filled('type'))$q->where('entity_type',$request->string('type')->toString());
        if($request->filled('entity_id'))$q->where('entity_id',(int)$request->entity_id);
        if($request->filled('q'))$q->where('entity_title','like','%'.mb_substr((string)$request->q,0,150).'%');
        return view('admin.editorial.revisions',['items'=>$q->latest('id')->paginate(30)->withQueryString()]);
    }
    public function revision(ContentRevision $revision)
    {
        abort_unless(Editorial::reviewer(),403);return view('admin.editorial.revision',['item'=>$revision]);
    }
    public function revisionFile(Request $request,ContentRevision $revision,string $side,int $index)
    {
        abort_unless(Editorial::reviewer()&&in_array($side,['before','after'],true),403);
        $assets=array_values(($revision->$side??[])['_assets']??[]);$file=$assets[$index]??null;abort_unless($file&&preg_match('~^editorial-archive/[a-f0-9]{64}\.[a-z0-9]{1,8}$~',$file['path'])&&Storage::disk('local')->exists($file['path']),404);
        return $this->fileResponse($request,$file);
    }
    private function fileResponse(Request $request,array $file)
    {
        $headers=['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff'];
        if($request->boolean('preview')&&in_array($file['mime'],['image/jpeg','image/png','image/webp','image/gif'],true))return response()->file(Storage::disk('local')->path($file['path']),array_merge($headers,['Content-Type'=>$file['mime']]));
        return Storage::disk('local')->download($file['path'],$file['name'],$headers);
    }
}

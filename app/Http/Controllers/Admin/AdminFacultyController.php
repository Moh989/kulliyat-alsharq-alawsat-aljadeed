<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{InstitutionalResource,ContentChangeRequest};
use App\Support\{FacultyProfiles,FacultyEditor,Editorial,ContentAudit,ContentEditing,ContentImages};
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminFacultyController extends Controller
{
    public function __construct(){ $this->middleware(function($request,$next){abort_unless(Editorial::reviewer()||Editorial::publisher(),403);return $next($request);}); }
    private function access(InstitutionalResource $resource): void
    {
        abort_unless($resource->kind==='faculty',404);
        abort_unless(Editorial::reviewer()||Editorial::own($resource),403);
    }
    public function index(Request $request)
    {
        $query=InstitutionalResource::where('kind','faculty')->with('department');
        if(Editorial::publisher())$query->where('editorial_owner_id',auth('admin')->id());
        $all=$query->ordered()->get();$q=is_string($request->query('q'))?mb_substr(trim($request->query('q')),0,150):'';
        $status=is_string($request->query('status'))?$request->query('status'):'';$department=is_scalar($request->query('department'))?(string)$request->query('department'):'';
        $items=$all->filter(function($item)use($q,$status,$department){
            return (!$status||$item->status===$status)&&(!$department||(string)$item->department_id===$department)&&(!$q||str_contains(FacultyProfiles::normalise($item->title_ar.' '.$item->title_en.' '.($item->metadata['official_email']??'').' '.$item->department?->depart_title),FacultyProfiles::normalise($q)));
        })->values();$page=LengthAwarePaginator::resolveCurrentPage();
        return view('admin.faculty.index',['items'=>new LengthAwarePaginator($items->forPage($page,20)->values(),$items->count(),20,$page,['path'=>$request->url(),'query'=>$request->query()]),'counts'=>$all->countBy('status'),'total'=>$all->count(),'departs'=>FacultyProfiles::departments(),'query'=>$q,'status'=>$status,'department'=>$department]);
    }
    public function create(){return $this->editor((new InstitutionalResource())->forceFill(['kind'=>'faculty','status'=>'draft','sort_order'=>0,'metadata'=>[]]));}
    public function edit(Request $request,InstitutionalResource $resource){$this->access($resource);return $this->editor($resource,$request->boolean('request'));}
    private function editor(InstitutionalResource $item,bool $requested=false)
    {
        if(!$item->exists&&Editorial::publisher()&&(int)auth('admin')->user()->depart_id>0)$item->department_id=(int)auth('admin')->user()->depart_id;
        $departs=FacultyProfiles::departments();if(Editorial::publisher()&&(int)auth('admin')->user()->depart_id>0)$departs=$departs->where('id',(int)auth('admin')->user()->depart_id);
        return view('admin.faculty.edit',array_merge(FacultyEditor::lists($item),['item'=>$item,'departs'=>$departs,'accounts'=>FacultyProfiles::content($item)['accounts'],'requestMode'=>$item->exists&&($requested||!Editorial::editable($item)),'baseHash'=>$item->exists?app(ContentAudit::class)->fingerprint($item):'']));
    }
    public function save(Request $request,?InstitutionalResource $resource=null)
    {
        $resource??=new InstitutionalResource();if($resource->exists)$this->access($resource);
        $proposal=$resource->exists&&(!Editorial::editable($resource)||$request->boolean('as_request'));
        $attributes=FacultyEditor::validate($request,$resource,$proposal);
        if($resource->exists)abort_unless(hash_equals(app(ContentAudit::class)->fingerprint($resource),(string)$request->input('base_hash')),409,'تغيّر الملف بعد فتحه. أعد تحميله حتى لا يُستبدل تعديل أحدث.');
        if($proposal)return $this->propose($request,$resource,$attributes);
        $newImage=null;$newDocument=null;$oldImage=$resource->image;$oldDocument=$resource->document;
        try{
            if($request->hasFile('image'))$newImage=ContentImages::store($request->file('image'));
            if($request->hasFile('document'))$newDocument=$request->file('document')->storeAs('institutional-documents',Str::uuid().'.'.$request->file('document')->extension(),'local');
            $resource->fill($attributes);
            if(!$resource->exists)$resource->slug=Str::limit(Str::slug($attributes['title_en']),100,'').'-'.Str::lower(Str::random(8));
            if($newImage)$resource->image=$newImage;elseif($request->boolean('remove_image'))$resource->image=null;
            if($newDocument)$resource->document=$newDocument;elseif($request->boolean('remove_document'))$resource->document=null;
            DB::transaction(function()use($resource){$resource->save();ContentEditing::protect($resource);});
        }catch(\Throwable $e){if($newImage)ContentImages::deleteOwned($newImage);if($newDocument)Storage::disk('local')->delete($newDocument);throw $e;}
        if($oldDocument&&$oldDocument!==$resource->document&&!InstitutionalResource::where('document',$oldDocument)->where('id','!=',$resource->id)->exists())Storage::disk('local')->delete($oldDocument);
        if($oldImage&&$oldImage!==$resource->image&&!InstitutionalResource::where('image',$oldImage)->where('id','!=',$resource->id)->exists())ContentImages::deleteOwned($oldImage);
        return redirect()->route('admin_faculty_edit',$resource)->with('success','تم حفظ الملف الأكاديمي ومحتواه وروابطه.');
    }
    private function propose(Request $request,InstitutionalResource $resource,array $attributes)
    {
        if(ContentChangeRequest::where('entity_type','resource')->where('entity_id',$resource->id)->where('requester_id',auth('admin')->id())->where('status','pending')->exists())throw ValidationException::withMessages(['reason'=>'يوجد طلب معلّق لهذا الملف. انتظر قرار المدقق.']);
        $candidate=clone $resource;$candidate->fill($attributes);$proposed=[];$files=[];
        foreach(FacultyEditor::FIELDS as $field){
            if(in_array($field,['image','document'],true)){if($request->boolean('remove_'.$field)&&$resource->$field)$proposed[$field]=null;continue;}
            if($candidate->$field!==$resource->$field)$proposed[$field]=$candidate->$field;
        }
        if(!$proposed&&!$request->hasFile('image')&&!$request->hasFile('document'))throw ValidationException::withMessages(['reason'=>'أدخل تعديلاً فعلياً أو اختر صورة أو سيرة بديلة.']);
        try{
            foreach(['image','document']as $field)if($upload=$request->file($field)){
                unset($proposed[$field]);$path=$upload->storeAs('editorial-proposals',Str::uuid().'.'.$upload->extension(),'local');@chmod(Storage::disk('local')->path($path),0600);
                $files[$field]=['path'=>$path,'name'=>mb_substr(basename($upload->getClientOriginalName()),0,240),'sha256'=>hash_file('sha256',Storage::disk('local')->path($path)),'mime'=>$upload->getMimeType(),'size'=>$upload->getSize()];
            }
            $change=ContentChangeRequest::create(['entity_type'=>'resource','entity_id'=>$resource->id,'requester_id'=>auth('admin')->id(),'requester_name'=>auth('admin')->user()->name,'kind'=>$files?($proposed?'both':'attachment'):'text','reason'=>$request->input('reason'),'before'=>app(ContentAudit::class)->snapshot($resource),'proposed'=>$proposed,'files'=>$files,'base_hash'=>$request->input('base_hash')]);
        }catch(\Throwable $e){foreach($files as $file)Storage::disk('local')->delete($file['path']);throw $e;}
        return redirect()->route('admin_editorial_request_show',$change)->with('success','وصل طلب تعديل البروفايل إلى المدقق. تُطبق التغييرات بعد الموافقة.');
    }
    public function archive(InstitutionalResource $resource)
    {
        $this->access($resource);abort_unless(Editorial::reviewer(),403);$resource->update(['status'=>'archived','reviewed_at'=>null]);ContentEditing::protect($resource);
        return redirect()->route('admin_faculty')->with('success','تمت أرشفة الملف وإخفاؤه من الموقع مع حفظ محتواه وسجله.');
    }
    public function image(Request $request)
    {
        if($request->filled('resource_id')){$resource=InstitutionalResource::findOrFail($request->integer('resource_id'));$this->access($resource);abort_unless(Editorial::editable($resource),403);}
        $request->validate(['image'=>['required','image','mimes:jpg,jpeg,png,webp','max:5120']]);return response()->json(['url'=>asset(ContentImages::store($request->file('image')))]);
    }
}

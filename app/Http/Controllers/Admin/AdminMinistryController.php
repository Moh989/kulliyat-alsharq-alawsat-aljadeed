<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Depart;
use App\Models\InstitutionalFeedback;
use App\Models\InstitutionalResource;
use App\Models\InstitutionalStatistic;
use App\Models\MinistryEvidence;
use App\Support\AdmissionFees;
use App\Support\ContentEditing;
use App\Support\ContentImages;
use App\Support\SiteContent;
use App\Support\InstitutionCatalog;
use App\Support\InstitutionHtml;
use App\Support\MinistryAudit;
use App\Support\ResourceDocuments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminMinistryController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(\App\Support\Editorial::reviewer() || (\App\Support\Editorial::publisher() && str_starts_with((string)$request->route()->getName(),'admin_ministry_resource')), 403);
            return $next($request);
        });
    }

    public function index()
    {
        return view('admin.ministry.dashboard', ['report' => MinistryAudit::report()]);
    }

    public function resources(Request $request)
    {
        if($request->query('kind')==='faculty'||$request->query('section')==='faculty')return redirect()->route('admin_faculty',$request->only(['q','department','status']));
        $query=InstitutionalResource::with('department');
        if(\App\Support\Editorial::publisher())$query->where('editorial_owner_id',auth('admin')->id());
        $kind=$request->query('kind');$section=$request->query('section');
        if(is_string($kind)&&array_key_exists($kind,InstitutionCatalog::kinds()))$query->where('kind',$kind);
        if(is_string($section)&&array_key_exists($section,config('institution.sections')))$query->whereIn('kind',config('institution.sections')[$section][2]);
        if(in_array($request->query('status'),['draft','published','archived'],true))$query->where('status',$request->query('status'));
        if($request->query('home')==='1')$query->where('show_on_home',true);
        if(is_string($request->query('department'))&&ctype_digit($request->query('department')))$query->where('department_id',(int)$request->query('department'));
        if(is_string($request->query('q'))&&trim($request->query('q'))!=='')$query->where(function($q)use($request){$term=mb_substr($request->query('q'),0,150);$q->where('title_ar','like','%'.$term.'%')->orWhere('title_en','like','%'.$term.'%');});
        return view('admin.ministry.resources',['items'=>$query->ordered()->paginate(25)->withQueryString(),'kinds'=>InstitutionCatalog::kinds(),'departs'=>Depart::orderBy('depart_title')->get(),'sections'=>SiteContent::directory(true)]);
    }

    public function create(Request $request)
    {
        $kind = is_string($request->query('kind')) ? $request->query('kind') : '';
        if($kind==='faculty')return redirect()->route('admin_faculty_create');
        $item = new InstitutionalResource(['kind' => array_key_exists($kind, InstitutionCatalog::kinds()) ? $kind : 'guidance', 'status' => 'draft','sort_order'=>0,'show_on_home'=>$request->query('home')==='1']);
        return $this->editor($item);
    }

    public function edit(InstitutionalResource $resource)
    {
        if($resource->kind==='faculty')return redirect()->route('admin_faculty_edit',$resource);
        return $this->editor($resource);
    }

    private function editor(InstitutionalResource $item)
    {
        if(\App\Support\Editorial::publisher()&&(int)auth('admin')->user()->depart_id>0){
            if(!$item->exists)$item->department_id=(int)auth('admin')->user()->depart_id;
        }
        $departments=Depart::orderBy('depart_title');
        if(\App\Support\Editorial::publisher()&&(int)auth('admin')->user()->depart_id>0)$departments->whereKey(auth('admin')->user()->depart_id);
        return view('admin.ministry.resource-edit', ['item' => $item, 'kinds' => InstitutionCatalog::kinds(), 'departs' => $departments->get(), 'metadataFields' => InstitutionCatalog::metadataFields(), 'facultyProfiles'=>InstitutionalResource::where('kind','faculty')->orderBy('title_ar')->get(['id','title_ar']), 'fees'=>AdmissionFees::rows($item), 'bindings'=>array_keys(array_filter(SiteContent::bindings(),fn($slug)=>$slug===$item->slug))]);
    }

    public function save(Request $request, ?InstitutionalResource $resource = null)
    {
        $resource ??= new InstitutionalResource();
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(InstitutionCatalog::kinds()))],
            'title_ar' => ['required', 'string', 'max:250'], 'title_en' => ['required', 'string', 'max:250'],
            'body_ar' => ['nullable', 'string', 'max:200000'], 'body_en' => ['nullable', 'string', 'max:200000'],
            'department_id' => ['nullable', 'integer', 'exists:departs,id'],
            'academic_year' => ['nullable', 'string', 'max:30', 'regex:/^\d{4}(?:[-\/]\d{4})?$/'],
            'published_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'source_url' => ['nullable', 'required_if:status,published', 'url', 'max:4096', function ($attribute, $value, $fail) {
                if ($value && !InstitutionCatalog::officialUrl($value)) $fail('المصدر الرئيسي يجب أن يكون رابط HTTPS من meuc.edu.iq أو أحد نطاقاته الفرعية.');
            }],
            'external_url' => ['nullable', 'url', 'max:4096', 'regex:~^https?://~i'],
            'document' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xlsx,csv,txt,jpg,jpeg,png,webp', 'max:32768'],
            'document_en' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xlsx,csv,txt,jpg,jpeg,png,webp', 'max:32768'],
            'metadata' => ['nullable', 'array:'.implode(',', array_keys(InstitutionCatalog::metadataFields()))],
            'metadata.*' => ['nullable', 'string', 'max:1000'],
            'reviewed' => ['exclude_unless:status,published', 'required', 'accepted'],
            'remove_document' => ['nullable', 'boolean'],
            'remove_document_en' => ['nullable', 'boolean'],
            'image'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],'remove_image'=>['nullable','boolean'],
            'sort_order'=>['sometimes','required','integer','between:0,100000'],'show_on_home'=>['sometimes','boolean'],
            'manage_fees'=>['sometimes','boolean'],
            'fees'=>['exclude_unless:manage_fees,1','required','array','min:1','max:40'],
            'fees.*'=>['array:department_id,annual_iqd,morning_cutoff,evening_cutoff,morning_cutoff_en,evening_cutoff_en,poster_source'],
            'fees.*.department_id'=>['required','integer','distinct','exists:departs,id'],
            'fees.*.annual_iqd'=>['nullable','integer','between:0,1000000000'],
            'fees.*.morning_cutoff'=>['nullable','string','max:150'],'fees.*.evening_cutoff'=>['nullable','string','max:150'],
            'fees.*.morning_cutoff_en'=>['nullable','string','max:150'],'fees.*.evening_cutoff_en'=>['nullable','string','max:150'],
            'fees.*.poster_source'=>['nullable','string','max:4096',function($attribute,$value,$fail){if($value&&!\App\Support\InstitutionCatalog::officialUrl($value)&&!preg_match('~^/uploads/[A-Za-z0-9._-]+$~',$value))$fail('رابط الملصق يجب أن يكون من الموقع الرسمي أو صورة مرفوعة في الموقع.');}],
        ], ['reviewed.required_if' => 'يجب تأكيد مراجعة المصدر والمحتوى العربي والإنكليزي قبل النشر.']);
        foreach(\App\Support\FacultyProfiles::NETWORKS as $key=>$network){
            if(!empty($data['metadata'][$key])&&!\App\Support\FacultyProfiles::canonicalUrl($key,$data['metadata'][$key]))throw \Illuminate\Validation\ValidationException::withMessages(['metadata.'.$key=>'أدخل رابط حساب صحيح على '.$network[0].'.']);
        }
        if(\App\Support\Editorial::publisher()&&(int)auth('admin')->user()->depart_id>0){
            abort_if(!empty($data['department_id'])&&(int)$data['department_id']!==(int)auth('admin')->user()->depart_id,403);
            $data['department_id']=(int)auth('admin')->user()->depart_id;
        }
        if ($data['status'] === 'published' && $data['kind'] === 'faculty') {
            $request->validate(['metadata.official_email' => ['required', 'email', 'regex:/@(?:[a-z0-9-]+\.)*meuc\.edu\.iq$/i']]);
        }
        if ($data['status'] === 'published' && $data['kind'] === 'programme') $request->validate(['department_id' => ['required', 'exists:departs,id']]);
        if ($data['kind'] === 'lecture') {
            $request->validate([
                'metadata.faculty_id' => ['nullable', 'integer', Rule::exists('institutional_resources', 'id')->where('kind', 'faculty')],
                'metadata.lecturer' => ['nullable', 'required_without:metadata.faculty_id', 'string', 'max:250'],
            ], ['metadata.lecturer.required_without'=>'أدخل اسم التدريسي أو اختر البروفايل الأكاديمي المرتبط بالمحاضرة.']);
            if (!empty($data['metadata']['faculty_id'])) $data['metadata']['lecturer'] = InstitutionalResource::findOrFail($data['metadata']['faculty_id'])->title_ar;
        }
        if ($data['status'] === 'published' && in_array($data['kind'], ['calendar', 'admission_plan', 'conference_plan', 'training_plan'], true)) $request->validate(['academic_year' => ['required']]);

        if ($data['status'] === 'published' && trim(strip_tags($data['body_ar'] ?? '')) !== '') $request->validate(['body_en' => ['required', 'string']]);

        if($request->boolean('manage_fees')){
            $request->validate(['kind'=>[Rule::in(['admissions'])],'academic_year'=>['required']]);
            $departmentIds=array_column($data['fees'],'department_id');
            if(Depart::whereIn('id',$departmentIds)->where('depart_category','educational')->count()!==count($departmentIds))throw \Illuminate\Validation\ValidationException::withMessages(['fees'=>'اختر أقساماً أكاديمية صالحة للأجور.']);
        }
        if (ResourceDocuments::organization($resource) || $data['kind'] === 'organization') {
            $request->validate(['document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:32768'], 'document_en' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:32768']]);
        }
        $oldDocuments = ['document' => $resource->document, 'document_en' => $resource->document_en];
        $newDocuments = [];
        $newImage = null;
        try {
            foreach (array_keys($oldDocuments) as $field) {
                if ($request->hasFile($field)) {
                    $path = $request->file($field)->storeAs('institutional-documents', Str::uuid().'.'.$request->file($field)->extension(), 'local');
                    if (!$path) throw new \RuntimeException('تعذّر حفظ الملف. حاول مرة أخرى.');
                    $newDocuments[$field] = $path;
                }
            }
            $newImage=$request->hasFile('image')?ContentImages::store($request->file('image')):null;
            $resource->fill(collect($data)->except(['document','document_en','image','reviewed','remove_document','remove_document_en','remove_image','manage_fees','fees','metadata'])->all());
            $resource->body_ar = InstitutionHtml::clean($data['body_ar'] ?? '');
            $resource->body_en = InstitutionHtml::clean($data['body_en'] ?? '');
            $metadata=$resource->metadata??[];
            foreach($data['metadata']??[]as $key=>$value){
                if(array_key_exists($key,\App\Support\FacultyProfiles::NETWORKS))$metadata[$key]=$value?\App\Support\FacultyProfiles::canonicalUrl($key,$value):'';
                elseif($value===null||$value==='')unset($metadata[$key]);else$metadata[$key]=$value;
            }
            if($request->has('manage_fees')&&$data['kind']==='admissions'){
                if($request->boolean('manage_fees')){
                    $metadata['fee_rows']=$data['fees'];
                    $resource->body_ar=AdmissionFees::replaceTable($resource->body_ar,AdmissionFees::table($data['fees'],false));
                    $resource->body_en=AdmissionFees::replaceTable($resource->body_en,AdmissionFees::table($data['fees'],true));
                }else unset($metadata['fee_rows']);
            }
            $resource->metadata=$metadata;
            if($newImage)$resource->image=$newImage;
            elseif($request->boolean('remove_image'))$resource->image=null;
            if (!$resource->exists) $resource->slug = Str::limit(Str::slug($data['title_en']), 100, '').'-'.Str::lower(Str::random(8));
            foreach (array_keys($oldDocuments) as $field) {
                if (isset($newDocuments[$field])) $resource->$field = $newDocuments[$field];
                elseif ($request->boolean('remove_'.$field)) $resource->$field = null;
            }
            $resource->reviewed_at = $data['status'] === 'published' ? now() : null;
            DB::transaction(function()use($resource){$resource->save();ContentEditing::protect($resource);});
        } catch (\Throwable $error) {
            foreach ($newDocuments as $path) Storage::disk('local')->delete($path);
            if($newImage)ContentImages::deleteOwned($newImage);
            throw $error;
        }
        foreach (array_unique(array_filter($oldDocuments)) as $path) {
            if (!str_contains($path, '..') && preg_match('~^institutional-documents/[A-Za-z0-9._-]+$~D', $path) && Storage::disk('local')->fileExists($path) && !InstitutionalResource::where('document', $path)->orWhere('document_en', $path)->exists()) Storage::disk('local')->delete($path);
        }
        if(\App\Support\Editorial::publisher()&&$resource->editorial_locked_at)return redirect()->route('admin_ministry_resources')->with('success','تم النشر. أي تصحيح لاحق يمر بطلب إلى المدقق.');
        return redirect()->route('admin_ministry_resource_edit', $resource)->with('success', 'تم حفظ المحتوى ومصدره. لا تظهر المسودات والأرشيف في الموقع العام.');
    }

    public function archive(InstitutionalResource $resource)
    {
        $resource->update(['status' => 'archived', 'reviewed_at' => null]);
        ContentEditing::protect($resource);
        return redirect()->route('admin_ministry_resources')->with('success', 'تمت أرشفة المحتوى وإخفاؤه من الموقع العام.');
    }

    public function resourceDocument(Request $request, InstitutionalResource $resource)
    {
        $request->validate(['lang' => ['sometimes', Rule::in(['ar', 'en'])]]);
        $language = $request->query('lang', 'ar');
        $path = ResourceDocuments::path($resource, $language);
        abort_unless($path, 404);
        return Storage::disk('local')->download($path,ResourceDocuments::filename($resource, $language, $path),['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }

    public function statistics(?InstitutionalStatistic $statistic=null)
    {
        return view('admin.ministry.statistics',['rows'=>InstitutionalStatistic::with('department')->orderByDesc('academic_year')->get(),'editing'=>$statistic,'departs'=>Depart::where('depart_category','educational')->get(),'metrics'=>config('institution.metrics')]);
    }

    public function saveStatistic(Request $request,?InstitutionalStatistic $statistic=null)
    {
        $rules=['academic_year'=>['required','regex:/^\d{4}-\d{4}$/'],'department_id'=>['required','integer','min:0'],'source_url'=>['required','url','max:4096'],'status'=>['required',Rule::in(['draft','published'])],'notes'=>['nullable','string','max:4000']];
        foreach(array_keys(config('institution.metrics'))as $metric)$rules[$metric]=['present','nullable','integer','min:0','max:100000000'];
        // Existing clients may omit unknown metrics; the editor submits all fields.
        foreach(array_keys(config('institution.metrics'))as $metric)if(!$request->has($metric))$request->merge([$metric=>null]);
        $data=$request->validate($rules);
        if((int)$data['department_id']!==0)$request->validate(['department_id'=>['exists:departs,id']]);
        if(!InstitutionCatalog::officialUrl($data['source_url']))throw \Illuminate\Validation\ValidationException::withMessages(['source_url'=>'أدخل رابط الإحصائية المنشورة من نطاق الكلية الرسمي.']);
        if(!collect($data)->only(array_keys(config('institution.metrics')))->contains(fn($v)=>$v!==null))throw \Illuminate\Validation\ValidationException::withMessages(['students'=>'أدخل رقماً موثّقاً واحداً على الأقل، واترك غير المتوفر فارغاً.']);
        $duplicate=InstitutionalStatistic::where('academic_year',$data['academic_year'])->where('department_id',$data['department_id'])->when($statistic,fn($q)=>$q->where('id','!=',$statistic->id))->exists();
        if($duplicate)throw \Illuminate\Validation\ValidationException::withMessages(['academic_year'=>'يوجد سجل لهذا العام والقسم. استخدم زر تعديل السجل الموجود.']);
        $statistic??=new InstitutionalStatistic();$statistic->fill($data)->save();
        return redirect()->route('admin_ministry_statistic_edit',$statistic)->with('success','تم حفظ السجل مع إبقاء بقية الأعوام والأقسام.');
    }

    public function hideStatistic(InstitutionalStatistic $statistic)
    {
        $statistic->update(['status'=>'draft']);
        return redirect()->route('admin_ministry_statistics')->with('success','تم إخفاء الإحصائية وحفظ بياناتها في الإدارة.');
    }

    public function feedback(Request $request)
    {
        $query=InstitutionalFeedback::latest();
        if(in_array($request->query('kind'),['contact','alumni','employer'],true))$query->where('kind',$request->query('kind'));
        if(in_array($request->query('status'),['new','in_progress','resolved'],true))$query->where('status',$request->query('status'));
        if($request->query('status')==='overdue')$query->whereNotIn('status',['resolved','closed'])->where('due_at','<',now());
        if(is_string($request->query('q'))&&trim($request->query('q'))!=='')$query->where('reference','like','%'.mb_substr(trim($request->query('q')),0,36).'%');
        return view('admin.ministry.feedback',['items'=>$query->paginate(25)->withQueryString(),'departments'=>Depart::pluck('depart_title','id')]);
    }

    public function updateFeedback(Request $request,InstitutionalFeedback $feedback)
    {
        $data=$request->validate(['status'=>['required',Rule::in(['new','in_progress','resolved'])],'internal_notes'=>['nullable','string','max:10000']]);
        $data['resolved_at']=$data['status']==='resolved'?now():null;
        $feedback->update($data);
        return back()->with('success','تم حفظ حالة المتابعة والملاحظات الداخلية.');
    }

    public function saveCounters(Request $request)
    {
        $data = $request->validate([
            'values' => ['required', 'array:'.implode(',', array_keys(\App\Support\HomeCounterVisibility::LABELS))],
            'values.*' => ['nullable', 'integer', 'between:0,100000000'],
            'source_url' => ['required', 'url', 'max:4096'],
            'reported_year' => ['nullable', 'string', 'regex:/^\d{4}(?:-\d{4})?$/'],
            'reviewed' => ['required', 'accepted'],
        ]);
        if (!InstitutionCatalog::officialUrl($data['source_url'])) throw \Illuminate\Validation\ValidationException::withMessages(['source_url' => 'أدخل رابط مصدر الأرقام على نطاق الكلية الرسمي.']);
        \App\Support\OfficialCounters::save($data['values'], $data['source_url'], $data['reported_year'] ?? null);
        return redirect()->to(route('admin_setting').'#official-counter-values')->with('success', 'تم حفظ قيم العدادات ومصدرها.');
    }

    public function resolve(InstitutionalFeedback $feedback)
    {
        $feedback->update(['status' => 'resolved', 'resolved_at' => now()]);
        return redirect()->back()->with('success', 'تم تسجيل معالجة الطلب.');
    }

    public function evidence(Request $request)
    {
        $data = $request->validate([
            'indicator' => ['required', Rule::in(array_keys(MinistryAudit::indicators()))],
            'state' => ['required', Rule::in(['pending', 'implemented', 'needs_content', 'hosting', 'verified', 'not_applicable'])],
            'note' => ['nullable', 'required_if:state,verified,not_applicable', 'string', 'max:6000'],
            'evidence_url' => ['nullable', 'url', 'max:4096', 'regex:~^https?://~i'],
            'private_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);
        $evidence = MinistryEvidence::firstOrNew(['indicator' => $data['indicator']]);
        $evidence->fill(collect($data)->except('private_document')->all());
        if ($request->hasFile('private_document')) $evidence->private_document = $request->file('private_document')->storeAs('ministry-evidence', Str::uuid().'.'.$request->file('private_document')->extension(), 'local');
        $evidence->reviewer_id = auth('admin')->id();
        $evidence->reviewed_at = now();
        $evidence->save();
        return redirect()->to(route('admin_ministry').'#indicator-'.str_replace('.', '-', $data['indicator']))->with('success', 'تم حفظ حالة البند ودليله. المستندات خاصة بلوحة الإدارة.');
    }

    public function privateDocument(MinistryEvidence $evidence)
    {
        abort_unless($evidence->private_document && str_starts_with($evidence->private_document, 'ministry-evidence/') && !str_contains($evidence->private_document, '..') && Storage::disk('local')->exists($evidence->private_document), 404);
        return Storage::disk('local')->download($evidence->private_document, basename($evidence->private_document), ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}

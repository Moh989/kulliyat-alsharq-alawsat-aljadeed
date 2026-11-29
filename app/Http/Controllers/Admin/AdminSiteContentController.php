<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContentOrigin;
use App\Models\InstitutionalResource;
use App\Models\InstitutionalFeedback;
use App\Models\Language;
use App\Models\Page;
use App\Models\Setting;
use App\Support\ContentEditing;
use App\Support\ContentImages;
use App\Support\InstitutionHtml;
use App\Support\ImportantLinks;
use App\Support\SiteContent;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminSiteContentController extends Controller
{
    public function __construct()
    {
        $this->middleware(function($request,$next){abort_unless(\App\Support\Editorial::reviewer(),403);return $next($request);});
    }

    public function index()
    {
        return view('admin.content.index',[
            'sections'=>SiteContent::directory(true),'counts'=>InstitutionalResource::get(['kind'])->countBy('kind'),
            'published'=>InstitutionalResource::published()->count(),'drafts'=>InstitutionalResource::where('status','draft')->count(),
            'statisticCount'=>\App\Models\InstitutionalStatistic::count(),
            'messages'=>InstitutionalFeedback::whereNotIn('status',['resolved','closed'])->count(),
        ]);
    }

    public function home()
    {
        return view('admin.content.home',['blocks'=>SiteContent::home(),'setting'=>Setting::findOrFail(1)]);
    }

    public function chat()
    {
        abort_unless(auth('admin')->user()->user_type==='admin',403);
        return view('admin.content.chat',['enabled'=>SiteContent::chatEnabled()]);
    }

    public function saveChat(Request $request)
    {
        abort_unless(auth('admin')->user()->user_type==='admin',403);
        $request->validate(['enabled'=>['required','boolean']]);
        $settings=SiteContent::read('chat');
        $settings['enabled']=$request->boolean('enabled');
        SiteContent::write('chat',$settings);
        return redirect()->route('admin_content_chat')->with('success',$settings['enabled']?'تم تشغيل الجات بوت.':'تم تعطيل الجات بوت.');
    }

    public function links()
    {
        abort_unless(auth('admin')->user()->user_type === 'admin',403);
        $catalog = ImportantLinks::catalog(true);
        return view('admin.content.links', ['catalog'=>$catalog, 'items'=>ImportantLinks::rows($catalog), 'revision'=>ImportantLinks::revision()]);
    }

    public function saveLinks(Request $request)
    {
        abort_unless(auth('admin')->user()->user_type === 'admin',403);
        if ($request->boolean('links_form') && !$request->exists('items')) $request->merge(['items'=>[]]);
        $catalog = ImportantLinks::catalog(true);
        $urlRule = function ($attribute,$value,$fail) {
            if ($value && !ImportantLinks::safeUrl($value)) $fail('أدخل رابط HTTP أو HTTPS صحيحاً، أو مساراً داخل الموقع يبدأ بـ / أو #.');
        };
        $data = $request->validate([
            'revision'=>['required','string','size:64'],
            'items'=>['present','array','max:'.ImportantLinks::MAX_LINKS],
            'items.*'=>['required','array:'.implode(',',array_keys(ImportantLinks::emptyRow()))],
            'items.*.id'=>['required','string','max:60','regex:/^[A-Za-z0-9-]+$/D','distinct'],
            'items.*.source'=>['required','string',Rule::in(array_keys($catalog))],
            'items.*.title_ar'=>['required','string','max:200'], 'items.*.title_en'=>['required','string','max:200'],
            'items.*.description_ar'=>['nullable','string','max:300'], 'items.*.description_en'=>['nullable','string','max:300'],
            'items.*.url'=>['nullable','required_if:items.*.source,custom','string','max:2048',$urlRule],
            'items.*.url_en'=>['nullable','string','max:2048',$urlRule],
            'items.*.icon'=>['required',Rule::in(array_keys(ImportantLinks::ICONS))],
            'items.*.enabled'=>['required','boolean'], 'items.*.featured'=>['required','boolean'], 'items.*.open_new_tab'=>['required','boolean'],
        ], [
            'items.max'=>'يمكن إضافة'.ImportantLinks::MAX_LINKS.' رابطاً كحد أقصى.',
            'items.*.title_ar.required'=>'أدخل عنوان كل رابط بالعربية.', 'items.*.title_en.required'=>'أدخل عنوان كل رابط بالإنكليزية.',
            'items.*.url.required_if'=>'أدخل وجهة الرابط المخصص.', 'items.*.source.in'=>'وجهة أحد الروابط لم تعد متاحة. اختر وجهة أخرى أو احذف الرابط.',
            'items.*.id.distinct'=>'توجد بطاقة مكررة. أعد تحميل الصفحة.',
        ]);
        $items = [];
        foreach ($data['items'] as $item) {
            $item = array_replace(ImportantLinks::emptyRow(),$item);
            foreach (['enabled','featured','open_new_tab'] as $field) $item[$field] = (bool)$item[$field];
            foreach (['title_ar','title_en','description_ar','description_en','url','url_en'] as $field) $item[$field] = trim($item[$field] ?? '');
            $items[] = $item;
        }
        ImportantLinks::save($items,$data['revision']);
        return redirect()->route('admin_content_links')->with('success','تم حفظ الروابط المهمة وترتيبها وظهورها في الرئيسية باللغتين.');
    }

    public function saveHome(Request $request)
    {
        $layout=$this->validateLayout($request,array_keys(SiteContent::HOME));
        SiteContent::write('home',$layout);
        $setting=Setting::findOrFail(1);$titles=json_decode((string)$setting->home_ranking_titles,true)??[];
        foreach(['ar','en']as $lang)$titles[$lang]['section']=$layout['numbers']['title_'.$lang];
        $setting->home_ranking_titles=json_encode($titles,JSON_UNESCAPED_UNICODE);$setting->save();ContentEditing::protect($setting);
        return back()->with('success','تم حفظ عناوين الرئيسية وترتيبها وظهورها.');
    }

    private function validateLayout(Request $request,array $keys): array
    {
        $data=$request->validate([
            'blocks'=>['required','array:'.implode(',',$keys),'size:'.count($keys)],
            'blocks.*'=>['required','array:enabled,order,title_ar,title_en,eyebrow_ar,eyebrow_en'],
            'blocks.*.enabled'=>['required','boolean'],'blocks.*.order'=>['required','integer','between:0,10000','distinct'],
            'blocks.*.eyebrow_ar'=>['sometimes','nullable','string','max:200'],'blocks.*.eyebrow_en'=>['sometimes','nullable','string','max:200'],
            'blocks.*.title_ar'=>['required','string','max:200'],'blocks.*.title_en'=>['required','string','max:200'],
        ]);
        foreach($keys as $key)if(!isset($data['blocks'][$key]))throw \Illuminate\Validation\ValidationException::withMessages(['blocks'=>'قائمة الأقسام غير مكتملة. أعد تحميل الصفحة.']);
        return $data['blocks'];
    }

    public function saveCopy(Request $request)
    {
        $fields=['home_mission','home_mission_en','ranking_overview_text','ranking_overview_text_en','ranking_global','ranking_global_en','ranking_arabian','ranking_arabian_en','ranking_local','ranking_local_en'];
        $rules=array_fill_keys($fields,['present','nullable','string','max:200000']);
        foreach(['global','arabian','local']as $key)foreach(['ar','en']as $lang)$rules['titles.'.$lang.'.'.$key]=['required','string','max:200'];
        $data=$request->validate($rules);$setting=Setting::findOrFail(1);
        foreach($fields as $field)$setting->$field=InstitutionHtml::clean($data[$field]??'');
        $titles=json_decode((string)$setting->home_ranking_titles,true)??[];
        foreach(['ar','en']as $lang)foreach(['global','arabian','local']as $key)$titles[$lang][$key]=$data['titles'][$lang][$key];
        $setting->home_ranking_titles=json_encode($titles,JSON_UNESCAPED_UNICODE);$setting->save();ContentEditing::protect($setting);
        return back()->with('success','تم حفظ نبذة الرئيسية ولماذا كليتنا وبطاقات الأرقام بالعربية والإنكليزية.');
    }

    public function bindings()
    {
        $pages=[];foreach(['ar','en']as $locale)$pages[$locale]=Page::where('language_id',Language::where('short_name',$locale)->value('id'))->first();
        return view('admin.content.bindings',['bindings'=>SiteContent::bindings(),'resources'=>InstitutionalResource::orderBy('title_ar')->get(),'pages'=>$pages]);
    }

    public function saveBindings(Request $request)
    {
        $rules=['bindings'=>['required','array:about,admissions,organization']];
        foreach(['about','admissions','organization']as $key)$rules['bindings.'.$key]=['present','nullable','string',Rule::exists('institutional_resources','slug')];
        foreach(['ar','en']as $lang)foreach(['about','faq']as $key){$rules['pages.'.$lang.'.'.$key.'_title']=['required','string','max:200'];$rules['pages.'.$lang.'.'.$key.'_status']=['required',Rule::in(['Show','Hide'])];}
        $data=$request->validate($rules);
        foreach(['ar','en']as $lang){$page=Page::where('language_id',Language::where('short_name',$lang)->value('id'))->firstOrFail();foreach($data['pages'][$lang]as $field=>$value)$page->$field=$value;$page->save();ContentEditing::protect($page);}
        SiteContent::write('bindings',array_map(fn($value)=>$value??'',$data['bindings']));
        return back()->with('success','تم ربط الصفحات بالمواد المحددة. أي تعديل على المادة يظهر في الصفحة نفسها.');
    }

    public function directory()
    {
        return view('admin.content.directory',['sections'=>SiteContent::directory(true)]);
    }

    public function saveDirectory(Request $request)
    {
        SiteContent::write('directory',$this->validateLayout($request,array_keys(config('institution.sections'))));
        return back()->with('success','تم حفظ عناوين أبواب الدليل وترتيبها وظهورها.');
    }

    public function contact()
    {
        return view('admin.content.contact',['setting'=>Setting::findOrFail(1)]);
    }

    public function saveContact(Request $request)
    {
        $rules=['address_ar'=>['required','string','max:1000'],'address_en'=>['required','string','max:1000'],
            'footer_ar'=>['nullable','string','max:2000'],'footer_en'=>['nullable','string','max:2000'],'map_url'=>['required','url','max:2048','regex:~^https://~'],
            'email_visible'=>['required','boolean'],'socials_visible'=>['required','boolean'],
            'email'=>['required','email','max:200'],'phone'=>['nullable','string','max:60','regex:/^[0-9+()\s-]+$/']];
        foreach(['facebook','instagram','youtube','linkedin']as $network)$rules[$network]=['nullable','url','max:2048','regex:~^https://~'];
        $data=$request->validate($rules);$setting=Setting::findOrFail(1);
        $hosts=['facebook'=>['facebook.com','www.facebook.com'],'instagram'=>['instagram.com','www.instagram.com'],'youtube'=>['youtube.com','www.youtube.com'],'linkedin'=>['linkedin.com','www.linkedin.com']];
        foreach($hosts as $network=>$allowed){$url=$data[$network]??'';$parts=parse_url($url);if($url&&(!in_array(strtolower($parts['host']??''),$allowed,true)||isset($parts['user'])||isset($parts['port'])||isset($parts['pass'])))throw \Illuminate\Validation\ValidationException::withMessages([$network=>'أدخل رابط HTTPS صحيحاً لحساب '.$network]);$setting->{'top_bar_'.$network}=$url?ltrim($parts['path']??'','/').(!empty($parts['query'])?'?'.$parts['query']:''):'';}
        $setting->top_bar_email_status=$request->boolean('email_visible')?'Show':'Hide';$setting->top_bar_social_media_status=$request->boolean('socials_visible')?'Show':'Hide';
        $setting->top_bar_email=$data['email'];$setting->top_bar_tel=$data['phone']??'';$setting->save();ContentEditing::protect($setting);
        SiteContent::write('contact',array_intersect_key($data,array_flip(['address_ar','address_en','footer_ar','footer_en','map_url'])));
        return back()->with('success','تم تحديث بيانات الاتصال والعنوان والحسابات الاجتماعية.');
    }

    public function uploadImage(Request $request)
    {
        $request->validate(['image'=>['required','image','mimes:jpg,jpeg,png,webp','max:5120']]);
        $path=ContentImages::store($request->file('image'));
        return response()->json(['url'=>'/'.$path]);
    }
}

<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Depart,dynamicPages,ContentRevision};
use App\Support\{DynamicPageLinks,Editorial};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Validation\ValidationException;

final class AdminDynamicPageLinksController extends Controller
{
    public function __construct(){ $this->middleware(function($request,$next){abort_unless(Editorial::reviewer(),403);return $next($request);}); }
    private function location(Request $request): array
    {
        $data=$request->validate(['department'=>'required|integer|min:0','locale'=>'required|in:ar,en']);
        if((int)$data['department']!==0)Depart::findOrFail($data['department']);
        return [(int)$data['department'],$data['locale']];
    }
    public function index(Request $request)
    {
        $request->merge(['department'=>$request->query('department',0),'locale'=>$request->query('locale','ar')]);
        [$department,$locale]=$this->location($request);$items=DynamicPageLinks::group($department,$locale);$revision=DynamicPageLinks::revision($department,$locale);
        return view('admin.dynamicPages.links',['department'=>$department,'locale'=>$locale,'items'=>$items,'revision'=>$revision,'departments'=>Depart::orderBy('depart_title')->get(),'pages'=>dynamicPages::with('rDepart')->orderBy('page_title')->get()]);
    }
    public function save(Request $request)
    {
        [$department,$locale]=$this->location($request);
        if($request->boolean('links_form')&&!$request->exists('links'))$request->merge(['links'=>[]]);
        $data=$request->validate(['revision'=>'required|string|size:64','links'=>'present|array|max:250','links.*'=>'array:page_id,label,is_visible','links.*.page_id'=>'required|integer|distinct|exists:dynamic_pages,id','links.*.label'=>'nullable|string|max:255','links.*.is_visible'=>'required|boolean']);
        DB::transaction(function()use($data,$department,$locale){
            if(!hash_equals(DynamicPageLinks::revision($department,$locale),$data['revision']))throw ValidationException::withMessages(['revision'=>'تغيّرت الروابط بعد فتح الصفحة. حدّثها قبل الحفظ.']);
            $before=DynamicPageLinks::group($department,$locale);
            DB::table('dynamic_page_links')->where('depart_id',$department)->where('locale',$locale)->delete();
            foreach($data['links']as $i=>$link)DB::table('dynamic_page_links')->insert(['page_id'=>$link['page_id'],'depart_id'=>$department,'locale'=>$locale,'label'=>trim($link['label']??'')?:null,'is_visible'=>(bool)$link['is_visible'],'sort_order'=>($i+1)*10]);
            $after=DynamicPageLinks::group($department,$locale);
            if($before!==$after&&Schema::hasTable('content_revisions')){
                $actor=auth('admin')->user();ContentRevision::create(['entity_type'=>'page_links','entity_id'=>$department,'entity_title'=>'ترتيب روابط الصفحات — '.($department?Depart::find($department)->depart_title:'الرئيسية').' — '.$locale,'actor_id'=>$actor->id,'actor_name'=>$actor->name,'actor_role'=>$actor->user_type,'event'=>'updated','before'=>['links'=>$before],'after'=>['links'=>$after],'created_at'=>now('UTC')->format('Y-m-d H:i:s.u')]);
            }
        });
        return redirect()->route('admin_dynamicPages_links',compact('department','locale'))->with('success','تم حفظ ترتيب الروابط وعناوينها وظهورها.');
    }
}

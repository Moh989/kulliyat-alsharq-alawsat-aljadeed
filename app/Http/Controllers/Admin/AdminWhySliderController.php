<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\WhyCollegeSlider;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class AdminWhySliderController extends Controller
{
    public function __construct()
    {
        $this->middleware(function($request,$next){abort_unless(auth('admin')->user()->user_type==='admin',403);return $next($request);});
    }

    public function index(Request $request)
    {
        $config=WhyCollegeSlider::load();$revision=WhyCollegeSlider::revision();
        $selected=$request->query('slide',$config['slides'][0]['id']??'new');
        $editing=$selected==='new'?WhyCollegeSlider::emptySlide():collect($config['slides'])->firstWhere('id',$selected);
        abort_unless($editing,404);
        return view('admin.why-slider',compact('config','revision','editing'));
    }

    public function settings(Request $request)
    {
        $data=$request->validate(['revision'=>'required|string|size:64','enabled'=>'required|boolean','autoplay'=>'required|boolean','interval'=>'required|integer|min:4|max:20','transition_ms'=>'required|integer|min:250|max:1500']);
        WhyCollegeSlider::change(function($config)use($data){$config['settings']=['enabled'=>(bool)$data['enabled'],'autoplay'=>(bool)$data['autoplay'],'interval'=>(int)$data['interval'],'transition_ms'=>(int)$data['transition_ms']];return $config;},$data['revision']);
        return redirect()->route('admin_content_why_slider')->with('success','تم حفظ إعدادات سلايدر لماذا كليتنا.');
    }

    public function save(Request $request,?string $slide=null)
    {
        $data=$request->validate([
            'revision'=>'required|string|size:64','image'=>[$slide?'nullable':'required','image','mimes:jpg,jpeg,png,webp','max:8192','dimensions:min_width=640,min_height=360,max_width=8000,max_height=8000'],
            'caption_ar'=>'nullable|string|max:200','caption_en'=>'nullable|string|max:200','alt_ar'=>'nullable|string|max:200','alt_en'=>'nullable|string|max:200',
            'enabled'=>'required|boolean','focal_x'=>'required|integer|min:0|max:100','focal_y'=>'required|integer|min:0|max:100',
        ],['image.required'=>'اختر صورة للشريحة الجديدة.','image.dimensions'=>'اختر صورة بقياس640 ×360 بكسل على الأقل، وبحد أقصى8000 ×8000.','image.max'=>'حجم الصورة يجب ألا يتجاوز8 ميغابايت.']);
        $uploaded=$request->hasFile('image')?WhyCollegeSlider::store($request->file('image')):null;
        $previous=null;$id=$slide??bin2hex(random_bytes(12));
        try{
            WhyCollegeSlider::change(function($config)use($data,$slide,$id,$uploaded,&$previous){
                $index=$slide?array_search($slide,array_column($config['slides'],'id'),true):false;
                if($slide)abort_if($index===false,404);
                elseif(count($config['slides'])>=WhyCollegeSlider::MAX_SLIDES)throw ValidationException::withMessages(['image'=>'يمكن إضافة12 صورة كحد أقصى.']);
                $row=$slide?$config['slides'][$index]:WhyCollegeSlider::emptySlide();
                foreach(['caption_ar','caption_en','alt_ar','alt_en']as $field)$row[$field]=trim($data[$field]??'');
                foreach(['focal_x','focal_y']as $field)$row[$field]=(int)$data[$field];
                $row['enabled']=(bool)$data['enabled'];$row['id']=$id;
                if($uploaded){$previous=$row['image'];$row['image']=$uploaded;}
                if($slide)$config['slides'][$index]=$row;else $config['slides'][]=$row;
                return $config;
            },$data['revision']);
        }catch(\Throwable $e){WhyCollegeSlider::deleteOwned($uploaded);throw $e;}
        WhyCollegeSlider::deleteOwned($previous);
        return redirect()->route('admin_content_why_slider',['slide'=>$id])->with('success','تم حفظ الصورة ونصوصها في سلايدر لماذا كليتنا.');
    }

    public function delete(Request $request,string $slide)
    {
        $data=$request->validate(['revision'=>'required|string|size:64']);$previous=null;
        WhyCollegeSlider::change(function($config)use($slide,&$previous){
            $index=array_search($slide,array_column($config['slides'],'id'),true);abort_if($index===false,404);
            $previous=$config['slides'][$index]['image'];array_splice($config['slides'],$index,1);return $config;
        },$data['revision']);
        WhyCollegeSlider::deleteOwned($previous);
        return redirect()->route('admin_content_why_slider')->with('success','تم حذف الصورة من السلايدر.');
    }

    public function order(Request $request)
    {
        $data=$request->validate(['revision'=>'required|string|size:64','order'=>'present|array|max:12','order.*'=>'required|string|max:60|distinct']);
        WhyCollegeSlider::change(function($config)use($data){
            $current=array_column($config['slides'],'id');$incoming=$data['order'];sort($current);$expected=$incoming;sort($expected);
            if($current!==$expected)throw ValidationException::withMessages(['order'=>'ترتيب الصور لا يطابق القائمة الحالية. حدّث الصفحة ثم أعد المحاولة.']);
            $rows=collect($config['slides'])->keyBy('id');$config['slides']=array_map(fn($id)=>$rows[$id],$incoming);return $config;
        },$data['revision']);
        return redirect()->route('admin_content_why_slider')->with('success','تم حفظ ترتيب صور لماذا كليتنا.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Depart;
use App\Support\DepartmentSlider;
use App\Support\HomeSlider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class AdminHomeSliderController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(Auth::guard('admin')->user()->user_type === 'admin', 403);
            return $next($request);
        });
    }

    private function department(): ?Depart
    {
        $request=request();
        if (!$request->routeIs('admin_department_slider*') || $request->route('department') === null) return null;
        if (!$request->attributes->has('meuc_slider_department')) {
            $request->attributes->set('meuc_slider_department',Depart::findOrFail($request->route('department')));
        }
        return $request->attributes->get('meuc_slider_department');
    }

    private function configuration(): array
    {
        return ($department=$this->department()) ? DepartmentSlider::load($department) : HomeSlider::load();
    }

    private function revision(): string
    {
        return ($department=$this->department()) ? DepartmentSlider::revision($department->id) : HomeSlider::revision();
    }

    private function change(callable $change, ?string $revision): void
    {
        if ($department=$this->department()) DepartmentSlider::change($department,$change,$revision);
        else HomeSlider::change($change,$revision);
    }

    private function studioUrl(string $action='', array $parameters=[]): string
    {
        $department=$this->department();
        return route(($department ? 'admin_department_slider' : 'admin_home_slider').($action ? '_'.$action : ''),
            $department ? array_merge(['department'=>$department->id],$parameters) : $parameters);
    }

    public function departments(Request $request)
    {
        $request->validate(['department'=>['sometimes','required','integer','exists:departs,id']]);
        if ($request->filled('department')) return redirect()->route('admin_department_slider',['department'=>$request->integer('department')]);
        return view('admin.department-sliders',['departments'=>Depart::orderBy('depart_category')->orderBy('depart_title')->get()]);
    }

    public function index(Request $request)
    {
        $department = $this->department();
        $slider = $this->configuration();
        $selectedId = $request->query('slide', $slider['slides'][0]['id'] ?? 'new');
        $editing = $selectedId === 'new' ? array_replace(HomeSlider::emptySlide(), ['image' => $department ? DepartmentSlider::image($department) : HomeSlider::legacyImage()])
            : collect($slider['slides'])->firstWhere('id', $selectedId);
        abort_unless($editing, 404);
        $revision = $this->revision();
        $news = Post::where('depart_id', $department?->id ?? 0)->where('is_slider', 1)->latest('id')->limit(10)->get();
        $studioRoute=fn($action='',array $parameters=[])=>$this->studioUrl($action,$parameters);
        $studioPublicUrl=$department ? route('departs',$department->id) : route('home');
        $departments=$department ? Depart::orderBy('depart_category')->orderBy('depart_title')->get() : collect();
        return view('admin.home-slider', compact('slider', 'editing', 'revision', 'news','department','studioRoute','studioPublicUrl','departments'));
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'revision' => ['required', 'string', 'size:64'],
            'settings' => ['required', 'array:enabled,autoplay,pause_on_hover,include_news,interval,transition_ms,effect,mouse_effect,mouse_strength,ken_burns,glyphs,show_controls,show_pagination,height,mobile_height'],
            'settings.enabled' => ['required', 'boolean'], 'settings.autoplay' => ['required', 'boolean'],
            'settings.pause_on_hover' => ['required', 'boolean'], 'settings.include_news' => ['required', 'boolean'],
            'settings.interval' => ['required', 'integer', 'between:4,20'],
            'settings.transition_ms' => ['required', 'integer', 'between:400,2200'],
            'settings.effect' => ['required', Rule::in(['dynamic', 'cinematic', 'fade', 'slide'])],
            'settings.mouse_effect' => ['required', 'boolean'], 'settings.mouse_strength' => ['required', 'integer', 'between:0,30'],
            'settings.ken_burns' => ['required', 'boolean'], 'settings.glyphs' => ['required', 'boolean'], 'settings.show_controls' => ['required', 'boolean'],
            'settings.show_pagination' => ['required', 'boolean'],
            'settings.height' => ['required', 'integer', 'between:560,860'],
            'settings.mobile_height' => ['required', 'integer', 'between:600,860'],
        ]);
        $settings = $data['settings'];
        foreach (['enabled','autoplay','pause_on_hover','include_news','mouse_effect','ken_burns','glyphs','show_controls','show_pagination'] as $key) $settings[$key] = (bool) $settings[$key];
        foreach (['interval','transition_ms','mouse_strength','height','mobile_height'] as $key) $settings[$key] = (int) $settings[$key];
        $this->change(function ($slider) use ($settings) { $slider['settings'] = $settings; return $slider; }, $data['revision']);
        return redirect($this->studioUrl())->with('success', 'تم حفظ إعدادات الحركة والعرض.');
    }

    public function store(Request $request)
    {
        return $this->saveSlide($request);
    }

    public function update(Request $request)
    {
        return $this->saveSlide($request, (string)$request->route('id'));
    }

    private function saveSlide(Request $request, ?string $id = null)
    {
        $urlRule = function ($attribute, $value, $fail) {
            if (!is_string($value) || preg_match('/[\x00-\x20\\\\]/', $value)) return $fail('أدخل رابطاً صحيحاً بدون مسافات.');
            if (str_starts_with($value, '/') && !str_starts_with($value, '//')) return;
            if (str_starts_with($value, '#')) return;
            $parts = parse_url($value);
            if (!filter_var($value, FILTER_VALIDATE_URL) || !in_array(strtolower($parts['scheme'] ?? ''), ['http','https'], true) || isset($parts['user']) || isset($parts['pass'])) {
                $fail('استخدم رابط الموقع الذي يبدأ بـ / أو رابط https:// صالحاً.');
            }
        };
        $rules = [
            'revision' => ['required', 'string', 'size:64'], 'enabled' => ['required', 'boolean'],
            'title_ar' => ['required', 'string', 'max:110'], 'title_en' => ['nullable', 'string', 'max:140'],
            'position' => ['required', Rule::in(['start','center','end'])],
            'vertical' => ['required', Rule::in(['top','center','bottom'])],
            'title_size' => ['required', Rule::in(['small','medium','large'])],
            'overlay' => ['required', 'integer', 'between:30,90'],
            'image' => [$id === null ? 'required' : 'nullable', 'file', 'image', 'mimetypes:image/jpeg,image/png,image/webp', 'max:8192', 'dimensions:min_width=640,min_height=360,max_width=10000,max_height=10000'],
        ];
        foreach (['ar','en'] as $language) {
            $rules['eyebrow_'.$language] = ['nullable','string','max:90'];
            $rules['description_'.$language] = ['nullable','string','max:280'];
            $rules['button_'.$language] = ['nullable','string','max:45'];
            $rules['secondary_'.$language] = ['nullable','string','max:45'];
        }
        foreach (['button','secondary'] as $field) $rules[$field.'_url'] = ['nullable','required_with:'.$field.'_ar,'.$field.'_en','string','max:2048',$urlRule];
        foreach (['focal_x','focal_y','mobile_focal_x','mobile_focal_y'] as $field) $rules[$field] = ['required','integer','between:0,100'];
        $data = $request->validate($rules, [
            'image.required' => 'اختر صورة للشريحة الجديدة.', 'image.dimensions' => 'الحد الأدنى للصورة 640 × 360 بكسل، والأقصى 10000 × 10000.',
            'image.max' => 'الحد الأقصى للصورة 8 ميغابايت.', 'title_ar.required' => 'أدخل عنوان الشريحة بالعربية.',
            'button_url.required_with' => 'أدخل رابط الزر الرئيسي، أو امسح نصّه بالعربية والإنكليزية إذا لا تريده أن يظهر.',
            'secondary_url.required_with' => 'أدخل رابط الزر الثانوي، أو امسح نصّه بالعربية والإنكليزية إذا لا تريده أن يظهر.',
        ], [
            'button_url'=>'رابط الزر الرئيسي','secondary_url'=>'رابط الزر الثانوي',
            'button_ar'=>'نص الزر الرئيسي بالعربية','button_en'=>'نص الزر الرئيسي بالإنكليزية',
            'secondary_ar'=>'نص الزر الثانوي بالعربية','secondary_en'=>'نص الزر الثانوي بالإنكليزية',
            'title_ar'=>'عنوان الشريحة بالعربية','title_en'=>'عنوان الشريحة بالإنكليزية','image'=>'صورة الشريحة',
        ]);
        $imagePath = null;
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $extension = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$image->getMimeType()];
            $prefix = ($department=$this->department()) ? 'meuc-dept-slide-'.$department->id.'-' : 'meuc-slide-';
            $imagePath = 'uploads/'.$prefix.bin2hex(random_bytes(16)).'.'.$extension;
            $image->move(public_path('uploads'), basename($imagePath));
        }
        $newId = $id ?? bin2hex(random_bytes(8));
        try {
            $this->change(function ($slider) use ($data, $id, $newId, $imagePath) {
                $index = $id === null ? null : array_search($id, array_column($slider['slides'], 'id'), true);
                abort_if($index === false, 404);
                if ($id === null && count($slider['slides']) >= 20) throw ValidationException::withMessages(['title_ar'=>'الحد الأقصى 20 شريحة.']);
                $slide = $id === null ? HomeSlider::emptySlide() : $slider['slides'][$index];
                foreach (array_keys(HomeSlider::emptySlide()) as $field) {
                    if (in_array($field,['id','image'],true)) continue;
                    $slide[$field] = $data[$field] ?? '';
                }
                $slide['enabled'] = (bool) $slide['enabled']; $slide['id'] = $newId;
                if ($imagePath) $slide['image'] = $imagePath;
                if ($id === null) $slider['slides'][] = $slide;
                else $slider['slides'][$index] = $slide;
                return $slider;
            }, $data['revision']);
        } catch (\Throwable $error) {
            if ($imagePath) File::delete(public_path($imagePath));
            throw $error;
        }
        return redirect($this->studioUrl('', ['slide'=>$newId]))->with('success','تم حفظ الشريحة. التعديلات ظاهرة في الموقع.');
    }

    public function delete(Request $request)
    {
        $id=(string)$request->route('id');
        $request->validate(['revision'=>['required','string','size:64']]);
        $this->change(function ($slider) use ($id) {
            abort_unless(collect($slider['slides'])->contains('id',$id),404);
            $slider['slides'] = array_values(array_filter($slider['slides'],fn ($slide)=>$slide['id']!==$id));
            return $slider;
        }, $request->revision);
        return redirect($this->studioUrl())->with('success','تم حذف الشريحة.');
    }

    public function reorder(Request $request)
    {
        $data=$request->validate(['revision'=>['required','string','size:64'],'order'=>['required','array','max:20'],'order.*'=>['required','string','distinct','max:40']]);
        $this->change(function ($slider) use ($data) {
            $ids=array_column($slider['slides'],'id'); $order=$data['order'];
            if (count($ids)!==count($order) || array_diff($ids,$order) || array_diff($order,$ids)) throw ValidationException::withMessages(['order'=>'قائمة الشرائح تغيّرت. حدّث الصفحة.']);
            $byId=array_column($slider['slides'],null,'id');
            $slider['slides']=array_map(fn ($id)=>$byId[$id],$order);
            return $slider;
        },$data['revision']);
        return redirect($this->studioUrl())->with('success','تم حفظ ترتيب الشرائح.');
    }

    public function preview(Request $request)
    {
        $department=$this->department();
        $slider=$this->configuration();
        $language=$request->query('lang')==='en' ? 'en' : 'ar';
        $id=$request->query('slide',$slider['slides'][0]['id']??'new');
        $slide=collect($slider['slides'])->firstWhere('id',$id) ?? array_replace(HomeSlider::emptySlide(),['id'=>'new','enabled'=>true,'image'=>$department ? DepartmentSlider::image($department) : HomeSlider::legacyImage()]);
        $slide['enabled']=true; $slider['slides']=[$slide];
        $slider['settings']['enabled']=true; $slider['settings']['autoplay']=false; $slider['settings']['include_news']=false;
        $slides=HomeSlider::slides($slider,collect(),$language);
        return response()->view('admin.home-slider-preview',compact('slider','slides','language','department'))->header('X-Frame-Options','SAMEORIGIN')->header('Cache-Control','no-store');
    }
}

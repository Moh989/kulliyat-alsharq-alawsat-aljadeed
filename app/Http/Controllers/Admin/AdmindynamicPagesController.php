<?php
/**
 * Middle East University College (meuc.edu.iq)
 * Copyright (c) 2026 — All Rights Reserved.
 * Proprietary and confidential. See the LICENSE file at the project root.
 * Unauthorized copying, modification, or distribution is prohibited.
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\dynamicPages;
use App\Models\Depart;
use App\Models\Tag;
use App\Support\ContentImages;
use App\Support\Editorial;
use App\Support\{DynamicPageLinks,ContentEditing};
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Auth;
use DB;

class AdmindynamicPagesController extends Controller
{
    private function managedPages()
    {
        $admin = Auth::guard('admin')->user();
        $query = dynamicPages::query();
        if (Editorial::reviewer()) return $query;
        if ($admin->user_type === 'publisher') return $query->where('admin_id',$admin->id);
        if ($admin->user_type === 'media') return $query->where('depart_id', 0);
        abort_unless($admin->user_type === 'depart' && (int) $admin->depart_id > 0, 403);
        return $query->where('depart_id', $admin->depart_id);
    }

    private function placementOptions(): array
    {
        $admin = Auth::guard('admin')->user();
        $this->managedPages();
        $departments = Depart::whereIn('depart_category', ['administration', 'educational'])->orderBy('depart_title');
        $locations = dynamicPages::LOCATIONS;
        if ($admin->user_type === 'media') {
            $locations = ['home' => $locations['home']];
            $departments->whereRaw('1 = 0');
        } elseif ($admin->user_type === 'depart' || ($admin->user_type === 'publisher' && (int)$admin->depart_id > 0)) {
            $department = Depart::findOrFail($admin->depart_id);
            abort_unless(isset($locations[$department->depart_category]), 403);
            $locations = [$department->depart_category => $locations[$department->depart_category]];
            $departments->whereKey($department->id);
        }
        return ['locations' => $locations, 'departments' => $departments->get()];
    }

    public function show(Request $request)
    {
        $filters = $request->validate([
            'page_location' => ['nullable', 'string', Rule::in(array_keys(dynamicPages::LOCATIONS))],
            'depart_id' => ['nullable', 'integer', 'exists:departs,id'],
        ]);
        $query = $this->managedPages()->with('rLanguage', 'rAdmin', 'rDepart');
        if (($filters['page_location'] ?? '') === 'home') $query->where('depart_id', 0);
        elseif (!empty($filters['page_location'])) $query->where(function($q)use($filters){
            $q->whereHas('rDepart',fn($d)=>$d->where('depart_category',$filters['page_location']));
            if(DynamicPageLinks::available())$q->orWhereIn('id',DB::table('dynamic_page_links')->join('departs','departs.id','=','dynamic_page_links.depart_id')->where('departs.depart_category',$filters['page_location'])->select('page_id'));
        });
        if (!empty($filters['depart_id']) && ($filters['page_location'] ?? '') !== 'home') $query->where(function($q)use($filters){
            $q->where('depart_id',$filters['depart_id']);if(DynamicPageLinks::available())$q->orWhereIn('id',DB::table('dynamic_page_links')->where('depart_id',$filters['depart_id'])->select('page_id'));
        });
        if(Schema::hasColumn('dynamic_pages','source_order'))$query->orderBy('source_order');
        return view('admin.dynamicPages_show', array_merge($this->placementOptions(), ['posts' => $query->orderBy('id')->get()]));
    }

    public function create()
    {
        return view('admin.dynamicPages_create', $this->placementOptions());
    }

    public function uploadImage(Request $request)
    {
        $this->placementOptions();
        $request->validate(['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        return response()->json(['url' => '/'.ContentImages::store($request->file('image'))]);
    }

    private function destination(Request $request, ?dynamicPages $page = null): int
    {
        $admin = Auth::guard('admin')->user();
        $options = $this->placementOptions();
        // Preserve the destination for older forms that were already open before this change.
        $location = $request->input('page_location', $page?->page_location ?? array_key_first($options['locations']));
        $request->validate(['page_location' => ['sometimes', 'required', 'string', Rule::in(array_keys(dynamicPages::LOCATIONS))]]);
        abort_unless(isset($options['locations'][$location]), 403);
        if ($location === 'home') return 0;
        $departmentId = $request->input('depart_id', $page?->depart_id ?? ($admin->user_type === 'depart' ? $admin->depart_id : null));
        $department = filter_var($departmentId, FILTER_VALIDATE_INT) ? Depart::find($departmentId) : null;
        if (!$department || $department->depart_category !== $location) {
            throw ValidationException::withMessages(['depart_id' => 'اختر قسماً تابعاً لنوع الموقع المحدد.']);
        }
        abort_unless(Editorial::reviewer() || ($admin->user_type === 'publisher' && ((int)$admin->depart_id===0 || (int)$admin->depart_id===$department->id)) || ($admin->user_type === 'depart' && (int) $admin->depart_id === $department->id), 403);
        return $department->id;
    }

    public function store(Request $request)
    {
        $depart_id = $this->destination($request);

        // Define validation rules
        $validation_rules = [
            'page_title' => 'required|string|max:255',
            'page_title_en' => 'sometimes|nullable|string|max:255',
            'language_id' => 'required|integer|exists:languages,id',
            'tags' => 'nullable|string|max:1000',
            'page_detail' => 'required|string',
            'page_detail_en' => 'sometimes|nullable|string',
            'page_photo_en' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:8192',
            'is_share' => 'sometimes|boolean',
            'show_on_home' => 'sometimes|boolean',
        ];

        // Add photo validation if uploaded
        if ($request->hasFile('page_photo')) {
            $validation_rules['page_photo'] = 'image|mimes:jpg,jpeg,png,gif';
        }

        // Validate every uploaded icon, regardless of homepage visibility.
        if ($request->hasFile('page_icon')) {
            $validation_rules['page_icon'] = 'image|mimes:jpg,jpeg,png,gif';
        }

        $request->validate($validation_rules);

        $now = time();
        
        // Handle main photo upload
        $final_name = '';
        if ($request->hasFile('page_photo')) {
            $ext = $request->file('page_photo')->extension();
            $final_name = 'page_photo_'.$now.'_'.bin2hex(random_bytes(4)).'.'.$ext;
            $request->file('page_photo')->move(public_path('uploads/'), $final_name);
        }

        // Handle icon upload
        $icon_name = '';
        if ($request->hasFile('page_icon')) {
            $ext = $request->file('page_icon')->extension();
            $icon_name = 'page_icon_'.$now.'_'.bin2hex(random_bytes(4)).'.'.$ext;
            $request->file('page_icon')->move(public_path('uploads/'), $icon_name);
        }

        $post = new dynamicPages();
        $post->page_title = $request->page_title;
        $post->page_detail = $request->page_detail;
        $post->page_title_en = $request->input('page_title_en');
        $post->page_detail_en = $request->input('page_detail_en');
        $post->page_photo = $final_name;
        $post->page_photo_en = $this->englishPhoto($request);
        $post->page_icon = $icon_name;
        $post->visitors = 1;
        $post->author_id = 0;
        $post->admin_id = Auth::guard('admin')->user()->id;
        $post->is_share = $request->boolean('is_share');
        $post->depart_id = $depart_id;
        $post->show_on_home = $request->boolean('show_on_home');
        $post->language_id = $request->language_id;
        $this->saveWithTags($post, (string) $request->tags);

        return redirect()->route('admin_dynamicPages_show')->with('success', 'تم إنشاء الصفحة وحفظ موقعها وتبعيتها.');
    }

    public function edit($id)
    {
        $page_single = $this->managedPages()->with('rDepart')->findOrFail($id);
        abort_if(Editorial::publisher(),403,'بعد النشر يجب تقديم طلب تعديل إلى المدقق.');
        $existing_tags = Tag::where('page_id', $id)->get();
        return view('admin.dynamicPages_edit', array_merge($this->placementOptions(), compact('page_single', 'existing_tags')));
    }

    public function update(Request $request, $id)
    {
        abort_if(Editorial::publisher(),403,'بعد النشر يجب تقديم طلب تعديل إلى المدقق.');
        $post = $this->managedPages()->with('rDepart')->findOrFail($id);
        $depart_id = $this->destination($request, $post);

        $request->validate([
            'page_title' => 'required|string|max:255',
            'page_title_en' => 'sometimes|nullable|string|max:255',
            'language_id' => 'required|integer|exists:languages,id',
            'tags' => 'nullable|string|max:1000',
            'page_detail' => 'required|string',
            'page_detail_en' => 'sometimes|nullable|string',
            'page_photo_en' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:8192',
            'is_share' => 'sometimes|boolean',
            'show_on_home' => 'sometimes|boolean',
        ]);

        // Handle main photo upload
        if($request->hasFile('page_photo')) {
            $request->validate([
                'page_photo' => 'image|mimes:jpg,jpeg,png,gif'
            ]);

            // Delete old photo
            if(file_exists(public_path('uploads/'.$post->page_photo)) && $post->page_photo != '') {
                unlink(public_path('uploads/'.$post->page_photo));
            }

            $now = time();
            $ext = $request->file('page_photo')->extension();
            $final_name = 'page_photo_'.$now.'_'.bin2hex(random_bytes(4)).'.'.$ext;
            $request->file('page_photo')->move(public_path('uploads/'), $final_name);
            $post->page_photo = $final_name;
        }

        // Handle icon upload
        if($request->hasFile('page_icon')) {
            $request->validate([
                'page_icon' => 'image|mimes:jpg,jpeg,png,gif'
            ]);

            // Delete old icon
            if(file_exists(public_path('uploads/'.$post->page_icon)) && $post->page_icon != '') {
                unlink(public_path('uploads/'.$post->page_icon));
            }

            $now = time();
            $ext = $request->file('page_icon')->extension();
            $icon_name = 'page_icon_'.$now.'_'.bin2hex(random_bytes(4)).'.'.$ext;
            $request->file('page_icon')->move(public_path('uploads/'), $icon_name);
            $post->page_icon = $icon_name;
        }

        $post->page_title = $request->page_title;
        $post->page_detail = $request->page_detail;
        // An older tab without translation inputs must not erase an existing translation.
        if($request->exists('page_title_en'))$post->page_title_en=$request->input('page_title_en');
        if($request->exists('page_detail_en'))$post->page_detail_en=$request->input('page_detail_en');
        if($request->hasFile('page_photo_en')){
            $previous=$post->page_photo_en;$post->page_photo_en=$this->englishPhoto($request);
            if($previous&&basename($previous)===$previous&&is_file(public_path('uploads/'.$previous)))unlink(public_path('uploads/'.$previous));
        }
        $post->is_share = $request->boolean('is_share');
        $post->depart_id = $depart_id;
        $post->language_id = $request->language_id;
        $post->show_on_home = $request->boolean('show_on_home');
        
        $this->saveWithTags($post, (string) $request->tags);

        return redirect()->route('admin_dynamicPages_show')->with('success', 'تم تعديل الصفحة وحفظ موقعها وتبعيتها.');
    }

    public function delete_tag($id, $id1)
    {
        $this->managedPages()->findOrFail($id1);
        $tag = Tag::where('page_id', $id1)->where('id', $id)->firstOrFail();
        $tag->delete();
        return redirect()->route('admin_dynamicPages_edit', $id1)->with('success', 'Data is deleted successfully.');
    }

    public function delete($id)
    {
        $post = $this->managedPages()->findOrFail($id);
        $admin = Auth::guard('admin')->user();
        abort_unless($admin->user_type === 'admin' || (int) $post->admin_id === (int) $admin->id, 403);
        
        // Delete main photo
        if(file_exists(public_path('uploads/'.$post->page_photo)) && $post->page_photo != '') {
            unlink(public_path('uploads/'.$post->page_photo));
        }
        
        if($post->page_photo_en&&basename($post->page_photo_en)===$post->page_photo_en&&is_file(public_path('uploads/'.$post->page_photo_en)))unlink(public_path('uploads/'.$post->page_photo_en));
        // Delete icon
        if(file_exists(public_path('uploads/'.$post->page_icon)) && $post->page_icon != '') {
            unlink(public_path('uploads/'.$post->page_icon));
        }
        
        DB::transaction(function () use ($post) {
            Tag::where('page_id', $post->getKey())->delete();
            $post->delete();
        });

        return redirect()->route('admin_dynamicPages_show')->with('success', 'Data is deleted successfully.');
    }

    private function saveWithTags(dynamicPages $page, string $tags): void
    {
        $names = array_values(array_unique(array_filter(array_map('trim', explode(',', $tags)), fn ($name) => $name !== '')));
        DB::transaction(function () use ($page, $names) {
            $page->save();
            DynamicPageLinks::sync($page);
            if(Schema::hasTable('content_origins'))ContentEditing::protect($page);
            foreach ($names as $name) {
                if (Tag::where('page_id', $page->getKey())->where('tag_name', $name)->exists()) continue;
                $tag = new Tag();
                // post_id remains required in the original schema; zero marks a page-only tag.
                $tag->post_id = 0;
                $tag->page_id = $page->getKey();
                $tag->tag_name = $name;
                $tag->save();
            }
        });
    }
    private function englishPhoto(Request $request): ?string
    {
        if(!$request->hasFile('page_photo_en'))return null;
        $file=$request->file('page_photo_en');$name='page_photo_en_'.bin2hex(random_bytes(16)).'.'.$file->extension();$file->move(public_path('uploads'),$name);return $name;
    }
}

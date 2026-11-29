<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Post,SubCategory,Tag,Subscriber};
use App\Support\{Editorial,ContentEditing,ContentImages,InstitutionHtml};
use App\Mail\Websitemail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Support\Str;

class AdminPostController extends Controller
{
    public function show()
    {
        $posts=Post::with('rSubCategory.rCategory','rLanguage','rAdmin')->orderByDesc('id');
        $admin=auth('admin')->user();
        if($admin->user_type==='publisher')$posts->where('admin_id',$admin->id);
        elseif($admin->user_type==='depart')$posts->where('depart_id',$admin->depart_id);
        elseif($admin->user_type==='media')$posts->where('depart_id',0);
        return view('admin.post_show',['posts'=>$posts->get()]);
    }
    public function create(){return view('admin.post_create',['sub_categories'=>SubCategory::with('rCategory')->get()]);}
    public function store(Request $request){return $this->save($request,new Post());}
    public function edit($id)
    {
        $post_single=Post::findOrFail($id);$this->allowEdit($post_single);
        return view('admin.post_edit',['post_single'=>$post_single,'sub_categories'=>SubCategory::with('rCategory')->get(),'existing_tags'=>Tag::where('post_id',$id)->whereNull('page_id')->get()]);
    }
    public function update(Request $request,$id){$post=Post::findOrFail($id);$this->allowEdit($post);return $this->save($request,$post);}
    private function allowEdit(Post $post): void
    {
        $admin=auth('admin')->user();
        abort_unless(Editorial::reviewer()||($admin->user_type==='depart'&&(int)$post->depart_id===(int)$admin->depart_id)||($admin->user_type==='media'&&(int)$post->depart_id===0),403,'المنشور مقفل بعد النشر؛ قدّم طلب تعديل للمدقق.');
    }
    private function save(Request $request,Post $post)
    {
        $new=!$post->exists;
        $rules=['language_id'=>'required|integer|exists:languages,id','sub_category_id'=>'required|integer|exists:sub_categories,id','post_title'=>'required|string|max:255','post_detail'=>'required|string|max:200000',
            'post_title_en'=>($new?'required':'nullable').'|string|max:255','post_detail_en'=>($new?'required':'nullable').'|string|max:200000',
            'post_photo'=>'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:5120','attachment'=>'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt|max:32768','remove_attachment'=>'sometimes|boolean',
            'is_share'=>'sometimes|boolean','is_event'=>'sometimes|boolean','is_slider'=>'sometimes|boolean','event_time'=>'nullable|date','tags'=>'nullable|string|max:1000','subscriber_send_option'=>'sometimes|boolean'];
        $data=$request->validate($rules);$files=[];
        try{
            if($request->hasFile('post_photo')){$path=ContentImages::store($request->file('post_photo'));$post->post_photo=basename($path);$files[]=['public',$path];}
            elseif($new)$post->post_photo='default.png';
            if($request->hasFile('attachment')){
                $upload=$request->file('attachment');$post->attachment=$upload->storeAs('post-attachments',Str::uuid().'.'.$upload->extension(),'local');$post->attachment_name=mb_substr(basename($upload->getClientOriginalName()),0,240);$files[]=['local',$post->attachment];
            }elseif($request->boolean('remove_attachment')){$post->attachment=null;$post->attachment_name=null;}
            foreach(['post_title','post_title_en','post_detail','post_detail_en','language_id','sub_category_id']as $field)if(array_key_exists($field,$data))$post->$field=str_contains($field,'detail')?InstitutionHtml::clean($data[$field]??''):$data[$field];
            foreach(['is_share','is_event','is_slider']as $field)$post->$field=$request->boolean($field);
            $post->event_time=$data['event_time']??null;
            if($new){$post->visitors=1;$post->author_id=0;$post->admin_id=auth('admin')->id();$post->depart_id=(int)(auth('admin')->user()->depart_id??0);$post->is_comment=0;}
            DB::transaction(function()use($post,$data){
                $post->save();
                foreach(array_unique(array_filter(array_map('trim',explode(',',$data['tags']??''))))as $name){
                    if(Tag::where('post_id',$post->id)->whereNull('page_id')->where('tag_name',$name)->exists())continue;
                    $tag=new Tag();$tag->post_id=$post->id;$tag->tag_name=$name;$tag->save();
                }
                ContentEditing::protect($post);
            });
        }catch(\Throwable $e){foreach($files as [$disk,$path]){if($disk==='local')Storage::disk('local')->delete($path);else ContentImages::deleteOwned($path);}throw $e;}
        if($new&&$request->boolean('subscriber_send_option')){
            $message='Hi, A new post is published into our website:<br><a href="'.route('news_detail',$post->id).'">'.e($post->post_title).'</a>';
            foreach(Subscriber::where('status','Active')->get()as $subscriber)\Mail::to($subscriber->email)->send(new Websitemail('A new post is published',$message));
        }
        return redirect()->route('admin_post_show')->with('success',$new?'تم النشر. أي تصحيح لاحق للناشر يمر بطلب تعديل إلى المدقق.':'تم حفظ التعديل وتسجيل النسخة السابقة والجديدة.');
    }
    public function delete_tag($id,$id1)
    {
        $post=Post::findOrFail($id1);$this->allowEdit($post);Tag::where('post_id',$id1)->whereNull('page_id')->findOrFail($id)->delete();
        return redirect()->route('admin_post_edit',$id1)->with('success','تم حذف الوسم وتسجيل التعديل.');
    }
    public function delete($id)
    {
        $post=Post::findOrFail($id);$this->allowEdit($post);
        $post->delete();Tag::where('post_id',$id)->whereNull('page_id')->delete();
        return redirect()->route('admin_post_show')->with('success','تم حذف المنشور مع الاحتفاظ بسجله ومرفقاته السابقة في الأرشيف الخاص.');
    }
    public function uploadImage(Request $request)
    {
        $request->validate(['upload'=>'required|file|mimes:png,jpg,jpeg,pdf|max:10000']);
        $file=$request->file('upload');$name='editorial-'.Str::uuid().'.'.$file->extension();$file->move(public_path('images'),$name);
        $url=asset('images/'.$name);$number=(int)$request->input('CKEditorFuncNum');
        return response('<script>window.parent.CKEDITOR.tools.callFunction('.$number.', '.json_encode($url).', "file uploaded successfully")</script>')->header('Content-Type','text/html');
    }
}

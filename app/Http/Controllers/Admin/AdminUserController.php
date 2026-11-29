<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Admin,Depart};
use App\Support\{ProfilePhoto,Editorial};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    public function __construct(){$this->middleware(function($request,$next){abort_unless(auth('admin')->user()?->user_type==='admin',403);return $next($request);});}
    public function show(){return view('admin.user_show',['users'=>Admin::with('rDepart')->get()]);}
    public function create(){return view('admin.user_create',['deaprts'=>Depart::get()]);}
    public function edit($id){return view('admin.user_edit',['user_data'=>Admin::findOrFail($id),'deaprts'=>Depart::get()]);}
    public function store(Request $request){return $this->save($request,new Admin());}
    public function update(Request $request,$id){return $this->save($request,Admin::findOrFail($id));}
    private function save(Request $request,Admin $user)
    {
        $data=$request->validate(['name'=>'required|string|max:200','email'=>['required','email',Rule::unique('admins','email')->ignore($user->id)],'user_type'=>['required',Rule::in(array_keys(Editorial::ROLES))],
            'depart_id'=>'nullable|integer|exists:departs,id','password'=>[$user->exists?'nullable':'required','string'],'retype_password'=>'required_with:password|same:password','photo'=>'nullable|image|mimes:jpg,jpeg,png,gif']);
        if($user->exists&&$user->user_type==='admin'&&$data['user_type']!=='admin'&&Admin::where('user_type','admin')->lockForUpdate()->get()->count()<=1)return back()->withInput()->withErrors(['user_type'=>'يجب أن يبقى مدير موقع واحد على الأقل.']);
        $oldPhoto=$user->photo;
        if($request->hasFile('photo'))$user->photo=ProfilePhoto::store($request->file('photo'));
        $user->name=$data['name'];$user->email=$data['email'];$user->user_type=$data['user_type'];
        $user->depart_id=$data['user_type']==='publisher'?(int)($data['depart_id']??0):0;
        if(!empty($data['password']))$user->password=Hash::make($data['password']);
        if(!$user->exists)$user->token='';
        $user->save();if($request->hasFile('photo'))ProfilePhoto::delete($oldPhoto);
        return redirect()->route((int)$user->id===(int)auth('admin')->id()&&$user->user_type!=='admin'?'admin_editorial':'admin_user_show')->with('success','تم حفظ المستخدم وصلاحيته.');
    }
    public function delete($id)
    {
        $user=Admin::findOrFail($id);
        if($user->user_type==='admin'&&Admin::where('user_type','admin')->lockForUpdate()->get()->count()<=1)return back()->withErrors(['user_type'=>'لا يمكن حذف مدير الموقع الوحيد.']);
        abort_if((int)$user->id===(int)auth('admin')->id(),422,'لا يمكن حذف الحساب الذي تستخدمه حالياً.');
        $photo=$user->photo;$user->delete();ProfilePhoto::delete($photo);
        return redirect()->route('admin_user_show')->with('success','تم حذف الحساب. تبقى أسماء منفذي التعديلات محفوظة في السجل.');
    }
}

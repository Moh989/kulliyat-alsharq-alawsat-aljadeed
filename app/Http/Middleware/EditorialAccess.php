<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\{Editorial,ContentAudit};

final class EditorialAccess
{
    public function handle(Request $request,Closure $next)
    {
        $route=$request->route();if(!$route)return $next($request);
        $name=(string)$route->getName();$action=$route->getActionName();
        if(auth('author')->check()&&in_array($name,['author_post_edit','author_post_update','author_post_delete','author_post_delete_tag'],true))abort(403,'التعديل بعد النشر يتطلب مراجعة المدقق من نظام الصلاحيات الجديد.');
        $adminRoute=$request->is('admin','admin/*')||str_contains($action,'\\Admin\\');
        $publicAuth=str_starts_with($name,'admin_login')||str_starts_with($name,'admin_forget_password')||str_starts_with($name,'admin_reset_password')||$name==='admin_logout';
        if(!$adminRoute||$publicAuth)return $next($request);
        $admin=auth('admin')->user();
        if(!$admin){if($request->expectsJson())abort(401);return redirect()->route('admin_login');}
        $role=$admin->user_type;
        if(in_array($role,['depart','media'],true))return $next($request); // Pre-migration compatibility; migration converts these accounts.
        abort_unless(isset(Editorial::ROLES[$role]),403);
        $common=['admin_home','admin_home_2','admin_profile','admin_profile_submit','admin_editorial','admin_editorial_notifications','admin_editorial_requests','admin_editorial_request_create','admin_editorial_request_store','admin_editorial_request_show','admin_editorial_request_file','admin_dynamicPages_image','upload'];
        $allowed=in_array($name,$common,true)||str_starts_with($name,'admin_editorial_');
        if($role==='publisher'){
            if(in_array($name,['admin_faculty','admin_faculty_create','admin_faculty_store','admin_faculty_image'],true))$allowed=true;
            if(in_array($name,['admin_faculty_edit','admin_faculty_update'],true)){
                $faculty=$route->parameter('resource');$allowed=$faculty instanceof \App\Models\InstitutionalResource&&$faculty->kind==='faculty'&&Editorial::own($faculty);
            }
            $allowed=$allowed||in_array($name,['admin_post_show','admin_post_create','admin_post_store','admin_dynamicPages_show','admin_dynamicPages_create','admin_dynamicPages_store','admin_ministry_resources','admin_ministry_resource_create','admin_ministry_resource_store'],true);
            if(in_array($name,['admin_ministry_resource_edit','admin_ministry_resource_update','admin_ministry_resource_document'],true)){
                $resource=$route->parameter('resource');$allowed=$resource instanceof \App\Models\InstitutionalResource&&Editorial::own($resource)&&($name==='admin_ministry_resource_document'||Editorial::editable($resource));
            }
        }elseif($role==='auditor'){
            if(str_starts_with($name,'admin_faculty'))$allowed=true;
            if(in_array($name,['admin_content_home','admin_content_copy_save','admin_content_contact','admin_content_contact_save','admin_content_image_upload'],true))$allowed=true;
            foreach(['admin_post_','admin_dynamicPages_','admin_ministry_resource','admin_page_','admin_depart_','admin_video_','admin_photo_','admin_album_','admin_top_student_','admin_graduate_','admin_faq_','admin_uploadCenter_','admin_infograph_']as $prefix)if(str_starts_with($name,$prefix))$allowed=true;
            if(str_contains($name,'delete')&&!str_contains($name,'delete_tag'))$allowed=false;
        }else $allowed=true;
        abort_unless($allowed,403,'ليس لديك صلاحية لهذا الإجراء.');
        if($request->isMethod('GET')&&!preg_match('/(?:delete|archive|resolve|hide)/i',$name))return $next($request);
        $audit=app(ContentAudit::class);
        try{
            return DB::transaction(function()use($request,$next,$audit){
                $audit->prepare($request);$response=$next($request);
                if($response->getStatusCode()>=400)throw new \Illuminate\Http\Exceptions\HttpResponseException($response);
                $audit->flush();return $response;
            });
        }catch(\Illuminate\Http\Exceptions\HttpResponseException $e){return $e->getResponse();}finally{$audit->discard();}
    }
}

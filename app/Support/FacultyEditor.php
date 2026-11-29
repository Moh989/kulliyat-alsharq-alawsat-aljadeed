<?php
namespace App\Support;

use App\Models\InstitutionalResource;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Structured faculty data shares the existing resource, publication rules and history. */
final class FacultyEditor
{
    public const FIELDS = ['title_ar','title_en','body_ar','body_en','department_id','sort_order','metadata','source_url','image','document'];
    public const DETAILS = [
        'official_email'=>'البريد الجامعي','qualification'=>'الشهادة واللقب العلمي','qualification_en'=>'الشهادة واللقب العلمي بالإنكليزية',
        'specialism'=>'التخصص العام والدقيق','specialism_en'=>'التخصص بالإنكليزية','office'=>'المكتب / موقع العمل','office_en'=>'المكتب بالإنكليزية','office_hours'=>'ساعات التواصل','office_hours_en'=>'ساعات التواصل بالإنكليزية',
    ];
    public const CONTACTS = [
        'website'=>['الموقع الشخصي','Personal website','fas fa-globe',[]],
        'linkedin'=>['LinkedIn','LinkedIn','fab fa-linkedin-in',['linkedin.com','www.linkedin.com']],
        'facebook'=>['Facebook','Facebook','fab fa-facebook-f',['facebook.com','www.facebook.com']],
        'instagram'=>['Instagram','Instagram','fab fa-instagram',['instagram.com','www.instagram.com']],
        'x'=>['X / Twitter','X / Twitter','fab fa-twitter',['x.com','www.x.com','twitter.com','www.twitter.com']],
        'youtube'=>['YouTube','YouTube','fab fa-youtube',['youtube.com','www.youtube.com','youtu.be']],
        'telegram'=>['Telegram','Telegram','fab fa-telegram-plane',['t.me','telegram.me']],
        'whatsapp'=>['WhatsApp','WhatsApp','fab fa-whatsapp',['wa.me','api.whatsapp.com']],
    ];
    public static function publicUrl(?string $url): bool
    {
        if(!is_string($url)||!filter_var($url,FILTER_VALIDATE_URL)||preg_match('/[\x00-\x20\\\\]/',$url))return false;
        $parts=parse_url($url);$host=strtolower($parts['host']??'');
        return ($parts['scheme']??'')==='https'&&!isset($parts['port'])
            &&!isset($parts['user'])&&!isset($parts['pass'])&&str_contains($host,'.')&&!filter_var($host,FILTER_VALIDATE_IP)
            &&!preg_match('/(?:^|\.)(?:localhost|local|internal|test)$/i',$host);
    }
    public static function lists(InstitutionalResource $item): array
    {
        $meta=$item->metadata??[];
        $research=array_key_exists('faculty_research',$meta)?$meta['faculty_research']:array_map(fn($work)=>['title_ar'=>$work['title'],'title_en'=>$work['title'],'url'=>$work['url'],'visible'=>true],FacultyProfiles::content($item)['works']);
        return ['sections'=>is_array($meta['faculty_sections']??null)?$meta['faculty_sections']:[], 'contacts'=>is_array($meta['faculty_contacts']??null)?$meta['faculty_contacts']:[], 'research'=>is_array($research)?$research:[]];
    }
    public static function validate(Request $request,InstitutionalResource $item,bool $proposal=false): array
    {
        $keys=array_merge(array_keys(self::DETAILS),array_keys(FacultyProfiles::NETWORKS));
        $rules=[
            'title_ar'=>['required','string','max:250'],'title_en'=>['required','string','max:250'],
            'body_ar'=>['nullable','string','max:200000'],'body_en'=>['nullable','string','max:200000'],
            'department_id'=>['nullable','integer',Rule::exists('departs','id')->where('depart_category','educational')],
            'sort_order'=>['required','integer','between:0,100000'],
            'status'=>['required',Rule::in(['draft','published','archived'])],
            'source_url'=>['nullable','url','max:4096',function($a,$v,$fail){if($v&&!InstitutionCatalog::officialUrl($v))$fail('أدخل رابط مصدر رسمي من meuc.edu.iq أو أحد نطاقاته الفرعية.');}],
            'reviewed'=>['nullable','accepted'],
            'metadata'=>['required','array:'.implode(',',$keys)],'metadata.*'=>['nullable','string','max:1000'],
            'metadata.official_email'=>['nullable','email','max:254','regex:/@(?:[a-z0-9-]+\.)*meuc\.edu\.iq$/i'],
            'image'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
            'document'=>['nullable','file','mimes:pdf,doc,docx','max:32768'],
            'remove_image'=>['nullable','boolean'],'remove_document'=>['nullable','boolean'],
            'sections'=>['sometimes','array','max:20'],'sections.*'=>['array:id,title_ar,title_en,body_ar,body_en,visible'],
            'sections.*.id'=>['nullable','uuid'],'sections.*.title_ar'=>['required','string','max:200'],'sections.*.title_en'=>['nullable','string','max:200'],
            'sections.*.body_ar'=>['nullable','string','max:20000'],'sections.*.body_en'=>['nullable','string','max:20000'],'sections.*.visible'=>['required','boolean'],
            'contacts'=>['sometimes','array','max:20'],'contacts.*'=>['array:id,type,label_ar,label_en,url,visible'],
            'contacts.*.id'=>['nullable','uuid'],'contacts.*.type'=>['required',Rule::in(array_keys(self::CONTACTS))],
            'contacts.*.label_ar'=>['nullable','string','max:100'],'contacts.*.label_en'=>['nullable','string','max:100'],
            'contacts.*.url'=>['required','string','max:4096'],'contacts.*.visible'=>['required','boolean'],
            'research'=>['sometimes','array','max:50'],'research.*'=>['array:id,title_ar,title_en,url,journal,year,doi,indexing,visible'],
            'research.*.id'=>['nullable','uuid'],'research.*.title_ar'=>['required','string','max:1000'],'research.*.title_en'=>['nullable','string','max:1000'],
            'research.*.url'=>['required','string','max:4096','distinct'],'research.*.journal'=>['nullable','string','max:500'],
            'research.*.year'=>['nullable','integer','between:1900,2100'],'research.*.doi'=>['nullable','string','max:300','regex:~^10\.\d{4,9}/\S+$~'],
            'research.*.indexing'=>['nullable',Rule::in(['Scopus','Clarivate','Local','Other'])],'research.*.visible'=>['required','boolean'],
        ];
        if($item->exists)$rules['base_hash']=['required','string','size:64'];
        if($proposal)$rules['reason']=['required','string','max:3000'];
        $data=$request->validate($rules);
        if(Editorial::publisher()&&(int)auth('admin')->user()->depart_id>0){
            abort_if(!empty($data['department_id'])&&(int)$data['department_id']!==(int)auth('admin')->user()->depart_id,403);
            $data['department_id']=(int)auth('admin')->user()->depart_id;
        }
        $status=$proposal?$item->status:$data['status'];
        if($status==='published')$request->validate(['source_url'=>['required'],'reviewed'=>['required','accepted'],'metadata.official_email'=>['required']]);
        if($status==='published'&&trim(strip_tags($data['body_ar']??''))!=='')$request->validate(['body_en'=>['required','string']]);
        $meta=$item->metadata??[];
        foreach($data['metadata']as $key=>$value){
            if(isset(FacultyProfiles::NETWORKS[$key])){
                $canonical=$value?FacultyProfiles::canonicalUrl($key,$value):'';
                if($value&&!$canonical)throw ValidationException::withMessages(['metadata.'.$key=>'أدخل رابط حساب صحيح على '.FacultyProfiles::NETWORKS[$key][0].'.']);
                $meta[$key]=$canonical;
            }elseif($value===null||$value==='')unset($meta[$key]);else $meta[$key]=trim($value);
        }
        foreach(['sections','contacts','research']as $group){
            $rows=[];
            foreach($data[$group]??[]as $index=>$row){
                if(isset($row['url'])&&!self::publicUrl($row['url']))throw ValidationException::withMessages([$group.'.'.$index.'.url'=>'أدخل رابط HTTPS عاماً وصحيحاً.']);
                if($group==='contacts'){
                    $hosts=self::CONTACTS[$row['type']][3];
                    if($hosts&&!in_array(strtolower(parse_url($row['url'],PHP_URL_HOST)??''),$hosts,true))throw ValidationException::withMessages(['contacts.'.$index.'.url'=>'الرابط لا يتبع منصة التواصل المحددة.']);
                }
                $row['id']=$row['id']??(string)Str::uuid();$row['visible']=(bool)$row['visible'];$rows[]=$row;
            }
            $meta['faculty_'.$group]=$rows;
        }
        return ['kind'=>'faculty','title_ar'=>$data['title_ar'],'title_en'=>$data['title_en'],'body_ar'=>InstitutionHtml::clean($data['body_ar']??''),'body_en'=>InstitutionHtml::clean($data['body_en']??''),
            'department_id'=>empty($data['department_id'])?null:(int)$data['department_id'],'sort_order'=>(int)$data['sort_order'],'metadata'=>$meta,'source_url'=>$data['source_url']??null,
            'status'=>$status,'reviewed_at'=>$status==='published'?($item->reviewed_at??now()):null];
    }
}

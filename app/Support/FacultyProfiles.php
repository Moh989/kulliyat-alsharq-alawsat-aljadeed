<?php
namespace App\Support;

use App\Models\{Depart,InstitutionalResource};
use Illuminate\Support\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

final class FacultyProfiles
{
    public const NETWORKS=[
        'scholar_url'=>['Google Scholar','GS','باحث Google'],
        'orcid_url'=>['ORCID','iD','المعرّف البحثي'],
        'scopus_url'=>['Scopus','SC','ملف الباحث'],
        'wos_url'=>['Web of Science','WS','الملف البحثي'],
        'researchgate_url'=>['ResearchGate','RG','الحساب الأكاديمي'],
    ];
    public static function normalise(string $value): string
    {
        $value=mb_strtolower(html_entity_decode(strip_tags($value),ENT_QUOTES,'UTF-8'));
        return preg_replace('/[\s\x{0640}\x{064B}-\x{065F}\x{0670}]+/u','',strtr($value,['أ'=>'ا','إ'=>'ا','آ'=>'ا','ٱ'=>'ا','ى'=>'ي']));
    }
    public static function departments(): Collection
    {
        return HomeDepartments::arrange(Depart::where('depart_category','educational')->orderBy('id')->get(),null,false)->pluck('model');
    }
    public static function directory(Request $request): array
    {
        $departs=self::departments();$rank=array_flip($departs->pluck('id')->all());
        $all=InstitutionalResource::published()->where('kind','faculty')->with('department')->get()->sort(function($a,$b)use($rank){
            return [($rank[$a->department_id]??100000),$a->sort_order,self::normalise($a->title_ar),$a->id]<=>[($rank[$b->department_id]??100000),$b->sort_order,self::normalise($b->title_ar),$b->id];
        })->values();
        $query=is_string($request->query('q'))?mb_substr(trim($request->query('q')),0,150):'';
        $department=is_string($request->query('department'))&&ctype_digit($request->query('department'))?(int)$request->query('department'):null;
        $terms=array_filter(preg_split('/\s+/u',self::normaliseQuery($query)));
        $items=$all->filter(function($item)use($terms,$department){
            if($department!==null&&(int)$item->department_id!==$department)return false;
            $text=self::normalise($item->title_ar.' '.$item->title_en.' '.$item->department?->depart_title.' '.$item->department?->depart_title_en.' '.($item->metadata['qualification']??'').' '.($item->metadata['specialism']??''));
            foreach($terms as $term)if(!str_contains($text,self::normalise($term)))return false;
            return true;
        })->values();
        $page=LengthAwarePaginator::resolveCurrentPage();
        $paginator=new LengthAwarePaginator($items->forPage($page,12)->values(),$items->count(),12,$page,['path'=>$request->url(),'query'=>$request->query()]);
        return ['items'=>$paginator,'departs'=>$departs,'counts'=>$all->countBy('department_id'),'total'=>$all->count(),'departmentCount'=>$all->whereNotNull('department_id')->pluck('department_id')->unique()->count(),'query'=>$query,'selectedDepartment'=>$department,'selectedDepartmentModel'=>$departs->firstWhere('id',$department)];
    }
    private static function normaliseQuery(string $value): string{return preg_replace('/\s+/u',' ',trim($value));}
    public static function canonicalUrl(string $key,?string $url): ?string
    {
        $url=html_entity_decode(trim((string)$url),ENT_QUOTES,'UTF-8');
        if(!filter_var($url,FILTER_VALIDATE_URL)||preg_match('/[\x00-\x20\\\\]/',$url)||strtolower(parse_url($url,PHP_URL_SCHEME)??'')!=='https')return null;
        if(parse_url($url,PHP_URL_USER)||parse_url($url,PHP_URL_PASS)||parse_url($url,PHP_URL_PORT))return null;
        $host=strtolower(parse_url($url,PHP_URL_HOST)??'');$path=parse_url($url,PHP_URL_PATH)??'';parse_str(parse_url($url,PHP_URL_QUERY)??'',$query);
        return match($key){
            'scholar_url'=>in_array($host,['scholar.google.com','scholar.google.co.uk'],true)&&$path==='/citations'&&is_string($query['user']??null)&&preg_match('/^[A-Za-z0-9_-]{6,64}$/',$query['user'])?$url:null,
            'orcid_url'=>$host==='orcid.org'&&preg_match('~^/(?:https?://orcid\.org/)?(\d{4}-\d{4}-\d{4}-\d{3}[\dXx])/?$~',$path,$m)?'https://orcid.org/'.strtoupper($m[1]):null,
            'scopus_url'=>in_array($host,['scopus.com','www.scopus.com'],true)&&$path==='/authid/detail.uri'&&is_string($query['authorId']??null)&&ctype_digit($query['authorId'])?$url:null,
            'wos_url'=>((in_array($host,['webofscience.com','www.webofscience.com'],true)&&preg_match('~^/wos/author/record/[A-Za-z0-9-]+/?$~',$path))||(in_array($host,['publons.com','www.publons.com'],true)&&preg_match('~^/researcher/\d+[^\s]*$~',$path)))?$url:null,
            'researchgate_url'=>in_array($host,['researchgate.net','www.researchgate.net'],true)&&preg_match('~^/profile/[^/\s]+/?$~',$path)?$url:null,
            default=>null,
        };
    }
    private static function networkKey(string $label,string $url): ?string
    {
        $label=mb_strtolower(trim($label));
        foreach(['google scholar'=>'scholar_url','orcid'=>'orcid_url','scopus'=>'scopus_url','publons'=>'wos_url','web of science'=>'wos_url','researchgate'=>'researchgate_url']as $text=>$key)if($label===$text)return $key;
        $host=strtolower(parse_url($url,PHP_URL_HOST)??'');$path=parse_url($url,PHP_URL_PATH)??'';
        if($host==='scholar.google.com')return 'scholar_url';if($host==='orcid.org')return 'orcid_url';
        if(in_array($host,['scopus.com','www.scopus.com'],true))return 'scopus_url';
        if(in_array($host,['publons.com','www.publons.com','webofscience.com','www.webofscience.com'],true))return 'wos_url';
        if(in_array($host,['researchgate.net','www.researchgate.net'],true)&&str_starts_with($path,'/profile/'))return 'researchgate_url';
        return null;
    }
    public static function content(InstitutionalResource $item,bool $english=false): array
    {
        $html=InstitutionHtml::clean($english?($item->body_en?:$item->body_ar):$item->body_ar);$document=new \DOMDocument();$previous=libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div id="faculty-content">'.$html.'</div>',LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD);libxml_clear_errors();libxml_use_internal_errors($previous);
        $root=$document->getElementById('faculty-content');$accounts=[];$works=[];
        foreach(iterator_to_array($document->getElementsByTagName('a'))as $link){
            $url=$link->getAttribute('href');$label=trim($link->textContent);$key=self::networkKey($label,$url);$remove=false;
            if($key){if($valid=self::canonicalUrl($key,$url))$accounts[$key]=$valid;$remove=true;}
            elseif(in_array(strtolower(parse_url($url,PHP_URL_HOST)??''),['researchgate.net','www.researchgate.net'],true)&&preg_match('~^/publication/\d+~',parse_url($url,PHP_URL_PATH)??'')&&str_starts_with($url,'https://')){
                $works[$url]=['title'=>$label,'url'=>$url];$remove=true;
            }
            if($remove){$parent=$link->parentNode;if($parent?->nodeName==='li'&&trim($parent->textContent)===$label)$parent->parentNode?->removeChild($parent);else $link->parentNode?->removeChild($link);}
        }
        foreach(self::NETWORKS as $key=>$definition)if(array_key_exists($key,$item->metadata??[])){
            unset($accounts[$key]);if($valid=self::canonicalUrl($key,$item->metadata[$key]))$accounts[$key]=$valid;
        }
        $duplicate=[self::normalise((string)$item->title_ar),self::normalise((string)$item->title_en),self::normalise($item->department?->depart_title??''),self::normalise($item->department?->depart_title_en??'')];
        if($item->department?->depart_title==='قسم التخدير')$duplicate[]=self::normalise('قسم تقنيات التخدير');
        foreach(array_reverse(iterator_to_array($document->getElementsByTagName('*')))as $node){
            if($node===$root)continue;
            if(in_array($node->nodeName,['ul','ol','p','div'],true)&&trim($node->textContent)===''&&!$node->getElementsByTagName('img')->length)$node->parentNode?->removeChild($node);
            elseif($node->parentNode===$root&&$node->nodeName==='p'&&in_array(self::normalise($node->textContent),$duplicate,true))$node->parentNode?->removeChild($node);
        }
        $bio='';if($root)foreach($root->childNodes as $node)$bio.=$document->saveHTML($node);
        $ordered=[];foreach(self::NETWORKS as $key=>$definition)if(isset($accounts[$key]))$ordered[$key]=['label'=>$definition[0],'short'=>$definition[1],'hint'=>$definition[2],'url'=>$accounts[$key]];
        $email=trim($item->metadata['official_email']??'');if(!filter_var($email,FILTER_VALIDATE_EMAIL))$email=null;
        $meta=$item->metadata??[];$contacts=[];$sections=[];
        if(array_key_exists('faculty_research',$meta)){
            $works=[];
            foreach(is_array($meta['faculty_research'])?$meta['faculty_research']:[]as $row){
                if(!is_array($row)||!($row['visible']??true)||!FacultyEditor::publicUrl($row['url']??null))continue;
                $row['title']=$english?($row['title_en']??$row['title_ar']??''):($row['title_ar']??$row['title_en']??'');
                if($row['title']!=='')$works[]=$row;
            }
        }
        foreach(is_array($meta['faculty_contacts']??null)?$meta['faculty_contacts']:[]as $row){
            if(!is_array($row)||!($row['visible']??true)||!FacultyEditor::publicUrl($row['url']??null)||!isset(FacultyEditor::CONTACTS[$row['type']??'']))continue;
            $definition=FacultyEditor::CONTACTS[$row['type']];$row['label']=$english?(($row['label_en']??'')?:$definition[1]):(($row['label_ar']??'')?:$definition[0]);$row['icon']=$definition[2];$contacts[]=$row;
        }
        foreach(is_array($meta['faculty_sections']??null)?$meta['faculty_sections']:[]as $row){
            if(!is_array($row)||!($row['visible']??true))continue;
            $row['title']=$english?(($row['title_en']??'')?:($row['title_ar']??'')):($row['title_ar']??'');$row['body']=$english?(($row['body_en']??'')?:($row['body_ar']??'')):($row['body_ar']??'');$sections[]=$row;
        }
        return ['accounts'=>$ordered,'works'=>array_values($works),'bio'=>$bio,'email'=>$email,'contacts'=>$contacts,'sections'=>$sections];
    }
}

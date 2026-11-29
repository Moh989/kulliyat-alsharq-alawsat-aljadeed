<?php
namespace App\Support;

use App\Models\{dynamicPages,InstitutionalResource,Page};
use Illuminate\Support\Facades\Schema;

/** Student destinations point to live CMS records; no copies of the content are created. */
final class StudentNavigation
{
    private static function normal(string $text): string
    {
        return str_replace(['أ','إ','آ','ٱ','ى','ة'],['ا','ا','ا','ا','ي','ه'],mb_strtolower(preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u','',$text)));
    }

    private static function category(string $title, ?string $kind = null): ?string
    {
        $title=self::normal($title);
        if(preg_match('/تدريس|استاذ|faculty|lecturer|professor|staff/u',$title))return null;
        if(in_array($kind,['admissions','admission_plan'],true)||preg_match('/قبول|المنح|مستمسك|مقاصه|النقل|نقل.*طلب|admission|scholarship|tuition|transfer/u',$title))return 'admissions';
        if($kind==='career'||preg_match('/خريج|اوائل|alumni|graduate|وظائف/u',$title))return 'life';
        if(in_array($kind,['calendar','library'],true)||preg_match('/مكتبه|مقررات|بوابه|الجداول|الجدول|نظام.*بولونيا|هويه.*جامعيه|الاستمراريه.*دراسه|university id|continuing study|library|portal|timetable|curricul/u',$title))return 'study';
        if(in_array($kind,['international','incubator'],true)||preg_match('/طالب|طلبه|ذوي.*همم|بولونيا|انضباط|student|bologna|accessib|disabil|هويه جامعيه|الاستمراريه بالدراسه/u',$title))return 'guides';
        return null;
    }

    public static function groups(bool $english): array
    {
        $definitions=[
            'study'=>['الخدمات والدراسة','Study and services','laptop'],
            'guides'=>['الأدلة والتعليمات','Guides and regulations','book-open'],
            'admissions'=>['القبول والتسجيل','Admissions and registration','graduation-cap'],
            'life'=>['الحياة الجامعية والخريجون','Campus life and alumni','user-graduate'],
        ];
        $groups=[];$seen=[];
        foreach($definitions as $key=>$labels)$groups[$key]=['title'=>$labels[$english?1:0],'icon'=>$labels[2],'items'=>[]];
        $add=function(string $group,string $url,string $title,string $context='')use(&$groups,&$seen){
            if($title===''||isset($seen[$url]))return;
            $groups[$group]['items'][]=['url'=>$url,'title'=>$title,'context'=>$context];$seen[$url]=true;
        };
        $add('study',route('sis_home'),$english?'Student information system':'نظام معلومات الطلبة');
        $add('study',route('bologna'),$english?'About the Bologna Process':'التعريف بمسار بولونيا');
        if(Schema::hasTable('pages')){
            $page=Page::where('language_id',\App\Models\Language::where('short_name',$english?'en':'ar')->value('id'))->first();
            if($page?->faq_status==='Show')$add('admissions',route('faq'),$page->faq_title);
            if($page?->terms_status==='Show'&&trim(strip_tags((string)$page->terms_detail))!=='')$add('guides',route('terms'),$page->terms_title);
        }
        $sourcePages=[];
        $fallbackEnglish=[69=>'Bologna Process',72=>'Admission inputs 2024–2025',82=>'Academic programme and course specifications',120=>'Top student transfer form',121=>'Credit transfer regulations',123=>'Student guide',125=>'Required registration documents',127=>'Guide for students with disabilities',130=>'Electronic library',131=>'Student assessment guide',133=>'Examination and weekly timetables'];
        if(Schema::hasTable('dynamic_pages')){
            $query=dynamicPages::where('show_on_home',1);
            if(Schema::hasTable('departs'))$query->with('rDepart');
            $query->orderBy(Schema::hasColumn('dynamic_pages','source_order')?'source_order':'id')->orderBy('id');
            foreach($query->get()as $page){
                $group=self::category($page->page_title.' '.$page->page_title_en);if(!$group)continue;
                $source=(int)$page->legacy_page_id;
                $title=$english?($page->page_title_en?:($fallbackEnglish[$source]??$page->page_title)):$page->page_title;
                $department=$page->relationLoaded('rDepart')?$page->rDepart:null;
                $context=preg_match('/الجداول|الجدول|timetable/u',self::normal($page->page_title.' '.$page->page_title_en))&&$department
                    ?($english?($department->depart_title_en?:$department->depart_title):$department->depart_title):'';
                $add($group,route('page_detail',$page->id),$title,$context);
                if($source)$sourcePages[$source]=true;
            }
        }
        if(Schema::hasTable('institutional_resources')){
            $resources=InstitutionalResource::published()->whereIn('kind',['guidance','calendar','library','admissions','admission_plan','career','portal','international','incubator'])->ordered()->get();
            foreach($resources as $item){
                $group=self::category($item->title_ar.' '.$item->title_en,$item->kind);if(!$group)continue;
                // Prefer the complete dynamic page when an older resource summarizes that same source.
                if(preg_match('~/page-detail/(\d+)(?:[/?#]|$)~',(string)$item->source_url,$match)&&isset($sourcePages[(int)$match[1]]))continue;
                $title=$english?($item->title_en?:$item->title_ar):$item->title_ar;
                if(trim($title," -–—\t\r\n")==='')$title=$item->title_ar;
                $add($group,route('institution_resource',$item->slug),$title);
            }
            if(isset(InstitutionCatalog::sections()['programmes'])&&InstitutionalResource::published()->where('kind','programme')->exists())
                $add('study',route('institution_section','programmes'),$english?'Programmes and course guides':'البرامج والخطط الدراسية');
        }
        if(SiteContent::home()['top_students']['enabled'])$add('life',route('home').'#top-students',$english?'Top students':'الطلبة الأوائل');
        $add('life',route('graduates'),$english?'Graduate directory':'دليل الخريجين');
        $add('life',route('activity'),$english?'Scientific activities and achievements':'النشاطات والإنجازات العلمية');
        $add('life',route('institution_feedback','alumni'),$english?'Alumni feedback':'استبيان آراء الخريجين');
        $add('life',route('institution_help'),$english?'Electronic enquiries':'الاستعلامات الإلكترونية');
        return array_filter($groups,fn($group)=>count($group['items'])>0);
    }
}

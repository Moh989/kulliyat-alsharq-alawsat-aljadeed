<?php
namespace App\Support;

use App\Models\{ContentOrigin,Depart,dynamicPages,Admin};
use Illuminate\Support\Facades\{DB,File};

/** Explicit local import, never executed by a web request. Existing authored content wins. */
final class LegacyDynamicPageImporter
{
    private array $data;
    private array $departments=[];
    private array $assets=[];
    private array $missing=[];
    public function __construct(private string $folder)
    {
        $this->data=json_decode(File::get($folder.'/payload.json'),true,512,JSON_THROW_ON_ERROR);
        if(($this->data['source']??null)!=='https://meuc.edu.iq/')throw new \RuntimeException('Unverified source.');
        foreach($this->data['assets']as $asset){
            if(isset($asset['error'])){
                $bodyUse=false;foreach($this->data['pages']as $row)if(str_contains($row['body_ar'].' '.($row['body_en']??''),$asset['url']))$bodyUse=true;
                if($bodyUse||!str_contains($asset['error'],'404'))throw new \RuntimeException('A content file is unavailable: '.$asset['url']);
                $this->missing[]=$asset;continue;
            }
            $path=$folder.'/assets/'.$asset['file'];
            if(basename($asset['file'])!==$asset['file']||!is_file($path)||hash_file('sha256',$path)!==$asset['sha256']||filesize($path)!==$asset['bytes'])throw new \RuntimeException('Asset integrity mismatch.');
            if(!in_array($asset['extension'],['jpg','png','gif','webp','pdf','docx','xlsx','pptx'],true))throw new \RuntimeException('Unsafe file format.');
            if(in_array($asset['extension'],['jpg','png','gif','webp'],true)&&!getimagesize($path))throw new \RuntimeException('Invalid source photograph.');
            $asset['local']='uploads/legacy-page-'.substr($asset['sha256'],0,24).'.'.$asset['extension'];$this->assets[$asset['url']]=$asset;
        }
        foreach($this->data['departments']as $department){
            $origin=ContentOrigin::where('source_key','department:'.$department['remote_id'])->where('local_table','departs')->first();
            $id=$origin?->local_id;
            if(!$id||!Depart::whereKey($id)->exists())throw new \RuntimeException('Department mapping missing: '.$department['remote_id']);
            $this->departments[(int)$department['remote_id']]=(int)$id;
        }
    }
    public static function normalTitle(string $title): string
    {
        $title=str_replace(['الرؤيا','الرؤيه','الرؤية'], 'الرؤية',$title);
        $title=strtr(mb_strtolower($title),['أ'=>'ا','إ'=>'ا','آ'=>'ا','ى'=>'ي','ة'=>'ه','ؤ'=>'و','ئ'=>'ي']);
        $title=preg_replace('/[\x{064B}-\x{065F}\x{0640}]/u','',$title);
        $words=preg_split('/[^\p{L}\p{N}]+/u',$title,-1,PREG_SPLIT_NO_EMPTY);$words=array_map(function($word){$word=preg_replace('/^و(?=.{3})/u','',$word);return preg_replace('/^ال/u','',$word);},$words);
        sort($words);return implode(' ',array_filter($words));
    }
    private function owner(array $row): int
    {
        foreach($row['placements']as $p)if($p['kind']==='home')return 0;
        foreach($row['placements']as $p)if($p['kind']==='department')return $this->departments[$p['department_remote_id']];
        return 0;
    }
    private function order(array $row): int
    {
        foreach($row['placements']as $p)if($p['kind']==='home'&&$p['language']==='ar')return ($p['order']+1)*10;
        foreach($row['placements']as $p)if($p['kind']==='department'&&$p['language']==='ar'){
            $dep=collect($this->data['departments'])->firstWhere('remote_id',$p['department_remote_id']);return 1000+($dep['order']*1000)+($p['order']+1)*10;
        }
        return 900000+$row['remote_id'];
    }
    private function match(array $row): array
    {
        $origin=ContentOrigin::where('source_key','legacy-page:'.$row['remote_id'])->first();
        if($origin)return ['page'=>dynamicPages::find($origin->local_id),'origin'=>$origin,'matched'=>false];
        $title=self::normalTitle($row['title_ar']);
        $matches=dynamicPages::where('depart_id',$this->owner($row))->get()->filter(fn($page)=>self::normalTitle($page->page_title)===$title);
        return ['page'=>$matches->count()===1?$matches->first():null,'origin'=>null,'matched'=>$matches->count()===1];
    }
    public function plan(): array
    {
        $rows=[];$new=0;$matched=0;
        foreach($this->data['pages']as $row){$match=$this->match($row);$status=$match['origin']?($match['page']?'already_imported':'deleted_locally'):($match['page']?'preserve_and_link':'create');if($status==='create')$new++;if($status==='preserve_and_link')$matched++;
            $rows[]=['source_id'=>$row['remote_id'],'english_source_id'=>$row['english_remote_id'],'title'=>$row['title_ar'],'department_id'=>$this->owner($row),'local_id'=>$match['page']?->id,'action'=>$status,'source_order'=>$this->order($row)];}
        return ['source_pages'=>$this->data['source_pages'],'canonical_pages'=>count($rows),'bilingual_pairs'=>count($this->data['pairs']),'new'=>$new,'matched_existing'=>$matched,'files'=>count($this->assets),'file_bytes'=>array_sum(array_column($this->assets,'bytes')),'missing_optional_images'=>$this->missing,'rows'=>$rows];
    }
    private function fingerprint(dynamicPages $page): string
    {
        $data=$page->fresh()->getAttributes();foreach(['visitors','updated_at','editorial_locked_at']as $field)unset($data[$field]);$data['links']=DynamicPageLinks::snapshot($page->id);ksort($data);return hash('sha256',json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
    }
    private function file(?string $url): ?string {return $url&&isset($this->assets[$url])?basename($this->assets[$url]['local']):null;}
    private function replacements(array $map): array
    {
        $urls=['https://meuc.edu.iq/'=>'/'];
        foreach($this->assets as $url=>$asset)$urls[$url]='/'.$asset['local'];
        foreach($this->departments as $remote=>$local)$urls['https://meuc.edu.iq/departs/'.$remote]='/departs/'.$local;
        foreach($map as $remote=>$local)$urls['https://meuc.edu.iq/page-detail/'.$remote]='/page-detail/'.$local['id'].($local['locale']==='en'?'?lang=en':'');
        $fixed=[];foreach($urls as $url=>$local){$fixed[$url]=$local;$fixed[str_replace('https://meuc.edu.iq','http://meuc.edu.iq',$url)]=$local;$fixed[str_replace('https://meuc.edu.iq','https://www.meuc.edu.iq',$url)]=$local;}
        // Replace attribute URLs only; the bare origin is never a prefix rewrite for unknown paths.
        return $fixed;
    }
    private function rewrite(string $body,array $urls): string
    {
        return preg_replace_callback('/\b(href|src)\s*=\s*(["\'])(.*?)\2/isu',function($m)use($urls){
            $url=html_entity_decode($m[3],ENT_QUOTES|ENT_HTML5,'UTF-8');$fragment=parse_url($url,PHP_URL_FRAGMENT);$key=preg_replace('/[?#].*$/','',$url);
            $local=$urls[$url]??$urls[$key]??null;
            return $local?$m[1].'='.$m[2].htmlspecialchars($local.($fragment?'#'.$fragment:''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').$m[2]:$m[0];
        },$body);
    }
    public function apply(bool $updateHomeLinks=true): array
    {
        $report=$this->plan();$report['mapping']=[];$report['preserved']=[];$report['created']=[];$report['unchanged']=[];
        foreach($this->assets as $asset){$target=public_path($asset['local']);File::ensureDirectoryExists(dirname($target));if(!is_file($target))File::copy($this->folder.'/assets/'.$asset['file'],$target);if(hash_file('sha256',$target)!==$asset['sha256'])throw new \RuntimeException('Copied file checksum mismatch.');}
        DB::transaction(function()use(&$report){
            $pages=[];$matches=[];$admin=Admin::where('user_type','admin')->orderBy('id')->value('id');$audit=app(ContentAudit::class);$audit->batch=true;
            foreach($this->data['pages']as $row){
                $match=$this->match($row);$page=$match['page'];
                if($match['origin']&&!$page){$report['unchanged'][]=['source_id'=>$row['remote_id'],'reason'=>'deleted_locally'];continue;}
                if(!$page){$page=new dynamicPages();if(!dynamicPages::whereKey($row['remote_id'])->exists())$page->id=$row['remote_id'];$page->forceFill(['page_title'=>$row['title_ar'],'page_detail'=>'','page_photo'=>'','page_photo_en'=>null,'page_icon'=>'','visitors'=>0,'author_id'=>0,'admin_id'=>$admin,'is_share'=>1,'language_id'=>1,'depart_id'=>$this->owner($row),'show_on_home'=>!$row['unlinked'],'legacy_page_id'=>$row['remote_id'],'source_order'=>$this->order($row)]);$page->save();$report['created'][]=$page->id;}
                $pages[$row['remote_id']]=$page;$matches[$row['remote_id']]=$match;$report['mapping'][$row['remote_id']]=['id'=>$page->id,'locale'=>'ar'];
                if($row['english_remote_id'])$report['mapping'][$row['english_remote_id']]=['id'=>$page->id,'locale'=>'en'];
            }
            $urls=$this->replacements($report['mapping']);
            foreach($this->data['pages']as $row){
                $page=$pages[$row['remote_id']]??null;if(!$page)continue;$match=$matches[$row['remote_id']];$origin=$match['origin'];
                $sourceHash=hash('sha256',json_encode($row,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
                if($origin){
                    $changed=($origin->metadata['local_hash']??null)!==$this->fingerprint($page);
                    if($changed||($origin->metadata['manual_override']??false)||$origin->sha256===$sourceHash){$report['unchanged'][]=['source_id'=>$row['remote_id'],'reason'=>$changed?'locally_edited':'already_imported'];continue;}
                }
                $audit->capture($page,$match['matched']?'updated':null);
                $previousLinks=$match['matched']?DynamicPageLinks::snapshot($page->id):[];
                if($match['matched']){
                    foreach(['page_title_en'=>'title_en','page_detail_en'=>'body_en','page_photo'=>'photo','page_photo_en'=>'photo_en','page_icon'=>'icon']as $field=>$source)if(!$page->$field&&!empty($row[$source]))$page->$field=str_starts_with($field,'page_photo')||$field==='page_icon'?$this->file($row[$source]):($field==='page_detail_en'?InstitutionHtml::clean($this->rewrite($row[$source],$urls)):$row[$source]);
                    // Keep authored formatting and text; localize only exact, verified source URLs.
                    $page->page_detail=$this->rewrite($page->page_detail,$urls);if($page->page_detail_en)$page->page_detail_en=$this->rewrite($page->page_detail_en,$urls);
                    $report['preserved'][]=$page->id;
                }else{
                    $page->page_title=$row['title_ar'];$page->page_title_en=$row['title_en'];$page->page_detail=InstitutionHtml::clean($this->rewrite($row['body_ar'],$urls));$page->page_detail_en=$row['body_en']?InstitutionHtml::clean($this->rewrite($row['body_en'],$urls)):null;$page->page_photo=$this->file($row['photo'])??'';$page->page_photo_en=$this->file($row['photo_en']);$page->page_icon=$this->file($row['icon'])??'';
                }
                $page->legacy_page_id=$row['remote_id'];$page->source_order=$this->order($row);$page->save();
                DB::table('dynamic_page_links')->where('page_id',$page->id)->delete();
                foreach($row['placements']as $place){
                    if($place['kind']==='footer')continue;
                    $department=$place['kind']==='home'?0:$this->departments[$place['department_remote_id']];$locale=$place['language'];$label=$place['label_'.$locale]??'';$title=$locale==='en'?($page->page_title_en?:$page->page_title):$page->page_title;
                    if($match['matched']||self::normalTitle($label)===self::normalTitle($title))$label=null;
                    DB::table('dynamic_page_links')->updateOrInsert(['page_id'=>$page->id,'depart_id'=>$department,'locale'=>$locale],['sort_order'=>($place['order']+1)*10,'label'=>$label,'is_visible'=>true]);
                }
                // Keep local additions, including English links authored after the old site stopped updating.
                foreach($previousLinks as $link)if(!DB::table('dynamic_page_links')->where('page_id',$page->id)->where('depart_id',$link['depart_id'])->where('locale',$link['locale'])->exists()){
                    $last=DB::table('dynamic_page_links')->where('depart_id',$link['depart_id'])->where('locale',$link['locale'])->max('sort_order')??0;
                    $link['sort_order']=max((int)$link['sort_order'],$last+10);DB::table('dynamic_page_links')->insert(['page_id'=>$page->id]+$link);
                }
                $metadata=['import'=>'legacy-dynamic-pages','source_ids'=>array_values(array_filter([$row['remote_id'],$row['english_remote_id']])),'source_order'=>$this->order($row),'placements'=>$row['placements'],'manual_override'=>$match['matched'],'preserved_existing_content'=>$match['matched'],'local_hash'=>$this->fingerprint($page),'source_hash_ar'=>$row['source_sha256_ar'],'source_hash_en'=>$row['source_sha256_en']];
                foreach($metadata['source_ids']as $remote)ContentOrigin::updateOrCreate(['source_key'=>'legacy-page:'.$remote],['kind'=>'dynamic-page','source_url'=>'https://meuc.edu.iq/page-detail/'.$remote,'local_table'=>'dynamic_pages','local_id'=>$page->id,'sha256'=>$sourceHash,'metadata'=>$metadata+['locale'=>$remote===$row['remote_id']?'ar':'en'],'fetched_at'=>$this->data['fetched_at']]);
            }
            $audit->flush();$audit->discard();
        });
        $report['important_links']=$updateHomeLinks?$this->homeLinks($report['mapping']):[];$report['final_pages']=dynamicPages::count();return $report;
    }
    private function homeLinks(array $map): array
    {
        $catalog=ImportantLinks::catalog(true);$current=ImportantLinks::rows($catalog);$home=[];
        foreach($this->data['pages']as $row)foreach($row['placements']as $p)if($p['kind']==='home'&&$p['language']==='ar')$home[$p['order']]=$row;ksort($home);
        $resourceSources=ContentOrigin::where('local_table','institutional_resources')->get()->keyBy('local_id');$keep=[];$existing=[];
        foreach($current as $item){$remote=null;
            if(preg_match('/^resource:(\d+)$/',$item['source'],$m)){$url=$resourceSources->get((int)$m[1])?->source_url;if($url&&preg_match('~/page-detail/(\d+)$~',$url,$n))$remote=(int)$n[1];}
            elseif(preg_match('/^page:(\d+)$/',$item['source'],$m))$remote=(int)dynamicPages::find((int)$m[1])?->legacy_page_id;
            if($remote&&collect($home)->contains('remote_id',$remote))$existing[$remote]=$item;else $keep[]=$item;
        }
        foreach($home as $row){if(!isset($map[$row['remote_id']]))continue;$id=$map[$row['remote_id']]['id'];$item=$existing[$row['remote_id']]??array_replace(ImportantLinks::emptyRow(),['id'=>'legacy-page-'.$row['remote_id'],'title_ar'=>$row['title_ar'],'title_en'=>$row['title_en']?:$row['title_ar'],'icon'=>'file-alt','enabled'=>true]);$item['source']='page:'.$id;$item['url']='/page-detail/'.$id;$keep[]=$item;}
        $before=SiteContent::read('links');$after=['items'=>$keep];
        if(($before['items']??null)!==$keep){
            $revision=ImportantLinks::revision();ImportantLinks::save($keep,$revision);
            if(\Illuminate\Support\Facades\Schema::hasTable('content_revisions'))\App\Models\ContentRevision::create(['entity_type'=>'site_content','entity_id'=>1,'entity_title'=>'ربط الصفحات المستوردة بالروابط المهمة وترتيبها','actor_name'=>'استيراد الموقع السابق','actor_role'=>'system','event'=>'updated','before'=>['important_links'=>$before],'after'=>['important_links'=>$after],'created_at'=>now('UTC')->format('Y-m-d H:i:s.u')]);
        }
        return ['preserved_other_links'=>count($keep)-count($home),'legacy_home_pages'=>count($home),'total'=>count($keep)];
    }
}

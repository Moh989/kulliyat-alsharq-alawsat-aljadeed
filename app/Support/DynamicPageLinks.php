<?php
namespace App\Support;

use App\Models\{dynamicPages, Language};
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Support\Collection;

final class DynamicPageLinks
{
    public static function available(): bool { return Schema::hasTable('dynamic_page_links'); }
    public static function snapshot(int $pageId): array
    {
        if(!self::available())return [];
        return DB::table('dynamic_page_links')->where('page_id',$pageId)->orderBy('depart_id')->orderBy('locale')->get(['depart_id','locale','sort_order','label','is_visible'])->map(fn($r)=>(array)$r)->all();
    }
    public static function sync(dynamicPages $page): void
    {
        if(!self::available())return;
        $has=DB::table('dynamic_page_links')->where('page_id',$page->id)->exists();
        if($has&&!$page->wasChanged('depart_id'))return;
        DB::table('dynamic_page_links')->where('page_id',$page->id)->delete();
        foreach(['ar','en']as $locale){
            $last=DB::table('dynamic_page_links')->where('depart_id',(int)$page->depart_id)->where('locale',$locale)->max('sort_order')??0;
            DB::table('dynamic_page_links')->insert(['page_id'=>$page->id,'depart_id'=>(int)$page->depart_id,'locale'=>$locale,'sort_order'=>$last+10,'is_visible'=>true]);
        }
    }
    public static function forLocation(int $department,string $locale): Collection
    {
        $language=Language::where('short_name',$locale)->value('id');$default=Language::where('is_default','Yes')->value('id');
        $fallback=dynamicPages::where('depart_id',$department)->where('show_on_home',1)->whereIn('language_id',array_filter([$language,$default]));
        if(!self::available())return $fallback->orderBy('id')->get();
        $links=DB::table('dynamic_page_links')->where('depart_id',$department)->where('locale',$locale)->where('is_visible',true)->orderBy('sort_order')->orderBy('id')->get();
        $pages=dynamicPages::whereIn('id',$links->pluck('page_id'))->where('show_on_home',1)->get()->keyBy('id');$result=collect();
        foreach($links as $link)if($page=$pages->get($link->page_id)){
            $page->setAttribute('navigation_label',$link->label?:($locale==='en'?($page->page_title_en?:$page->page_title):$page->page_title));$result->push($page);
        }
        // Compatibility for callers that create legacy pages without the navigation editor.
        return $result->concat($fallback->whereNotIn('id',DB::table('dynamic_page_links')->select('page_id'))->orderBy('id')->get());
    }
    public static function group(int $department,string $locale): array
    {
        if(!self::available())return [];
        return DB::table('dynamic_page_links')->join('dynamic_pages','dynamic_pages.id','=','dynamic_page_links.page_id')->where('dynamic_page_links.depart_id',$department)->where('locale',$locale)->orderBy('sort_order')->orderBy('dynamic_page_links.id')
            ->get(['page_id','sort_order','label','is_visible','page_title','page_title_en','show_on_home'])->map(fn($r)=>(array)$r)->all();
    }
    public static function revision(int $department,string $locale): string {return hash('sha256',json_encode(self::group($department,$locale),JSON_UNESCAPED_UNICODE));}
    public static function sourceUrl(int $remoteId,string $fallback): string
    {
        if(!Schema::hasColumn('dynamic_pages','legacy_page_id'))return $fallback;
        $id=dynamicPages::where('legacy_page_id',$remoteId)->value('id');return $id?route('page_detail',$id):$fallback;
    }
}

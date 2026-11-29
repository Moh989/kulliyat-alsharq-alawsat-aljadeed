<?php
namespace Tests\Feature;

use App\Models\InstitutionalResource;
use App\Providers\AppServiceProvider;
use App\Support\{SiteSearch,SiteContent};
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Schema,Storage};
use Tests\TestCase;

class SiteSearchTest extends TestCase
{
    public function createApplication()
    {
        $app=require __DIR__.'/../../bootstrap/app.php';$app->beforeBootstrapping(RegisterProviders::class,function($app){
            $app['config']->set('app.providers',array_values(array_filter($app['config']->get('app.providers'),fn($p)=>$p!==AppServiceProvider::class)));
            foreach(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','database.connections.sqlite.url'=>null,'cache.default'=>'array']as $key=>$value)$app['config']->set($key,$value);
        });$app->make(Kernel::class)->bootstrap();return $app;
    }
    protected function setUp(): void
    {
        parent::setUp();Storage::fake('local');
        Schema::create('posts',function(Blueprint $t){$t->id();foreach(['post_title','post_title_en','post_detail','post_detail_en']as $f)$t->text($f)->nullable();$t->integer('sub_category_id')->default(1);});
        Schema::create('departs',function(Blueprint $t){$t->id();foreach(['depart_title','depart_title_en','page_mission','page_mission_en','page_manager_word','page_manager_word_en']as $f)$t->text($f)->nullable();});
        Schema::create('dynamic_pages',function(Blueprint $t){$t->id();foreach(['page_title','page_title_en','page_detail','page_detail_en']as $f)$t->text($f)->nullable();});
        Schema::create('pages',function(Blueprint $t){$t->id();foreach(['about','faq','contact','terms','privacy','disclaimer']as $p){$t->text($p.'_title')->nullable();$t->text($p.'_detail')->nullable();$t->string($p.'_status')->default('Hide');}});
        Schema::create('videos',function(Blueprint $t){$t->id();$t->string('caption');$t->string('caption_en')->nullable();});
        Schema::create('albums',function(Blueprint $t){$t->id();$t->string('name');$t->string('name_en')->nullable();$t->string('slug');$t->text('description')->nullable();$t->text('description_en')->nullable();});
        foreach(['000002_create_institutional_content_tables','000004_add_content_management_controls']as $file)(require __DIR__.'/../../database/migrations/2026_11_26_'.$file.'.php')->up();
        (require __DIR__.'/../../database/migrations/2026_11_28_000001_add_english_resource_document.php')->up();
        DB::table('departs')->insert(['id'=>5,'depart_title'=>'قسم القانون','depart_title_en'=>'Law Department','page_mission'=>'دراسة التشريعات والعدالة']);
        SiteContent::write('bindings',['about'=>'','admissions'=>'','organization'=>'']);
    }
    private function resource(array $changes=[]): InstitutionalResource
    {
        return InstitutionalResource::create(array_replace(['kind'=>'guidance','slug'=>'guide-'.bin2hex(random_bytes(4)),'title_ar'=>'دليل الدراسة','title_en'=>'Study guide','body_ar'=>'<p>المحتوى المعتمد</p>','body_en'=>'<p>Approved content</p>','status'=>'published','reviewed_at'=>now(),'metadata'=>[]],$changes));
    }
    private function search(string $q,array $more=[],bool $english=false): array{return SiteSearch::search(Request::create('/search/result','GET',array_merge(['text_item'=>$q],$more)),$english);}
    public function test_search_finds_body_text_and_both_languages_instead_of_titles_only(): void
    {
        DB::table('posts')->insert(['post_title'=>'إعلان جديد','post_title_en'=>'New announcement','post_detail'=>'<p>ورشة البرمجة للطلبة</p>','post_detail_en'=>'<p>Programming workshop for students</p>']);
        $result=$this->search('البرمجة');$this->assertSame(1,$result['results']->total());$this->assertSame('news',$result['results']->first()['type']);
        $english=$this->search('PROGRAMMING',[],true);$this->assertSame(1,$english['results']->total());$this->assertSame('New announcement',$english['results']->first()['title']);
    }
    public function test_arabic_hamza_diacritics_tatweel_and_ta_marbuta_are_tolerated(): void
    {
        $this->resource(['kind'=>'faculty','title_ar'=>'أية حَسن','title_en'=>'Aya Hasan','body_ar'=>'<p>أُستاذة في كلية القانون</p>','metadata'=>['official_email'=>'aya@meuc.edu.iq']]);
        $this->assertSame(1,$this->search('اية حسن')['results']->total());$this->assertSame(1,$this->search('استاذه كليه')['results']->total());
        $this->assertSame(SiteSearch::normalize('الكلية'),SiteSearch::normalize('الـكُلِّيَّه'));
    }
    public function test_departments_pages_faculty_and_documents_are_searchable(): void
    {
        $this->resource(['kind'=>'faculty','title_ar'=>'زهراء حسين','title_en'=>'Zahraa Law','department_id'=>5]);
        $this->resource(['title_ar'=>'قانون الدراسة','title_en'=>'Study law']);DB::table('dynamic_pages')->insert(['page_title'=>'الرؤية والرسالة في القانون','page_detail'=>'تعليم قانوني']);
        $data=$this->search('قانون');$this->assertSame(4,$data['results']->total());$this->assertEqualsCanonicalizing(['departments','faculty','resources','pages'],array_values(array_unique($data['results']->pluck('type')->all())));
    }
    public function test_drafts_unreviewed_content_and_private_metadata_are_never_exposed(): void
    {
        $this->resource(['body_ar'=>'عبارة سرية','status'=>'draft']);$this->resource(['body_ar'=>'عبارة سرية','status'=>'archived']);$this->resource(['body_ar'=>'عبارة سرية','reviewed_at'=>null]);
        $this->resource(['metadata'=>['private_import_note'=>'عبارة سرية']]);$this->assertSame(0,$this->search('سرية')['results']->total());
    }
    public function test_hidden_faculty_sections_and_research_are_not_indexed(): void
    {
        $this->resource(['kind'=>'faculty','title_ar'=>'ملف تدريسي','title_en'=>'Faculty profile','metadata'=>['faculty_sections'=>[['title_ar'=>'محتوى سري','body_ar'=>'عبارة مخفية','visible'=>false],['title_ar'=>'الخبرات','body_ar'=>'خبرة برمجية','visible'=>true]],'faculty_research'=>[['title_ar'=>'منشور مخفي','url'=>'https://meuc.edu.iq/research','visible'=>false]]]]);
        $this->assertSame(0,$this->search('سرّي')['results']->total());$this->assertSame(0,$this->search('مخفي')['results']->total());$this->assertSame(1,$this->search('برمجية')['results']->total());
    }
    public function test_bound_pages_use_current_published_content_and_do_not_leak_legacy_text(): void
    {
        $item=$this->resource(['slug'=>'current-about','title_ar'=>'عن كليتنا','body_ar'=>'عبارة حديثة']);SiteContent::write('bindings',['about'=>$item->slug,'admissions'=>'','organization'=>'']);
        DB::table('pages')->insert(['about_title'=>'عن الكلية','about_detail'=>'عبارة قديمة سرية','about_status'=>'Show']);
        $current=$this->search('حديثة');$this->assertSame(1,$current['results']->total());$this->assertSame(route('about'),$current['results']->first()['url']);$this->assertSame(0,$this->search('قديمة')['results']->total());
        $item->update(['status'=>'archived']);$this->assertSame(0,$this->search('حديثة')['results']->total());
    }
    public function test_pagination_retains_query_and_type_and_title_matches_rank_first(): void
    {
        for($i=0;$i<14;$i++)$this->resource(['title_ar'=>$i===13?'هندسة':'دليل '.$i,'body_ar'=>'قسم هندسة']);
        $first=$this->search('هندسة',['type'=>'resources']);$this->assertSame(14,$first['results']->total());$this->assertSame('هندسة',$first['results']->first()['title']);$this->assertCount(12,$first['results']->items());
        $second=$this->search('هندسة',['type'=>'resources','page'=>2]);$this->assertCount(2,$second['results']->items());$this->assertStringContainsString('type=resources',$second['results']->url(1));$this->assertStringContainsString('text_item=',$second['results']->url(1));
    }
    public function test_malformed_queries_and_sql_wildcards_do_not_match_everything(): void
    {
        $this->resource();$this->assertSame(0,$this->search('%_')['results']->total());
        $data=SiteSearch::search(Request::create('/search/result','GET',['text_item'=>['invalid'],'type'=>['invalid']]));$this->assertSame(0,$data['results']->total());
        $this->assertSame(1,SiteSearch::search(Request::create('/search/result','GET',['q'=>'الدراسة']))['results']->total());
    }
    public function test_media_results_use_real_caption_name_and_local_routes(): void
    {
        DB::table('videos')->insert(['caption'=>'نشاط علمي','caption_en'=>'Scientific activity']);DB::table('albums')->insert(['name'=>'صور نشاط الطلبة','name_en'=>'Student activity photos','slug'=>'student-activity','description'=>'']);
        $data=$this->search('نشاط',['type'=>'media']);$this->assertSame(2,$data['results']->total());$urls=$data['results']->pluck('url')->all();$this->assertContains(route('album_detail','student-activity'),$urls);$this->assertContains(route('video_gallery',['video'=>1]).'#video-1',$urls);
    }
}

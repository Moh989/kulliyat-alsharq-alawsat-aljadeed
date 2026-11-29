<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Language;
use App\Models\dynamicPages;
use App\Providers\AppServiceProvider;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class DynamicPagePlacementTest extends TestCase
{
    public function createApplication()
    {
        $app=require __DIR__.'/../../bootstrap/app.php';
        $app->beforeBootstrapping(RegisterProviders::class,function($app){
            $app['config']->set('app.providers',array_values(array_filter($app['config']->get('app.providers'),fn($provider)=>$provider!==AppServiceProvider::class)));
            $app['config']->set('database.default','sqlite');$app['config']->set('database.connections.sqlite.database',':memory:');$app['config']->set('database.connections.sqlite.url',null);$app['config']->set('cache.default','array');
        });
        $app->make(Kernel::class)->bootstrap();return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('languages',function(Blueprint $t){$t->id();$t->string('name');$t->string('short_name');$t->string('is_default');});
        DB::table('languages')->insert(['id'=>1,'name'=>'العربية','short_name'=>'ar','is_default'=>'Yes']);
        DB::table('languages')->insert(['id'=>2,'name'=>'English','short_name'=>'en','is_default'=>'No']);
        Schema::create('departs',function(Blueprint $t){$t->id();$t->string('depart_title');$t->string('depart_category');});
        DB::table('departs')->insert([
            ['id'=>5,'depart_title'=>'قسم القانون','depart_category'=>'educational'],
            ['id'=>6,'depart_title'=>'قسم آخر','depart_category'=>'educational'],
            ['id'=>21,'depart_title'=>'شعبة التسجيل','depart_category'=>'administration'],
        ]);
        Schema::create('admins',function(Blueprint $t){$t->id();$t->string('name');});
        (require __DIR__.'/../../database/migrations/2024_05_08_073106_create_dynamic_pages_table.php')->up();
        (require __DIR__.'/../../database/migrations/2026_11_29_000001_add_dynamic_page_translations.php')->up();
        (require __DIR__.'/../../database/migrations/2026_11_29_000002_add_dynamic_page_navigation.php')->up();
        Schema::table('dynamic_pages',fn(Blueprint $t)=>$t->string('page_icon')->default(''));
        Schema::create('tags',function(Blueprint $t){$t->id();$t->integer('post_id');$t->integer('page_id')->nullable();$t->string('tag_name');$t->timestamps();});
        View::share(['global_setting_data'=>(object)[],'global_language_data'=>Language::all(),'global_short_name'=>'ar']);
        $this->admin();
    }

    private function admin(string $type='admin',int $department=0): void
    {
        $this->actingAs((new Admin())->forceFill(['id'=>1,'name'=>'Test admin','user_type'=>$type,'depart_id'=>$department]),'admin');
    }

    private function data(array $changes=[]): array
    {
        return array_replace(['page_title'=>'الرؤية والرسالة','page_detail'=>'<p>محتوى الصفحة</p>','language_id'=>1,'is_share'=>0,'show_on_home'=>1,'page_location'=>'home','tags'=>'رؤية, رسالة'],$changes);
    }

    private function makePage(int $department): dynamicPages
    {
        $page=(new dynamicPages())->forceFill(['page_title'=>'صفحة '.$department,'page_detail'=>'<p>نص</p>','page_photo'=>'','page_icon'=>'saved-icon.png','visitors'=>1,'author_id'=>0,'admin_id'=>1,'is_share'=>0,'language_id'=>1,'depart_id'=>$department,'show_on_home'=>1]);
        $page->save();return $page;
    }

    public function test_link_order_and_shared_locations_are_managed_per_language(): void
    {
        $one=$this->makePage(5);$two=$this->makePage(0);
        $this->post('/admin/dynamicPages/links',['department'=>5,'locale'=>'ar','revision'=>\App\Support\DynamicPageLinks::revision(5,'ar'),'links'=>[['page_id'=>$two->id,'label'=>'عنوان الرابط','is_visible'=>1],['page_id'=>$one->id,'label'=>'','is_visible'=>1]]])->assertRedirect();
        $this->assertSame([$two->id,$one->id],\App\Support\DynamicPageLinks::forLocation(5,'ar')->pluck('id')->all());$this->assertSame('عنوان الرابط',\App\Support\DynamicPageLinks::forLocation(5,'ar')->first()->navigation_label);
        $this->get('/admin/dynamicPages/links?department=5&locale=ar')->assertOk()->assertSee('عنوان الرابط');
        $this->post('/admin/dynamicPages/links',['department'=>5,'locale'=>'en','revision'=>\App\Support\DynamicPageLinks::revision(5,'en'),'links'=>[['page_id'=>$one->id,'label'=>'English link','is_visible'=>1]]])->assertRedirect();
        $this->assertSame([$one->id],\App\Support\DynamicPageLinks::forLocation(5,'en')->pluck('id')->all());$this->assertSame(0,(int)$two->fresh()->depart_id);
        $this->get('/admin/dynamicPages/show?page_location=educational&depart_id=5')->assertOk()->assertViewHas('posts',fn($pages)=>$pages->contains('id',$two->id));
    }

    public function test_stale_or_duplicate_link_lists_cannot_overwrite_current_links(): void
    {
        $page=$this->makePage(5);$stale=\App\Support\DynamicPageLinks::revision(5,'ar');$data=['department'=>5,'locale'=>'ar','revision'=>$stale,'links'=>[['page_id'=>$page->id,'label'=>'First','is_visible'=>1]]];
        $this->post('/admin/dynamicPages/links',$data)->assertRedirect();$this->postJson('/admin/dynamicPages/links',$data)->assertUnprocessable()->assertJsonValidationErrors('revision');
        $data['revision']=\App\Support\DynamicPageLinks::revision(5,'ar');$data['links'][]=$data['links'][0];$this->postJson('/admin/dynamicPages/links',$data)->assertUnprocessable()->assertJsonValidationErrors('links.0.page_id');
        $this->assertSame('First',\App\Support\DynamicPageLinks::forLocation(5,'ar')->first()->navigation_label);
    }

    public function test_moving_shared_page_replaces_old_locations_and_hiding_a_link_keeps_the_page(): void
    {
        $page=$this->makePage(5);DB::table('dynamic_page_links')->insert(['page_id'=>$page->id,'depart_id'=>6,'locale'=>'ar','sort_order'=>10,'is_visible'=>1]);
        $this->post('/admin/dynamicPages/update/'.$page->id,$this->data(['page_location'=>'administration','depart_id'=>21]))->assertRedirect();
        $this->assertCount(0,\App\Support\DynamicPageLinks::forLocation(6,'ar'));$this->assertSame([$page->id],\App\Support\DynamicPageLinks::forLocation(21,'ar')->pluck('id')->all());
        $this->post('/admin/dynamicPages/links',['department'=>21,'locale'=>'ar','revision'=>\App\Support\DynamicPageLinks::revision(21,'ar'),'links'=>[['page_id'=>$page->id,'label'=>'','is_visible'=>0]]])->assertRedirect();
        $this->assertCount(0,\App\Support\DynamicPageLinks::forLocation(21,'ar'));$this->assertNotNull($page->fresh());
    }

    public function test_source_import_preserves_existing_text_pairs_languages_and_is_idempotent(): void
    {
        Schema::table('admins',fn(Blueprint $t)=>$t->string('user_type')->nullable());DB::table('admins')->insert(['id'=>1,'name'=>'Admin','user_type'=>'admin']);
        Schema::create('content_origins',function(Blueprint $t){$t->id();$t->string('source_key')->unique();$t->string('kind');$t->string('source_url');$t->string('local_table');$t->integer('local_id');$t->string('sha256')->nullable();$t->text('metadata')->nullable();$t->timestamp('fetched_at')->nullable();$t->timestamps();});
        foreach([35=>5,30=>21]as $remote=>$local)\App\Models\ContentOrigin::create(['source_key'=>'department:'.$remote,'kind'=>'department','source_url'=>'https://meuc.edu.iq/departs/'.$remote,'local_table'=>'departs','local_id'=>$local]);
        Storage::fake('legacy-import-test');$folder=Storage::disk('legacy-import-test')->path('payload');mkdir($folder);mkdir($folder.'/assets');
        $existing=$this->makePage(5);$existing->page_title='رؤية القسم';$existing->page_detail='<p>نص مُعدّل محلياً.</p>';$existing->save();
        $place=fn($dep,$locale,$order)=>['kind'=>$dep?'department':'home','department_remote_id'=>$dep,'language'=>$locale,'order'=>$order,'label_'.$locale=>''];
        $row=fn($id,$title,$places,$en=null)=>['remote_id'=>$id,'english_remote_id'=>$en,'source_url'=>'https://meuc.edu.iq/page-detail/'.$id,'title_ar'=>$title,'title_en'=>$en?'English vision':null,'body_ar'=>'<p>Source body</p>','body_en'=>$en?'<p>English source body.</p>':null,'photo'=>null,'photo_en'=>null,'icon'=>null,'placements'=>$places,'source_sha256_ar'=>str_repeat('a',64),'source_sha256_en'=>$en?str_repeat('b',64):null,'unlinked'=>!$places];
        $payload=['source'=>'https://meuc.edu.iq/','fetched_at'=>now()->toIso8601String(),'source_pages'=>4,'pairs'=>[['arabic'=>900,'english'=>901]],'departments'=>[['remote_id'=>35,'order'=>0],['remote_id'=>30,'order'=>1]],'assets'=>[],'pages'=>[$row(900,'رؤية القسم',[$place(35,'ar',0),$place(35,'en',0)],901),$row(902,'صفحة مشتركة',[$place(0,'ar',0),$place(35,'ar',1),$place(30,'ar',0)]),$row(903,'صفحة قديمة غير مرتبطة',[])]];
        File_put_contents($folder.'/payload.json',json_encode($payload));$importer=new \App\Support\LegacyDynamicPageImporter($folder);$plan=$importer->plan();$this->assertSame(2,$plan['new']);$this->assertSame(1,$plan['matched_existing']);
        $report=$importer->apply(false);$this->assertSame(3,dynamicPages::count());$this->assertSame('<p>نص مُعدّل محلياً.</p>',$existing->fresh()->page_detail);$this->assertSame('English vision',$existing->fresh()->page_title_en);$this->assertCount(4,$report['mapping']);
        $this->get('/page-detail/901')->assertStatus(301)->assertRedirect(route('page_detail',['id'=>$existing->id,'lang'=>'en']));
        $shared=dynamicPages::where('legacy_page_id',902)->firstOrFail();$this->assertTrue(\App\Support\DynamicPageLinks::forLocation(21,'ar')->contains('id',$shared->id));$this->assertCount(0,\App\Support\DynamicPageLinks::forLocation(21,'en'));
        $again=(new \App\Support\LegacyDynamicPageImporter($folder))->apply(false);$this->assertCount(0,$again['created']);$this->assertSame(3,dynamicPages::count());
        $this->post('/admin/dynamicPages/update/'.$shared->id,$this->data(['page_title'=>'تعديل المدير','page_detail'=>'<p>تعديل محفوظ.</p>']))->assertRedirect();$this->assertTrue((bool)\App\Models\ContentOrigin::where('source_key','legacy-page:902')->first()->metadata['manual_override']);
        $payload['pages'][1]['body_ar']='<p>New remote content</p>';file_put_contents($folder.'/payload.json',json_encode($payload));(new \App\Support\LegacyDynamicPageImporter($folder))->apply(false);$this->assertSame('<p>تعديل محفوظ.</p>',$shared->fresh()->page_detail);
    }

    public function test_create_and_edit_forms_have_both_languages_with_correct_editor_direction(): void
    {
        foreach(['/admin/dynamicPages/create','/admin/dynamicPages/edit/'.$this->makePage(5)->id]as $url)$this->get($url)->assertOk()
            ->assertSee('name="page_title_en"',false)->assertSee('name="page_detail_en"',false)
            ->assertSee('data-editor-language="ar"',false)->assertSee('data-editor-language="en"',false)
            ->assertDontSee('id="dynamic-page-language"',false);
    }

    public function test_one_page_saves_both_languages_and_keeps_its_department_and_tags(): void
    {
        $this->post('/admin/dynamicPages/store',$this->data(['page_location'=>'educational','depart_id'=>5,'page_title_en'=>'Vision and mission','page_detail_en'=>'<p>Our vision and mission.</p>']))->assertRedirect();
        $page=dynamicPages::firstOrFail();$this->assertSame('Vision and mission',$page->page_title_en);$this->assertSame('<p>Our vision and mission.</p>',$page->page_detail_en);$this->assertSame(5,(int)$page->depart_id);
        $this->post('/admin/dynamicPages/update/'.$page->id,$this->data(['page_location'=>'educational','depart_id'=>5,'page_title_en'=>'Updated English title','page_detail_en'=>'<h2>Updated content</h2><p>English text.</p>']))->assertRedirect();
        $this->assertSame('Updated English title',$page->fresh()->page_title_en);$this->assertStringContainsString('English text.',$page->fresh()->page_detail_en);$this->assertSame('الرؤية والرسالة',$page->fresh()->page_title);$this->assertSame(2,DB::table('tags')->where('page_id',$page->id)->count());
        $this->get('/admin/dynamicPages/show')->assertOk()->assertSee('Updated English title')->assertSee('العربية والإنكليزية');
    }

    public function test_an_older_form_preserves_english_but_explicitly_clearing_it_is_supported(): void
    {
        $page=$this->makePage(5);$page->page_title_en='Existing translation';$page->page_detail_en='<p>Existing English.</p>';$page->save();
        $this->post('/admin/dynamicPages/update/'.$page->id,$this->data(['page_location'=>'educational','depart_id'=>5]))->assertRedirect();$this->assertSame('Existing translation',$page->fresh()->page_title_en);$this->assertSame('<p>Existing English.</p>',$page->fresh()->page_detail_en);
        $this->post('/admin/dynamicPages/update/'.$page->id,$this->data(['page_location'=>'educational','depart_id'=>5,'page_title_en'=>'','page_detail_en'=>'<p><br></p>']))->assertRedirect();$this->assertNull($page->fresh()->page_title_en);$this->assertNull($page->fresh()->page_detail_en);
    }

    public function test_empty_rich_text_translation_stays_empty_and_image_only_content_is_preserved(): void
    {
        $this->post('/admin/dynamicPages/store',$this->data(['page_title_en'=>'','page_detail_en'=>'<p>&nbsp; <br></p>']))->assertRedirect();$page=dynamicPages::firstOrFail();$this->assertNull($page->page_detail_en);
        $page->page_detail_en='<p><img src="/uploads/photo.png" alt="Campus"></p>';$page->save();$this->assertStringContainsString('<img',$page->fresh()->page_detail_en);
    }

    public function test_translation_fields_validate_types_and_titles_without_saving_invalid_content(): void
    {
        $this->postJson('/admin/dynamicPages/store',$this->data(['page_title_en'=>str_repeat('a',256)]))->assertUnprocessable()->assertJsonValidationErrors('page_title_en');
        $this->postJson('/admin/dynamicPages/store',$this->data(['page_detail_en'=>['invalid']]))->assertUnprocessable()->assertJsonValidationErrors('page_detail_en');$this->assertSame(0,dynamicPages::count());
    }

    public function test_legacy_english_pages_prefill_the_english_editor_without_overwriting_existing_content(): void
    {
        $page=$this->makePage(0);$page->page_title='Legacy English';$page->page_detail='<p>Legacy body</p>';$page->language_id=2;$page->save();
        $html=$this->get('/admin/dynamicPages/edit/'.$page->id)->assertOk()->getContent();$this->assertStringContainsString('name="page_title_en" maxlength="255" dir="ltr" lang="en" value="Legacy English"',$html);$this->assertStringContainsString('name="page_title" required maxlength="255" dir="rtl" value=""',$html);
        $this->post('/admin/dynamicPages/update/'.$page->id,$this->data(['page_title'=>'صفحة مترجمة','page_title_en'=>'Legacy English','page_detail_en'=>'<p>Legacy body</p>']))->assertRedirect();$this->assertSame(1,(int)$page->fresh()->language_id);$this->assertSame('Legacy English',$page->fresh()->page_title_en);
    }

    public function test_translation_migration_is_idempotent_and_preserves_existing_rows(): void
    {
        $page=$this->makePage(5);$page->page_title_en='Preserved';$page->page_detail_en='<p>Preserved English.</p>';$page->save();$before=$page->fresh()->getAttributes();
        $migration=require __DIR__.'/../../database/migrations/2026_11_29_000001_add_dynamic_page_translations.php';$migration->up();$migration->up();$after=$page->fresh()->getAttributes();ksort($before);ksort($after);$this->assertSame($before,$after);
    }

    public function test_admin_can_create_a_page_in_each_of_the_three_locations(): void
    {
        foreach(['home'=>0,'administration'=>21,'educational'=>5]as $location=>$department){
            $this->post('/admin/dynamicPages/store',$this->data(['page_location'=>$location,'depart_id'=>$department,'page_title'=>$location]))->assertRedirect(route('admin_dynamicPages_show'));
            $page=dynamicPages::where('page_title',$location)->firstOrFail();
            $this->assertSame($department,(int)$page->depart_id);$this->assertSame($location,$page->page_location);
            $this->assertSame(2,DB::table('tags')->where('page_id',$page->id)->count());
        }
    }

    public function test_department_is_required_and_must_match_the_selected_category(): void
    {
        foreach([null,21,999999,'bad']as $department){
            $this->postJson('/admin/dynamicPages/store',$this->data(['page_location'=>'educational','depart_id'=>$department]))->assertUnprocessable()->assertJsonValidationErrors('depart_id');
        }
        $this->assertSame(0,dynamicPages::count());
    }

    public function test_relocating_a_page_keeps_its_content_tags_and_icon(): void
    {
        $page=$this->makePage(5);
        foreach([['administration',21],['home',0],['educational',6]]as [$location,$department]){
            $this->post('/admin/dynamicPages/update/'.$page->id,$this->data(['page_location'=>$location,'depart_id'=>$department?:5,'show_on_home'=>0]))->assertRedirect();
            $page->refresh();$this->assertSame($department,(int)$page->depart_id);$this->assertSame('saved-icon.png',$page->page_icon);$this->assertSame(0,(int)$page->show_on_home);
            $this->assertSame(2,DB::table('tags')->where('page_id',$page->id)->count());
        }
        $this->assertSame(1,dynamicPages::count());
    }

    public function test_an_older_open_form_does_not_reset_a_department_to_home(): void
    {
        $page=$this->makePage(5);$data=$this->data();unset($data['page_location']);
        $this->post('/admin/dynamicPages/update/'.$page->id,$data)->assertRedirect();
        $this->assertSame(5,(int)$page->fresh()->depart_id);
    }

    public function test_admin_list_includes_all_locations_and_filters_by_category_and_department(): void
    {
        foreach([0,5,6,21]as $department)$this->makePage($department);
        $this->get('/admin/dynamicPages/show')->assertOk()->assertViewHas('posts',fn($pages)=>$pages->count()===4);
        $this->get('/admin/dynamicPages/show?page_location=educational')->assertOk()->assertViewHas('posts',fn($pages)=>$pages->pluck('depart_id')->sort()->values()->all()==[5,6]);
        $this->get('/admin/dynamicPages/show?page_location=educational&depart_id=5')->assertOk()->assertViewHas('posts',fn($pages)=>$pages->count()===1&&(int)$pages->first()->depart_id===5);
        $this->get('/admin/dynamicPages/show?page_location=home')->assertOk()->assertViewHas('posts',fn($pages)=>$pages->count()===1&&(int)$pages->first()->depart_id===0);
        $page=dynamicPages::where('depart_id',5)->first();
        $this->get('/admin/dynamicPages/edit/'.$page->id)->assertOk()->assertSee('value="educational" selected',false)->assertSee('value="5" data-category="educational" selected',false);
    }

    public function test_department_accounts_cannot_move_or_change_other_departments_pages(): void
    {
        $own=$this->makePage(5);$other=$this->makePage(6);$this->admin('depart',5);
        $this->get('/admin/dynamicPages/show')->assertOk()->assertViewHas('posts',fn($pages)=>$pages->count()===1);
        $this->get('/admin/dynamicPages/edit/'.$other->id)->assertNotFound();
        $this->postJson('/admin/dynamicPages/update/'.$other->id,$this->data())->assertNotFound();
        $this->get('/admin/dynamicPages/delete/'.$other->id)->assertNotFound();
        $this->postJson('/admin/dynamicPages/update/'.$own->id,$this->data(['page_location'=>'home']))->assertForbidden();
        $this->postJson('/admin/dynamicPages/store',$this->data(['page_location'=>'educational','depart_id'=>6]))->assertForbidden();
        $this->post('/admin/dynamicPages/update/'.$own->id,$this->data(['page_location'=>'educational','depart_id'=>5]))->assertRedirect();
    }

    public function test_media_accounts_keep_home_access_and_cannot_assign_academic_pages(): void
    {
        $home=$this->makePage(0);$department=$this->makePage(5);$this->admin('media');
        $this->get('/admin/dynamicPages/edit/'.$home->id)->assertOk()->assertViewHas('locations',['home'=>dynamicPages::LOCATIONS['home']]);
        $this->post('/admin/dynamicPages/update/'.$home->id,$this->data())->assertRedirect();
        $this->get('/admin/dynamicPages/edit/'.$department->id)->assertNotFound();
        $this->postJson('/admin/dynamicPages/store',$this->data(['page_location'=>'educational','depart_id'=>5]))->assertForbidden();
    }

    public function test_malformed_location_is_rejected_without_changing_the_page(): void
    {
        $page=$this->makePage(5);
        foreach(['invalid',['home','educational']]as $location)$this->postJson('/admin/dynamicPages/update/'.$page->id,$this->data(['page_location'=>$location]))->assertUnprocessable()->assertJsonValidationErrors('page_location');
        $this->assertSame(5,(int)$page->fresh()->depart_id);
    }

    public function test_non_admin_deletion_keeps_the_existing_author_restriction(): void
    {
        $page=$this->makePage(0);$page->admin_id=2;$page->save();$this->admin('media');
        $this->get('/admin/dynamicPages/delete/'.$page->id)->assertForbidden();
        $this->assertTrue(dynamicPages::whereKey($page->id)->exists());
        $this->admin();$this->get('/admin/dynamicPages/delete/'.$page->id)->assertRedirect();
        $this->assertSame(0,dynamicPages::count());
    }

    public function test_editor_uploads_remain_available_to_authorized_department_and_media_accounts(): void
    {
        Storage::fake('page-images');$this->app->instance('path.public',Storage::disk('page-images')->path(''));
        foreach([['admin',0],['depart',5],['media',0]]as [$type,$department]){
            $this->admin($type,$department);
            $response=$this->postJson('/admin/dynamicPages/image',['image'=>UploadedFile::fake()->image('photo.png')])->assertOk();
            $this->assertFileExists(public_path(ltrim($response->json('url'),'/')));
        }
        $this->postJson('/admin/dynamicPages/image',['image'=>UploadedFile::fake()->create('unsafe.svg',1,'image/svg+xml')])->assertUnprocessable();
    }
}

<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\InstitutionalFeedback;
use App\Models\InstitutionalResource;
use App\Models\InstitutionalStatistic;
use App\Providers\AppServiceProvider;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MinistryModuleTest extends TestCase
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
        Schema::create('languages',function(Blueprint $table){$table->id();$table->string('short_name');$table->string('is_default');});
        DB::table('languages')->insert([['id'=>1,'short_name'=>'ar','is_default'=>'Yes'],['id'=>2,'short_name'=>'en','is_default'=>'No']]);
        Schema::create('settings',function(Blueprint $table){$table->id();$table->string('top_bar_email');});
        DB::table('settings')->insert(['id'=>1,'top_bar_email'=>'office@example.test']);
        Schema::create('departs',function(Blueprint $table){$table->id();$table->string('depart_title');$table->string('depart_title_en')->nullable();$table->string('depart_category')->nullable();});
        (require __DIR__.'/../../database/migrations/2026_11_26_000002_create_institutional_content_tables.php')->up();
        (require __DIR__.'/../../database/migrations/2026_11_26_000004_add_content_management_controls.php')->up();
        (require __DIR__.'/../../database/migrations/2026_11_28_000001_add_english_resource_document.php')->up();
        Storage::fake('local');Mail::fake();
    }

    private function admin(string $type='admin'): void
    {
        $this->actingAs((new Admin())->forceFill(['id'=>1,'name'=>'Test admin','user_type'=>$type]),'admin');
    }

    private function resourceData(array $changes=[]): array
    {
        return array_replace(['kind'=>'guidance','title_ar'=>'دليل اختبار','title_en'=>'Test guide','body_ar'=>'<p>نص اختبار</p>','body_en'=>'<p>Test content</p>','status'=>'draft','source_url'=>'https://meuc.edu.iq/about'],$changes);
    }

    public function test_the_ministry_mutation_requires_a_full_administrator(): void
    {
        $this->postJson('/admin/ministry/resources',$this->resourceData())->assertUnauthorized();
        $this->admin('depart');$this->postJson('/admin/ministry/resources',$this->resourceData())->assertForbidden();
        $this->assertSame(0,InstitutionalResource::count());
    }

    public function test_a_draft_can_be_saved_without_a_publication_approval(): void
    {
        $this->admin();$this->post('/admin/ministry/resources',$this->resourceData())->assertRedirect();
        $this->assertSame('draft',InstitutionalResource::first()->status);
        $this->assertSame(0,InstitutionalResource::published()->count());
    }

    public function test_publication_requires_review_and_an_official_source(): void
    {
        $this->admin();
        $this->postJson('/admin/ministry/resources',$this->resourceData(['status'=>'published']))->assertUnprocessable()->assertJsonValidationErrors('reviewed');
        $this->postJson('/admin/ministry/resources',$this->resourceData(['status'=>'published','reviewed'=>1,'source_url'=>'https://example.test/']))->assertUnprocessable()->assertJsonValidationErrors('source_url');
        $this->assertSame(0,InstitutionalResource::count());
    }

    public function test_reviewed_content_is_sanitized_before_it_is_published(): void
    {
        $this->admin();$this->post('/admin/ministry/resources',$this->resourceData(['status'=>'published','reviewed'=>1,'body_ar'=>'<p onclick="bad()">نص</p><script>bad()</script>']))->assertRedirect();
        $resource=InstitutionalResource::published()->firstOrFail();
        $this->assertStringNotContainsString('<script',$resource->body_ar);$this->assertStringNotContainsString('onclick',$resource->body_ar);
        $this->assertNotNull($resource->reviewed_at);
    }

    public function test_draft_documents_cannot_be_downloaded_publicly(): void
    {
        $this->admin();$this->post('/admin/ministry/resources',$this->resourceData(['document'=>UploadedFile::fake()->create('guide.pdf',2,'application/pdf')]))->assertRedirect();
        $resource=InstitutionalResource::firstOrFail();Storage::disk('local')->assertExists($resource->document);
        $this->getJson('/resource/'.$resource->slug.'/document')->assertNotFound();
    }

    public function test_a_published_document_is_downloadable_and_archiving_removes_access(): void
    {
        $this->admin();$this->post('/admin/ministry/resources',$this->resourceData(['status'=>'published','reviewed'=>1,'document'=>UploadedFile::fake()->create('guide.pdf',2,'application/pdf')]))->assertRedirect();
        $resource=InstitutionalResource::firstOrFail();$this->get('/resource/'.$resource->slug.'/document')->assertOk();
        $this->post('/admin/ministry/resources/'.$resource->id.'/archive')->assertRedirect();
        $this->getJson('/resource/'.$resource->slug.'/document')->assertNotFound();
    }

    public function test_annual_statistics_keep_previous_years_and_do_not_fill_missing_values_with_zero(): void
    {
        $this->admin();
        foreach(['2024-2025','2025-2026'] as $year)$this->post('/admin/ministry/statistics',['academic_year'=>$year,'department_id'=>0,'source_url'=>'https://meuc.edu.iq/about','students'=>100,'status'=>'draft'])->assertRedirect();
        $this->assertSame(2,InstitutionalStatistic::count());$this->assertNull(InstitutionalStatistic::first()->faculty);
    }

    public function test_feedback_requires_consent_and_encrypts_personal_data(): void
    {
        $data=['name'=>'Graduate test','email'=>'graduate@example.test','message'=>'This is temporary feedback.','graduation_year'=>2025,'employment'=>'seeking_work'];
        $this->postJson('/feedback/alumni',$data)->assertUnprocessable()->assertJsonValidationErrors('privacy_consent');
        $this->post('/feedback/alumni',$data+['privacy_consent'=>1])->assertRedirect();
        $feedback=InstitutionalFeedback::firstOrFail();
        $this->assertSame($data['email'],$feedback->email);$this->assertNotSame($data['email'],DB::table('institutional_feedback')->value('email'));
        $this->assertNotSame($data['message'],DB::table('institutional_feedback')->value('message'));
        $this->assertContains($feedback->due_at->copy()->timezone(config('institution.business_timezone'))->dayOfWeek,config('institution.working_days'));Mail::assertSent(\App\Mail\Websitemail::class, 2);
    }

    public function test_arabic_contact_receipt_returns_success_after_saving_the_message(): void
    {
        $response=$this->withSession(['session_short_name'=>'ar'])->postJson('/contact/send-email',['name'=>'Contact regression','email'=>'contact@example.test','message'=>'Isolated receipt check.','privacy_consent'=>1]);
        $message=InstitutionalFeedback::firstOrFail();
        $response->assertOk()->assertJson(['code'=>1,'reference'=>$message->reference]);
        $this->assertStringContainsString('تم استلام رسالتك',$response->json('success_message'));
        $this->assertStringContainsString($message->reference,$response->json('success_message'));
        $this->assertSame('contact',$message->kind);$this->assertSame(1,InstitutionalFeedback::count());
        Mail::assertSent(\App\Mail\Websitemail::class,2);
    }

    public function test_english_contact_receipt_uses_the_request_language(): void
    {
        $response=$this->withSession(['session_short_name'=>'en'])->postJson('/contact/send-email',['name'=>'Contact regression','email'=>'contact@example.test','message'=>'Isolated English receipt.','privacy_consent'=>1]);
        $response->assertOk()->assertJson(['code'=>1]);
        $this->assertStringContainsString('Your message has been received',$response->json('success_message'));
        $this->assertSame(InstitutionalFeedback::firstOrFail()->reference,$response->json('reference'));
    }

    public function test_invalid_contact_form_returns_field_errors_without_saving_or_sending(): void
    {
        $response=$this->postJson('/contact/send-email',['email'=>'invalid','website'=>'spam']);
        $response->assertUnprocessable()->assertJson(['code'=>0]);
        foreach(['name','email','message','privacy_consent','website']as $field)$this->assertArrayHasKey($field,$response->json('error_message'));
        $this->assertSame(0,InstitutionalFeedback::count());Mail::assertNothingSent();
    }

    public function test_contact_form_without_javascript_redirects_with_the_same_receipt(): void
    {
        $response=$this->post('/contact/send-email',['name'=>'Contact regression','email'=>'contact@example.test','message'=>'Plain HTML receipt.','privacy_consent'=>1]);
        $response->assertRedirect(route('contact'))->assertSessionHas('contact_success');
        $this->assertStringContainsString(InstitutionalFeedback::firstOrFail()->reference,session('contact_success'));
        $this->assertSame(1,InstitutionalFeedback::count());
    }

    public function test_invalid_plain_contact_form_keeps_entered_text_and_returns_errors(): void
    {
        $response=$this->post('/contact/send-email',['name'=>'Contact regression','email'=>'invalid','message'=>'Keep this draft.']);
        $response->assertRedirect(route('contact'))->assertSessionHasErrors(['email','privacy_consent'])->assertSessionHasInput('message','Keep this draft.');
        $this->assertSame(0,InstitutionalFeedback::count());Mail::assertNothingSent();
    }

    public function test_official_evidence_documents_are_not_available_to_ordinary_admin_roles(): void
    {
        $this->admin();$this->post('/admin/ministry/evidence',['indicator'=>'20.2','state'=>'hosting','note'=>'Private infrastructure evidence.','private_document'=>UploadedFile::fake()->create('private.pdf',2,'application/pdf')])->assertRedirect();
        $id=DB::table('ministry_evidence')->value('id');$this->admin('media');$this->get('/admin/ministry/evidence/'.$id.'/document')->assertForbidden();
    }
    public function test_general_bologna_guides_can_be_published_without_a_single_department(): void
    {
        $this->admin();
        $this->post('/admin/ministry/resources',$this->resourceData(['kind'=>'course_guide','status'=>'published','reviewed'=>1]))->assertRedirect();
        $this->assertSame(1,InstitutionalResource::published()->count());
        $this->assertNull(InstitutionalResource::first()->department_id);
    }

    public function test_published_arabic_content_requires_a_corresponding_english_body(): void
    {
        $this->admin();
        $this->postJson('/admin/ministry/resources',$this->resourceData(['status'=>'published','reviewed'=>1,'body_en'=>'']))->assertUnprocessable()->assertJsonValidationErrors('body_en');
        $this->assertSame(0,InstitutionalResource::count());
    }

    public function test_invalid_or_unauthorized_counter_edits_do_not_write_a_file(): void
    {
        $data=['values'=>['labs'=>29],'source_url'=>'https://example.test/','reviewed'=>1];
        $this->postJson('/admin/ministry/counters',$data)->assertUnauthorized();
        $this->admin('media');$this->postJson('/admin/ministry/counters',$data)->assertForbidden();
        $this->admin();$this->postJson('/admin/ministry/counters',$data)->assertUnprocessable()->assertJsonValidationErrors('source_url');
        $this->postJson('/admin/ministry/counters',array_replace($data,['source_url'=>'https://meuc.edu.iq/','values'=>['labs'=>-1]]))->assertUnprocessable()->assertJsonValidationErrors('values.labs');
    }

    public function test_translated_media_remains_available_on_the_corresponding_english_page(): void
    {
        Schema::create('videos',function(Blueprint $table){$table->id();$table->integer('language_id');$table->string('caption');$table->string('caption_en')->nullable();});
        DB::table('videos')->insert([['language_id'=>1,'caption'=>'نشاط علمي','caption_en'=>'Academic activity'],['language_id'=>2,'caption'=>'English video','caption_en'=>null],['language_id'=>9,'caption'=>'Other language','caption_en'=>null]]);
        $this->assertSame(2,\App\Models\Video::forLanguage(2)->count());
        session()->put('session_short_name','en');
        $this->assertSame('Academic activity',\App\Models\Video::first()->localized('caption'));
        session()->put('session_short_name','ar');
        $this->assertSame('نشاط علمي',\App\Models\Video::first()->localized('caption'));
    }

    public function test_active_ministry_views_compile_to_valid_php(): void
    {
        $paths=array_merge(glob(resource_path('views/front/institution/*.blade.php')),glob(resource_path('views/admin/ministry/*.blade.php')));
        foreach($paths as $path){
            $compiled=app('blade.compiler')->compileString(file_get_contents($path));
            $this->assertNotEmpty(token_get_all($compiled,TOKEN_PARSE),basename($path));
        }
    }

    public function test_an_imported_honour_can_be_edited_without_inventing_a_year_or_rank(): void
    {
        Schema::create('top_students',function(Blueprint $table){
            $table->id();foreach(['student_name','student_name_en','photo','academic_year','department','department_en','rank','gpa','notes','depart_id'] as $field)$table->string($field)->nullable();$table->timestamps();
        });
        $student=\App\Models\TopStudent::create(['student_name'=>'اسم منشور','student_name_en'=>'Published name']);
        $this->admin();
        $this->post('/admin/top-student/update/'.$student->id,['student_name'=>'اسم منشور','student_name_en'=>'Reviewed name','academic_year'=>'','rank'=>''])->assertRedirect();
        $this->assertSame('Reviewed name',$student->fresh()->student_name_en);
        $this->assertSame('', $student->fresh()->academic_year);
        $this->assertSame(0,(int)$student->fresh()->rank);
    }

    private function layoutData(bool $directory=false): array
    {
        $blocks=[];$source=$directory?config('institution.sections'):\App\Support\SiteContent::HOME;
        foreach($source as $key=>$labels)$blocks[$key]=['enabled'=>1,'order'=>count($blocks)*10,'title_ar'=>$labels[0],'title_en'=>$labels[1]];
        return ['blocks'=>$blocks];
    }

    private function settingColumns(): void
    {
        Schema::table('settings',function(Blueprint $table){
            foreach(['home_mission','home_mission_en','ranking_overview_text','ranking_overview_text_en','ranking_global','ranking_global_en','ranking_arabian','ranking_arabian_en','ranking_local','ranking_local_en','home_ranking_titles']as $field)$table->text($field)->nullable();
            $table->timestamps();
        });
    }

    public function test_content_settings_require_the_full_administrator_role(): void
    {
        foreach(['/admin/content/home','/admin/content/directory','/admin/content/bindings','/admin/content/contact','/admin/content/image']as $path)$this->postJson($path,[])->assertUnauthorized();
        $this->admin('media');
        foreach(['/admin/content/home','/admin/content/directory','/admin/content/bindings','/admin/content/contact','/admin/content/image']as $path)$this->postJson($path,[])->assertForbidden();
    }

    public function test_home_layout_changes_preserve_the_other_blocks_and_are_read_by_the_site(): void
    {
        $this->settingColumns();$this->admin();$data=$this->layoutData();
        $data['blocks']['news']['enabled']=0;$data['blocks']['links']['title_ar']='روابط مخصصة';
        $data['blocks']['links']['order']=0;$data['blocks']['hero']['order']=60;
        $this->post('/admin/content/home',$data)->assertRedirect();
        $layout=\App\Support\SiteContent::home();
        $this->assertSame('links',array_key_first($layout));$this->assertFalse($layout['news']['enabled']);
        $this->assertSame('روابط مخصصة',\App\Support\SiteContent::homeTitle('links',false));
        $this->assertCount(10,$layout);$this->assertTrue($layout['about']['enabled']);
    }

    public function test_incomplete_or_duplicate_layout_orders_are_rejected_without_losing_settings(): void
    {
        $this->admin();$data=$this->layoutData();unset($data['blocks']['hero']);
        $this->postJson('/admin/content/home',$data)->assertUnprocessable();
        $data=$this->layoutData();$data['blocks']['hero']['order']=10;
        $this->postJson('/admin/content/home',$data)->assertUnprocessable();
        $this->assertSame([],\App\Support\SiteContent::read('home'));
    }

    public function test_directory_titles_order_and_visibility_are_used_by_public_routes(): void
    {
        $this->admin();$data=$this->layoutData(true);$data['blocks']['faculty']['title_ar']='تدريسيونا';$data['blocks']['faculty']['enabled']=0;
        $this->post('/admin/content/directory',$data)->assertRedirect();
        $this->assertArrayNotHasKey('faculty',\App\Support\InstitutionCatalog::sections());
        $this->assertSame('تدريسيونا',\App\Support\SiteContent::directory(true)['faculty'][0]);
        $this->getJson('/institution/faculty')->assertNotFound();
    }

    public function test_home_copy_save_does_not_blank_unrelated_settings(): void
    {
        $this->settingColumns();$this->admin();
        $data=[];foreach(['home_mission','home_mission_en','ranking_overview_text','ranking_overview_text_en','ranking_global','ranking_global_en','ranking_arabian','ranking_arabian_en','ranking_local','ranking_local_en']as $field)$data[$field]='<p>Copy</p><script>unsafe()</script>';
        foreach(['ar','en']as $locale)foreach(['global','arabian','local']as $key)$data['titles'][$locale][$key]='Card title';
        $this->post('/admin/content/home/copy',$data)->assertRedirect();
        $this->assertSame('office@example.test',DB::table('settings')->value('top_bar_email'));
        $this->assertStringNotContainsString('<script',DB::table('settings')->value('home_mission'));
    }

    public function test_resource_edit_keeps_unexposed_metadata_and_protects_manual_content_from_imports(): void
    {
        $this->admin();$resource=InstitutionalResource::create(['kind'=>'guidance','slug'=>'kept-resource','title_ar'=>'دليل','title_en'=>'Guide','status'=>'draft','metadata'=>['publication_type'=>'book','archive_notes'=>['kept'],'official_email'=>'old@meuc.edu.iq']]);
        \App\Models\ContentOrigin::create(['kind'=>'resource','source_url'=>'https://meuc.edu.iq/about','source_key'=>'test:resource','local_table'=>'institutional_resources','local_id'=>$resource->id,'sha256'=>str_repeat('a',64),'metadata'=>['raw_page_sha256'=>['kept-hash']],'fetched_at'=>now()]);
        $this->post('/admin/ministry/resources/'.$resource->id,$this->resourceData(['metadata'=>['official_email'=>'new@meuc.edu.iq'],'show_on_home'=>1,'sort_order'=>7]))->assertRedirect();
        $resource->refresh();$this->assertSame('book',$resource->metadata['publication_type']);$this->assertSame(['kept'],$resource->metadata['archive_notes']);
        $this->assertSame('new@meuc.edu.iq',$resource->metadata['official_email']);
        $origin=\App\Models\ContentOrigin::first();$this->assertTrue($origin->metadata['manual_override']);$this->assertSame(['kept-hash'],$origin->metadata['raw_page_sha256']);
    }

    public function test_only_published_featured_links_appear_and_follow_the_admin_order(): void
    {
        foreach([['first',10,'published'],['second',20,'published'],['draft',1,'draft']]as [$slug,$order,$status])InstitutionalResource::create(['kind'=>'guidance','slug'=>$slug,'title_ar'=>$slug,'title_en'=>$slug,'status'=>$status,'reviewed_at'=>now(),'sort_order'=>$order,'show_on_home'=>true]);
        $this->assertSame(['first','second'],InstitutionalResource::featured()->pluck('slug')->all());
        $this->admin();$this->post('/admin/ministry/resources/1/archive')->assertRedirect();
        $this->assertSame(['second'],InstitutionalResource::featured()->pluck('slug')->all());
    }

    public function test_the_bound_page_reads_the_current_resource_and_does_not_fall_back_to_outdated_content(): void
    {
        $resource=InstitutionalResource::create(['kind'=>'history','slug'=>'bound-about','title_ar'=>'نبذة','title_en'=>'About','status'=>'published','reviewed_at'=>now(),'body_ar'=>'Old source','body_en'=>'Old English']);
        \App\Support\SiteContent::write('bindings',['about'=>$resource->slug,'admissions'=>'','organization'=>'']);
        $this->admin();$this->post('/admin/ministry/resources/'.$resource->id,$this->resourceData(['kind'=>'history','status'=>'published','reviewed'=>1,'body_ar'=>'<p>Updated source</p>','body_en'=>'<p>Updated English</p>']))->assertRedirect();
        $this->assertSame('<p>Updated source</p>',\App\Support\SiteContent::pageBody('about',false,'Stale page copy'));
        $this->assertSame('<p>Updated English</p>',\App\Support\SiteContent::pageBody('about',true,'Stale page copy'));
        $this->post('/admin/ministry/resources/'.$resource->id.'/archive')->assertRedirect();
        $this->assertSame('',\App\Support\SiteContent::pageBody('about',false,'Stale page copy'));
    }

    public function test_structured_fees_update_both_language_tables_and_preserve_other_content(): void
    {
        DB::table('departs')->insert(['id'=>8,'depart_title'=>'القانون','depart_title_en'=>'Law','depart_category'=>'educational']);
        $this->admin();$data=$this->resourceData(['kind'=>'admissions','academic_year'=>'2026-2027','body_ar'=>'<p>مقدمة</p><table><tr><td>999</td></tr></table><p>بعد الجدول</p>','body_en'=>'<p>Intro</p><table><tr><td>999</td></tr></table><p>After table</p>','manage_fees'=>1,'fees'=>[['department_id'=>8,'annual_iqd'=>1500000,'morning_cutoff'=>'67.5','evening_cutoff'=>'64.5','poster_source'=>'/uploads/poster.png']]]);
        $this->post('/admin/ministry/resources',$data)->assertRedirect();$resource=InstitutionalResource::firstOrFail();
        $this->assertStringContainsString('1,500,000',$resource->body_ar);$this->assertStringContainsString('1,500,000',$resource->body_en);
        $this->assertStringContainsString('بعد الجدول',$resource->body_ar);$this->assertStringContainsString('Law',$resource->body_en);
        $this->assertStringNotContainsString('999',$resource->body_ar);$this->assertSame(1500000,(int)$resource->metadata['fee_rows'][0]['annual_iqd']);
    }

    public function test_duplicate_fee_departments_are_rejected(): void
    {
        DB::table('departs')->insert(['id'=>8,'depart_title'=>'القانون','depart_category'=>'educational']);$this->admin();
        $fee=['department_id'=>8,'annual_iqd'=>1000];
        $this->postJson('/admin/ministry/resources',$this->resourceData(['kind'=>'admissions','academic_year'=>'2026-2027','manage_fees'=>1,'fees'=>[$fee,$fee]]))->assertUnprocessable();
        $this->assertSame(0,InstitutionalResource::count());
    }

    public function test_statistics_edit_a_specific_row_and_cannot_overwrite_a_different_year(): void
    {
        $a=InstitutionalStatistic::create(['academic_year'=>'2025-2026','department_id'=>0,'students'=>100,'faculty'=>null,'status'=>'published','source_url'=>'https://meuc.edu.iq/about']);
        $b=InstitutionalStatistic::create(['academic_year'=>'2026-2027','department_id'=>0,'students'=>200,'status'=>'draft','source_url'=>'https://meuc.edu.iq/about']);
        $this->admin();$data=['academic_year'=>'2025-2026','department_id'=>0,'students'=>110,'status'=>'published','source_url'=>'https://meuc.edu.iq/about'];
        $this->post('/admin/ministry/statistics/'.$a->id,$data)->assertRedirect();$this->assertSame(110,(int)$a->fresh()->students);$this->assertNull($a->fresh()->faculty);$this->assertSame(200,(int)$b->fresh()->students);
        $this->postJson('/admin/ministry/statistics/'.$a->id,array_replace($data,['academic_year'=>'2026-2027']))->assertUnprocessable();
        $this->post('/admin/ministry/statistics/'.$a->id.'/hide')->assertRedirect();$this->assertSame('draft',$a->fresh()->status);
    }

    public function test_internal_follow_up_notes_are_encrypted_and_do_not_send_mail(): void
    {
        $feedback=InstitutionalFeedback::create(['reference'=>'12345678-1234-1234-1234-123456789012','kind'=>'contact','name'=>'Test','email'=>'test@example.test','message'=>'A message','answers'=>[],'privacy_consent'=>true,'due_at'=>now()->addDay()]);
        $this->admin();$this->post('/admin/ministry/feedback/'.$feedback->id,['status'=>'in_progress','internal_notes'=>'Private follow-up note'])->assertRedirect();
        $this->assertSame('Private follow-up note',$feedback->fresh()->internal_notes);$this->assertNotSame('Private follow-up note',DB::table('institutional_feedback')->value('internal_notes'));$this->assertSame('in_progress',$feedback->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_content_images_are_local_files_and_invalid_image_types_are_rejected(): void
    {
        $this->admin();$original=app()->make('path.public');$temporary=Storage::disk('local')->path('isolated-public');
        \Illuminate\Support\Facades\File::ensureDirectoryExists($temporary.'/uploads');app()->instance('path.public',$temporary);
        try{
            $this->postJson('/admin/content/image',['image'=>UploadedFile::fake()->create('bad.svg',1,'image/svg+xml')])->assertUnprocessable();
            $path=tempnam(sys_get_temp_dir(),'meuc-image-');file_put_contents($path,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
            $file=new UploadedFile($path,'photo.png','image/png',null,true);$response=$this->postJson('/admin/content/image',['image'=>$file])->assertOk();
            $url=$response->json('url');$this->assertStringStartsWith('/uploads/institution-',$url);$this->assertFileExists($temporary.$url);
        }finally{app()->instance('path.public',$original);}
    }

    public function test_page_bindings_and_navigation_labels_are_saved_in_both_languages(): void
    {
        Schema::create('pages',function(Blueprint $table){$table->id();$table->integer('language_id');foreach(['about_title','about_status','faq_title','faq_status','about_detail','faq_detail']as $field)$table->text($field)->nullable();$table->timestamps();});
        DB::table('pages')->insert([['id'=>1,'language_id'=>1],['id'=>2,'language_id'=>2]]);
        InstitutionalResource::create(['kind'=>'history','slug'=>'linked-history','title_ar'=>'تاريخ','title_en'=>'History','status'=>'published','reviewed_at'=>now(),'body_ar'=>'<p>History body</p>']);
        $data=['bindings'=>['about'=>'linked-history','admissions'=>'','organization'=>''],'pages'=>[]];
        foreach(['ar','en']as $lang)$data['pages'][$lang]=['about_title'=>'About '.$lang,'about_status'=>'Show','faq_title'=>'Admission '.$lang,'faq_status'=>'Hide'];
        $this->admin();$this->post('/admin/content/bindings',$data)->assertRedirect();
        $this->assertSame('linked-history',\App\Support\SiteContent::bindings()['about']);
        $this->assertSame('About en',DB::table('pages')->where('language_id',2)->value('about_title'));
        $this->assertSame('Hide',DB::table('pages')->where('language_id',1)->value('faq_status'));
    }

    public function test_contact_changes_preserve_other_settings_and_reject_disguised_social_hosts(): void
    {
        Schema::table('settings',function(Blueprint $table){foreach(['top_bar_email_status','top_bar_tel','top_bar_social_media_status','top_bar_facebook','top_bar_instagram','top_bar_youtube','top_bar_linkedin']as $field)$table->text($field)->nullable();$table->timestamps();});
        $this->admin();$data=['address_ar'=>'عنوان موثق','address_en'=>'Documented address','footer_ar'=>'تعريف','footer_en'=>'Footer','map_url'=>'https://maps.google.com/?q=MEUC','email'=>'info@meuc.edu.iq','phone'=>'6722','email_visible'=>1,'socials_visible'=>1,'facebook'=>'https://facebook.com/meuc.edu.iq','instagram'=>'','youtube'=>'','linkedin'=>'https://www.linkedin.com/company/meuc-iq'];
        $this->postJson('/admin/content/contact',array_replace($data,['facebook'=>'https://facebook.com.evil.test/meuc']))->assertUnprocessable();
        $this->assertSame('office@example.test',DB::table('settings')->value('top_bar_email'));
        $this->post('/admin/content/contact',$data)->assertRedirect();
        $this->assertSame('عنوان موثق',\App\Support\SiteContent::address(false));
        $this->assertSame('meuc.edu.iq',DB::table('settings')->value('top_bar_facebook'));
        $this->assertSame('company/meuc-iq',DB::table('settings')->value('top_bar_linkedin'));
    }


    public function test_faculty_network_fields_can_override_and_hide_old_body_links(): void
    {
        $this->admin();$data=$this->resourceData(['kind'=>'faculty','body_ar'=>'<p>نبذة</p><ul><li><a href="https://orcid.org/0000-0002-6890-7085">ORCID</a></li></ul>','metadata'=>['official_email'=>'staff@meuc.edu.iq']]);
        $this->post('/admin/ministry/resources',$data)->assertRedirect();$resource=InstitutionalResource::first();
        $this->post('/admin/ministry/resources/'.$resource->id,array_replace($data,['metadata'=>['official_email'=>'staff@meuc.edu.iq','orcid_url'=>'https://orcid.org/https://orcid.org/0000-0002-6890-7085']]))->assertRedirect();
        $this->assertSame('https://orcid.org/0000-0002-6890-7085',$resource->fresh()->metadata['orcid_url']);
        $this->post('/admin/ministry/resources/'.$resource->id,array_replace($data,['metadata'=>['official_email'=>'staff@meuc.edu.iq','orcid_url'=>'']]))->assertRedirect();
        $this->assertSame('',$resource->fresh()->metadata['orcid_url']);$this->assertArrayNotHasKey('orcid_url',\App\Support\FacultyProfiles::content($resource->fresh())['accounts']);
    }
    public function test_invalid_faculty_network_domain_is_rejected_without_saving(): void
    {
        $this->admin();$this->postJson('/admin/ministry/resources',$this->resourceData(['kind'=>'faculty','metadata'=>['orcid_url'=>'https://orcid.org.evil.test/0000-0002-6890-7085']]))->assertUnprocessable()->assertJsonValidationErrors('metadata.orcid_url');
        $this->assertSame(0,InstitutionalResource::count());
    }
    public function test_published_chart_can_be_previewed_inline_and_archiving_revokes_preview(): void
    {
        $this->admin();$this->post('/admin/ministry/resources',$this->resourceData(['status'=>'published','reviewed'=>1,'document'=>UploadedFile::fake()->image('chart.png')]))->assertRedirect();
        $resource=InstitutionalResource::firstOrFail();$this->get('/resource/'.$resource->slug.'/document?preview=1')->assertOk()->assertHeader('Content-Type','image/png');
        $resource->update(['status'=>'archived','reviewed_at'=>null]);$this->getJson('/resource/'.$resource->slug.'/document?preview=1')->assertNotFound();
    }
    public function test_faculty_directory_filters_by_normalized_name_department_and_publication_status(): void
    {
        DB::table('departs')->insert([['id'=>1,'depart_title'=>'طب الأسنان','depart_category'=>'educational'],['id'=>5,'depart_title'=>'القانون','depart_category'=>'educational'],['id'=>6,'depart_title'=>'التخدير','depart_category'=>'educational']]);$this->admin();
        foreach([[1,'مناف'],[5,'مهدية'],[6,'أية حَسن']]as [$dept,$name])$this->post('/admin/ministry/resources',$this->resourceData(['kind'=>'faculty','title_ar'=>$name,'department_id'=>$dept,'status'=>'published','reviewed'=>1,'metadata'=>['official_email'=>'staff@meuc.edu.iq']]))->assertRedirect();
        $this->post('/admin/ministry/resources',$this->resourceData(['kind'=>'faculty','title_ar'=>'غير منشور']))->assertRedirect();
        $data=\App\Support\FacultyProfiles::directory(\Illuminate\Http\Request::create('/institution/faculty','GET',['q'=>'اية','department'=>'6']));
        $this->assertSame(3,$data['total']);$this->assertSame(3,$data['departmentCount']);$this->assertSame(1,$data['items']->total());$this->assertSame('أية حَسن',$data['items']->first()->title_ar);
    }

    public function test_organization_documents_are_stored_and_served_separately_by_language(): void
    {
        $this->admin();
        $this->post('/admin/ministry/resources',$this->resourceData(['kind'=>'organization','status'=>'published','reviewed'=>1,
            'document'=>UploadedFile::fake()->image('arabic.png',1200,800),
            'document_en'=>UploadedFile::fake()->image('english.png',1600,1000)]))->assertRedirect();
        $item=InstitutionalResource::firstOrFail();
        $this->assertNotSame($item->document,$item->document_en);
        foreach(['ar'=>$item->document,'en'=>$item->document_en] as $language=>$path){
            Storage::disk('local')->assertExists($path);
            $response=$this->get('/resource/'.$item->slug.'/document?preview=1&lang='.$language)->assertOk()->assertHeader('Content-Type','image/png');
            $this->assertSame(Storage::disk('local')->path($path),$response->baseResponse->getFile()->getPathname());
            $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
            $this->get('/resource/'.$item->slug.'/document?lang='.$language)->assertOk()->assertDownload('organizational-chart-'.$language.'.png');
        }
        $this->withSession(['session_short_name'=>'en'])->get('/resource/'.$item->slug.'/document')->assertDownload('organizational-chart-en.png');
    }

    public function test_missing_english_organization_file_does_not_fall_back_to_arabic(): void
    {
        $this->admin();
        $this->post('/admin/ministry/resources',$this->resourceData(['kind'=>'organization','status'=>'published','reviewed'=>1,'document'=>UploadedFile::fake()->image('arabic.png')]))->assertRedirect();
        $item=InstitutionalResource::firstOrFail();
        $this->get('/resource/'.$item->slug.'/document?lang=ar')->assertOk();
        $this->getJson('/resource/'.$item->slug.'/document?lang=en')->assertNotFound();
        $this->getJson('/resource/'.$item->slug.'/document?lang=en&preview=1')->assertNotFound();
    }

    public function test_pdf_chart_can_be_viewed_inline_or_downloaded_in_either_language(): void
    {
        $this->admin();
        $this->post('/admin/ministry/resources',$this->resourceData(['kind'=>'organization','status'=>'published','reviewed'=>1,
            'document'=>UploadedFile::fake()->createWithContent('arabic.pdf',"%PDF-1.4\nArabic chart\n%%EOF"),
            'document_en'=>UploadedFile::fake()->createWithContent('english.pdf',"%PDF-1.4\nEnglish chart\n%%EOF")]))->assertRedirect();
        $item=InstitutionalResource::firstOrFail();
        foreach(['ar','en'] as $language){
            $response=$this->get('/resource/'.$item->slug.'/document?lang='.$language.'&preview=1')->assertOk()->assertHeader('Content-Type','application/pdf');
            $this->assertStringNotContainsString('attachment',(string)$response->headers->get('Content-Disposition'));
            $this->get('/resource/'.$item->slug.'/document?lang='.$language)->assertDownload('organizational-chart-'.$language.'.pdf');
        }
    }

    public function test_replacing_or_removing_one_organization_file_preserves_the_other_language(): void
    {
        $this->admin();$data=$this->resourceData(['kind'=>'organization','status'=>'published','reviewed'=>1]);
        $this->post('/admin/ministry/resources',$data+['document'=>UploadedFile::fake()->image('ar.png'),'document_en'=>UploadedFile::fake()->image('en.png')])->assertRedirect();
        $item=InstitutionalResource::firstOrFail();$arabic=$item->document;$english=$item->document_en;
        $this->post('/admin/ministry/resources/'.$item->id,$data+['document_en'=>UploadedFile::fake()->image('updated.png')])->assertRedirect();
        $item->refresh();$this->assertSame($arabic,$item->document);$this->assertNotSame($english,$item->document_en);
        Storage::disk('local')->assertExists($arabic);Storage::disk('local')->assertMissing($english);
        $replacement=$item->document_en;
        $this->post('/admin/ministry/resources/'.$item->id,$data+['remove_document'=>1])->assertRedirect();
        $item->refresh();$this->assertNull($item->document);$this->assertSame($replacement,$item->document_en);
        $this->get('/resource/'.$item->slug.'/document?lang=en')->assertOk();
        $this->getJson('/resource/'.$item->slug.'/document?lang=ar')->assertNotFound();
        $this->post('/admin/ministry/resources/'.$item->id,$data+['remove_document_en'=>1])->assertRedirect();
        $this->assertNull($item->fresh()->document_en);Storage::disk('local')->assertMissing($replacement);
    }

    public function test_a_document_referenced_by_the_other_language_or_another_resource_is_kept(): void
    {
        $this->admin();$data=$this->resourceData(['kind'=>'organization']);
        $this->post('/admin/ministry/resources',$data+['document'=>UploadedFile::fake()->image('shared.png')])->assertRedirect();
        $item=InstitutionalResource::firstOrFail();$path=$item->document;$item->update(['document_en'=>$path]);
        $this->post('/admin/ministry/resources/'.$item->id,$data+['remove_document'=>1])->assertRedirect();
        Storage::disk('local')->assertExists($path);
        $other=InstitutionalResource::create($data+['slug'=>'another-chart','document'=>$path]);
        $this->post('/admin/ministry/resources/'.$item->id,$data+['remove_document_en'=>1])->assertRedirect();
        Storage::disk('local')->assertExists($path);$this->assertSame($path,$other->fresh()->document);
    }

    public function test_both_chart_files_remain_private_for_drafts_and_archived_resources(): void
    {
        $this->admin();$data=$this->resourceData(['kind'=>'organization']);
        $this->post('/admin/ministry/resources',$data+['document'=>UploadedFile::fake()->image('ar.png'),'document_en'=>UploadedFile::fake()->image('en.png')])->assertRedirect();
        $item=InstitutionalResource::firstOrFail();
        foreach(['ar','en'] as $language)$this->getJson('/resource/'.$item->slug.'/document?lang='.$language)->assertNotFound();
        foreach(['ar','en'] as $language)$this->get('/admin/ministry/resources/'.$item->id.'/document?lang='.$language)->assertOk();
        $this->post('/admin/ministry/resources/'.$item->id,array_replace($data,['status'=>'published','reviewed'=>1]))->assertRedirect();
        foreach(['ar','en'] as $language)$this->get('/resource/'.$item->slug.'/document?lang='.$language)->assertOk();
        $this->post('/admin/ministry/resources/'.$item->id.'/archive')->assertRedirect();
        foreach(['ar','en'] as $language)$this->getJson('/resource/'.$item->slug.'/document?lang='.$language.'&preview=1')->assertNotFound();
    }

    public function test_chart_uploads_reject_invalid_types_and_private_path_traversal(): void
    {
        $this->admin();
        $this->postJson('/admin/ministry/resources',$this->resourceData(['kind'=>'organization','document'=>UploadedFile::fake()->create('ar.txt',2,'text/plain'),'document_en'=>UploadedFile::fake()->create('en.txt',2,'text/plain')]))->assertUnprocessable()->assertJsonValidationErrors('document_en');
        $this->postJson('/admin/ministry/resources',$this->resourceData(['kind'=>'organization','document'=>UploadedFile::fake()->create('ar.txt',2,'text/plain')]))->assertUnprocessable()->assertJsonValidationErrors('document');
        $this->post('/admin/ministry/resources',$this->resourceData(['kind'=>'organization','status'=>'published','reviewed'=>1]))->assertRedirect();
        $item=InstitutionalResource::firstOrFail();$item->update(['document_en'=>'institutional-documents/../outside.pdf']);
        $this->getJson('/resource/'.$item->slug.'/document?lang=en')->assertNotFound();
        $this->getJson('/admin/ministry/resources/'.$item->id.'/document?lang=en')->assertNotFound();
        $item->update(['document_en'=>'institutional-documents/..']);
        $this->getJson('/resource/'.$item->slug.'/document?lang=en')->assertNotFound();
        Storage::disk('local')->makeDirectory('institutional-documents/a-directory');
        $item->update(['document_en'=>'institutional-documents/a-directory']);
        $this->getJson('/resource/'.$item->slug.'/document?lang=en')->assertNotFound();
    }

    public function test_ordinary_resources_keep_their_existing_document_in_english(): void
    {
        $this->admin();$this->post('/admin/ministry/resources',$this->resourceData(['status'=>'published','reviewed'=>1,'document'=>UploadedFile::fake()->image('guide.png')]))->assertRedirect();
        $item=InstitutionalResource::firstOrFail();
        $response=$this->get('/resource/'.$item->slug.'/document?lang=en&preview=1')->assertOk();
        $this->assertSame(Storage::disk('local')->path($item->document),$response->baseResponse->getFile()->getPathname());
    }

    public function test_rebinding_organization_to_a_different_resource_keeps_language_selection_strict(): void
    {
        $this->admin();
        $this->post('/admin/ministry/resources',$this->resourceData(['status'=>'published','reviewed'=>1,'document'=>UploadedFile::fake()->image('chart.png')]))->assertRedirect();
        $item=InstitutionalResource::firstOrFail();
        \App\Support\SiteContent::write('bindings',['organization'=>$item->slug]);
        $this->get('/resource/'.$item->slug.'/document?lang=ar')->assertDownload('organizational-chart-ar.png');
        $this->getJson('/resource/'.$item->slug.'/document?lang=en')->assertNotFound();
    }

    private function importantLink(array $changes=[]): array
    {
        return array_replace(\App\Support\ImportantLinks::emptyRow(),['id'=>'test-link','title_ar'=>'رابط الكلية','title_en'=>'College link','url'=>'/about'],$changes);
    }

    private function importantLinksData(array $items): array
    {
        return ['revision'=>\App\Support\ImportantLinks::revision(),'items'=>$items];
    }

    public function test_important_links_management_is_restricted_to_the_site_administrator(): void
    {
        $this->getJson('/admin/content/links')->assertUnauthorized();
        $this->postJson('/admin/content/links',$this->importantLinksData([]))->assertUnauthorized();
        foreach(['publisher','auditor','media','depart'] as $role){
            $this->admin($role);$this->getJson('/admin/content/links')->assertForbidden();
            $this->postJson('/admin/content/links',$this->importantLinksData([]))->assertForbidden();
        }
        $this->assertFalse(\App\Support\ImportantLinks::configured());
    }

    public function test_important_link_titles_order_visibility_icons_and_language_destinations_are_saved(): void
    {
        $this->admin();$items=[
            $this->importantLink(['id'=>'second','title_ar'=>'الأول للزائر','title_en'=>'First visible','url'=>'https://meuc.edu.iq/ar','url_en'=>'https://meuc.edu.iq/en','icon'=>'globe','featured'=>1,'open_new_tab'=>1,'description_ar'=>'وصف','description_en'=>'Description']),
            $this->importantLink(['id'=>'hidden','enabled'=>0]),
            $this->importantLink(['id'=>'first']),
        ];
        $this->post('/admin/content/links',$this->importantLinksData($items))->assertRedirect('/admin/content/links');
        $ar=\App\Support\ImportantLinks::visible(false);$en=\App\Support\ImportantLinks::visible(true);
        $this->assertSame(['second','first'],array_column($ar,'id'));
        $this->assertSame('الأول للزائر',$ar[0]['title']);$this->assertSame('First visible',$en[0]['title']);
        $this->assertSame('https://meuc.edu.iq/ar',$ar[0]['href']);$this->assertSame('https://meuc.edu.iq/en',$en[0]['href']);
        $this->assertSame('globe',$ar[0]['icon']);$this->assertTrue($ar[0]['featured']);$this->assertTrue($ar[0]['open_new_tab']);
        $this->assertSame('Description',$en[0]['description']);
        $this->assertCount(3,\App\Support\SiteContent::read('links')['items']);
    }

    public function test_important_links_start_with_existing_home_resources_without_saving_on_read(): void
    {
        $this->admin();$this->post('/admin/ministry/resources',$this->resourceData(['status'=>'published','reviewed'=>1,'show_on_home'=>1]))->assertRedirect();
        $published=InstitutionalResource::firstOrFail();
        $this->post('/admin/ministry/resources',$this->resourceData(['title_en'=>'Draft link','show_on_home'=>1]))->assertRedirect();
        $draft=InstitutionalResource::latest('id')->firstOrFail();
        $links=\App\Support\ImportantLinks::visible(false);
        $this->assertContains('resource-'.$published->id,array_column($links,'id'));
        $this->assertNotContains('resource-'.$draft->id,array_column($links,'id'));
        $this->assertFalse(\App\Support\ImportantLinks::configured());
        $this->assertSame(2,InstitutionalResource::count());
    }

    public function test_an_empty_important_links_list_does_not_restore_default_cards(): void
    {
        $this->admin();
        $this->post('/admin/content/links',$this->importantLinksData([]))->assertRedirect();
        $this->assertTrue(\App\Support\ImportantLinks::configured());
        $this->assertSame([],\App\Support\ImportantLinks::visible(false));$this->assertSame([],\App\Support\ImportantLinks::visible(true));
        $this->assertSame([],\App\Support\ImportantLinks::rows(\App\Support\ImportantLinks::catalog(true)));
        $this->post('/admin/content/links',['revision'=>\App\Support\ImportantLinks::revision(),'links_form'=>1])->assertRedirect();
        $this->assertSame([],\App\Support\SiteContent::read('links')['items']);
    }

    public function test_important_links_reject_unsafe_urls_without_overwriting_the_current_list(): void
    {
        $this->admin();$this->post('/admin/content/links',$this->importantLinksData([$this->importantLink()]))->assertRedirect();
        $before=\App\Support\ImportantLinks::revision();
        foreach(['javascript:alert(1)','data:text/html,test','//example.test','/\\example.test','https://user:password@example.test','/bad path'] as $url){
            $this->postJson('/admin/content/links',$this->importantLinksData([$this->importantLink(['url'=>$url])]))->assertUnprocessable()->assertJsonValidationErrors('items.0.url');
        }
        $this->postJson('/admin/content/links',$this->importantLinksData([$this->importantLink(['url_en'=>'javascript:alert(1)'])]))->assertUnprocessable()->assertJsonValidationErrors('items.0.url_en');
        $this->assertSame($before,\App\Support\ImportantLinks::revision());
    }

    public function test_important_links_require_translated_titles_and_custom_destinations(): void
    {
        $this->admin();
        $this->postJson('/admin/content/links',$this->importantLinksData([$this->importantLink(['title_en'=>'','url'=>''])]))->assertUnprocessable()->assertJsonValidationErrors(['items.0.title_en','items.0.url']);
        $this->postJson('/admin/content/links',$this->importantLinksData([$this->importantLink(['icon'=>'bad" onclick="alert(1)'])]))->assertUnprocessable()->assertJsonValidationErrors('items.0.icon');
        $this->postJson('/admin/content/links',$this->importantLinksData([$this->importantLink(['source'=>'resource:99999'])]))->assertUnprocessable()->assertJsonValidationErrors('items.0.source');
        $this->assertFalse(\App\Support\ImportantLinks::configured());
    }

    public function test_a_stale_important_links_form_cannot_overwrite_a_newer_save(): void
    {
        $this->admin();$stale=$this->importantLinksData([$this->importantLink()]);
        $this->post('/admin/content/links',$stale)->assertRedirect();
        $revision=\App\Support\ImportantLinks::revision();
        $this->postJson('/admin/content/links',array_replace($stale,['items'=>[]]))->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->assertSame($revision,\App\Support\ImportantLinks::revision());
        $this->postJson('/admin/content/links',['revision'=>$revision])->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertSame($revision,\App\Support\ImportantLinks::revision());
    }

    public function test_archiving_or_deleting_a_linked_resource_hides_its_card_automatically(): void
    {
        $this->admin();$this->post('/admin/ministry/resources',$this->resourceData(['status'=>'published','reviewed'=>1]))->assertRedirect();
        $item=InstitutionalResource::firstOrFail();
        $this->post('/admin/content/links',$this->importantLinksData([$this->importantLink(['source'=>'resource:'.$item->id])]))->assertRedirect();
        $this->assertCount(1,\App\Support\ImportantLinks::visible(false));
        $item->update(['status'=>'archived','reviewed_at'=>null]);$this->assertSame([],\App\Support\ImportantLinks::visible(false));
        $item->update(['status'=>'published','reviewed_at'=>now()]);$this->assertCount(1,\App\Support\ImportantLinks::visible(false));
        $item->delete();$this->assertSame([],\App\Support\ImportantLinks::visible(false));
    }

    public function test_customizing_home_links_preserves_content_and_the_organization_footer_binding(): void
    {
        $this->admin();$this->post('/admin/ministry/resources',$this->resourceData(['kind'=>'organization','status'=>'published','reviewed'=>1,'show_on_home'=>1]))->assertRedirect();
        $item=InstitutionalResource::firstOrFail();\App\Support\SiteContent::write('bindings',['organization'=>$item->slug]);
        $before=$item->getRawOriginal();
        $this->post('/admin/content/links',$this->importantLinksData([]))->assertRedirect();
        $this->assertSame($before,$item->fresh()->getRawOriginal());
        $this->assertSame($item->id,\App\Support\SiteContent::bound('organization')->id);
    }

    public function test_chat_is_enabled_by_default_without_writing_configuration(): void
    {
        $this->assertTrue(\App\Support\SiteContent::chatEnabled());
        Storage::disk('local')->assertMissing('meuc-content-chat.json');
    }

    public function test_only_the_site_administrator_can_change_chat_visibility(): void
    {
        $this->postJson('/admin/content/chat',['enabled'=>0])->assertUnauthorized();
        foreach(['publisher','auditor','media','depart']as $role){$this->admin($role);$this->postJson('/admin/content/chat',['enabled'=>0])->assertForbidden();$this->getJson('/admin/content/chat')->assertForbidden();}
        $this->assertTrue(\App\Support\SiteContent::chatEnabled());Storage::disk('local')->assertMissing('meuc-content-chat.json');
    }

    public function test_the_chat_button_disables_and_reenables_chat_without_changing_other_settings(): void
    {
        $this->admin();\App\Support\SiteContent::write('contact',['address_ar'=>'عنوان محفوظ']);
        $this->post('/admin/content/chat',['enabled'=>'0'])->assertRedirect('/admin/content/chat');
        $this->assertFalse(\App\Support\SiteContent::chatEnabled());$this->assertSame(['enabled'=>false],\App\Support\SiteContent::read('chat'));
        $this->post('/admin/content/chat',['enabled'=>'1'])->assertRedirect('/admin/content/chat');
        $this->assertTrue(\App\Support\SiteContent::chatEnabled());$this->assertSame(['address_ar'=>'عنوان محفوظ'],\App\Support\SiteContent::read('contact'));
    }

    public function test_invalid_chat_state_is_rejected_without_changing_the_saved_state(): void
    {
        $this->admin();$this->post('/admin/content/chat',['enabled'=>0])->assertRedirect();
        foreach([[],['enabled'=>'yes'],['enabled'=>['unexpected']]]as $data)$this->postJson('/admin/content/chat',$data)->assertUnprocessable()->assertJsonValidationErrors('enabled');
        $this->assertFalse(\App\Support\SiteContent::chatEnabled());
    }

    private function studentPage(array $changes=[]): \App\Models\dynamicPages
    {
        if(!Schema::hasTable('dynamic_pages'))Schema::create('dynamic_pages',function(Blueprint $t){$t->id();$t->string('page_title');$t->string('page_title_en')->nullable();$t->integer('depart_id')->default(0);$t->boolean('show_on_home')->default(true);$t->integer('legacy_page_id')->nullable();$t->timestamps();});
        $page=new \App\Models\dynamicPages();$page->forceFill(array_replace(['page_title'=>'دليل ذوي الهمم','page_title_en'=>null,'depart_id'=>0,'show_on_home'=>1,'legacy_page_id'=>127],$changes));$page->save();return $page;
    }

    public function test_student_navigation_prefers_full_dynamic_pages_and_excludes_unpublished_or_staff_content(): void
    {
        $page=$this->studentPage();
        foreach([['accessibility-summary','دليل ذوي الهمم','published','https://meuc.edu.iq/page-detail/127'],['private-student-guide','دليل خاص للطلبة','draft','https://meuc.edu.iq/'],['faculty-guide','دليل التدريسيين','published','https://meuc.edu.iq/'],['student-id-form','استمارة التقديم على الهوية الجامعية','published','https://meuc.edu.iq/page-detail/76']]as[$slug,$title,$status,$source])
            InstitutionalResource::create(['kind'=>'guidance','slug'=>$slug,'title_ar'=>$title,'title_en'=>$title,'body_ar'=>'<p>Guide</p>','status'=>$status,'source_url'=>$source,'reviewed_at'=>$status==='published'?now():null]);
        $items=collect(\App\Support\StudentNavigation::groups(true))->pluck('items')->flatten(1);
        $this->assertSame(1,$items->where('url',route('page_detail',$page->id))->count());
        $this->assertSame('Guide for students with disabilities',$items->firstWhere('url',route('page_detail',$page->id))['title']);
        foreach(['accessibility-summary','private-student-guide','faculty-guide']as $slug)$this->assertFalse($items->contains('url',route('institution_resource',$slug)));
        $this->assertTrue($items->contains('url',route('institution_resource','student-id-form')));
    }

    public function test_student_navigation_reflects_saved_titles_and_visibility_without_copying_pages(): void
    {
        $page=$this->studentPage(['page_title'=>'دليل الطالب','page_title_en'=>'Student guide']);
        $links=fn()=>collect(\App\Support\StudentNavigation::groups(false))->pluck('items')->flatten(1);
        $this->assertSame('دليل الطالب',$links()->firstWhere('url',route('page_detail',$page->id))['title']);
        $page->page_title='دليل خدمات الطلبة';$page->save();
        $this->assertSame('دليل خدمات الطلبة',$links()->firstWhere('url',route('page_detail',$page->id))['title']);
        $page->show_on_home=0;$page->save();$this->assertFalse($links()->contains('url',route('page_detail',$page->id)));
        $this->assertSame(1,\App\Models\dynamicPages::count());
    }

    public function test_department_specific_student_timetables_keep_the_department_context(): void
    {
        \App\Models\Depart::insert(['id'=>7,'depart_title'=>'قسم القانون','depart_title_en'=>'Law','depart_category'=>'educational']);
        $page=$this->studentPage(['page_title'=>'الجداول الامتحانية والجدول الاسبوعي','legacy_page_id'=>133,'depart_id'=>7]);
        $items=collect(\App\Support\StudentNavigation::groups(true))->pluck('items')->flatten(1);$link=$items->firstWhere('url',route('page_detail',$page->id));
        $this->assertSame('Law',$link['context']);$this->assertSame('Examination and weekly timetables',$link['title']);
    }
}

<?php
namespace Tests\Feature;

use App\Models\{Admin,Post,ContentRevision,ContentChangeRequest,InstitutionalResource,Language};
use App\Providers\AppServiceProvider;
use App\Support\ContentAudit;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema,Storage,View,Mail};
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class EditorialWorkflowTest extends TestCase
{
    public function createApplication()
    {
        $app=require __DIR__.'/../../bootstrap/app.php';
        $app->beforeBootstrapping(RegisterProviders::class,function($app){
            $app['config']->set('app.providers',array_values(array_filter($app['config']->get('app.providers'),fn($p)=>$p!==AppServiceProvider::class)));
            foreach(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','database.connections.sqlite.url'=>null,'cache.default'=>'array']as $key=>$value)$app['config']->set($key,$value);
        });$app->make(Kernel::class)->bootstrap();return $app;
    }
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('languages',function(Blueprint $t){$t->id();$t->string('name');$t->string('short_name');$t->string('is_default');});
        DB::table('languages')->insert(['id'=>1,'name'=>'العربية','short_name'=>'ar','is_default'=>'Yes']);
        Schema::create('departs',function(Blueprint $t){$t->id();$t->string('depart_title');$t->string('depart_category');});
        DB::table('departs')->insert(['id'=>5,'depart_title'=>'القانون','depart_category'=>'educational']);
        Schema::create('categories',function(Blueprint $t){$t->id();$t->string('category_name');});
        DB::table('categories')->insert(['id'=>1,'category_name'=>'الأخبار']);
        Schema::create('sub_categories',function(Blueprint $t){$t->id();$t->integer('category_id');$t->string('sub_category_name');});
        DB::table('sub_categories')->insert(['id'=>1,'category_id'=>1,'sub_category_name'=>'أخبار الكلية']);
        Schema::create('admins',function(Blueprint $t){$t->id();$t->string('name');$t->string('email')->unique();$t->string('password');$t->string('user_type');$t->integer('depart_id')->default(0);$t->string('photo')->nullable();$t->string('token')->default('');$t->timestamps();});
        foreach(['admin','publisher','auditor','publisher']as $i=>$type)DB::table('admins')->insert(['id'=>$i+1,'name'=>'User '.($i+1),'email'=>'user'.($i+1).'@example.test','password'=>bcrypt('test-password'),'user_type'=>$type]);
        Schema::create('settings',function(Blueprint $t){$t->id();$t->string('top_bar_email')->nullable();$t->timestamps();});
        Schema::create('posts',function(Blueprint $t){$t->id();foreach(['post_title','post_title_en','post_detail','post_detail_en','post_photo','event_time']as $f)$t->text($f)->nullable();foreach(['visitors','author_id','admin_id','sub_category_id','language_id','depart_id','is_share','is_slider','is_event','is_comment']as $f)$t->integer($f)->default(0);$t->timestamps();});
        (require __DIR__.'/../../database/migrations/2024_05_08_073106_create_dynamic_pages_table.php')->up();
        (require __DIR__.'/../../database/migrations/2026_11_29_000001_add_dynamic_page_translations.php')->up();
        (require __DIR__.'/../../database/migrations/2026_11_29_000002_add_dynamic_page_navigation.php')->up();
        Schema::table('dynamic_pages',fn(Blueprint $t)=>$t->string('page_icon')->default(''));
        Schema::create('tags',function(Blueprint $t){$t->id();$t->integer('post_id');$t->integer('page_id')->nullable();$t->string('tag_name');$t->timestamps();});
        (require __DIR__.'/../../database/migrations/2026_11_26_000002_create_institutional_content_tables.php')->up();
        (require __DIR__.'/../../database/migrations/2026_11_26_000004_add_content_management_controls.php')->up();
        (require __DIR__.'/../../database/migrations/2026_11_26_000005_add_editorial_workflow.php')->up();
        (require __DIR__.'/../../database/migrations/2026_11_28_000001_add_english_resource_document.php')->up();
        Storage::fake('local');Storage::fake('editorial-public');$this->app->instance('path.public',Storage::disk('editorial-public')->path(''));Storage::disk('editorial-public')->makeDirectory('uploads');
        $image=UploadedFile::fake()->image('default.png');copy($image->getRealPath(),public_path('uploads/default.png'));
        View::share(['global_setting_data'=>(object)[],'global_language_data'=>Language::all(),'global_short_name'=>'ar']);Mail::fake();$this->actor(2);
    }
    private function actor(int $id): void{$this->actingAs(Admin::findOrFail($id),'admin');}
    private function data(array $changes=[]): array{return array_replace(['post_title'=>'عنوان أصلي','post_title_en'=>'Original title','post_detail'=>'<p>نص أصلي</p>','post_detail_en'=>'<p>Original text</p>','language_id'=>1,'sub_category_id'=>1,'is_share'=>0,'is_event'=>0,'is_slider'=>0,'tags'=>'وسم'],$changes);}
    private function publish(array $changes=[]): Post{$this->post('/admin/post/store',$this->data($changes))->assertRedirect();return Post::latest('id')->firstOrFail();}
    private function proposal(Post $post,array $changes=[]): array{return array_replace(['kind'=>'text','reason'=>'تصحيح خطأ كتابي','base_hash'=>app(ContentAudit::class)->fingerprint($post->fresh()),'proposed'=>['post_title'=>'عنوان مصحح']],$changes);}
    private function requestChange(Post $post,array $changes=[]): ContentChangeRequest{$this->post('/admin/editorial/request/post/'.$post->id,$this->proposal($post,$changes))->assertRedirect();return ContentChangeRequest::latest('id')->firstOrFail();}
    private function approve(ContentChangeRequest $change): void{$this->actor(3);$this->post('/admin/editorial/requests/'.$change->id.'/decision',['decision'=>'approve'])->assertRedirect();}

    public function test_dynamic_page_english_photo_can_be_replaced_and_previous_image_is_archived(): void
    {
        $this->actor(1);$data=['page_title'=>'صفحة بصورتين','page_detail'=>'<p>المحتوى</p>','page_title_en'=>'Bilingual images','language_id'=>1,'page_location'=>'home','page_photo_en'=>UploadedFile::fake()->image('english.jpg',800,600)];
        $this->post('/admin/dynamicPages/store',$data)->assertRedirect();$page=\App\Models\dynamicPages::firstOrFail();$old=$page->page_photo_en;$hash=hash_file('sha256',public_path('uploads/'.$old));
        $data['page_photo_en']=UploadedFile::fake()->image('replacement.png',900,700);$this->post('/admin/dynamicPages/update/'.$page->id,$data)->assertRedirect();
        $this->assertNotSame($old,$page->fresh()->page_photo_en);$this->assertFileDoesNotExist(public_path('uploads/'.$old));$revision=ContentRevision::latest('id')->firstOrFail();$this->assertSame($hash,$revision->before['_assets'][$old]['sha256']);
        $this->assertSame('Bilingual images',$page->fresh()->page_title_en);
    }

    public function test_bilingual_dynamic_page_publication_and_english_correction_follow_the_review_workflow(): void
    {
        $this->post('/admin/dynamicPages/store',['page_title'=>'رؤية القانون','page_title_en'=>'Law vision','page_detail'=>'<p>رؤية القسم</p>','page_detail_en'=>'<p>Original English content.</p>','language_id'=>1,'page_location'=>'educational','depart_id'=>5,'is_share'=>0,'show_on_home'=>1])->assertRedirect();
        $page=\App\Models\dynamicPages::firstOrFail();$this->assertNotNull($page->editorial_locked_at);$this->assertSame('Law vision',$page->page_title_en);
        $this->get('/admin/editorial/request/page/'.$page->id)->assertOk()->assertSee('proposed[page_title_en]',false)->assertSee('proposed[page_detail_en]',false);
        $this->postJson('/admin/dynamicPages/update/'.$page->id,['page_title_en'=>'Bypass'])->assertForbidden();
        $this->post('/admin/editorial/request/page/'.$page->id,['kind'=>'text','reason'=>'تصحيح النسخة الإنكليزية','base_hash'=>app(ContentAudit::class)->fingerprint($page),'proposed'=>['page_title_en'=>'Updated law vision','page_detail_en'=>'<h2>Approved English</h2><p>Corrected text.</p>']])->assertRedirect();
        $change=ContentChangeRequest::latest('id')->firstOrFail();$this->assertSame('Law vision',$page->fresh()->page_title_en);$this->approve($change);
        $this->assertSame('Updated law vision',$page->fresh()->page_title_en);$this->assertSame('رؤية القانون',$page->fresh()->page_title);$this->assertSame(5,(int)$page->fresh()->depart_id);$this->assertSame(2,(int)$page->fresh()->admin_id);
        $revision=ContentRevision::latest('id')->firstOrFail();$this->assertSame('Law vision',$revision->before['page_title_en']);$this->assertSame('Updated law vision',$revision->after['page_title_en']);$this->assertSame($change->id,$revision->request_id);
    }

    public function test_dynamic_page_english_corrections_use_the_same_title_limit_as_creation(): void
    {
        $this->post('/admin/dynamicPages/store',['page_title'=>'صفحة ثنائية اللغة','page_title_en'=>str_repeat('E',255),'page_detail'=>'<p>محتوى عربي</p>','language_id'=>1,'page_location'=>'home'])->assertRedirect();
        $page=\App\Models\dynamicPages::firstOrFail();$payload=['kind'=>'text','reason'=>'تحديث العنوان','base_hash'=>app(ContentAudit::class)->fingerprint($page),'proposed'=>['page_title_en'=>str_repeat('F',256)]];
        $this->postJson('/admin/editorial/request/page/'.$page->id,$payload)->assertUnprocessable()->assertJsonValidationErrors('proposed.page_title_en');
        $payload['proposed']['page_title_en']=str_repeat('F',255);$this->post('/admin/editorial/request/page/'.$page->id,$payload)->assertRedirect();$this->approve(ContentChangeRequest::latest('id')->firstOrFail());$this->assertSame(str_repeat('F',255),$page->fresh()->page_title_en);
    }

    public function test_why_slider_settings_keep_precise_before_and_after_history(): void
    {
        $this->actor(1);
        $this->post('/admin/content/why-slider/settings',['revision'=>\App\Support\WhyCollegeSlider::revision(),'enabled'=>1,'autoplay'=>0,'interval'=>12,'transition_ms'=>900])->assertRedirect();
        $revision=ContentRevision::latest('id')->firstOrFail();
        $this->assertSame('site_content',$revision->entity_type);
        $this->assertSame(7,$revision->before['why_slider']['settings']['interval']);
        $this->assertSame('سلايدر لماذا كليتنا',$revision->entity_title);
        $this->assertSame(12,$revision->after['why_slider']['settings']['interval']);
        $this->assertFalse($revision->after['why_slider']['settings']['autoplay']);
        $this->assertSame(1,$revision->actor_id);$this->assertNotNull($revision->created_at);
        $this->get('/admin/editorial/revisions/'.$revision->id)->assertOk()->assertSee('why_slider');
    }

    public function test_why_slider_replacement_archives_the_exact_previous_image(): void
    {
        $this->actor(1);$payload=['enabled'=>1,'focal_x'=>50,'focal_y'=>50,'caption_ar'=>'صورة الكلية'];
        $payload['revision']=\App\Support\WhyCollegeSlider::revision();$payload['image']=UploadedFile::fake()->image('first.png',800,600);
        $this->post('/admin/content/why-slider/slides',$payload)->assertRedirect();
        $slide=collect(\App\Support\WhyCollegeSlider::load()['slides'])->last();$old=$slide['image'];$hash=hash_file('sha256',public_path($old));
        $payload['revision']=\App\Support\WhyCollegeSlider::revision();$payload['image']=UploadedFile::fake()->image('replacement.jpg',900,600);
        $this->post('/admin/content/why-slider/slides/'.$slide['id'],$payload)->assertRedirect();
        $revision=ContentRevision::latest('id')->firstOrFail();$archive=$revision->before['_assets'][$old];
        $this->assertSame($hash,$archive['sha256']);$this->assertSame($hash,hash('sha256',Storage::disk('local')->get($archive['path'])));
        $this->assertFileDoesNotExist(public_path($old));$this->assertNotSame($old,collect($revision->after['why_slider']['slides'])->last()['image']);
    }

    public function test_admin_overview_reads_real_counts_and_audit_entries_without_changing_content(): void
    {
        $post=$this->publish();$this->requestChange($post);$this->actor(1);
        $before=ContentRevision::count();
        $this->get('/admin')->assertOk()
            ->assertViewHas('statistics',fn($items)=>array_column($items,'value')===[1,1,0,1])
            ->assertViewHas('recentRevisions',fn($items)=>$items->first()->entity_title===$post->post_title)
            ->assertSee('آخر التعديلات')->assertSee('href="'.route('admin_content_chat').'"',false);
        $this->assertSame($before,ContentRevision::count());
        $this->assertSame('عنوان أصلي',$post->fresh()->post_title);
    }

    public function test_grouped_navigation_only_exposes_tools_for_each_editorial_role(): void
    {
        $this->actor(2);
        $this->get('/admin/editorial')->assertOk()
            ->assertSee('href="'.route('admin_faculty').'"',false)
            ->assertDontSee('href="'.route('admin_setting').'"',false)
            ->assertDontSee('href="'.route('admin_content_home').'"',false)
            ->assertDontSee('href="'.route('admin_editorial_revisions').'"',false);
        $this->actor(3);
        $this->get('/admin/editorial')->assertOk()
            ->assertSee('href="'.route('admin_content_home').'"',false)
            ->assertSee('href="'.route('admin_editorial_revisions').'"',false)
            ->assertDontSee('href="'.route('admin_content_chat').'"',false)
            ->assertDontSee('href="'.route('admin_user_show').'"',false);
        $this->getJson('/admin/setting')->assertForbidden();
        $this->actor(1);
        $this->get('/admin/editorial')->assertOk()
            ->assertSee('href="'.route('admin_setting').'"',false)
            ->assertSee('href="'.route('admin_user_show').'"',false);
    }

    public function test_publisher_is_locked_immediately_after_publishing_and_cannot_bypass_through_other_routes(): void
    {
        $post=$this->publish();$this->assertNotNull($post->editorial_locked_at);$this->assertSame(2,(int)$post->admin_id);
        $this->postJson('/admin/post/update/'.$post->id,$this->data(['post_title'=>'Bypass']))->assertForbidden();
        $this->get('/admin/post/edit/'.$post->id)->assertForbidden();$this->get('/admin/post/delete/'.$post->id)->assertForbidden();
        foreach(['/admin/user/show','/admin/setting','/admin/editorial/revisions']as $url)$this->get($url)->assertForbidden();
        $this->assertSame('عنوان أصلي',$post->fresh()->post_title);$this->assertSame(1,ContentRevision::count());
    }
    public function test_text_request_waits_for_approval_and_keeps_a_complete_before_and_after_record(): void
    {
        $post=$this->publish();$change=$this->requestChange($post);$this->assertSame('عنوان أصلي',$post->fresh()->post_title);$this->assertSame('pending',$change->status);
        $this->approve($change);$this->assertSame('عنوان مصحح',$post->fresh()->post_title);$this->assertSame(2,(int)$post->fresh()->admin_id);$this->assertSame('approved',$change->fresh()->status);
        $revision=ContentRevision::latest('id')->firstOrFail();$this->assertSame('عنوان أصلي',$revision->before['post_title']);$this->assertSame('عنوان مصحح',$revision->after['post_title']);$this->assertSame(3,(int)$revision->actor_id);$this->assertSame($change->id,$revision->request_id);
        $this->get('/admin/editorial/revisions/'.$revision->id)->assertOk()->assertSee('عنوان أصلي')->assertSee('عنوان مصحح');
    }
    public function test_rejection_requires_a_reason_and_notifies_only_the_requester(): void
    {
        $post=$this->publish();$change=$this->requestChange($post);$this->actor(3);
        $this->postJson('/admin/editorial/requests/'.$change->id.'/decision',['decision'=>'reject'])->assertUnprocessable()->assertJsonValidationErrors('decision_reason');
        $this->assertSame('pending',$change->fresh()->status);
        $this->post('/admin/editorial/requests/'.$change->id.'/decision',['decision'=>'reject','decision_reason'=>'المرجع غير صحيح'])->assertRedirect();
        $this->assertSame('المرجع غير صحيح',$change->fresh()->decision_reason);$this->assertSame('عنوان أصلي',$post->fresh()->post_title);
        $this->actor(2);$this->getJson('/admin/editorial/notifications')->assertJson(['count'=>1]);$this->get('/admin/editorial/requests/'.$change->id)->assertOk()->assertSee('المرجع غير صحيح');$this->getJson('/admin/editorial/notifications')->assertJson(['count'=>0]);
        $this->actor(4);$this->get('/admin/editorial/requests/'.$change->id)->assertForbidden();Mail::assertNothingSent();
    }
    public function test_replacement_document_is_private_until_approved_and_both_versions_remain_downloadable(): void
    {
        $post=$this->publish(['attachment'=>UploadedFile::fake()->create('original.pdf',2,'application/pdf')]);$oldPath=$post->attachment;$oldHash=hash_file('sha256',Storage::disk('local')->path($oldPath));
        $change=$this->requestChange($post,['kind'=>'attachment','proposed'=>[],'files'=>['attachment'=>UploadedFile::fake()->create('replacement.pdf',3,'application/pdf')]]);
        $this->assertSame($oldPath,$post->fresh()->attachment);$private=$change->files['attachment']['path'];$this->get('/'.$private)->assertNotFound();
        $this->actor(4);$this->get('/admin/editorial/requests/'.$change->id.'/file/attachment')->assertForbidden();
        $this->approve($change);$this->assertNotSame($oldPath,$post->fresh()->attachment);$this->assertSame('replacement.pdf',$post->fresh()->attachment_name);
        $revision=ContentRevision::latest('id')->firstOrFail();$before=array_values($revision->before['_assets']);$after=array_values($revision->after['_assets']);
        $this->assertContains($oldHash,array_column($before,'sha256'));$this->assertContains($change->files['attachment']['sha256'],array_column($after,'sha256'));
        $this->get('/admin/editorial/revisions/'.$revision->id.'/before/0')->assertOk();
    }
    public function test_stale_request_cannot_overwrite_a_newer_edit_and_cannot_be_approved_twice(): void
    {
        $post=$this->publish();$change=$this->requestChange($post);$this->actor(3);
        $this->post('/admin/post/update/'.$post->id,$this->data(['post_title'=>'تعديل أحدث']))->assertRedirect();
        $this->postJson('/admin/editorial/requests/'.$change->id.'/decision',['decision'=>'approve'])->assertConflict();
        $this->assertSame('تعديل أحدث',$post->fresh()->post_title);$this->assertSame('pending',$change->fresh()->status);
        $this->post('/admin/editorial/requests/'.$change->id.'/decision',['decision'=>'reject','decision_reason'=>'أعد تقديمه على النسخة الحالية'])->assertRedirect();
        $this->postJson('/admin/editorial/requests/'.$change->id.'/decision',['decision'=>'approve'])->assertConflict();
    }
    public function test_publisher_cannot_review_requests_or_submit_for_another_publishers_content(): void
    {
        $post=$this->publish();$change=$this->requestChange($post);
        $this->postJson('/admin/editorial/requests/'.$change->id.'/decision',['decision'=>'approve'])->assertForbidden();
        $this->actor(4);$this->postJson('/admin/editorial/request/post/'.$post->id,$this->proposal($post))->assertForbidden();
        $this->get('/admin/editorial/request/post/'.$post->id)->assertForbidden();$this->assertSame('pending',$change->fresh()->status);
    }
    public function test_request_requires_actual_changes_and_rejects_unknown_fields_and_unsafe_files(): void
    {
        $post=$this->publish();
        $this->postJson('/admin/editorial/request/post/'.$post->id,$this->proposal($post,['proposed'=>['post_title'=>'عنوان أصلي']]))->assertUnprocessable();
        $this->postJson('/admin/editorial/request/post/'.$post->id,$this->proposal($post,['proposed'=>['admin_id'=>4]]))->assertUnprocessable();
        $this->postJson('/admin/editorial/request/post/'.$post->id,$this->proposal($post,['kind'=>'attachment','files'=>['post_photo'=>UploadedFile::fake()->create('unsafe.svg',1,'image/svg+xml')]]))->assertUnprocessable();
        $this->assertSame(0,ContentChangeRequest::count());
    }
    public function test_auditor_can_edit_and_publish_but_cannot_manage_accounts_or_design_settings(): void
    {
        $post=$this->publish();$this->actor(3);$this->post('/admin/post/update/'.$post->id,$this->data(['post_title'=>'تعديل المدقق']))->assertRedirect();
        $this->get('/admin/post/create')->assertOk();$this->get('/admin/user/show')->assertForbidden();$this->postJson('/admin/user/store',['user_type'=>'admin'])->assertForbidden();$this->postJson('/admin/setting/update',[])->assertForbidden();
        $this->assertSame('تعديل المدقق',$post->fresh()->post_title);$this->assertSame('auditor',ContentRevision::latest('id')->first()->actor_role);
    }
    public function test_draft_resource_is_editable_before_first_publication_and_cannot_be_unlocked_afterwards(): void
    {
        $data=['kind'=>'guidance','title_ar'=>'دليل','title_en'=>'Guide','body_ar'=>'<p>عربي</p>','body_en'=>'<p>English</p>','status'=>'draft','source_url'=>'https://meuc.edu.iq/about'];
        $this->post('/admin/ministry/resources',$data)->assertRedirect();$resource=InstitutionalResource::firstOrFail();$this->assertSame(2,(int)$resource->editorial_owner_id);
        $this->post('/admin/ministry/resources/'.$resource->id,array_replace($data,['title_ar'=>'دليل معدل']))->assertRedirect();
        $this->post('/admin/ministry/resources/'.$resource->id,array_replace($data,['status'=>'published','reviewed'=>1]))->assertRedirect();
        $this->assertNotNull($resource->fresh()->editorial_locked_at);
        $this->postJson('/admin/ministry/resources/'.$resource->id,$data)->assertForbidden();
    }
    public function test_dynamic_page_is_locked_and_approval_preserves_its_department_and_owner(): void
    {
        $this->post('/admin/dynamicPages/store',['page_title'=>'رؤية القانون','page_detail'=>'<p>رؤية</p>','language_id'=>1,'page_location'=>'educational','depart_id'=>5,'is_share'=>0,'show_on_home'=>1])->assertRedirect();
        $page=\App\Models\dynamicPages::firstOrFail();$this->postJson('/admin/dynamicPages/update/'.$page->id,[])->assertForbidden();
        $this->post('/admin/editorial/request/page/'.$page->id,['kind'=>'text','reason'=>'تصحيح','base_hash'=>app(ContentAudit::class)->fingerprint($page),'proposed'=>['page_title'=>'رؤية معدلة']])->assertRedirect();$change=ContentChangeRequest::latest('id')->first();$this->approve($change);
        $this->assertSame(5,(int)$page->fresh()->depart_id);$this->assertSame(2,(int)$page->fresh()->admin_id);$this->assertSame('رؤية معدلة',$page->fresh()->page_title);
    }
    public function test_precise_time_is_stored_and_visitor_counts_do_not_create_revisions(): void
    {
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::parse('2026-11-26 12:34:56.123456','UTC'));
        try{$post=$this->publish();$revision=ContentRevision::first();$this->assertSame('123456',$revision->created_at->format('u'));$post->visitors=10;$post->save();$this->assertSame(1,ContentRevision::count());$this->actor(1);$this->get('/admin/editorial/revisions/'.$revision->id)->assertOk()->assertSee('15:34:56.123456');}finally{\Carbon\Carbon::setTestNow();}
    }
    public function test_unauthenticated_legacy_user_store_is_blocked_and_last_administrator_is_preserved(): void
    {
        auth('admin')->logout();$this->postJson('/admin/user/store',['name'=>'Attack','email'=>'attack@example.test','user_type'=>'admin','password'=>'test','retype_password'=>'test'])->assertUnauthorized();
        $this->actor(1);$this->post('/admin/user/update/1',['name'=>'Root','email'=>'user1@example.test','user_type'=>'publisher'])->assertSessionHasErrors('user_type');$this->get('/admin/user/delete/1')->assertSessionHasErrors('user_type');$this->assertSame('admin',Admin::find(1)->user_type);
    }
    public function test_revision_history_cannot_be_overwritten_or_deleted_from_the_model(): void
    {
        $this->publish();$revision=ContentRevision::first();$this->expectException(\LogicException::class);$revision->actor_name='Altered';$revision->save();
    }

    public function test_resource_document_removed_by_legacy_editor_is_retained_in_revision_archive(): void
    {
        $this->actor(1);
        $data=['kind'=>'guidance','title_ar'=>'دليل ملف','title_en'=>'File guide','body_ar'=>'<p>عربي</p>','body_en'=>'<p>English</p>','status'=>'draft','source_url'=>'https://meuc.edu.iq/about'];
        $this->post('/admin/ministry/resources',$data+['document'=>UploadedFile::fake()->create('before.pdf',2,'application/pdf')])->assertRedirect();
        $resource=InstitutionalResource::first();$old=$resource->document;$hash=hash_file('sha256',Storage::disk('local')->path($old));
        $this->post('/admin/ministry/resources/'.$resource->id,$data+['document'=>UploadedFile::fake()->create('after.pdf',3,'application/pdf')])->assertRedirect();
        $revision=ContentRevision::where('entity_type','resource')->latest('id')->first();
        $this->assertContains($hash,array_column($revision->before['_assets'],'sha256'));
        foreach($revision->before['_assets']as $file)Storage::disk('local')->assertExists($file['path']);
        Storage::disk('local')->assertMissing($old);
    }

    public function test_english_chart_replacement_requires_approval_and_keeps_both_archived_versions(): void
    {
        $data=['kind'=>'organization','title_ar'=>'الهيكل التنظيمي','title_en'=>'Organizational chart','body_ar'=>'<p>عربي</p>','body_en'=>'<p>English</p>','status'=>'published','reviewed'=>1,'source_url'=>'https://meuc.edu.iq/about'];
        $this->post('/admin/ministry/resources',$data+['document'=>UploadedFile::fake()->image('ar.png'),'document_en'=>UploadedFile::fake()->image('en-before.png',800,600)])->assertRedirect();
        $item=InstitutionalResource::firstOrFail();$arabic=$item->document;$english=$item->document_en;
        $beforeHash=hash_file('sha256',Storage::disk('local')->path($english));
        $this->postJson('/admin/ministry/resources/'.$item->id,$data+['remove_document_en'=>1])->assertForbidden();
        $this->post('/admin/editorial/request/resource/'.$item->id,['kind'=>'attachment','reason'=>'تحديث النسخة الإنكليزية','base_hash'=>app(ContentAudit::class)->fingerprint($item),'files'=>['document_en'=>UploadedFile::fake()->image('en-after.png',1600,900)]])->assertRedirect();
        $change=ContentChangeRequest::latest('id')->firstOrFail();
        $this->assertSame($english,$item->fresh()->document_en);
        Storage::disk('local')->assertExists($change->files['document_en']['path']);
        $this->approve($change);$item->refresh();
        $this->assertSame($arabic,$item->document);$this->assertNotSame($english,$item->document_en);
        $this->assertStringStartsWith('institutional-documents/',$item->document_en);
        $revision=ContentRevision::where('entity_type','resource')->latest('id')->firstOrFail();
        $this->assertSame($beforeHash,$revision->before['_assets'][$english]['sha256']);
        $this->assertSame(hash_file('sha256',Storage::disk('local')->path($item->document_en)),$revision->after['_assets'][$item->document_en]['sha256']);
        foreach([$revision->before['_assets'][$english],$revision->after['_assets'][$item->document_en]] as $asset)Storage::disk('local')->assertExists($asset['path']);
        $this->assertSame('approved',$change->fresh()->status);
        $this->assertSame(3,(int)$change->fresh()->reviewer_id);
    }

    public function test_administrator_english_chart_replacement_archives_the_deleted_file(): void
    {
        $this->actor(1);
        $data=['kind'=>'organization','title_ar'=>'الهيكل التنظيمي','title_en'=>'Organizational chart','body_ar'=>'<p>عربي</p>','body_en'=>'<p>English</p>','status'=>'draft','source_url'=>'https://meuc.edu.iq/about'];
        $this->post('/admin/ministry/resources',$data+['document_en'=>UploadedFile::fake()->image('before.png',600,400)])->assertRedirect();
        $item=InstitutionalResource::firstOrFail();$old=$item->document_en;
        $this->post('/admin/ministry/resources/'.$item->id,$data+['document_en'=>UploadedFile::fake()->image('after.png',1200,800)])->assertRedirect();
        Storage::disk('local')->assertMissing($old);
        $revision=ContentRevision::where('entity_type','resource')->latest('id')->firstOrFail();
        $this->assertArrayHasKey($old,$revision->before['_assets']);Storage::disk('local')->assertExists($revision->before['_assets'][$old]['path']);
        $this->assertArrayHasKey($item->fresh()->document_en,$revision->after['_assets']);
    }

    public function test_deletion_keeps_the_revision_and_archived_attachment(): void
    {
        $post=$this->publish(['attachment'=>UploadedFile::fake()->create('deleted.pdf',2,'application/pdf')]);$this->actor(1);
        $this->get('/admin/post/delete/'.$post->id)->assertRedirect();$this->assertNull($post->fresh());
        $revision=ContentRevision::latest('id')->first();$this->assertSame('deleted',$revision->event);$this->assertNull($revision->after);$this->assertSame('عنوان أصلي',$revision->before['post_title']);
        foreach($revision->before['_assets']as $file)Storage::disk('local')->assertExists($file['path']);
    }

    public function test_home_configuration_files_are_versioned_and_auditor_cannot_reorder_the_directory(): void
    {
        $blocks=[];foreach(\App\Support\SiteContent::directory(true)as $key=>$value)$blocks[$key]=['enabled'=>1,'order'=>count($blocks)*10,'title_ar'=>$value[0],'title_en'=>$value[1]];
        $this->actor(3);$this->postJson('/admin/content/directory',['blocks'=>$blocks])->assertForbidden();
        $this->actor(1);$this->post('/admin/content/directory',['blocks'=>$blocks])->assertRedirect();
        $revision=ContentRevision::where('entity_type','site_content')->firstOrFail();
        $this->assertArrayNotHasKey('content_directory',$revision->before);$this->assertArrayHasKey('content_directory',$revision->after);
    }

    public function test_auditor_can_edit_home_copy_with_a_revision_but_cannot_change_layout(): void
    {
        $fields=['home_mission','home_mission_en','ranking_overview_text','ranking_overview_text_en','ranking_global','ranking_global_en','ranking_arabian','ranking_arabian_en','ranking_local','ranking_local_en'];
        Schema::table('settings',function(Blueprint $t)use($fields){foreach(array_merge($fields,['home_ranking_titles'])as $field)$t->text($field)->nullable();});
        DB::table('settings')->insert(['id'=>1,'home_mission'=>'Old introduction']);$data=array_fill_keys($fields,'<p>Reviewed copy</p>');
        foreach(['ar','en']as $lang)foreach(['global','arabian','local']as $key)$data['titles'][$lang][$key]='Title';
        $this->actor(3);$this->post('/admin/content/home/copy',$data)->assertRedirect();
        $revision=ContentRevision::where('entity_type','settings')->firstOrFail();$this->assertSame('Old introduction',$revision->before['home_mission']);$this->assertSame('auditor',$revision->actor_role);
        $this->postJson('/admin/content/home',[])->assertForbidden();
    }

    public function test_important_links_save_is_audited_and_cannot_be_changed_by_a_publisher_or_auditor(): void
    {
        $data=['revision'=>\App\Support\ImportantLinks::revision(),'items'=>[array_replace(\App\Support\ImportantLinks::emptyRow(),['id'=>'college-link','title_ar'=>'الكلية','title_en'=>'College','url'=>'/about'])]];
        $this->postJson('/admin/content/links',$data)->assertForbidden();
        $this->actor(3);$this->postJson('/admin/content/links',$data)->assertForbidden();
        $this->actor(1);$this->post('/admin/content/links',$data)->assertRedirect();
        $revision=ContentRevision::where('entity_type','site_content')->latest('id')->firstOrFail();
        $this->assertArrayNotHasKey('important_links',$revision->before);
        $this->assertSame('College',$revision->after['important_links']['items'][0]['title_en']);
        $this->post('/admin/content/links',['revision'=>\App\Support\ImportantLinks::revision(),'items'=>[]])->assertRedirect();
        $revision=ContentRevision::where('entity_type','site_content')->latest('id')->firstOrFail();
        $this->assertSame('college-link',$revision->before['important_links']['items'][0]['id']);
        $this->assertSame([],$revision->after['important_links']['items']);
        $this->assertSame('admin',$revision->actor_role);
    }

    public function test_department_slider_revisions_keep_their_own_before_after_and_uploaded_image(): void
    {
        $this->actor(1);$department=\App\Models\Depart::findOrFail(5);
        $data=array_replace(\App\Support\HomeSlider::emptySlide(),['revision'=>\App\Support\DepartmentSlider::revision(5),'title_ar'=>'شريحة القانون','image'=>UploadedFile::fake()->image('law.png',800,450)]);
        $this->post('/admin/department-sliders/5/slides',$data)->assertRedirect();
        $revision=ContentRevision::where('entity_type','site_content')->latest('id')->firstOrFail();
        $this->assertSame(5,$revision->before['department_slider']['department_id']);
        $this->assertCount(1,$revision->before['department_slider']['configuration']['slides']);
        $this->assertCount(2,$revision->after['department_slider']['configuration']['slides']);
        $this->assertStringContainsString('القانون',$revision->entity_title);
        $image=\App\Support\DepartmentSlider::load($department)['slides'][1]['image'];
        $this->assertArrayHasKey($image,$revision->after['_assets']);Storage::disk('local')->assertExists($revision->after['_assets'][$image]['path']);
        // The next global configuration change must not inherit the department audit context.
        $this->post('/admin/content/links',['revision'=>\App\Support\ImportantLinks::revision(),'items'=>[]])->assertRedirect();
        $global=ContentRevision::where('entity_type','site_content')->latest('id')->firstOrFail();
        $this->assertArrayHasKey('important_links',$global->after);$this->assertArrayNotHasKey('department_slider',$global->after);
    }

    public function test_chat_visibility_changes_are_audited_from_the_effective_default_state(): void
    {
        $this->actor(1);$this->post('/admin/content/chat',['enabled'=>0])->assertRedirect();
        $revision=ContentRevision::where('entity_type','site_content')->latest('id')->firstOrFail();
        $this->assertSame(['enabled'=>true],$revision->before['chat_settings']);$this->assertSame(['enabled'=>false],$revision->after['chat_settings']);
        $this->post('/admin/content/chat',['enabled'=>1])->assertRedirect();
        $revision=ContentRevision::where('entity_type','site_content')->latest('id')->firstOrFail();
        $this->assertSame(['enabled'=>false],$revision->before['chat_settings']);$this->assertSame(['enabled'=>true],$revision->after['chat_settings']);
        $this->assertSame('admin',$revision->actor_role);
    }
}

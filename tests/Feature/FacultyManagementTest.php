<?php
namespace Tests\Feature;

use App\Models\{Admin,InstitutionalResource,ContentRevision,ContentChangeRequest};
use App\Providers\AppServiceProvider;
use App\Support\{ContentAudit,FacultyProfiles};
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema,Storage};
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FacultyManagementTest extends TestCase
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
        Schema::create('admins',function(Blueprint $t){$t->id();$t->string('name');$t->string('email');$t->string('password');$t->string('user_type');$t->integer('depart_id')->default(0);$t->timestamps();});
        foreach(['admin','publisher','auditor','publisher']as $i=>$role)DB::table('admins')->insert(['id'=>$i+1,'name'=>'Faculty QA '.($i+1),'email'=>'faculty-'.($i+1).'@example.test','password'=>bcrypt('test-password'),'user_type'=>$role]);
        Schema::create('departs',function(Blueprint $t){$t->id();$t->string('depart_title');$t->string('depart_title_en')->nullable();$t->string('depart_category');});
        DB::table('departs')->insert([['id'=>5,'depart_title'=>'قسم القانون','depart_category'=>'educational'],['id'=>6,'depart_title'=>'قسم إداري','depart_category'=>'management']]);
        Schema::create('posts',fn(Blueprint $t)=>$t->id());Schema::create('dynamic_pages',fn(Blueprint $t)=>$t->id());
        foreach(['000002_create_institutional_content_tables','000004_add_content_management_controls','000005_add_editorial_workflow']as $file)(require __DIR__.'/../../database/migrations/2026_11_26_'.$file.'.php')->up();
        (require __DIR__.'/../../database/migrations/2026_11_28_000001_add_english_resource_document.php')->up();
        Storage::fake('local');Storage::fake('faculty-public');$this->app->instance('path.public',Storage::disk('faculty-public')->path(''));Storage::disk('faculty-public')->makeDirectory('uploads');
        $this->actor(1);
    }
    private function actor(int $id): void{$this->actingAs(Admin::findOrFail($id),'admin');}
    private function data(array $changes=[]): array
    {
        return array_replace(['title_ar'=>'أية حسن','title_en'=>'Aya Hasan','body_ar'=>'<p>نبذة أكاديمية</p>','body_en'=>'<p>Academic biography</p>','department_id'=>5,'sort_order'=>10,'status'=>'published','reviewed'=>1,'source_url'=>'https://academic.meuc.edu.iq/','metadata'=>['official_email'=>'aya@meuc.edu.iq','qualification'=>'دكتوراه','orcid_url'=>'https://orcid.org/0000-0002-6890-7085'],
            'sections'=>[['title_ar'=>'الخبرات','title_en'=>'Experience','body_ar'=>'خبرات فعلية','body_en'=>'Real experience','visible'=>1]],
            'contacts'=>[['type'=>'linkedin','url'=>'https://www.linkedin.com/in/meuc-staff','visible'=>1]],
            'research'=>[['title_ar'=>'بحث منشور','title_en'=>'Published research','url'=>'https://doi.org/10.1234/example','year'=>2026,'doi'=>'10.1234/example','visible'=>1]]],$changes);
    }
    private function create(array $changes=[]): InstitutionalResource
    {
        $this->post('/admin/faculty',$this->data($changes))->assertRedirect();return InstitutionalResource::latest('id')->firstOrFail();
    }
    private function update(InstitutionalResource $item,array $changes=[])
    {
        return $this->postJson('/admin/faculty/'.$item->id,array_replace($this->data(),['base_hash'=>app(ContentAudit::class)->fingerprint($item->fresh())],$changes));
    }
    public function test_dedicated_editor_creates_structured_content_and_audited_public_data(): void
    {
        $item=$this->create(['image'=>UploadedFile::fake()->image('portrait.png'),'document'=>UploadedFile::fake()->create('cv.pdf',2,'application/pdf')]);
        $this->assertSame('faculty',$item->kind);$this->assertSame(1,(int)$item->editorial_owner_id);$this->assertFileExists(public_path($item->image));Storage::disk('local')->assertExists($item->document);
        $public=FacultyProfiles::content($item);$this->assertSame('الخبرات',$public['sections'][0]['title']);$this->assertSame('LinkedIn',$public['contacts'][0]['label']);$this->assertSame('بحث منشور',$public['works'][0]['title']);
        $english=FacultyProfiles::content($item,true);$this->assertSame('Experience',$english['sections'][0]['title']);$this->assertSame('Published research',$english['works'][0]['title']);$this->assertSame(1,ContentRevision::count());
    }
    public function test_list_updates_preserve_import_provenance_and_hide_items_individually(): void
    {
        $item=$this->create();$item->metadata=$item->metadata+['import_reference'=>['source_id'=>185]];$item->save();
        $data=$this->data();$data['contacts'][0]['visible']=0;$data['sections'][0]['visible']=0;$data['research'][0]['visible']=0;
        $this->update($item,$data)->assertRedirect();$item->refresh();$this->assertSame(['source_id'=>185],$item->metadata['import_reference']);
        $public=FacultyProfiles::content($item);foreach(['contacts','sections','works']as $key)$this->assertSame([],$public[$key]);
        $this->assertCount(1,$item->metadata['faculty_research']);$this->assertSame($item->slug,$item->fresh()->slug);
    }
    public function test_empty_research_collection_clears_legacy_links_without_losing_biography(): void
    {
        $item=$this->create(['body_ar'=>'<p>نبذة محفوظة</p><a href="https://www.researchgate.net/publication/12345_work">Legacy research</a>','research'=>[]]);
        $public=FacultyProfiles::content($item);$this->assertSame([],$public['works']);$this->assertStringContainsString('نبذة محفوظة',$public['bio']);
    }
    public function test_unsafe_social_and_research_urls_and_nonacademic_departments_are_rejected(): void
    {
        foreach([['contacts'=>[['type'=>'linkedin','url'=>'https://linkedin.com.evil.test/profile','visible'=>1]]],['research'=>[['title_ar'=>'بحث','url'=>'javascript:alert(1)','visible'=>1]]],['department_id'=>6]]as $change)$this->postJson('/admin/faculty',$this->data($change))->assertUnprocessable();
        $this->assertSame(0,InstitutionalResource::count());
    }
    public function test_publisher_changes_are_pending_until_review_including_metadata_and_research(): void
    {
        $this->actor(2);$item=$this->create();$original=$item->metadata;$this->assertNotNull($item->editorial_locked_at);
        $this->update($item,['title_ar'=>'أية حسن بعد التصحيح','contacts'=>[['type'=>'website','url'=>'https://meuc.edu.iq/about','visible'=>1]],'research'=>[],'reason'=>'تصحيح محتوى وروابط الملف','remove_document'=>0])->assertRedirect();
        $change=ContentChangeRequest::firstOrFail();$this->assertSame('pending',$change->status);$this->assertSame('أية حسن',$item->fresh()->title_ar);$this->assertSame($original,$item->fresh()->metadata);
        $this->actor(3);$this->post('/admin/editorial/requests/'.$change->id.'/decision',['decision'=>'approve'])->assertRedirect();
        $item->refresh();$this->assertSame('أية حسن بعد التصحيح',$item->title_ar);$this->assertSame([],$item->metadata['faculty_research']);$this->assertSame('website',$item->metadata['faculty_contacts'][0]['type']);
        $revision=ContentRevision::latest('id')->firstOrFail();$this->assertSame($change->id,$revision->request_id);$this->assertSame('أية حسن',$revision->before['title_ar']);$this->assertSame('أية حسن بعد التصحيح',$revision->after['title_ar']);
    }
    public function test_publisher_cannot_modify_another_profile_or_archive_its_own(): void
    {
        $this->actor(2);$item=$this->create();$this->post('/admin/faculty/'.$item->id.'/archive')->assertForbidden();
        $this->actor(4);$this->get('/admin/faculty/'.$item->id.'/edit')->assertForbidden();$this->update($item,['reason'=>'محاولة'])->assertForbidden();
    }
    public function test_stale_editor_cannot_replace_a_newer_profile(): void
    {
        $item=$this->create();$hash=app(ContentAudit::class)->fingerprint($item);$item->title_ar='تعديل أحدث';$item->save();
        $this->update($item,['base_hash'=>$hash,'title_ar'=>'تعديل قديم'])->assertStatus(409);$this->assertSame('تعديل أحدث',$item->fresh()->title_ar);
    }
    public function test_rejected_structured_changes_keep_the_live_profile_and_reason(): void
    {
        $this->actor(2);$item=$this->create();$this->update($item,['title_ar'=>'اسم مرفوض','reason'=>'طلب تصحيح'])->assertRedirect();$change=ContentChangeRequest::firstOrFail();
        $this->actor(3);$this->post('/admin/editorial/requests/'.$change->id.'/decision',['decision'=>'reject','decision_reason'=>'الرابط غير معتمد'])->assertRedirect();
        $this->assertSame('أية حسن',$item->fresh()->title_ar);$this->assertSame('الرابط غير معتمد',$change->fresh()->decision_reason);$this->assertSame('rejected',$change->fresh()->status);
    }
    public function test_archive_hides_the_profile_without_removing_the_data(): void
    {
        $item=$this->create();$this->post('/admin/faculty/'.$item->id.'/archive')->assertRedirect();$this->assertSame('archived',$item->fresh()->status);$this->assertSame(0,InstitutionalResource::published()->count());$this->assertCount(1,$item->fresh()->metadata['faculty_research']);
    }
    public function test_publisher_replacement_portrait_and_cv_remain_private_until_approval(): void
    {
        $this->actor(2);$item=$this->create(['image'=>UploadedFile::fake()->image('before.png'),'document'=>UploadedFile::fake()->create('before.pdf',2,'application/pdf')]);$oldImage=$item->image;$oldDocument=$item->document;
        $this->post('/admin/faculty/'.$item->id,$this->data(['base_hash'=>app(ContentAudit::class)->fingerprint($item),'reason'=>'استبدال الصورة والسيرة','image'=>UploadedFile::fake()->image('after.png'),'document'=>UploadedFile::fake()->create('after.pdf',2,'application/pdf')]))->assertRedirect();
        $change=ContentChangeRequest::firstOrFail();$this->assertSame($oldImage,$item->fresh()->image);$this->assertSame($oldDocument,$item->fresh()->document);
        foreach($change->files as $file){$this->assertStringStartsWith('editorial-proposals/',$file['path']);Storage::disk('local')->assertExists($file['path']);}
        $this->actor(3);$this->post('/admin/editorial/requests/'.$change->id.'/decision',['decision'=>'approve'])->assertRedirect();$item->refresh();
        $this->assertNotSame($oldImage,$item->image);$this->assertNotSame($oldDocument,$item->document);$this->assertFileExists(public_path($item->image));Storage::disk('local')->assertExists($item->document);
        $this->assertArrayHasKey($oldImage,ContentRevision::latest('id')->firstOrFail()->before['_assets']);
    }
    public function test_publisher_can_request_removal_of_a_portrait_and_cv_without_directly_removing_them(): void
    {
        $this->actor(2);$item=$this->create(['image'=>UploadedFile::fake()->image('portrait.png'),'document'=>UploadedFile::fake()->create('cv.pdf',2,'application/pdf')]);
        $this->update($item,['remove_image'=>1,'remove_document'=>1,'reason'=>'إزالة صورة وسيرة غير صحيحتين'])->assertRedirect();$this->assertNotNull($item->fresh()->image);$this->assertNotNull($item->fresh()->document);
        $change=ContentChangeRequest::firstOrFail();$this->assertArrayHasKey('image',$change->proposed);$this->assertNull($change->proposed['image']);
        $this->actor(3);$this->post('/admin/editorial/requests/'.$change->id.'/decision',['decision'=>'approve'])->assertRedirect();$this->assertNull($item->fresh()->image);$this->assertNull($item->fresh()->document);
    }
    public function test_rich_content_image_upload_obeys_profile_ownership_and_publication_lock(): void
    {
        $this->actor(2);$item=$this->create(['status'=>'draft']);
        $response=$this->post('/admin/faculty/images?resource_id='.$item->id,['image'=>UploadedFile::fake()->image('content.png')]);$response->assertOk();
        $this->assertFileExists(public_path(ltrim(parse_url($response->json('url'),PHP_URL_PATH),'/')));
        $this->update($item)->assertRedirect();
        $this->post('/admin/faculty/images?resource_id='.$item->id,['image'=>UploadedFile::fake()->image('locked.png')])->assertForbidden();
        $this->actor(4);$this->post('/admin/faculty/images?resource_id='.$item->id,['image'=>UploadedFile::fake()->image('other.png')])->assertForbidden();
    }
}

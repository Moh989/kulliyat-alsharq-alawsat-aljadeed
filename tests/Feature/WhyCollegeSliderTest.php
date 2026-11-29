<?php
namespace Tests\Feature;

use App\Models\Admin;
use App\Providers\AppServiceProvider;
use App\Support\{WhyCollegeSlider, HomeSlider};
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{File, Schema, Storage};
use Tests\TestCase;

class WhyCollegeSliderTest extends TestCase
{
    private string $sandbox;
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
        parent::setUp();$this->sandbox='/private/tmp/meuc-why-slider-test-'.bin2hex(random_bytes(10));
        foreach(['/app','/public/uploads','/public/meuc-design/images']as $part)File::ensureDirectoryExists($this->sandbox.$part);
        $this->app->useStoragePath($this->sandbox);$this->app->instance('path.public',$this->sandbox.'/public');
        config(['filesystems.disks.local.root'=>$this->sandbox.'/app']);Storage::forgetDisk('local');
        Schema::create('admins',function(Blueprint $t){$t->id();$t->string('name');$t->string('email');$t->string('password');$t->string('user_type');$t->integer('depart_id')->default(0);$t->timestamps();});
        foreach(['admin','publisher','auditor']as $i=>$role){$a=(new Admin())->forceFill(['id'=>$i+1,'name'=>'Why QA','email'=>$role.'@example.test','password'=>bcrypt('test-password'),'user_type'=>$role]);$a->save();}
        $this->actingAs(Admin::findOrFail(1),'admin');
        File::put(HomeSlider::path(),json_encode(HomeSlider::defaults()));
        $photo=UploadedFile::fake()->image('campus-beige.jpg',1280,960);copy($photo->getRealPath(),public_path(\App\Support\CampusPhoto::DEFAULT_PATH));
    }
    protected function tearDown(): void
    {
        if(isset($this->sandbox)&&str_starts_with($this->sandbox,'/private/tmp/meuc-why-slider-test-'))File::deleteDirectory($this->sandbox);
        parent::tearDown();
    }
    private function data(array $changes=[]): array
    {
        return array_replace(['revision'=>WhyCollegeSlider::revision(),'image'=>UploadedFile::fake()->image('photo.jpg',1280,960),'caption_ar'=>'الحياة الجامعية','caption_en'=>'College life','alt_ar'=>'صورة من الكلية','alt_en'=>'College photograph','enabled'=>1,'focal_x'=>45,'focal_y'=>60],$changes);
    }
    private function add(array $changes=[]): string
    {
        $this->post('/admin/content/why-slider/slides',$this->data($changes))->assertRedirect();return array_slice(WhyCollegeSlider::load()['slides'],-1)[0]['id'];
    }
    public function test_defaults_preserve_current_campus_photo_and_do_not_write_configuration(): void
    {
        $this->assertCount(1,WhyCollegeSlider::visible(false));$this->assertFileDoesNotExist(WhyCollegeSlider::path());
        $this->assertSame('الحرم الجامعي',WhyCollegeSlider::visible(false)[0]['caption']);
        $this->assertSame('Our campus',WhyCollegeSlider::visible(true)[0]['caption']);
    }
    public function test_upload_update_and_order_are_independent_from_home_slider(): void
    {
        $home=HomeSlider::revision();$id=$this->add();$row=collect(WhyCollegeSlider::load()['slides'])->firstWhere('id',$id);$path=$row['image'];$this->assertFileExists(public_path($path));
        $this->post('/admin/content/why-slider/slides/'.$id,$this->data(['image'=>null,'caption_en'=>'New caption','focal_y'=>80]))->assertRedirect();
        $this->assertSame('New caption',WhyCollegeSlider::visible(true)[1]['caption']);$this->assertSame(80,WhyCollegeSlider::visible(false)[1]['focal_y']);$this->assertSame($path,WhyCollegeSlider::visible(false)[1]['image']);
        $order=array_reverse(array_column(WhyCollegeSlider::load()['slides'],'id'));
        $this->post('/admin/content/why-slider/order',['revision'=>WhyCollegeSlider::revision(),'order'=>$order])->assertRedirect();$this->assertSame($order,array_column(WhyCollegeSlider::load()['slides'],'id'));
        $this->assertSame($home,HomeSlider::revision());
    }
    public function test_stale_forms_and_unknown_slide_reject_uploads_without_leaving_files(): void
    {
        $stale=WhyCollegeSlider::revision();$this->add();$revision=WhyCollegeSlider::revision();
        $this->postJson('/admin/content/why-slider/slides',$this->data(['revision'=>$stale]))->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->postJson('/admin/content/why-slider/slides/missing',$this->data())->assertNotFound();
        $this->assertSame($revision,WhyCollegeSlider::revision());$this->assertCount(1,File::files(public_path('uploads')));
    }
    public function test_hiding_and_deleting_every_image_does_not_restore_defaults_and_keeps_copy(): void
    {
        $this->post('/admin/content/why-slider/slides/campus',$this->data(['image'=>null,'enabled'=>0]))->assertRedirect();$this->assertCount(0,WhyCollegeSlider::visible(false));
        foreach(array_column(WhyCollegeSlider::load()['slides'],'id')as $id)$this->post('/admin/content/why-slider/slides/'.$id.'/delete',['revision'=>WhyCollegeSlider::revision()])->assertRedirect();
        $this->assertSame([],WhyCollegeSlider::visible(false));$this->assertSame([],WhyCollegeSlider::load()['slides']);
        $html=view('front.home-blocks.why',['isEnglish'=>false,'overview'=>'<p>لماذا تختار الكلية</p>','homePage'=>null])->render();
        $this->assertStringContainsString('لماذا تختار الكلية',$html);$this->assertStringContainsString('is-text-only',$html);$this->assertStringNotContainsString('data-why-slider',$html);
    }
    public function test_replacement_deletes_only_owned_files_and_validation_blocks_unsafe_uploads(): void
    {
        $id=$this->add();$old=WhyCollegeSlider::visible(false)[1]['image'];$this->post('/admin/content/why-slider/slides/'.$id,$this->data())->assertRedirect();$this->assertFileDoesNotExist(public_path($old));
        $this->postJson('/admin/content/why-slider/slides',$this->data(['image'=>UploadedFile::fake()->create('unsafe.svg',1,'image/svg+xml')]))->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->postJson('/admin/content/why-slider/slides',$this->data(['image'=>UploadedFile::fake()->image('tiny.png',10,10)]))->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->post('/admin/content/why-slider/slides/campus/delete',['revision'=>WhyCollegeSlider::revision()])->assertRedirect();$this->assertFileExists(public_path(\App\Support\CampusPhoto::DEFAULT_PATH));
    }
    public function test_invalid_order_does_not_omit_or_duplicate_existing_slides(): void
    {
        $revision=WhyCollegeSlider::revision();foreach([[],['campus','campus'],['campus','outside']]as $order)$this->postJson('/admin/content/why-slider/order',['revision'=>$revision,'order'=>$order])->assertUnprocessable();
        $this->assertSame($revision,WhyCollegeSlider::revision());
    }
    public function test_settings_control_public_rendering_and_single_image_has_no_controls_without_javascript(): void
    {
        $settings=['revision'=>WhyCollegeSlider::revision(),'enabled'=>0,'autoplay'=>0,'interval'=>12,'transition_ms'=>900];$this->post('/admin/content/why-slider/settings',$settings)->assertRedirect();$this->assertSame([],WhyCollegeSlider::visible(false));
        $settings['revision']=WhyCollegeSlider::revision();$settings['enabled']=1;$this->post('/admin/content/why-slider/settings',$settings)->assertRedirect();$this->assertFalse(WhyCollegeSlider::load()['settings']['autoplay']);
        $html=view('front.home-blocks.why',['isEnglish'=>true,'overview'=>'<p>Our college</p>','homePage'=>null])->render();
        $this->assertStringContainsString('data-autoplay="false"',$html);$this->assertStringContainsString('Our campus',$html);$this->assertStringContainsString('data-why-controls hidden',$html);
    }
    public function test_only_full_administrator_can_change_images_or_settings(): void
    {
        foreach([2,3]as $id){$this->actingAs(Admin::findOrFail($id),'admin');$this->get('/admin/content/why-slider')->assertForbidden();$this->postJson('/admin/content/why-slider/slides',$this->data())->assertForbidden();$this->postJson('/admin/content/why-slider/settings',[])->assertForbidden();$this->postJson('/admin/content/why-slider/slides/campus/delete',[])->assertForbidden();}
        $this->assertFileDoesNotExist(WhyCollegeSlider::path());
    }
    public function test_image_limit_rejects_an_extra_upload_without_changing_the_gallery(): void
    {
        WhyCollegeSlider::change(function($config){while(count($config['slides'])<WhyCollegeSlider::MAX_SLIDES){$row=$config['slides'][0];$row['id']='extra-'.count($config['slides']);$config['slides'][]=$row;}return $config;},WhyCollegeSlider::revision());
        $revision=WhyCollegeSlider::revision();$this->postJson('/admin/content/why-slider/slides',$this->data())->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->assertSame($revision,WhyCollegeSlider::revision());$this->assertCount(12,WhyCollegeSlider::load()['slides']);$this->assertCount(0,File::files(public_path('uploads')));
    }
    public function test_unsafe_paths_cannot_be_rendered_and_bilingual_captions_are_escaped(): void
    {
        $this->assertFalse(WhyCollegeSlider::safeImage('uploads/../../.env'));$this->assertFalse(WhyCollegeSlider::safeImage('https://example.test/image.jpg'));
        $this->post('/admin/content/why-slider/slides/campus',$this->data(['image'=>null,'caption_ar'=>'<script>alert(1)</script>','caption_en'=>'English caption']))->assertRedirect();
        $html=view('front.home-blocks.why',['isEnglish'=>false,'overview'=>'<p>College</p>','homePage'=>null])->render();$this->assertStringNotContainsString('<script>alert(1)</script>',$html);$this->assertStringContainsString('&lt;script&gt;',$html);
        $html=view('front.home-blocks.why',['isEnglish'=>true,'overview'=>'<p>College</p>','homePage'=>null])->render();$this->assertStringContainsString('English caption',$html);$this->assertStringNotContainsString('alert(1)',$html);
    }
}

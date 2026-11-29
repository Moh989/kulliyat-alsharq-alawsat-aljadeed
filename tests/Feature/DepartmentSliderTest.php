<?php

namespace Tests\Feature;

use App\Models\{Admin, Depart};
use App\Providers\AppServiceProvider;
use App\Support\{DepartmentSlider, HomeSlider};
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{File, Schema, Storage};
use Tests\TestCase;

class DepartmentSliderTest extends TestCase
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
        parent::setUp();$this->sandbox='/private/tmp/meuc-department-slider-unit-'.bin2hex(random_bytes(10));
        File::ensureDirectoryExists($this->sandbox.'/app');File::ensureDirectoryExists($this->sandbox.'/public/uploads');
        $this->app->useStoragePath($this->sandbox);$this->app->instance('path.public',$this->sandbox.'/public');
        config(['filesystems.disks.local.root'=>$this->sandbox.'/app']);Storage::forgetDisk('local');
        Schema::create('admins',function(Blueprint $t){$t->id();$t->string('name');$t->string('email');$t->string('password');$t->string('user_type');$t->integer('depart_id')->default(0);$t->timestamps();});
        Schema::create('departs',function(Blueprint $t){$t->id();$t->string('depart_title');$t->string('depart_title_en')->nullable();$t->string('depart_category');$t->timestamps();});
        foreach([[1,'القانون','Law'],[2,'الصيدلة','Pharmacy']] as [$id,$ar,$en]){$d=new Depart();$d->forceFill(['id'=>$id,'depart_title'=>$ar,'depart_title_en'=>$en,'depart_category'=>'educational'])->save();}
        $admin=(new Admin())->forceFill(['name'=>'Department slider QA','email'=>'slider@example.test','password'=>bcrypt('test-password'),'user_type'=>'admin']);$admin->save();$this->actingAs($admin,'admin');
        File::put(HomeSlider::path(),json_encode(HomeSlider::defaults()));
    }
    protected function tearDown(): void
    {
        if(isset($this->sandbox)&&str_starts_with($this->sandbox,'/private/tmp/meuc-department-slider-unit-'))File::deleteDirectory($this->sandbox);
        parent::tearDown();
    }
    private function data(int $department=1,array $changes=[]): array
    {
        return array_replace(HomeSlider::emptySlide(),['revision'=>DepartmentSlider::revision($department),'title_ar'=>'شريحة القسم','title_en'=>'Department slide','image'=>UploadedFile::fake()->image('slide.png',800,450)],$changes);
    }
    public function test_defaults_use_each_departments_own_name_without_creating_configuration_files(): void
    {
        $one=DepartmentSlider::load(Depart::findOrFail(1));$two=DepartmentSlider::load(Depart::findOrFail(2));
        $this->assertSame('القانون',$one['slides'][0]['title_ar']);$this->assertSame('Pharmacy',$two['slides'][0]['title_en']);
        $this->assertNotSame(DepartmentSlider::revision(1),DepartmentSlider::revision(2));
        $this->assertFalse($one['settings']['include_news']);$this->assertFalse($one['settings']['mouse_effect']);
        $this->assertFileDoesNotExist(DepartmentSlider::path(1));$this->assertFileDoesNotExist(DepartmentSlider::path(2));
    }
    public function test_creating_a_department_slide_leaves_home_and_other_departments_unchanged(): void
    {
        $home=HomeSlider::revision();$other=DepartmentSlider::load(Depart::findOrFail(2));
        $this->post('/admin/department-sliders/1/slides',$this->data(1,['department'=>2]))->assertRedirect();
        $slides=DepartmentSlider::load(Depart::findOrFail(1))['slides'];$this->assertCount(2,$slides);
        $this->assertSame('شريحة القسم',$slides[1]['title_ar']);$this->assertStringStartsWith('uploads/meuc-dept-slide-1-',$slides[1]['image']);
        $this->assertFileExists(public_path($slides[1]['image']));$this->assertSame($other,DepartmentSlider::load(Depart::findOrFail(2)));
        $this->assertSame($home,HomeSlider::revision());$this->assertFileDoesNotExist(DepartmentSlider::path(2));
    }
    public function test_slide_update_and_deletion_resolve_the_slide_within_the_route_department(): void
    {
        $this->post('/admin/department-sliders/1/slides',$this->data())->assertRedirect();
        $id=DepartmentSlider::load(Depart::findOrFail(1))['slides'][1]['id'];
        $this->post('/admin/department-sliders/1/slides/'.$id,$this->data(1,['image'=>null,'title_ar'=>'عنوان معدل']))->assertRedirect();
        $this->assertSame('عنوان معدل',DepartmentSlider::load(Depart::findOrFail(1))['slides'][1]['title_ar']);
        $before=DepartmentSlider::revision(1);
        $this->postJson('/admin/department-sliders/2/slides/'.$id,$this->data(2,['image'=>null]))->assertNotFound();
        $this->postJson('/admin/department-sliders/2/slides/'.$id.'/delete',['revision'=>DepartmentSlider::revision(2)])->assertNotFound();
        $this->assertSame($before,DepartmentSlider::revision(1));
        $this->post('/admin/department-sliders/1/slides/'.$id.'/delete',['revision'=>$before])->assertRedirect();
        $this->assertCount(1,DepartmentSlider::load(Depart::findOrFail(1))['slides']);
    }
    public function test_another_department_or_stale_revision_cannot_overwrite_a_slider_and_failed_uploads_are_removed(): void
    {
        $stale=DepartmentSlider::revision(1);
        $this->post('/admin/department-sliders/1/slides',$this->data())->assertRedirect();
        $current=DepartmentSlider::revision(1);
        foreach([$stale,DepartmentSlider::revision(2)] as $revision)$this->postJson('/admin/department-sliders/1/slides',$this->data(1,['revision'=>$revision]))->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->assertSame($current,DepartmentSlider::revision(1));$this->assertCount(1,File::files(public_path('uploads')));
    }
    public function test_department_settings_and_slide_order_are_isolated_and_hidden_sliders_have_no_public_slides(): void
    {
        $department=Depart::findOrFail(1);$home=HomeSlider::revision();
        $this->post('/admin/department-sliders/1/slides',$this->data())->assertRedirect();
        $ids=array_reverse(array_column(DepartmentSlider::load($department)['slides'],'id'));
        $this->post('/admin/department-sliders/1/order',['revision'=>DepartmentSlider::revision(1),'order'=>$ids])->assertRedirect();
        $this->assertSame($ids,array_column(DepartmentSlider::load($department)['slides'],'id'));
        $settings=DepartmentSlider::load($department)['settings'];$settings['enabled']=false;$settings['include_news']=true;
        $this->post('/admin/department-sliders/1/settings',['revision'=>DepartmentSlider::revision(1),'settings'=>$settings])->assertRedirect();
        $this->assertSame([],HomeSlider::slides(DepartmentSlider::load($department),collect(),'ar'));
        $this->assertTrue(DepartmentSlider::load(Depart::findOrFail(2))['settings']['enabled']);$this->assertSame($home,HomeSlider::revision());
    }
    public function test_deleting_all_slides_does_not_restore_the_default_department_slide(): void
    {
        $this->post('/admin/department-sliders/1/slides/department-intro/delete',['revision'=>DepartmentSlider::revision(1)])->assertRedirect();
        $this->assertSame([],DepartmentSlider::load(Depart::findOrFail(1))['slides']);
        $this->assertCount(1,DepartmentSlider::load(Depart::findOrFail(2))['slides']);
    }
    public function test_department_slider_keeps_image_and_optional_button_validation(): void
    {
        $this->postJson('/admin/department-sliders/1/slides',$this->data(1,['button_ar'=>'تفاصيل','secondary_en'=>'More']))->assertUnprocessable()->assertJsonValidationErrors(['button_url','secondary_url']);
        $this->postJson('/admin/department-sliders/1/slides',$this->data(1,['image'=>UploadedFile::fake()->image('small.png',100,100)]))->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->assertFileDoesNotExist(DepartmentSlider::path(1));$this->assertSame([],File::files(public_path('uploads')));
    }
    public function test_missing_departments_are_rejected_before_storing_images(): void
    {
        $this->getJson('/admin/department-sliders/999')->assertNotFound();
        $this->postJson('/admin/department-sliders/999/slides',$this->data())->assertNotFound();
        $this->getJson('/admin/department-sliders?department=999')->assertUnprocessable();
        $this->assertSame([],File::files(public_path('uploads')));
        $this->get('/admin/department-sliders?department=2')->assertRedirect('/admin/department-sliders/2');
    }
    public function test_only_the_site_administrator_can_manage_department_slider_configuration(): void
    {
        foreach(['publisher','auditor','depart','media'] as $role){
            auth('admin')->user()->user_type=$role;
            $this->getJson('/admin/department-sliders')->assertForbidden();$this->getJson('/admin/department-sliders/1')->assertForbidden();
            $this->postJson('/admin/department-sliders/1/slides',$this->data())->assertForbidden();
        }
        auth('admin')->logout();$this->getJson('/admin/department-sliders/1')->assertUnauthorized();
        $this->postJson('/admin/department-sliders/1/slides',$this->data())->assertUnauthorized();
        $this->assertFileDoesNotExist(DepartmentSlider::path(1));
    }
}

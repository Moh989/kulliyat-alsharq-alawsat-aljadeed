<?php
namespace Tests\Feature;

use App\Models\Admin;
use App\Providers\AppServiceProvider;
use App\Support\HomeSlider;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB,File,Schema,Storage};
use Tests\TestCase;

class SliderValidationTest extends TestCase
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
        parent::setUp();$this->sandbox='/private/tmp/meuc-slider-unit-'.bin2hex(random_bytes(10));
        File::ensureDirectoryExists($this->sandbox.'/app');File::ensureDirectoryExists($this->sandbox.'/public/uploads');
        $this->app->useStoragePath($this->sandbox);$this->app->instance('path.public',$this->sandbox.'/public');
        config(['filesystems.disks.local.root'=>$this->sandbox.'/app']);Storage::forgetDisk('local');
        Schema::create('admins',function(Blueprint $t){$t->id();$t->string('name');$t->string('email');$t->string('password');$t->string('user_type');$t->integer('depart_id')->default(0);$t->timestamps();});
        $admin=(new Admin())->forceFill(['name'=>'Slider QA','email'=>'slider@example.test','password'=>bcrypt('test-password'),'user_type'=>'admin']);$admin->save();$this->actingAs($admin,'admin');
        File::put(HomeSlider::path(),json_encode(['settings'=>HomeSlider::defaults()['settings'],'slides'=>[]]));
    }
    protected function tearDown(): void
    {
        if(isset($this->sandbox)&&str_starts_with($this->sandbox,'/private/tmp/meuc-slider-unit-'))File::deleteDirectory($this->sandbox);
        parent::tearDown();
    }
    private function data(array $changes=[]): array
    {
        return array_replace(HomeSlider::emptySlide(),['revision'=>HomeSlider::revision(),'title_ar'=>'شريحة جديدة','image'=>UploadedFile::fake()->image('slide.png',800,450)],$changes);
    }
    private function create(array $changes=[])
    {
        return $this->post('/admin/home-slider/slides',$this->data($changes),['Accept'=>'application/json']);
    }
    public function test_a_new_slide_saves_without_optional_buttons(): void
    {
        $this->create()->assertRedirect();$slide=HomeSlider::load()['slides'][0];$this->assertSame('شريحة جديدة',$slide['title_ar']);$this->assertSame('',$slide['button_url']);$this->assertSame('',$slide['secondary_url']);$this->assertFileExists(public_path($slide['image']));
    }
    public function test_two_missing_button_urls_produce_distinct_arabic_errors_and_no_changes(): void
    {
        $revision=HomeSlider::revision();$response=$this->create(['button_ar'=>'القبول','secondary_ar'=>'الأقسام']);
        $response->assertUnprocessable()->assertJsonValidationErrors(['button_url','secondary_url']);
        $messages=$response->json('errors');$this->assertStringContainsString('الزر الرئيسي',$messages['button_url'][0]);$this->assertStringContainsString('الزر الثانوي',$messages['secondary_url'][0]);$this->assertStringNotContainsString('validation.',$response->getContent());
        $this->assertSame($revision,HomeSlider::revision());$this->assertSame([],File::files(public_path('uploads')));
    }
    public function test_an_english_only_button_label_also_requires_a_url(): void
    {
        foreach(['button','secondary']as $field)$this->create([$field.'_en'=>'Read more'])->assertUnprocessable()->assertJsonValidationErrors($field.'_url');
        $this->assertSame([],HomeSlider::load()['slides']);
    }
    public function test_a_slide_with_internal_and_anchor_button_urls_saves(): void
    {
        $this->create(['button_ar'=>'القبول','button_en'=>'Admissions','button_url'=>'/faq','secondary_ar'=>'الأقسام','secondary_url'=>'#academic-departments'])->assertRedirect();
        $slide=HomeSlider::load()['slides'][0];$this->assertSame('/faq',$slide['button_url']);$this->assertSame('#academic-departments',$slide['secondary_url']);
    }
    public function test_unsafe_button_destinations_are_rejected(): void
    {
        foreach(['javascript:alert(1)','//untrusted.example/','https://user:secret@example.com/']as $url)$this->create(['button_ar'=>'فتح','button_url'=>$url])->assertUnprocessable()->assertJsonValidationErrors('button_url');
        $this->assertSame([],HomeSlider::load()['slides']);
    }
    public function test_clearing_button_labels_allows_updating_without_reuploading_the_image(): void
    {
        $this->create(['button_ar'=>'القبول','button_url'=>'/faq'])->assertRedirect();$slide=HomeSlider::load()['slides'][0];
        $data=$this->data(['image'=>null,'button_ar'=>'','button_en'=>'','button_url'=>'','secondary_ar'=>'','secondary_en'=>'','secondary_url'=>'']);
        $this->post('/admin/home-slider/slides/'.$slide['id'],$data,['Accept'=>'application/json'])->assertRedirect();
        $saved=HomeSlider::load()['slides'][0];$this->assertSame($slide['image'],$saved['image']);$this->assertSame('',$saved['button_ar']);$this->assertSame('',$saved['button_url']);
    }
    public function test_arabic_catalog_resolves_required_with_without_a_raw_translation_key(): void
    {
        $validator=validator(['label'=>'تواصل'],['url'=>'required_with:label']);$this->assertTrue($validator->fails());$message=$validator->errors()->first('url');$this->assertStringNotContainsString('validation.',$message);$this->assertStringContainsString('مطلوب',$message);
    }
}

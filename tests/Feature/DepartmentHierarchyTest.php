<?php
namespace Tests\Feature;

use App\Models\{Admin,Depart};
use App\Providers\AppServiceProvider;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DepartmentHierarchyTest extends TestCase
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
        Schema::create('departs',function(Blueprint $t){$t->id();$t->string('depart_title');$t->string('depart_title_en')->nullable();$t->string('depart_type');$t->string('depart_category');$t->integer('parent_id')->nullable();$t->text('page_mission')->nullable();$t->text('page_mission_en')->nullable();$t->timestamps();});
        foreach([[1,'قسم رئيسي','Main department',null],[2,'قسم فرعي','Child department',1],[3,'قسم داخلي','Nested department',2]]as[$id,$ar,$en,$parent]){
            (new Depart())->forceFill(['id'=>$id,'depart_title'=>$ar,'depart_title_en'=>$en,'depart_type'=>'department','depart_category'=>'administration','parent_id'=>$parent])->save();
        }
        $this->actingAs((new Admin())->forceFill(['id'=>1,'name'=>'Hierarchy QA','user_type'=>'admin','depart_id'=>0]),'admin');
    }
    private function data(array $changes=[]): array
    {
        return array_replace(['depart_title'=>'قسم جديد','depart_title_en'=>'New department','depart_type'=>'department','depart_category'=>'administration','parent_id'=>1],$changes);
    }
    public function test_a_department_can_be_created_inside_another_department(): void
    {
        $this->post('/admin/depart/store',$this->data())->assertRedirect(route('admin_depart_show'));
        $saved=Depart::orderByDesc('id')->firstOrFail();$this->assertSame(1,(int)$saved->parent_id);$this->assertSame('department',$saved->depart_type);
        $this->assertNull(Depart::findOrFail(1)->parent_id);
    }
    public function test_self_parenting_and_descendant_cycles_are_rejected(): void
    {
        foreach([1,2,3]as $parent)$this->postJson('/admin/depart/update/1',$this->data(['parent_id'=>$parent]))->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->assertNull(Depart::findOrFail(1)->parent_id);$this->assertSame(3,Depart::count());
    }
    public function test_missing_or_incompatible_parent_links_cannot_be_saved(): void
    {
        $this->postJson('/admin/depart/store',$this->data(['parent_id'=>999]))->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->postJson('/admin/depart/store',$this->data(['depart_category'=>'educational']))->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        Depart::findOrFail(3)->forceFill(['depart_type'=>'unit'])->save();
        $this->postJson('/admin/depart/store',$this->data(['parent_id'=>3]))->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->assertSame(3,Depart::count());
    }
    public function test_a_nested_department_can_be_moved_to_the_root_without_losing_its_children(): void
    {
        $this->post('/admin/depart/update/2',$this->data(['parent_id'=>'']))->assertRedirect();
        $this->assertNull(Depart::findOrFail(2)->parent_id);$this->assertSame(2,(int)Depart::findOrFail(3)->parent_id);
    }
    public function test_the_public_menu_keeps_three_levels_and_all_department_destinations(): void
    {
        foreach([false,true]as $english){
            $html=view('front.layout.partials.administrative_nav',['global_mng_departs'=>Depart::whereNull('parent_id')->with('childrenRecursive')->get(),'isEnglish'=>$english])->render();
            foreach([1,2,3]as $id){$this->assertStringContainsString('data-nav-department="'.$id.'"',$html);$this->assertStringContainsString(route('departs',$id),$html);}
            $this->assertSame(2,substr_count($html,'class="meuc-department-branch"'));
            $this->assertStringContainsString($english?'Nested department':'قسم داخلي',$html);
        }
    }
    public function test_the_shared_parent_chooser_renders_existing_parent_and_json_safely(): void
    {
        Depart::findOrFail(3)->forceFill(['depart_title'=>'</script><img src=x onerror=alert(1)>'])->save();
        $html=view('admin.partials.department-parent-options',['departs'=>Depart::all(),'depart_single'=>Depart::findOrFail(2)])->render();
        $this->assertStringContainsString('const currentId = 2;',$html);
        $this->assertStringContainsString('const initialParent = 1;',$html);
        $this->assertStringNotContainsString('<img src=x',$html);
        $this->assertStringContainsString('\\u003C',$html);
    }
}

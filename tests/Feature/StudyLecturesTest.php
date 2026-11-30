<?php
namespace Tests\Feature;

use App\Models\{Admin, ContentOrigin, ContentRevision, InstitutionalResource};
use App\Providers\AppServiceProvider;
use App\Support\{Lectures, StudyLectureImporter};
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Http\{Request, UploadedFile};
use Illuminate\Support\Facades\{DB, Schema, Storage};
use Tests\TestCase;

class StudyLecturesTest extends TestCase
{
    public function createApplication()
    {
        $app=require __DIR__.'/../../bootstrap/app.php';
        $app->beforeBootstrapping(RegisterProviders::class, function($app){
            $app['config']->set('app.providers', array_values(array_filter($app['config']->get('app.providers'), fn($p)=>$p!==AppServiceProvider::class)));
            foreach(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','database.connections.sqlite.url'=>null,'cache.default'=>'array'] as $key=>$value) $app['config']->set($key,$value);
        });
        $app->make(Kernel::class)->bootstrap(); return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('admins',function(Blueprint $t){$t->id();$t->string('name');$t->string('email');$t->string('password');$t->string('user_type');$t->integer('depart_id')->default(0);$t->timestamps();});
        foreach(['admin','publisher','auditor'] as $i=>$role) DB::table('admins')->insert(['id'=>$i+1,'name'=>'Lecture QA','email'=>$role.'@example.test','password'=>bcrypt('test-password'),'user_type'=>$role]);
        Schema::create('departs',function(Blueprint $t){$t->id();$t->string('depart_title');$t->string('depart_title_en')->nullable();$t->string('depart_category');});
        DB::table('departs')->insert([['id'=>1,'depart_title'=>'علوم الحياة','depart_title_en'=>'Biology','depart_category'=>'educational'],['id'=>2,'depart_title'=>'طب الأسنان','depart_title_en'=>'Dentistry','depart_category'=>'educational']]);
        Schema::create('posts',fn(Blueprint $t)=>$t->id()); Schema::create('dynamic_pages',fn(Blueprint $t)=>$t->id());
        Schema::create('languages',function(Blueprint $t){$t->id();$t->string('short_name');$t->string('is_default');});
        DB::table('languages')->insert([['short_name'=>'ar','is_default'=>'Yes'],['short_name'=>'en','is_default'=>'No']]);
        foreach(['000002_create_institutional_content_tables','000004_add_content_management_controls','000005_add_editorial_workflow'] as $file) (require __DIR__.'/../../database/migrations/2026_11_26_'.$file.'.php')->up();
        (require __DIR__.'/../../database/migrations/2026_11_28_000001_add_english_resource_document.php')->up();
        Storage::fake('local');
        $this->actingAs(Admin::findOrFail(1),'admin');
    }

    private function profile(): InstitutionalResource
    {
        return InstitutionalResource::create(['kind'=>'faculty','slug'=>'qa-faculty','title_ar'=>'أ.د. حازم أحمد','title_en'=>'Hazim Ahmad','status'=>'published','reviewed_at'=>now(),'department_id'=>1]);
    }

    private function lecture(array $changes=[]): InstitutionalResource
    {
        return InstitutionalResource::create(array_replace(['kind'=>'lecture','slug'=>'lecture-'.bin2hex(random_bytes(4)),'title_ar'=>'إحصاء حياتي','title_en'=>'Biostatistics','status'=>'published','reviewed_at'=>now(),'department_id'=>1,'sort_order'=>5,'metadata'=>['lecturer'=>'أ.د. حازم أحمد']],$changes));
    }

    private function data(array $changes=[]): array
    {
        return array_replace(['kind'=>'lecture','title_ar'=>'محاضرة الأحياء','title_en'=>'Biology lecture','status'=>'published','reviewed'=>'1','source_url'=>StudyLectureImporter::SOURCE,'metadata'=>['lecturer'=>'حازم أحمد'],'department_id'=>'1','sort_order'=>'2'],$changes);
    }

    public function test_library_filters_actual_public_data_and_keeps_editorial_order(): void
    {
        $this->profile(); $last=$this->lecture(); $first=$this->lecture(['sort_order'=>1,'title_ar'=>'محاضرة علم الأنسجة','title_en'=>'Histology','department_id'=>2]);
        $this->lecture(['status'=>'draft']); $this->lecture(['reviewed_at'=>null]);
        $all=Lectures::library(Request::create('/'),false);
        $this->assertSame(2,$all['totals']['lectures']); $this->assertSame(2,$all['totals']['departments']); $this->assertSame(1,$all['totals']['lecturers']);
        $this->assertSame(2,$all['groups'][0]['department_id']);
        $this->assertSame($last->id,Lectures::library(Request::create('/','GET',['q'=>'احصاء']),false)['groups'][0]['lectures'][0]['item']->id);
        $this->assertSame(1,Lectures::library(Request::create('/?department=2&q=Histology'),true)['matchCount']);
        $this->assertSame(0,Lectures::library(Request::create('/?department=1&q=Histology'),true)['matchCount']);
        $this->assertSame(2,Lectures::library(Request::create('/?q[]=x&department[]=2&lecturer[]=x'),false)['matchCount']);
    }

    public function test_profile_link_survives_renaming_and_does_not_expose_archived_profiles(): void
    {
        $profile=$this->profile();$item=$this->lecture(['metadata'=>['lecturer'=>$profile->title_ar,'faculty_id'=>(string)$profile->id]]);
        $profile->update(['title_ar'=>'أستاذ حازم أحمد']);
        $this->assertCount(1,Lectures::forProfile($profile,false));
        $this->assertSame('أستاذ حازم أحمد',Lectures::present($item,false)['lecturer']);
        $profile->update(['status'=>'archived']);$this->assertNull(Lectures::present($item,false)['profile']);
    }

    public function test_document_download_preview_language_and_visibility(): void
    {
        Storage::disk('local')->put('institutional-documents/qa.pdf',"%PDF-1.4\nArabic");
        Storage::disk('local')->put('institutional-documents/en.pdf',"%PDF-1.4\nEnglish");
        $item=$this->lecture(['document'=>'institutional-documents/qa.pdf']);
        $this->get('/resource/'.$item->slug.'/document')->assertOk()->assertHeader('X-Content-Type-Options','nosniff');
        $this->get('/resource/'.$item->slug.'/document?preview=1')->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->assertSame('PDF',Lectures::file($item,true)['type']);
        $item->update(['document_en'=>'institutional-documents/en.pdf']);
        $this->withSession(['session_short_name'=>'en'])->get('/resource/'.$item->slug.'/document?preview=1')->assertOk();
        $item->update(['status'=>'archived']);$this->get('/resource/'.$item->slug.'/document')->assertNotFound();
        $item->update(['status'=>'published','document'=>'../secret']);$this->assertNull(Lectures::file($item,false));
    }

    public function test_admin_can_upload_powerpoint_and_word_and_changes_are_audited(): void
    {
        $profile=$this->profile();
        foreach(['pptx'=>'presentation','docx'=>'wordprocessing'] as $ext=>$kind){
            $file=tempnam(sys_get_temp_dir(),'meuc-lecture-');$zip=new \ZipArchive();$zip->open($file,\ZipArchive::OVERWRITE);
            $zip->addFromString('[Content_Types].xml','<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Override PartName="/'.($ext==='pptx'?'ppt/presentation.xml':'word/document.xml').'" ContentType="application/vnd.openxmlformats-officedocument.'.$kind.($ext==='pptx'?'.presentation.main+xml':'.document.main+xml').'"/></Types>');
            $zip->addFromString($ext==='pptx'?'ppt/presentation.xml':'word/document.xml','<?xml version="1.0"?><root/>');$zip->close();
            try {
                $this->postJson('/admin/ministry/resources',$this->data(['document'=>new UploadedFile($file,'lecture.'.$ext,null,null,true),'metadata'=>['faculty_id'=>(string)$profile->id]]))->assertRedirect();
            } finally {unlink($file);}
            $item=InstitutionalResource::where('kind','lecture')->latest('id')->firstOrFail();
            Storage::disk('local')->assertExists($item->document);
            $this->assertSame($profile->title_ar,$item->metadata['lecturer']);
            $this->assertSame(strtoupper($ext),Lectures::file($item,false)['type']);
        }
        $before=ContentRevision::count();
        $this->postJson('/admin/ministry/resources/'.$item->id,$this->data(['title_ar'=>'محاضرة بعد التصحيح']))->assertRedirect();
        $this->assertSame($before+1,ContentRevision::count());
        $revision=ContentRevision::latest('id')->firstOrFail();$this->assertSame('محاضرة الأحياء',$revision->before['title_ar']);$this->assertSame('محاضرة بعد التصحيح',$revision->after['title_ar']);
    }

    public function test_lecturer_validation_and_publisher_lock_are_enforced(): void
    {
        $this->postJson('/admin/ministry/resources',$this->data(['metadata'=>[]]))->assertUnprocessable()->assertJsonValidationErrors('metadata.lecturer');
        $this->postJson('/admin/ministry/resources',$this->data(['metadata'=>['faculty_id'=>'999']]))->assertUnprocessable();
        $this->actingAs(Admin::findOrFail(2),'admin');
        $this->postJson('/admin/ministry/resources',$this->data())->assertRedirect();
        $item=InstitutionalResource::where('kind','lecture')->firstOrFail();$this->assertNotNull($item->editorial_locked_at);
        $this->postJson('/admin/ministry/resources/'.$item->id,$this->data(['title_ar'=>'غير مسموح']))->assertForbidden();
        $this->actingAs(Admin::findOrFail(3),'admin');
        $this->postJson('/admin/ministry/resources/'.$item->id,$this->data(['title_ar'=>'تصحيح المدقق']))->assertRedirect();
        $this->assertSame('تصحيح المدقق',$item->fresh()->title_ar);
    }

    public function test_import_is_audited_idempotent_and_preserves_manual_content(): void
    {
        $this->profile();Storage::disk('local')->put('source/lecture-657.pdf',"%PDF-1.4\nSource lecture");
        $file=Storage::disk('local')->path('source/lecture-657.pdf');
        $row=['source_id'=>657,'title_ar'=>'محاضرة 1 احصاء حياتي','lecturer'=>'ا. د حازم احمد','sort_order'=>1,'http_status'=>200,'url'=>'https://academic.meuc.edu.iq/storage/1090/lecture.pdf','file'=>'lecture-657.pdf','bytes'=>filesize($file),'sha256'=>hash_file('sha256',$file)];
        $manifest=['source'=>StudyLectureImporter::SOURCE,'lectures'=>[$row,array_replace($row,['source_id'=>707,'sort_order'=>2,'file'=>null,'http_status'=>404,'unavailable_reason'=>'upstream_404'])]];
        $import=new StudyLectureImporter();$directory=dirname($file);
        $this->assertSame(2,$import->run($manifest,$directory)['total']);$this->assertSame(0,InstitutionalResource::where('kind','lecture')->count());
        $report=$import->run($manifest,$directory,true);$this->assertSame(2,$report['created']);$this->assertSame([707],$report['missing_source_files']);
        $item=InstitutionalResource::where('slug','study-lecture-657')->firstOrFail();$this->assertSame($row['sha256'],hash_file('sha256',Storage::disk('local')->path($item->document)));$this->assertNull($item->published_at);
        $item->update(['title_ar'=>'عنوان حرره المدير','status'=>'archived']);
        $revisions=ContentRevision::count();$report=$import->run($manifest,$directory,true);
        $this->assertSame(0,$report['created']);$this->assertSame(2,$report['preserved']);$this->assertSame(2,ContentOrigin::where('kind','lecture')->count());
        $this->assertSame($revisions,ContentRevision::count());$this->assertSame('عنوان حرره المدير',$item->fresh()->title_ar);$this->assertSame('archived',$item->fresh()->status);
        file_put_contents($file,'damaged');$this->expectException(\RuntimeException::class);$import->run($manifest,$directory,true);
    }
}

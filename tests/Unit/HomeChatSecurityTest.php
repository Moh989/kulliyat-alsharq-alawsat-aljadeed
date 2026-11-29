<?php
namespace Tests\Unit;

use App\Http\Middleware\WebsiteSecurityHeaders;
use App\Providers\AppServiceProvider;
use App\Support\SiteContent;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Symfony\Component\HttpFoundation\Response;

class HomeChatSecurityTest extends TestCase
{
    public function createApplication()
    {
        $app=require __DIR__.'/../../bootstrap/app.php';
        $app->beforeBootstrapping(RegisterProviders::class,function($app){
            $app['config']->set('app.providers',array_values(array_filter($app['config']->get('app.providers'),fn($provider)=>$provider!==AppServiceProvider::class)));
            foreach(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','database.connections.sqlite.url'=>null,'cache.default'=>'array']as $key=>$value)$app['config']->set($key,$value);
        });$app->make(Kernel::class)->bootstrap();return $app;
    }
    protected function setUp(): void
    {
        parent::setUp();Storage::fake('local');
    }
    private function headers(string $path,string $name): Response
    {
        $request=Request::create('http://localhost'.$path);$route=(new Route('GET',$path,fn()=>null))->name($name);$request->setRouteResolver(fn()=>$route);
        return (new WebsiteSecurityHeaders())->handle($request,fn()=>new Response('ok'));
    }
    public function test_homepage_allows_the_chat_scripts_frames_and_secure_socket_without_enabling_eval(): void
    {
        $policy=$this->headers('/','home')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('https://*.tawk.to',$policy);$this->assertStringContainsString('wss://*.tawk.to',$policy);$this->assertStringNotContainsString('unsafe-eval',$policy);$this->assertStringContainsString("frame-ancestors 'self'",$policy);
    }
    public function test_other_public_pages_keep_the_existing_policy_without_chat_domains(): void
    {
        $policy=$this->headers('/about','about')->headers->get('Content-Security-Policy');
        $this->assertStringNotContainsString('tawk',$policy);$this->assertStringContainsString("object-src 'none'",$policy);
    }
    public function test_admin_pages_keep_private_headers_without_loading_chat(): void
    {
        $headers=$this->headers('/admin/editorial','admin_editorial')->headers;
        $this->assertSame('noindex, nofollow',$headers->get('X-Robots-Tag'));$this->assertStringContainsString('no-store',$headers->get('Cache-Control'));$this->assertNull($headers->get('Content-Security-Policy'));
    }
    public function test_resource_pages_allow_a_local_pdf_worker_without_chat_eval_or_object_plugins(): void
    {
        $policy=$this->headers('/resource/organization-chart','institution_resource')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("worker-src 'self'",$policy);
        $this->assertStringContainsString("object-src 'none'",$policy);
        $this->assertStringNotContainsString('tawk',$policy);
        $this->assertStringNotContainsString('unsafe-eval',$policy);
    }

    public function test_disabling_chat_removes_chat_network_permissions_from_the_homepage(): void
    {
        SiteContent::write('chat',['enabled'=>false]);
        $policy=$this->headers('/','home')->headers->get('Content-Security-Policy');
        $this->assertStringNotContainsString('tawk',$policy);$this->assertStringNotContainsString('cdn.jsdelivr.net',$policy);
        $this->assertStringContainsString("object-src 'none'",$policy);$this->assertStringContainsString('https://www.youtube.com',$policy);
    }

    public function test_reenabling_chat_restores_chat_permissions_without_caching_the_disabled_setting(): void
    {
        SiteContent::write('chat',['enabled'=>false]);$this->assertFalse(SiteContent::chatEnabled());
        SiteContent::write('chat',['enabled'=>true]);$this->assertTrue(SiteContent::chatEnabled());
        $this->assertStringContainsString('https://*.tawk.to',$this->headers('/','home')->headers->get('Content-Security-Policy'));
    }
}

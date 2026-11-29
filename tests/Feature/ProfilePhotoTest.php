<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Author;
use App\Providers\AppServiceProvider;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    private string $directory;

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->beforeBootstrapping(RegisterProviders::class, function ($app) {
            // These account tests need no shared frontend data or preview database.
            $app['config']->set('app.providers', array_values(array_filter(
                $app['config']->get('app.providers'),
                fn ($provider) => $provider !== AppServiceProvider::class
            )));
            $app['config']->set('database.default', 'sqlite');
            $app['config']->set('database.connections.sqlite.database', ':memory:');
            $app['config']->set('database.connections.sqlite.url', null);
            $app['config']->set('cache.default', 'array');
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutExceptionHandling();

        foreach (['admins', 'authors'] as $table) {
            Schema::create($table, function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email');
                $table->string('password');
                $table->string('photo')->nullable();
                $table->string('token');
                $table->string('user_type')->default('admin');
                $table->integer('depart_id')->default(0);
                $table->timestamps();
            });
        }

        $this->directory = sys_get_temp_dir().'/meuc-photo-'.bin2hex(random_bytes(8));
        mkdir($this->directory.'/public/uploads/directory', 0700, true);
        $this->app->instance('path.public', $this->directory.'/public');
        file_put_contents(public_path('uploads/previous.jpg'), 'previous photo');
        file_put_contents(public_path('uploads/directory/keep.txt'), 'keep directory');
        file_put_contents(public_path('outside.jpg'), 'keep outside uploads');
    }

    protected function tearDown(): void
    {
        if (isset($this->directory)) {
            File::deleteDirectory($this->directory);
        }
        parent::tearDown();
    }

    public static function replacementCases(): array
    {
        $cases = [];
        foreach (['admin-user', 'admin-author', 'admin-profile', 'author-profile'] as $screen) {
            foreach ([null, '', 'missing.jpg', 'directory', 'previous.jpg', '../outside.jpg'] as $index => $photo) {
                $cases[$screen.'-'.$index] = [$screen, $photo];
            }
        }

        return $cases;
    }

    /** @dataProvider replacementCases */
    public function test_replacing_a_photo_handles_empty_missing_and_directory_values(string $screen, ?string $oldPhoto): void
    {
        [$account, $url] = $this->accountAndUrl($screen, $oldPhoto);
        $this->post($url, $this->fields($account) + [
            'photo' => UploadedFile::fake()->image('portrait.png'),
        ])->assertRedirect();

        $filename = $account->fresh()->photo;
        $this->assertNotEmpty($filename);
        $this->assertNotSame($oldPhoto, $filename);
        $this->assertFileExists(public_path('uploads/'.$filename));
        $this->assertNotFalse(getimagesize(public_path('uploads/'.$filename)));
        $this->assertFileExists(public_path('uploads/directory/keep.txt'));
        $this->assertFileExists(public_path('outside.jpg'));
        if ($oldPhoto === 'previous.jpg') {
            $this->assertFileDoesNotExist(public_path('uploads/previous.jpg'));
        }
    }

    public static function screens(): array
    {
        return array_map(fn ($screen) => [$screen], [
            'admin-user', 'admin-author', 'admin-profile', 'author-profile',
        ]);
    }

    /** @dataProvider screens */
    public function test_saving_without_an_upload_preserves_the_current_photo(string $screen): void
    {
        [$account, $url] = $this->accountAndUrl($screen, 'previous.jpg');
        $this->post($url, $this->fields($account))->assertRedirect();
        $this->assertSame('previous.jpg', $account->fresh()->photo);
        $this->assertSame('previous photo', file_get_contents(public_path('uploads/previous.jpg')));
    }

    /** @dataProvider screens */
    public function test_rejecting_an_invalid_upload_preserves_the_current_photo(string $screen): void
    {
        $this->withExceptionHandling();
        [$account, $url] = $this->accountAndUrl($screen, 'previous.jpg');
        $this->postJson($url, $this->fields($account) + [
            'photo' => UploadedFile::fake()->create('invalid.txt', 1, 'text/plain'),
        ])->assertUnprocessable()->assertJsonValidationErrors('photo');
        $this->assertSame('previous.jpg', $account->fresh()->photo);
        $this->assertFileExists(public_path('uploads/previous.jpg'));
    }

    /** @dataProvider screens */
    public function test_consecutive_uploads_do_not_reuse_the_same_filename(string $screen): void
    {
        [$account, $url] = $this->accountAndUrl($screen, null);
        $this->post($url, $this->fields($account) + [
            'photo' => UploadedFile::fake()->image('portrait.png'),
        ])->assertRedirect();
        $first = $account->fresh()->photo;
        $this->post($url, $this->fields($account) + [
            'photo' => UploadedFile::fake()->image('portrait.png'),
        ])->assertRedirect();
        $second = $account->fresh()->photo;
        $this->assertNotSame($first, $second);
        $this->assertFileDoesNotExist(public_path('uploads/'.$first));
        $this->assertFileExists(public_path('uploads/'.$second));
    }

    public static function deletionCases(): array
    {
        return array_filter(self::replacementCases(), fn ($case) => in_array($case[0], ['admin-user', 'admin-author']));
    }

    /** @dataProvider deletionCases */
    public function test_deleting_an_account_only_removes_an_existing_photo_file(string $screen, ?string $photo): void
    {
        [$account, $url] = $this->accountAndUrl($screen, $photo);
        if($screen==='admin-user'){
            $actor=(new Admin())->forceFill(['name'=>'Remaining administrator','email'=>'remaining@example.test','password'=>'unused','token'=>'','user_type'=>'admin','depart_id'=>0]);
            $actor->save();$this->actingAs($actor,'admin');
        }
        $this->get(str_replace('/update/', '/delete/', $url))->assertRedirect();
        $this->assertNull($account->fresh());
        $this->assertFileExists(public_path('uploads/directory/keep.txt'));
        $this->assertFileExists(public_path('outside.jpg'));
        if ($photo === 'previous.jpg') {
            $this->assertFileDoesNotExist(public_path('uploads/previous.jpg'));
        }
    }

    private function accountAndUrl(string $screen, ?string $photo): array
    {
        $model = in_array($screen, ['admin-author', 'author-profile']) ? Author::class : Admin::class;
        $account = new $model();
        $account->forceFill([
            'name' => 'Photo regression', 'email' => 'photo@example.test',
            'password' => 'unused', 'photo' => $photo, 'token' => '',
        ])->save();
        $guard = $screen === 'author-profile' ? 'author' : 'admin';
        $actor = $guard === 'admin' && $model === Author::class ? new Admin() : $account;
        $actor->user_type = 'admin';
        $this->actingAs($actor, $guard);

        $urls = [
            'admin-user' => '/admin/user/update/'.$account->id,
            'admin-author' => '/admin/author/update/'.$account->id,
            'admin-profile' => '/admin/edit-profile-submit',
            'author-profile' => '/author/edit-profile-submit',
        ];

        return [$account, $urls[$screen]];
    }

    private function fields($account): array
    {
        return ['name' => $account->name, 'email' => $account->email, 'user_type' => 'admin'];
    }
}

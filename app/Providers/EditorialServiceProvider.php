<?php
namespace App\Providers;
use Illuminate\Support\ServiceProvider;
use App\Support\ContentAudit;
use App\Observers\ContentObserver;
use App\Models\Tag;

class EditorialServiceProvider extends ServiceProvider
{
    public function register(){$this->app->singleton(ContentAudit::class);}
    public function boot()
    {
        foreach(['Post','dynamicPages','InstitutionalResource','Page','Depart','UploadCenter','Video','Album','Photo','TopStudent','Graduate','Category','SubCategory','Faq','Infograph','InstitutionalStatistic','Setting']as $name){$class='App\\Models\\'.$name;$class::observe(ContentObserver::class);}
        Tag::creating(fn($tag)=>app(ContentAudit::class)->tagChanging($tag));
        Tag::deleting(fn($tag)=>app(ContentAudit::class)->tagChanging($tag));
        Tag::created(function(){if(!app(ContentAudit::class)->batch)app(ContentAudit::class)->flush();});
        Tag::deleted(function(){if(!app(ContentAudit::class)->batch)app(ContentAudit::class)->flush();});
    }
}

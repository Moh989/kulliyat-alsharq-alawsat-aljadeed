<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use App\Models\TopAdvertisement;
use App\Models\SidebarAdvertisement;
use App\Models\Category;
use App\Models\Depart;
use App\Models\Page;
use App\Models\LiveChannel;
use App\Models\Post;
use App\Models\OnlinePoll;
use App\Models\SocialItem;
use App\Models\Setting;
use App\Models\Language;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {

        // Design review must never call the college ERP or other live APIs.
        if ($this->app->environment('local') && config('meuc.local_preview')
            && config('database.default') === 'sqlite') {
            \Illuminate\Support\Facades\Http::fake([
                '*' => \Illuminate\Support\Facades\Http::response(['data' => []], 200),
            ]);
        }

        Paginator::useBootstrap();

        // Admin edits must appear on the public site at once: when a model behind the shared
        // view data is saved or deleted, drop its cached copy (the cache below keeps it for an hour).
        $sharedCache = [
            Setting::class => ['global_setting'],
            Depart::class => ['global_edu_departs', 'global_mng_departs'],
            Category::class => ['global_categories'],
            \App\Models\SubCategory::class => ['global_categories'],
            Language::class => ['global_languages', 'global_default_lang'],
            SocialItem::class => ['global_social_items'],
            TopAdvertisement::class => ['global_top_ad'],
            SidebarAdvertisement::class => ['global_sidebar_top_ad', 'global_sidebar_bottom_ad'],
        ];
        foreach ($sharedCache as $model => $keys) {
            $forget = static function () use ($keys) {
                foreach ($keys as $key) {
                    cache()->forget($key);
                }
            };
            $model::saved($forget);
            $model::deleted($forget);
        }

        // Cache shared view data for 60 minutes - these run on EVERY request
        $top_ad_data = cache()->remember('global_top_ad', 3600, fn() => TopAdvertisement::where('id',1)->first());
        $sidebar_top_ad = cache()->remember('global_sidebar_top_ad', 3600, fn() => SidebarAdvertisement::where('sidebar_ad_location','Top')->get());
        $sidebar_bottom_ad = cache()->remember('global_sidebar_bottom_ad', 3600, fn() => SidebarAdvertisement::where('sidebar_ad_location','Bottom')->get());
        $categories = cache()->remember('global_categories', 3600, fn() => Category::with('rSubCategory')->where('show_on_menu','Show')->orderBy('category_order','asc')->get());
        $edu_departs = cache()->remember('global_edu_departs', 3600, fn() => Depart::where('depart_category','educational')->whereNull('parent_id')->with('childrenRecursive')->get());
        $mng_departs = cache()->remember('global_mng_departs', 3600, fn() => Depart::where('depart_category','administration')->whereNull('parent_id')->with('childrenRecursive')->get());
        $social_item_data = cache()->remember('global_social_items', 3600, fn() => SocialItem::get());
        $setting_data = cache()->remember('global_setting', 3600, fn() => Setting::where('id',1)->first());
        $language_data = cache()->remember('global_languages', 3600, fn() => Language::get());
        $default_lang_data = cache()->remember('global_default_lang', 3600, fn() => Language::where('is_default','Yes')->first());

        // $current_short_name =  Session::get('session_short_name') ;

        view()->share('global_top_ad_data', $top_ad_data);
        view()->share('global_sidebar_top_ad', $sidebar_top_ad);
        view()->share('global_sidebar_bottom_ad', $sidebar_bottom_ad);
        view()->share('global_categories', $categories);
        view()->share('global_social_item_data', $social_item_data);
        view()->share('global_setting_data', $setting_data);
        view()->share('global_language_data', $language_data);
        view()->share('global_edu_departs', $edu_departs);
        view()->share('global_mng_departs', $mng_departs);
        view()->share('global_short_name', $default_lang_data->short_name );

        view()->composer('*', function ($view) 
        {
            //this code will be executed when the view is composed, so session will be available
            $view->with('global_web_name', \Session::get('session_short_name') == 'en' ? 'Middle East University College' : 'كلية الشرق الاوسط الجامعة'  );    
        });  

       
    }
}

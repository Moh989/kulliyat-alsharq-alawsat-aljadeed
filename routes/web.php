<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Front\AboutController;
use App\Http\Controllers\Front\ContactController;
use App\Http\Controllers\Front\FaqController;
use App\Http\Controllers\Front\TermsController;
use App\Http\Controllers\Front\PrivacyController;
use App\Http\Controllers\Front\DisclaimerController;
use App\Http\Controllers\Front\LoginController;
use App\Http\Controllers\Front\PostController;
use App\Http\Controllers\Front\SubCategoryController;
use App\Http\Controllers\Front\PhotoController;
use App\Http\Controllers\Front\VideoController;
use App\Http\Controllers\Front\SubscriberController;
use App\Http\Controllers\Front\PollController;
use App\Http\Controllers\Front\ArchiveController;
use App\Http\Controllers\Front\TagController;
use App\Http\Controllers\Front\LanguageController;
use App\Http\Controllers\Front\DepartController;
use App\Http\Controllers\Front\AlbumController;



use App\Http\Controllers\Admin\AdminHomeController;
use App\Http\Controllers\Admin\AdminLoginController;
use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\AdminAdvertisementController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminSubCategoryController;
use App\Http\Controllers\Admin\AdminPostController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminAlbumController;
use App\Http\Controllers\Admin\AdminPhotoController;
use App\Http\Controllers\Admin\AdminVideoController;
use App\Http\Controllers\Admin\AdminPageController;
use App\Http\Controllers\Admin\AdminFaqController;
use App\Http\Controllers\Admin\AdminSubscriberController;
use App\Http\Controllers\Admin\AdminLiveChannelController;
use App\Http\Controllers\Admin\AdminOnlinePollController;
use App\Http\Controllers\Admin\AdminSocialItemController;
use App\Http\Controllers\Admin\AdminAuthorController;
use App\Http\Controllers\Admin\AdminDepartController;
use App\Http\Controllers\Admin\AdmindynamicPagesController;
use App\Http\Controllers\Admin\AdminUploadCenterController;
use App\Http\Controllers\Admin\AdminInfographController;
use App\Http\Controllers\Admin\AdminLanguageController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminTopStudentController;
use App\Http\Controllers\Admin\AdminGraduateController;
use App\Http\Controllers\Author\AuthorHomeController;
use App\Http\Controllers\Author\AuthorProfileController;
use App\Http\Controllers\Author\AuthorPostController;
use App\Http\Controllers\Front\ActivityController;
use App\Http\Controllers\Front\BolognaController;
use App\Http\Controllers\Front\GraduateController;
use App\Http\Controllers\Front\PageController;
use App\Http\Controllers\Front\SitemapController;

/* عرض الموقع */
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/favicon.ico', function () {
    $favicon = \App\Models\Setting::where('id', 1)->value('favicon') ?: 'favicon.png';
    return redirect()->to(asset('uploads/'.$favicon));
})->name('site_favicon');
Route::post('/language/switch', [LanguageController::class, 'switch_language'])->name('front_language');
Route::get('/subcategory-by-category/{id}', [HomeController::class, 'get_subcategory_by_category'])->name('subcategory-by-category');
Route::match(['get', 'post'], '/search/result', [HomeController::class, 'search'])->name('search_result');
Route::get('/about', [AboutController::class, 'index'])->name('about');
Route::get('/activity', [ActivityController::class, 'index'])->name('activity');
Route::get('/bologna', [BolognaController::class, 'index'])->name('bologna');
Route::get('/graduates', [GraduateController::class, 'index'])->name('graduates');
Route::get('/students', [\App\Http\Controllers\Front\StudentAffairsController::class, 'index'])->name('student_affairs');

Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact/send-email', [ContactController::class, 'send_email'])->name('contact_form_submit')->middleware('throttle:public-contact');
Route::get('/faq', [FaqController::class, 'index'])->name('faq');
Route::get('/terms-and-conditions', [TermsController::class, 'index'])->name('terms');
Route::get('/privacy-policy', [PrivacyController::class, 'index'])->name('privacy');
Route::get('/disclaimer', [DisclaimerController::class, 'index'])->name('disclaimer');
Route::get('/news-detail/{id}', [PostController::class, 'detail'])->name('news_detail');
Route::get('/news-detail/{id}/attachment',[PostController::class,'attachment'])->name('news_attachment');
Route::get('/page-detail/{id}', [PageController::class, 'detail'])->name('page_detail');
Route::get('/category/{id}', [SubCategoryController::class, 'index'])->name('category');
Route::get('/album-gallery', [AlbumController::class, 'index'])->name('album_gallery');
Route::get('/photo-gallery', [PhotoController::class, 'index'])->name('photo_gallery');
Route::get('/album/{slug}', [AlbumController::class, 'show'])->name('album_detail');
Route::get('/photo/{id}', [AlbumController::class, 'photo'])->name('photo_detail');
Route::get('/video-gallery', [VideoController::class, 'index'])->name('video_gallery');
Route::get('/sis/depart/{id}', [\App\Http\Controllers\Front\SisController ::class, 'index'])->name('sis');
Route::get('/sis/home', [\App\Http\Controllers\Front\SisHomeController::class, 'index'])->name('sis_home');

Route::post('/subscriber', [SubscriberController::class, 'index'])->name('subscribe');
Route::get('/subscriber/verify/{token}/{email}', [SubscriberController::class, 'verify'])->name('subscriber_verify');

Route::post('/poll/submit', [PollController::class, 'submit'])->name('poll_submit');
Route::get('/poll/previous', [PollController::class, 'previous'])->name('poll_previous');

Route::post('/archive/show', [ArchiveController::class, 'show'])->name('archive_show');
Route::get('/archive/{year}/{month}', [ArchiveController::class, 'detail'])->name('archive_detail');

Route::get('/tag/{tag_name}', [TagController::class, 'show'])->name('tag_posts_show');

Route::get('/sitemap', [SitemapController::class, 'visual'])->name('sitemap_page');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

Route::get('/college-directory', [\App\Http\Controllers\Front\InstitutionController::class, 'directory'])->name('institution_directory');
Route::get('/institution/{section}', [\App\Http\Controllers\Front\InstitutionController::class, 'section'])->name('institution_section');
Route::get('/showlectures', function (\Illuminate\Http\Request $request) {
    return redirect()->route('institution_section', ['section'=>'lectures'] + $request->only(['q','department','lecturer','lang']), 301);
});
Route::get('/resource/{slug}', [\App\Http\Controllers\Front\InstitutionController::class, 'resource'])->name('institution_resource');
Route::get('/resource/{slug}/document', [\App\Http\Controllers\Front\InstitutionController::class, 'document'])->name('institution_document');
Route::get('/enquiries', [\App\Http\Controllers\Front\InstitutionController::class, 'help'])->name('institution_help');
Route::get('/feedback/{kind}', [\App\Http\Controllers\Front\InstitutionFeedbackController::class, 'show'])->where('kind', 'alumni|employer')->name('institution_feedback');
Route::post('/feedback/{kind}', [\App\Http\Controllers\Front\InstitutionFeedbackController::class, 'store'])->where('kind', 'alumni|employer')->middleware('throttle:institution-feedback')->name('institution_feedback_store');
Route::get('/robots.txt', function () {
    $body = app()->environment('local') ? "User-agent: *\nDisallow: /\n" : "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /author\nDisallow: /feedback\nSitemap: ".route('sitemap')."\n";
    return response($body)->header('Content-Type', 'text/plain; charset=UTF-8');
});

Route::middleware('admin:admin')->prefix('admin/faculty')->group(function () {
    $controller=\App\Http\Controllers\Admin\AdminFacultyController::class;
    Route::get('/',[$controller,'index'])->name('admin_faculty');
    Route::get('/new',[$controller,'create'])->name('admin_faculty_create');
    Route::post('/',[$controller,'save'])->name('admin_faculty_store');
    Route::post('/images',[$controller,'image'])->name('admin_faculty_image');
    Route::get('/{resource}/edit',[$controller,'edit'])->whereNumber('resource')->name('admin_faculty_edit');
    Route::post('/{resource}',[$controller,'save'])->whereNumber('resource')->name('admin_faculty_update');
    Route::post('/{resource}/archive',[$controller,'archive'])->whereNumber('resource')->name('admin_faculty_archive');
});

Route::middleware('admin:admin')->prefix('admin/ministry')->group(function () {
    $controller = \App\Http\Controllers\Admin\AdminMinistryController::class;
    Route::get('/', [$controller, 'index'])->name('admin_ministry');
    Route::get('/resources', [$controller, 'resources'])->name('admin_ministry_resources');
    Route::get('/resources/new', [$controller, 'create'])->name('admin_ministry_resource_create');
    Route::post('/resources', [$controller, 'save'])->name('admin_ministry_resource_store');
    Route::get('/resources/{resource}/edit', [$controller, 'edit'])->whereNumber('resource')->name('admin_ministry_resource_edit');
    Route::post('/resources/{resource}', [$controller, 'save'])->whereNumber('resource')->name('admin_ministry_resource_update');
    Route::post('/resources/{resource}/archive', [$controller, 'archive'])->whereNumber('resource')->name('admin_ministry_resource_archive');
    Route::get('/resources/{resource}/document', [$controller, 'resourceDocument'])->whereNumber('resource')->name('admin_ministry_resource_document');
    Route::get('/statistics', [$controller, 'statistics'])->name('admin_ministry_statistics');
    Route::get('/statistics/{statistic}/edit', [$controller, 'statistics'])->whereNumber('statistic')->name('admin_ministry_statistic_edit');
    Route::post('/statistics/{statistic}', [$controller, 'saveStatistic'])->whereNumber('statistic')->name('admin_ministry_statistic_update');
    Route::post('/statistics/{statistic}/hide', [$controller, 'hideStatistic'])->whereNumber('statistic')->name('admin_ministry_statistic_hide');
    Route::post('/statistics', [$controller, 'saveStatistic'])->name('admin_ministry_statistic_save');
    Route::post('/counters', [$controller, 'saveCounters'])->name('admin_ministry_counters_save');
    Route::get('/feedback', [$controller, 'feedback'])->name('admin_ministry_feedback');
    Route::post('/feedback/{feedback}', [$controller, 'updateFeedback'])->whereNumber('feedback')->name('admin_ministry_feedback_update');
    Route::post('/feedback/{feedback}/resolve', [$controller, 'resolve'])->whereNumber('feedback')->name('admin_ministry_feedback_resolve');
    Route::post('/evidence', [$controller, 'evidence'])->name('admin_ministry_evidence');
    Route::get('/evidence/{evidence}/document', [$controller, 'privateDocument'])->whereNumber('evidence')->name('admin_ministry_private_document');
});

Route::middleware('admin:admin')->prefix('admin/content')->group(function () {
    $controller=\App\Http\Controllers\Admin\AdminSiteContentController::class;
    Route::get('/',[$controller,'index'])->name('admin_content');
    Route::get('/links',[$controller,'links'])->name('admin_content_links');
    Route::post('/links',[$controller,'saveLinks'])->name('admin_content_links_save');
    Route::get('/home',[$controller,'home'])->name('admin_content_home');
    Route::post('/home',[$controller,'saveHome'])->name('admin_content_home_save');
    Route::post('/home/copy',[$controller,'saveCopy'])->name('admin_content_copy_save');
    Route::get('/bindings',[$controller,'bindings'])->name('admin_content_bindings');
    Route::post('/bindings',[$controller,'saveBindings'])->name('admin_content_bindings_save');
    Route::get('/directory',[$controller,'directory'])->name('admin_content_directory');
    Route::post('/directory',[$controller,'saveDirectory'])->name('admin_content_directory_save');
    Route::get('/chat',[$controller,'chat'])->name('admin_content_chat');
    Route::post('/chat',[$controller,'saveChat'])->name('admin_content_chat_save');
    Route::get('/contact',[$controller,'contact'])->name('admin_content_contact');
    Route::post('/contact',[$controller,'saveContact'])->name('admin_content_contact_save');
    Route::post('/image',[$controller,'uploadImage'])->name('admin_content_image_upload');
});

Route::get('/admin', [AdminHomeController::class, 'index'])->name('admin_home')->middleware('admin:admin');
Route::post('/login-submit', [LoginController::class, 'login_submit'])->name('login_submit');
Route::get('/logout', [LoginController::class, 'logout'])->name('logout');
Route::get('/forget-password', [LoginController::class, 'forget_password'])->name('forget_password');
Route::post('/forget-password-submit', [LoginController::class, 'forget_password_submit'])->name('forget_password_submit');
Route::get('/reset-password/{token}/{email}', [LoginController::class, 'reset_password'])->name('reset_password');
Route::post('/reset-password-submit', [LoginController::class, 'reset_password_submit'])->name('reset_password_submit');

Route::get('/departs/{id}', [DepartController::class, 'index'])->name('departs');


/* Author */
Route::get('/author/home', [AuthorHomeController::class, 'index'])->name('author_home')->middleware('author:author');
Route::get('/author/edit-profile', [AuthorProfileController::class, 'index'])->name('author_profile')->middleware('author:author');
Route::post('/author/edit-profile-submit', [AuthorProfileController::class, 'profile_submit'])->name('author_profile_submit');

Route::get('/author/post/show', [AuthorPostController::class, 'show'])->name('author_post_show')->middleware('author:author');
Route::get('/author/post/create', [AuthorPostController::class, 'create'])->name('author_post_create')->middleware('author:author');
Route::post('/author/post/store', [AuthorPostController::class, 'store'])->name('author_post_store')->middleware('author:author');
Route::get('/author/post/edit/{id}', [AuthorPostController::class, 'edit'])->name('author_post_edit')->middleware('author:author');
Route::post('/author/post/update/{id}', [AuthorPostController::class, 'update'])->name('author_post_update')->middleware('author:author');
Route::get('/author/post/delete/{id}', [AuthorPostController::class, 'delete'])->name('author_post_delete')->middleware('author:author');
Route::get('/author/post/tag/delete/{id}/{id1}', [AuthorPostController::class, 'delete_tag'])->name('author_post_delete_tag')->middleware('author:author');








/* Admin */
Route::middleware('admin:admin')->prefix('admin/content')->group(function () {
    $controller=\App\Http\Controllers\Admin\AdminSiteContentController::class;
    Route::get('/',[$controller,'index'])->name('admin_content');
    Route::get('/links',[$controller,'links'])->name('admin_content_links');
    Route::post('/links',[$controller,'saveLinks'])->name('admin_content_links_save');
    Route::get('/home',[$controller,'home'])->name('admin_content_home');
    Route::post('/home',[$controller,'saveHome'])->name('admin_content_home_save');
    Route::post('/home/copy',[$controller,'saveCopy'])->name('admin_content_copy_save');
    Route::get('/bindings',[$controller,'bindings'])->name('admin_content_bindings');
    Route::post('/bindings',[$controller,'saveBindings'])->name('admin_content_bindings_save');
    Route::get('/directory',[$controller,'directory'])->name('admin_content_directory');
    Route::post('/directory',[$controller,'saveDirectory'])->name('admin_content_directory_save');
    Route::get('/chat',[$controller,'chat'])->name('admin_content_chat');
    Route::post('/chat',[$controller,'saveChat'])->name('admin_content_chat_save');
    Route::get('/contact',[$controller,'contact'])->name('admin_content_contact');
    Route::post('/contact',[$controller,'saveContact'])->name('admin_content_contact_save');
    Route::post('/image',[$controller,'uploadImage'])->name('admin_content_image_upload');
});

Route::get('/admin', [AdminHomeController::class, 'index'])->name('admin_home')->middleware('admin:admin');
Route::get('/admin/home', [AdminHomeController::class, 'index'])->name('admin_home_2')->middleware('admin:admin');

Route::middleware('admin:admin')->prefix('admin/content/why-slider')->group(function () {
    $controller=\App\Http\Controllers\Admin\AdminWhySliderController::class;
    Route::get('/',[$controller,'index'])->name('admin_content_why_slider');
    Route::post('/settings',[$controller,'settings'])->name('admin_content_why_slider_settings');
    Route::post('/order',[$controller,'order'])->name('admin_content_why_slider_order');
    Route::post('/slides',[$controller,'save'])->name('admin_content_why_slider_store');
    Route::post('/slides/{slide}',[$controller,'save'])->where('slide','[A-Za-z0-9-]+')->name('admin_content_why_slider_update');
    Route::post('/slides/{slide}/delete',[$controller,'delete'])->where('slide','[A-Za-z0-9-]+')->name('admin_content_why_slider_delete');
});
Route::get('/admin/login', [AdminLoginController::class, 'index'])->name('admin_login');
Route::post('/admin/login-submit', [AdminLoginController::class, 'login_submit'])->name('admin_login_submit')->middleware('throttle:admin-signin');
Route::get('/admin/logout', [AdminLoginController::class, 'logout'])->name('admin_logout');
Route::get('/admin/forget-password', [AdminLoginController::class, 'forget_password'])->name('admin_forget_password');
Route::post('/admin/forget-password-submit', [AdminLoginController::class, 'forget_password_submit'])->name('admin_forget_password_submit');
Route::get('/admin/reset-password/{token}/{email}', [AdminLoginController::class, 'reset_password'])->name('admin_reset_password');
Route::post('/admin/reset-password-submit', [AdminLoginController::class, 'reset_password_submit'])->name('admin_reset_password_submit');

Route::get('/admin/edit-profile', [AdminProfileController::class, 'index'])->name('admin_profile')->middleware('admin:admin');
Route::post('/admin/edit-profile-submit', [AdminProfileController::class, 'profile_submit'])->name('admin_profile_submit');

Route::get('/admin/home-advertisement', [AdminAdvertisementController::class, 'home_ad_show'])->name('admin_home_ad_show')->middleware('admin:admin');
Route::post('/admin/home-advertisement-update', [AdminAdvertisementController::class, 'home_ad_update'])->name('admin_home_ad_update');

Route::get('/admin/top-advertisement', [AdminAdvertisementController::class, 'top_ad_show'])->name('admin_top_ad_show')->middleware('admin:admin');
Route::post('/admin/top-advertisement-update', [AdminAdvertisementController::class, 'top_ad_update'])->name('admin_top_ad_update');


Route::get('/admin/sidebar-advertisement-view', [AdminAdvertisementController::class, 'sidebar_ad_show'])->name('admin_sidebar_ad_show')->middleware('admin:admin');
Route::get('/admin/sidebar-advertisement-create', [AdminAdvertisementController::class, 'sidebar_ad_create'])->name('admin_sidebar_ad_create')->middleware('admin:admin');
Route::post('/admin/sidebar-advertisement-store', [AdminAdvertisementController::class, 'sidebar_ad_store'])->name('admin_sidebar_ad_store');

Route::get('/admin/sidebar-advertisement-edit/{id}', [AdminAdvertisementController::class, 'sidebar_ad_edit'])->name('admin_sidebar_ad_edit')->middleware('admin:admin');
Route::post('/admin/sidebar-advertisement-update/{id}', [AdminAdvertisementController::class, 'sidebar_ad_update'])->name('admin_sidebar_ad_update');

Route::get('/admin/sidebar-advertisement-delete/{id}', [AdminAdvertisementController::class, 'sidebar_ad_delete'])->name('admin_sidebar_ad_delete')->middleware('admin:admin');


Route::get('/admin/category/show', [AdminCategoryController::class, 'show'])->name('admin_category_show')->middleware('admin:admin');
Route::get('/admin/category/create', [AdminCategoryController::class, 'create'])->name('admin_category_create')->middleware('admin:admin');
Route::post('/admin/category/store', [AdminCategoryController::class, 'store'])->name('admin_category_store');
Route::get('/admin/category/edit/{id}', [AdminCategoryController::class, 'edit'])->name('admin_category_edit')->middleware('admin:admin');
Route::post('/admin/category/update/{id}', [AdminCategoryController::class, 'update'])->name('admin_category_update');
Route::get('/admin/category/delete/{id}', [AdminCategoryController::class, 'delete'])->name('admin_category_delete')->middleware('admin:admin');

Route::get('/admin/sub-category/show', [AdminSubCategoryController::class, 'show'])->name('admin_sub_category_show')->middleware('admin:admin');
Route::get('/admin/sub-category/create', [AdminSubCategoryController::class, 'create'])->name('admin_sub_category_create')->middleware('admin:admin');
Route::post('/admin/sub-category/store', [AdminSubCategoryController::class, 'store'])->name('admin_sub_category_store')->middleware('admin:admin');
Route::get('/admin/sub-category/edit/{id}', [AdminSubCategoryController::class, 'edit'])->name('admin_sub_category_edit')->middleware('admin:admin');
Route::post('/admin/sub-category/update/{id}', [AdminSubCategoryController::class, 'update'])->name('admin_sub_category_update')->middleware('admin:admin');
Route::get('/admin/sub-category/delete/{id}', [AdminSubCategoryController::class, 'delete'])->name('admin_sub_category_delete')->middleware('admin:admin');


Route::get('/admin/depart/show', [AdminDepartController::class, 'show'])->name('admin_depart_show')->middleware('admin:admin');
Route::get('/admin/depart/create', [AdminDepartController::class, 'create'])->name('admin_depart_create')->middleware('admin:admin');
Route::post('/admin/depart/store', [AdminDepartController::class, 'store'])->name('admin_depart_store');
Route::get('/admin/depart/edit/{id}', [AdminDepartController::class, 'edit'])->name('admin_depart_edit')->middleware('admin:admin');
Route::post('/admin/depart/update/{id}', [AdminDepartController::class, 'update'])->name('admin_depart_update');
Route::get('/admin/depart/delete/{id}', [AdminDepartController::class, 'delete'])->name('admin_depart_delete')->middleware('admin:admin');




Route::get('/admin/post/show', [AdminPostController::class, 'show'])->name('admin_post_show')->middleware('admin:admin');
Route::get('/admin/post/create', [AdminPostController::class, 'create'])->name('admin_post_create')->middleware('admin:admin');
Route::post('/admin/post/store', [AdminPostController::class, 'store'])->name('admin_post_store')->middleware('admin:admin');
Route::get('/admin/post/edit/{id}', [AdminPostController::class, 'edit'])->name('admin_post_edit')->middleware('admin:admin');
Route::post('/admin/post/update/{id}', [AdminPostController::class, 'update'])->name('admin_post_update')->middleware('admin:admin');
Route::get('/admin/post/delete/{id}', [AdminPostController::class, 'delete'])->name('admin_post_delete')->middleware('admin:admin');
Route::get('/admin/post/tag/delete/{id}/{id1}', [AdminPostController::class, 'delete_tag'])->name('admin_post_delete_tag')->middleware('admin:admin');

Route::get('/admin/dynamicPages/show', [AdmindynamicPagesController::class, 'show'])->name('admin_dynamicPages_show')->middleware('admin:admin');
Route::middleware('admin:admin')->prefix('admin/editorial')->group(function(){
    $c=\App\Http\Controllers\Admin\AdminEditorialController::class;
    Route::get('/',[$c,'index'])->name('admin_editorial');
    Route::get('/notifications',[$c,'notifications'])->name('admin_editorial_notifications');
    Route::get('/requests',[$c,'requests'])->name('admin_editorial_requests');
    Route::get('/request/{type}/{id}',[$c,'create'])->where('type','post|page|resource')->whereNumber('id')->name('admin_editorial_request_create');
    Route::post('/request/{type}/{id}',[$c,'store'])->where('type','post|page|resource')->whereNumber('id')->name('admin_editorial_request_store');
    Route::get('/requests/{change}',[$c,'show'])->whereNumber('change')->name('admin_editorial_request_show');
    Route::post('/requests/{change}/decision',[$c,'decide'])->whereNumber('change')->name('admin_editorial_request_decide');
    Route::get('/requests/{change}/file/{field}',[$c,'requestFile'])->whereNumber('change')->name('admin_editorial_request_file');
    Route::get('/requests/{change}/before-file/{index}',[$c,'beforeFile'])->whereNumber('change')->whereNumber('index')->name('admin_editorial_request_before_file');
    Route::get('/revisions',[$c,'revisions'])->name('admin_editorial_revisions');
    Route::get('/revisions/{revision}',[$c,'revision'])->whereNumber('revision')->name('admin_editorial_revision');
    Route::get('/revisions/{revision}/{side}/{index}',[$c,'revisionFile'])->whereNumber('revision')->whereNumber('index')->where('side','before|after')->name('admin_editorial_revision_file');
});
Route::get('/admin/dynamicPages/links', [\App\Http\Controllers\Admin\AdminDynamicPageLinksController::class, 'index'])->name('admin_dynamicPages_links')->middleware('admin:admin');
Route::post('/admin/dynamicPages/links', [\App\Http\Controllers\Admin\AdminDynamicPageLinksController::class, 'save'])->name('admin_dynamicPages_links_save')->middleware('admin:admin');
Route::get('/admin/dynamicPages/create', [AdmindynamicPagesController::class, 'create'])->name('admin_dynamicPages_create')->middleware('admin:admin');
Route::post('/admin/dynamicPages/store', [AdmindynamicPagesController::class, 'store'])->name('admin_dynamicPages_store')->middleware('admin:admin');
Route::post('/admin/dynamicPages/image', [AdmindynamicPagesController::class, 'uploadImage'])->name('admin_dynamicPages_image')->middleware('admin:admin');
Route::get('/admin/dynamicPages/edit/{id}', [AdmindynamicPagesController::class, 'edit'])->name('admin_dynamicPages_edit')->middleware('admin:admin');
Route::post('/admin/dynamicPages/update/{id}', [AdmindynamicPagesController::class, 'update'])->name('admin_dynamicPages_update')->middleware('admin:admin');
Route::get('/admin/dynamicPages/tag/delete/{id}/{id1}', [AdmindynamicPagesController::class, 'delete_tag'])->name('admin_dynamicPages_delete_tag')->middleware('admin:admin');
Route::get('/admin/dynamicPages/delete/{id}', [AdmindynamicPagesController::class, 'delete'])->name('admin_dynamicPages_delete')->middleware('admin:admin');


Route::get('/admin/upload-center/show', [AdminUploadCenterController::class, 'show'])->name('admin_uploadCenter_show')->middleware('admin:admin');
Route::get('/admin/upload-center/create', [AdminUploadCenterController::class, 'create'])->name('admin_uploadCenter_create')->middleware('admin:admin');
Route::post('/admin/upload-center/store', [AdminUploadCenterController::class, 'store'])->name('admin_uploadCenter_store');
Route::get('/admin/upload-center/edit/{id}', [AdminUploadCenterController::class, 'edit'])->name('admin_uploadCenter_edit')->middleware('admin:admin');
Route::post('/admin/upload-center/update/{id}', [AdminUploadCenterController::class, 'update'])->name('admin_uploadCenter_update');
Route::get('/admin/upload-center/delete/{id}', [AdminUploadCenterController::class, 'delete'])->name('admin_uploadCenter_delete')->middleware('admin:admin');
Route::post('upload_image', [AdminPostController::class, 'uploadImage'])->name('upload');



// استوديو الأقسام: order, visibility and photo of each department in the home page section.
Route::middleware('admin:admin')->prefix('admin/department-sliders')->group(function () {
    $controller=\App\Http\Controllers\Admin\AdminHomeSliderController::class;
    Route::get('/',[$controller,'departments'])->name('admin_department_sliders');
    Route::get('/{department}',[$controller,'index'])->whereNumber('department')->name('admin_department_slider');
    Route::get('/{department}/preview',[$controller,'preview'])->whereNumber('department')->name('admin_department_slider_preview');
    Route::post('/{department}/settings',[$controller,'settings'])->whereNumber('department')->name('admin_department_slider_settings');
    Route::post('/{department}/slides',[$controller,'store'])->whereNumber('department')->name('admin_department_slider_store');
    Route::post('/{department}/order',[$controller,'reorder'])->whereNumber('department')->name('admin_department_slider_order');
    Route::post('/{department}/slides/{id}',[$controller,'update'])->whereNumber('department')->name('admin_department_slider_edit');
    Route::post('/{department}/slides/{id}/delete',[$controller,'delete'])->whereNumber('department')->name('admin_department_slider_delete');
});

Route::middleware('admin:admin')->prefix('admin/home-departments')->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\AdminHomeDepartmentsController::class, 'index'])->name('admin_home_departments');
    Route::post('/settings', [\App\Http\Controllers\Admin\AdminHomeDepartmentsController::class, 'settings'])->name('admin_home_departments_settings');
    Route::post('/order', [\App\Http\Controllers\Admin\AdminHomeDepartmentsController::class, 'reorder'])->name('admin_home_departments_order');
    Route::post('/{id}', [\App\Http\Controllers\Admin\AdminHomeDepartmentsController::class, 'update'])->whereNumber('id')->name('admin_home_departments_update');
});
Route::middleware('admin:admin')->prefix('admin/home-slider')->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\AdminHomeSliderController::class, 'index'])->name('admin_home_slider');
    Route::get('/preview', [\App\Http\Controllers\Admin\AdminHomeSliderController::class, 'preview'])->name('admin_home_slider_preview');
    Route::post('/settings', [\App\Http\Controllers\Admin\AdminHomeSliderController::class, 'settings'])->name('admin_home_slider_settings');
    Route::post('/slides', [\App\Http\Controllers\Admin\AdminHomeSliderController::class, 'store'])->name('admin_home_slider_store');
    Route::post('/order', [\App\Http\Controllers\Admin\AdminHomeSliderController::class, 'reorder'])->name('admin_home_slider_order');
    Route::post('/slides/{id}', [\App\Http\Controllers\Admin\AdminHomeSliderController::class, 'update'])->name('admin_home_slider_edit');
    Route::post('/slides/{id}/delete', [\App\Http\Controllers\Admin\AdminHomeSliderController::class, 'delete'])->name('admin_home_slider_delete');
});

Route::get('/admin/setting', [AdminSettingController::class, 'index'])->name('admin_setting')->middleware('admin:admin');
Route::post('/admin/setting/home-counter-visibility', [AdminSettingController::class, 'updateHomeCounters'])->name('admin_home_counter_visibility')->middleware('admin:admin');
Route::post('/admin/setting/home-video', [AdminSettingController::class, 'updateHomeVideo'])->name('admin_home_video_update')->middleware('admin:admin');
Route::post('/admin/setting/campus-photo', [AdminSettingController::class, 'updateCampusPhoto'])->name('admin_campus_photo_update')->middleware('admin:admin');
Route::post('/admin/setting/home-slider', [AdminSettingController::class, 'updateHomeSlider'])->name('admin_home_slider_update')->middleware('admin:admin');
Route::post('/admin/setting/update', [AdminSettingController::class, 'update'])->name('admin_setting_update')->middleware('admin:admin');

Route::get('/admin/album/show', [AdminAlbumController::class, 'show'])->name('admin_album_show')->middleware('admin:admin');
Route::get('/admin/album/create', [AdminAlbumController::class, 'create'])->name('admin_album_create')->middleware('admin:admin');
Route::post('/admin/album/store', [AdminAlbumController::class, 'store'])->name('admin_album_store');
Route::get('/admin/album/edit/{id}', [AdminAlbumController::class, 'edit'])->name('admin_album_edit')->middleware('admin:admin');
Route::post('/admin/album/update/{id}', [AdminAlbumController::class, 'update'])->name('admin_album_update');
Route::get('/admin/album/delete/{id}', [AdminAlbumController::class, 'delete'])->name('admin_album_delete')->middleware('admin:admin');
Route::get('/admin/photo/bulk-upload/{album_id}', [AdminPhotoController::class, 'bulkUpload'])->name('admin_photo_bulk_upload')->middleware('admin:admin');
Route::post('/admin/photo/bulk-upload-submit/{album_id}', [AdminPhotoController::class, 'bulkUploadSubmit'])->name('admin_photo_bulk_upload_submit');
Route::post('/admin/photo/compress-all', [AdminPhotoController::class, 'compressAllPhotos'])->name('admin_photo_compress_all')->middleware('admin:admin');


Route::get('/admin/photo/show', [AdminPhotoController::class, 'show'])->name('admin_photo_show')->middleware('admin:admin');
Route::get('/admin/photo/create', [AdminPhotoController::class, 'create'])->name('admin_photo_create')->middleware('admin:admin');
Route::post('/admin/photo/store', [AdminPhotoController::class, 'store'])->name('admin_photo_store');
Route::get('/admin/photo/edit/{id}', [AdminPhotoController::class, 'edit'])->name('admin_photo_edit')->middleware('admin:admin');
Route::post('/admin/photo/update/{id}', [AdminPhotoController::class, 'update'])->name('admin_photo_update');
Route::get('/admin/photo/delete/{id}', [AdminPhotoController::class, 'delete'])->name('admin_photo_delete')->middleware('admin:admin');
Route::get('/admin/album/photos/{id}', [AdminPhotoController::class, 'albumPhotos'])->name('admin_album_photos')->middleware('admin:admin');
Route::get('/admin/photo/bulk-upload/{album_id}', [AdminPhotoController::class, 'bulkUpload'])->name('admin_photo_bulk_upload')->middleware('admin:admin');
Route::post('/admin/photo/bulk-upload-submit/{album_id}', [AdminPhotoController::class, 'bulkUploadSubmit'])->name('admin_photo_bulk_upload_submit');



Route::get('/admin/infograph/show', [AdminInfographController::class, 'show'])->name('admin_infograph_show')->middleware('admin:admin');
Route::get('/admin/infograph/create', [AdminInfographController::class, 'create'])->name('admin_infograph_create')->middleware('admin:admin');
Route::post('/admin/infograph/store', [AdminInfographController::class, 'store'])->name('admin_infograph_store');
Route::get('/admin/infograph/edit/{id}', [AdminInfographController::class, 'edit'])->name('admin_infograph_edit')->middleware('admin:admin');
Route::post('/admin/infograph/update/{id}', [AdminInfographController::class, 'update'])->name('admin_infograph_update');
Route::get('/admin/infograph/delete/{id}', [AdminInfographController::class, 'delete'])->name('admin_infograph_delete')->middleware('admin:admin');


// Top Students
Route::get('/admin/top-student/show', [AdminTopStudentController::class, 'show'])->name('admin_top_student_show')->middleware('admin:admin');
Route::get('/admin/top-student/create', [AdminTopStudentController::class, 'create'])->name('admin_top_student_create')->middleware('admin:admin');
Route::post('/admin/top-student/store', [AdminTopStudentController::class, 'store'])->name('admin_top_student_store');
Route::get('/admin/top-student/edit/{id}', [AdminTopStudentController::class, 'edit'])->name('admin_top_student_edit')->middleware('admin:admin');
Route::post('/admin/top-student/update/{id}', [AdminTopStudentController::class, 'update'])->name('admin_top_student_update');
Route::get('/admin/top-student/delete/{id}', [AdminTopStudentController::class, 'delete'])->name('admin_top_student_delete')->middleware('admin:admin');

// Graduates
Route::get('/admin/graduate/show', [AdminGraduateController::class, 'show'])->name('admin_graduate_show')->middleware('admin:admin');
Route::get('/admin/graduate/create', [AdminGraduateController::class, 'create'])->name('admin_graduate_create')->middleware('admin:admin');
Route::post('/admin/graduate/store', [AdminGraduateController::class, 'store'])->name('admin_graduate_store');
Route::get('/admin/graduate/edit/{id}', [AdminGraduateController::class, 'edit'])->name('admin_graduate_edit')->middleware('admin:admin');
Route::post('/admin/graduate/update/{id}', [AdminGraduateController::class, 'update'])->name('admin_graduate_update');
Route::get('/admin/graduate/delete/{id}', [AdminGraduateController::class, 'delete'])->name('admin_graduate_delete')->middleware('admin:admin');
Route::get('/admin/graduate/import', [AdminGraduateController::class, 'import_form'])->name('admin_graduate_import_form')->middleware('admin:admin');
Route::post('/admin/graduate/import', [AdminGraduateController::class, 'import'])->name('admin_graduate_import');
Route::get('/admin/graduate/download-template', [AdminGraduateController::class, 'download_template'])->name('admin_graduate_download_template')->middleware('admin:admin');
Route::get('/admin/graduate/delete-all', [AdminGraduateController::class, 'delete_all'])->name('admin_graduate_delete_all')->middleware('admin:admin');

Route::get('/admin/video/show', [AdminVideoController::class, 'show'])->name('admin_video_show')->middleware('admin:admin');
Route::get('/admin/video/create', [AdminVideoController::class, 'create'])->name('admin_video_create')->middleware('admin:admin');
Route::post('/admin/video/store', [AdminVideoController::class, 'store'])->name('admin_video_store');
Route::get('/admin/video/edit/{id}', [AdminVideoController::class, 'edit'])->name('admin_video_edit')->middleware('admin:admin');
Route::post('/admin/video/update/{id}', [AdminVideoController::class, 'update'])->name('admin_video_update');
Route::get('/admin/video/delete/{id}', [AdminVideoController::class, 'delete'])->name('admin_video_delete')->middleware('admin:admin');

Route::get('/admin/page/about', [AdminPageController::class, 'about'])->name('admin_page_about')->middleware('admin:admin');
Route::post('/admin/page/about/update', [AdminPageController::class, 'about_update'])->name('admin_page_about_update');

Route::get('/admin/page/faq', [AdminPageController::class, 'faq'])->name('admin_page_faq')->middleware('admin:admin');
Route::post('/admin/page/faq/update', [AdminPageController::class, 'faq_update'])->name('admin_page_faq_update');

Route::get('/admin/page/terms', [AdminPageController::class, 'terms'])->name('admin_page_terms')->middleware('admin:admin');
Route::post('/admin/page/terms/update', [AdminPageController::class, 'terms_update'])->name('admin_page_terms_update');

Route::get('/admin/page/privacy', [AdminPageController::class, 'privacy'])->name('admin_page_privacy')->middleware('admin:admin');
Route::post('/admin/page/privacy/update', [AdminPageController::class, 'privacy_update'])->name('admin_page_privacy_update');

Route::get('/admin/page/disclaimer', [AdminPageController::class, 'disclaimer'])->name('admin_page_disclaimer')->middleware('admin:admin');
Route::post('/admin/page/disclaimer/update', [AdminPageController::class, 'disclaimer_update'])->name('admin_page_disclaimer_update');

Route::get('/admin/page/login', [AdminPageController::class, 'login'])->name('admin_page_login')->middleware('admin:admin');
Route::post('/admin/page/login/update', [AdminPageController::class, 'login_update'])->name('admin_page_login_update');

Route::get('/admin/page/contact', [AdminPageController::class, 'contact'])->name('admin_page_contact')->middleware('admin:admin');
Route::post('/admin/page/contact/update', [AdminPageController::class, 'contact_update'])->name('admin_page_contact_update');


Route::get('/admin/faq/show', [AdminFaqController::class, 'show'])->name('admin_faq_show')->middleware('admin:admin');
Route::get('/admin/faq/create', [AdminFaqController::class, 'create'])->name('admin_faq_create')->middleware('admin:admin');
Route::post('/admin/faq/store', [AdminFaqController::class, 'store'])->name('admin_faq_store');
Route::get('/admin/faq/edit/{id}', [AdminFaqController::class, 'edit'])->name('admin_faq_edit')->middleware('admin:admin');
Route::post('/admin/faq/update/{id}', [AdminFaqController::class, 'update'])->name('admin_faq_update');
Route::get('/admin/faq/delete/{id}', [AdminFaqController::class, 'delete'])->name('admin_faq_delete')->middleware('admin:admin');

Route::get('/admin/subscriber/all', [AdminSubscriberController::class, 'show_all'])->name('admin_subscribers')->middleware('admin:admin');
Route::get('/admin/subscriber/send-email', [AdminSubscriberController::class, 'send_email'])->name('admin_subscriber_send_email')->middleware('admin:admin');
Route::post('/admin/subscriber/send-email-submit', [AdminSubscriberController::class, 'send_email_submit'])->name('admin_subscriber_send_email_submit');


Route::get('/admin/live-channel/show', [AdminLiveChannelController::class, 'show'])->name('admin_live_channel_show')->middleware('admin:admin');
Route::get('/admin/live-channel/create', [AdminLiveChannelController::class, 'create'])->name('admin_live_channel_create')->middleware('admin:admin');
Route::post('/admin/live-channel/store', [AdminLiveChannelController::class, 'store'])->name('admin_live_channel_store');
Route::get('/admin/live-channel/edit/{id}', [AdminLiveChannelController::class, 'edit'])->name('admin_live_channel_edit')->middleware('admin:admin');
Route::post('/admin/live-channel/update/{id}', [AdminLiveChannelController::class, 'update'])->name('admin_live_channel_update');
Route::get('/admin/live-channel/delete/{id}', [AdminLiveChannelController::class, 'delete'])->name('admin_live_channel_delete')->middleware('admin:admin');


Route::get('/admin/online-poll/show', [AdminOnlinePollController::class, 'show'])->name('admin_online_poll_show')->middleware('admin:admin');
Route::get('/admin/online-poll/create', [AdminOnlinePollController::class, 'create'])->name('admin_online_poll_create')->middleware('admin:admin');
Route::post('/admin/online-poll/store', [AdminOnlinePollController::class, 'store'])->name('admin_online_poll_store');
Route::get('/admin/online-poll/edit/{id}', [AdminOnlinePollController::class, 'edit'])->name('admin_online_poll_edit')->middleware('admin:admin');
Route::post('/admin/online-poll/update/{id}', [AdminOnlinePollController::class, 'update'])->name('admin_online_poll_update');
Route::get('/admin/online-poll/delete/{id}', [AdminOnlinePollController::class, 'delete'])->name('admin_online_poll_delete')->middleware('admin:admin');

Route::get('/admin/social-item/show', [AdminSocialItemController::class, 'show'])->name('admin_social_item_show')->middleware('admin:admin');
Route::get('/admin/social-item/create', [AdminSocialItemController::class, 'create'])->name('admin_social_item_create')->middleware('admin:admin');
Route::post('/admin/social-item/store', [AdminSocialItemController::class, 'store'])->name('admin_social_item_store');
Route::get('/admin/social-item/edit/{id}', [AdminSocialItemController::class, 'edit'])->name('admin_social_item_edit')->middleware('admin:admin');
Route::post('/admin/social-item/update/{id}', [AdminSocialItemController::class, 'update'])->name('admin_social_item_update');
Route::get('/admin/social-item/delete/{id}', [AdminSocialItemController::class, 'delete'])->name('admin_social_item_delete')->middleware('admin:admin');


Route::get('/admin/author/show', [AdminAuthorController::class, 'show'])->name('admin_author_show')->middleware('admin:admin');
Route::get('/admin/author/create', [AdminAuthorController::class, 'create'])->name('admin_author_create')->middleware('admin:admin');
Route::post('/admin/author/store', [AdminAuthorController::class, 'store'])->name('admin_author_store');
Route::get('/admin/author/edit/{id}', [AdminAuthorController::class, 'edit'])->name('admin_author_edit')->middleware('admin:admin');
Route::post('/admin/author/update/{id}', [AdminAuthorController::class, 'update'])->name('admin_author_update');
Route::get('/admin/author/delete/{id}', [AdminAuthorController::class, 'delete'])->name('admin_author_delete')->middleware('admin:admin');

Route::get('/admin/user/show', [AdminUserController ::class, 'show'])->name('admin_user_show')->middleware('admin:admin');
Route::get('/admin/user/create', [AdminUserController::class, 'create'])->name('admin_user_create')->middleware('admin:admin');
Route::post('/admin/user/store', [AdminUserController::class, 'store'])->name('admin_user_store');
Route::get('/admin/user/edit/{id}', [AdminUserController::class, 'edit'])->name('admin_user_edit')->middleware('admin:admin');
Route::post('/admin/user/update/{id}', [AdminUserController::class, 'update'])->name('admin_user_update');
Route::get('/admin/user/delete/{id}', [AdminUserController::class, 'delete'])->name('admin_user_delete')->middleware('admin:admin');



Route::get('/admin/language/show', [AdminLanguageController::class, 'show'])->name('admin_language_show')->middleware('admin:admin');
Route::get('/admin/language/create', [AdminLanguageController::class, 'create'])->name('admin_language_create')->middleware('admin:admin');
Route::post('/admin/language/store', [AdminLanguageController::class, 'store'])->name('admin_language_store');
Route::get('/admin/language/edit/{id}', [AdminLanguageController::class, 'edit'])->name('admin_language_edit')->middleware('admin:admin');
Route::post('/admin/language/update/{id}', [AdminLanguageController::class, 'update'])->name('admin_language_update');
Route::get('/admin/language/delete/{id}', [AdminLanguageController::class, 'delete'])->name('admin_language_delete')->middleware('admin:admin');

Route::get('/admin/language/update-detail/{id}', [AdminLanguageController::class, 'update_detail'])->name('admin_language_update_detail')->middleware('admin:admin');
Route::post('/admin/language/update-detail-submit/{id}', [AdminLanguageController::class, 'update_detail_submit'])->name('admin_language_update_detail_submit');

Route::get('test', function () {
    return view('admin.test');
});

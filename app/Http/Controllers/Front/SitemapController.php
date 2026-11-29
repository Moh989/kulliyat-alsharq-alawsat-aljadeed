<?php
/**
 * Middle East University College (meuc.edu.iq)
 * Copyright (c) 2026 — All Rights Reserved.
 * Proprietary and confidential. See the LICENSE file at the project root.
 * Unauthorized copying, modification, or distribution is prohibited.
 */

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Helper\Helpers;
use App\Models\Post;
use App\Models\Page;
use App\Models\Depart;
use App\Models\SubCategory;
use App\Models\Album;
use App\Models\Tag;
use App\Models\Language;

class SitemapController extends Controller
{
    private function getCurrentLanguage()
    {
        Helpers::read_json();

        if (!session()->get('session_short_name')) {
            $current_short_name = Language::where('is_default', 'Yes')->first()->short_name;
        } else {
            $current_short_name = session()->get('session_short_name');
        }

        $current_language_id = Language::where('short_name', $current_short_name)->first()->id;

        return [$current_short_name, $current_language_id];
    }

    public function index()
    {
        $urls = [];
        foreach (['home','photo_gallery','video_gallery','album_gallery','graduates','bologna','institution_directory','institution_help'] as $route) $urls[route($route)] = null;
        foreach (['about','contact','faq','terms','privacy','disclaimer'] as $page) {
            if (Page::where($page.'_status','Show')->exists()) $urls[route($page)] = null;
        }
        foreach ([Post::class => 'news_detail', \App\Models\dynamicPages::class => 'page_detail', Depart::class => 'departs', SubCategory::class => 'category'] as $model => $route) {
            foreach ($model::select('id','updated_at')->get() as $record) $urls[route($route,$record->id)] = $record->updated_at?->toW3cString();
        }
        foreach (Album::select('slug','updated_at')->get() as $album) $urls[route('album_detail',$album->slug)] = $album->updated_at?->toW3cString();
        $resources = \App\Models\InstitutionalResource::published()->get(['slug','kind','updated_at']);
        foreach ($resources as $resource) $urls[route('institution_resource',$resource->slug)] = $resource->updated_at?->toW3cString();
        foreach (\App\Support\InstitutionCatalog::sections() as $slug=>$definition) {
            if ($resources->whereIn('kind',$definition[2])->isNotEmpty() || ($slug==='statistics' && \App\Models\InstitutionalStatistic::where('status','published')->exists())) $urls[route('institution_section',$slug)] = null;
        }
        $xml = new \DOMDocument('1.0','UTF-8');
        $root = $xml->createElementNS('http://www.sitemaps.org/schemas/sitemap/0.9','urlset');
        $root->setAttribute('xmlns:xhtml','http://www.w3.org/1999/xhtml');
        $xml->appendChild($root);
        foreach ($urls as $url=>$modified) foreach (['ar','en'] as $language) {
            $entry=$xml->createElement('url');
            $location=$xml->createElement('loc');$location->appendChild($xml->createTextNode($url.'?lang='.$language));$entry->appendChild($location);
            if ($modified) $entry->appendChild($xml->createElement('lastmod',$modified));
            foreach (['ar','en'] as $alternate) {
                $link=$xml->createElement('xhtml:link');$link->setAttribute('rel','alternate');$link->setAttribute('hreflang',$alternate);$link->setAttribute('href',$url.'?lang='.$alternate);$entry->appendChild($link);
            }
            $root->appendChild($entry);
        }
        return response($xml->saveXML())->header('Content-Type','application/xml; charset=UTF-8');
    }

    public function visual()
    {
        [$current_short_name, $current_language_id] = $this->getCurrentLanguage();

        $page_data = Page::where('language_id', $current_language_id)->first();

        // Posts with sub-category for grouping
        $posts = Post::whereIn('language_id', [$current_language_id, Language::where('is_default','Yes')->value('id')])
            ->select('id', 'post_title', 'post_title_en', 'sub_category_id', 'created_at')
            ->with('rSubCategory:id,sub_category_name,sub_category_name_en')
            ->latest()
            ->take(60)
            ->get();

        $total_posts = Post::whereIn('language_id', [$current_language_id, Language::where('is_default','Yes')->value('id')])->count();

        // Departments with hierarchy
        $departs = Depart::whereNull('parent_id')
            ->with(['childrenRecursive' => function ($q) {
                $q->select('id', 'parent_id', 'depart_title', 'depart_title_en', 'depart_type', 'depart_category');
            }])
            ->select('id', 'parent_id', 'depart_title', 'depart_title_en', 'depart_type', 'depart_category')
            ->orderBy('id', 'asc')
            ->get();

        $total_departs = Depart::count();

        // Categories (subcategories)
        $categories = SubCategory::whereIn('language_id', [$current_language_id, Language::where('is_default','Yes')->value('id')])
            ->select('id', 'sub_category_name', 'sub_category_name_en')
            ->withCount('rPost')
            ->orderBy('id', 'asc')
            ->get();

        // Albums
        $albums = Album::forLanguage($current_language_id)
            ->select('id', 'slug', 'name', 'name_en')
            ->orderBy('id', 'desc')
            ->take(40)
            ->get();

        $total_albums = Album::forLanguage($current_language_id)->count();

        // Tags (unique, non-empty)
        $tags = Tag::select('tag_name')
            ->where('tag_name', '!=', '')
            ->whereNotNull('tag_name')
            ->distinct()
            ->orderBy('tag_name', 'asc')
            ->take(60)
            ->get();

        $total_tags = Tag::select('tag_name')->where('tag_name', '!=', '')->whereNotNull('tag_name')->distinct()->count('tag_name');

        $institutional_resources = \App\Models\InstitutionalResource::published()->orderBy('kind')->get(['slug','kind','title_ar','title_en']);

        return view('front.sitemap_page', compact(
            'institutional_resources',
            'current_short_name',
            'page_data',
            'posts',
            'total_posts',
            'departs',
            'total_departs',
            'categories',
            'albums',
            'total_albums',
            'tags',
            'total_tags'
        ));
    }
}

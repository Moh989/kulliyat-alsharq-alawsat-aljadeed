<?php

namespace App\Http\Controllers\Front;

use App\Helper\Helpers;
use App\Http\Controllers\Controller;
use App\Models\Depart;
use App\Models\Faq;
use App\Models\InstitutionalResource;
use App\Models\InstitutionalStatistic;
use App\Support\InstitutionCatalog;
use App\Support\ResourceDocuments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InstitutionController extends Controller
{
    public function directory()
    {
        Helpers::read_json();
        $counts = InstitutionalResource::published()->get(['kind'])->countBy('kind');
        return view('front.institution.directory', ['sections' => InstitutionCatalog::sections(), 'counts' => $counts]);
    }

    public function section(Request $request, string $section)
    {
        abort_unless(array_key_exists($section, InstitutionCatalog::sections()), 404);
        Helpers::read_json();
        if ($section === 'statistics') return $this->statistics($request);
        if($section==='faculty')return view('front.faculty.directory',array_merge(\App\Support\FacultyProfiles::directory($request),['definition'=>InstitutionCatalog::sections()['faculty']]));
        if($section==='lectures')return view('front.institution.lectures',array_merge(\App\Support\Lectures::library($request,session('session_short_name','ar')==='en'),['definition'=>InstitutionCatalog::sections()['lectures']]));
        $definition = InstitutionCatalog::sections()[$section];
        $query = InstitutionalResource::published()->with('department')->whereIn('kind', $definition[2]);
        if (is_string($request->query('q')) && trim($request->query('q')) !== '') {
            $term = mb_substr(trim($request->query('q')), 0, 150);
            $query->where(function ($query) use ($term) {
                $query->where('title_ar', 'like', '%'.$term.'%')->orWhere('title_en', 'like', '%'.$term.'%')
                    ->orWhere('body_ar', 'like', '%'.$term.'%')->orWhere('body_en', 'like', '%'.$term.'%');
            });
        }
        if (is_string($request->query('year')) && $request->query('year') !== '' && strlen($request->query('year')) <= 30) $query->where('academic_year', $request->query('year'));
        if (is_string($request->query('department')) && ctype_digit($request->query('department'))) $query->where('department_id', (int) $request->query('department'));
        $years = InstitutionalResource::published()->whereIn('kind', $definition[2])->whereNotNull('academic_year')->distinct()->orderByDesc('academic_year')->pluck('academic_year');
        $departmentIds = InstitutionalResource::published()->whereIn('kind', $definition[2])->whereNotNull('department_id')->distinct()->pluck('department_id');
        return view('front.institution.section', [
            'section' => $section, 'definition' => $definition,
            'items' => $query->ordered()->paginate(18)->withQueryString(),
            'years' => $years, 'departs' => Depart::whereIn('id', $departmentIds)->get(),
        ]);
    }

    private function statistics(Request $request)
    {
        $years = InstitutionalStatistic::where('status', 'published')->distinct()->orderByDesc('academic_year')->pluck('academic_year');
        $year = is_string($request->query('year')) && $years->contains($request->query('year')) ? $request->query('year') : $years->first();
        $rows = InstitutionalStatistic::where('status', 'published')->where('academic_year', $year)->with('department')->orderBy('department_id')->get();
        return view('front.institution.statistics', compact('years', 'year', 'rows'));
    }

    public function resource(string $slug)
    {
        Helpers::read_json();
        $item = InstitutionalResource::published()->with('department')->where('slug', $slug)->firstOrFail();
        if($item->kind==='faculty'){
            $english=session('session_short_name','ar')==='en';
            $related=InstitutionalResource::published()->where('kind','faculty')->where('id','!=',$item->id)->where('department_id',$item->department_id)->with('department')->ordered()->limit(3)->get();
            return view('front.faculty.profile',array_merge(\App\Support\FacultyProfiles::content($item,$english),['item'=>$item,'related'=>$related,'lectures'=>\App\Support\Lectures::forProfile($item,$english)]));
        }
        $isOrganization = ResourceDocuments::organization($item);
        $documentLanguage = session('session_short_name', 'ar') === 'en' ? 'en' : 'ar';
        $documentPath = ResourceDocuments::path($item, $documentLanguage);
        $documentMime = ResourceDocuments::mime($documentPath);
        $lecture = $item->kind === \App\Support\Lectures::KIND ? \App\Support\Lectures::present($item, $documentLanguage === 'en') : null;
        return view('front.institution.resource', compact('item', 'isOrganization', 'documentLanguage', 'documentPath', 'documentMime', 'lecture'));
    }

    public function document(Request $request,string $slug)
    {
        $item = InstitutionalResource::published()->where('slug', $slug)->firstOrFail();
        $language = session('session_short_name', 'ar') === 'en' ? 'en' : 'ar';
        $path = ResourceDocuments::path($item, $language);
        abort_unless($path, 404);
        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];
        $mime = ResourceDocuments::mime($path);
        if ($request->boolean('preview') && in_array($mime, ResourceDocuments::PREVIEW_MIMES, true)) {
            return response()->file(Storage::disk('local')->path($path), $headers + ['Content-Type' => $mime]);
        }
        return Storage::disk('local')->download($path, ResourceDocuments::filename($item, $language, $path), $headers);
    }

    public function help(Request $request)
    {
        Helpers::read_json();
        $query = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 200) : '';
        $english = session('session_short_name', 'ar') === 'en';
        $languageId = \App\Models\Language::where('short_name', $english ? 'en' : 'ar')->value('id');
        $answers = Faq::where('language_id', $languageId)->get();
        if ($query !== '') {
            $words = array_filter(preg_split('/\s+/u', $query), fn ($word) => mb_strlen($word) > 2);
            $answers = $answers->map(function ($faq) use ($words) {
                $text = mb_strtolower($faq->faq_title.' '.strip_tags($faq->faq_detail));
                $faq->relevance = collect($words)->filter(fn ($word) => str_contains($text, mb_strtolower($word)))->count();
                return $faq;
            })->where('relevance', '>', 0)->sortByDesc('relevance')->take(3);
        } else $answers = $answers->take(6);
        return view('front.institution.help', compact('query', 'answers'));
    }
}

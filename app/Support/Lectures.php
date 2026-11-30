<?php

namespace App\Support;

use App\Models\InstitutionalResource;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Study lectures: published resources of kind `lecture`. A lecture names its lecturer in
 * metadata.lecturer; that name is matched to a published faculty profile so the lecture links to
 * the profile, and the profile lists the lecture. Admins edit lectures in the resources editor.
 */
final class Lectures
{
    public const KIND = 'lecture';

    /** Compare names written slightly differently ("ا. د" / "أ.د.", hamza forms, the "التدريسي" prefix). */
    public static function normalize(?string $text): string
    {
        $text = preg_replace('/^\s*(?:التدريسي|التدريسية)\s+/u', '', (string) $text);
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $text);
        $text = strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ى' => 'ي', 'ة' => 'ه']);
        return mb_strtolower(trim(preg_replace('/[\s.·]+/u', ' ', $text)));
    }

    /** Published faculty profiles keyed by their normalized Arabic name. */
    public static function profiles(): Collection
    {
        return InstitutionalResource::published()->where('kind', 'faculty')
            ->get(['id', 'slug', 'title_ar', 'title_en', 'department_id'])
            ->keyBy(fn ($profile) => self::normalize($profile->title_ar));
    }

    /** One lecture prepared for display. */
    public static function present(InstitutionalResource $item, bool $english, ?Collection $profiles = null): array
    {
        $profiles ??= self::profiles();
        $name = trim((string) ($item->metadata['lecturer'] ?? ''));
        $key = self::normalize($name);
        $facultyId = (int) ($item->metadata['faculty_id'] ?? 0);
        $profile = $facultyId ? $profiles->firstWhere('id', $facultyId) : ($key === '' ? null : $profiles->get($key));
        if ($profile) $key = self::normalize($profile->title_ar);
        $department = $item->department;
        return [
            'item' => $item,
            'title' => $english ? ($item->title_en ?: $item->title_ar) : $item->title_ar,
            'lecturer' => $profile ? ($english ? ($profile->title_en ?: $profile->title_ar) : $profile->title_ar) : $name,
            'lecturer_key' => $key,
            'profile' => $profile,
            'department_id' => $item->department_id,
            'department' => $department ? ($english ? ($department->depart_title_en ?: $department->depart_title) : $department->depart_title) : null,
            'date' => $item->published_at,
            'file' => self::file($item, $english),
        ];
    }

    /** Type, size and whether the browser can show the file inline. */
    public static function file(InstitutionalResource $item, bool $english): ?array
    {
        $path = ResourceDocuments::path($item, $english ? 'en' : 'ar');
        if (!$path) return null;
        $bytes = (int) Storage::disk('local')->size($path);
        return [
            'type' => strtoupper(pathinfo($path, PATHINFO_EXTENSION)),
            'size' => $bytes >= 1048576 ? number_format($bytes / 1048576, 1).' MB' : max(1, (int) round($bytes / 1024)).' KB',
            'preview' => in_array(ResourceDocuments::mime($path), ResourceDocuments::PREVIEW_MIMES, true),
        ];
    }

    /** The public library: filters from the query string, lectures grouped by department. */
    public static function library(Request $request, bool $english): array
    {
        $profiles = self::profiles();
        $all = InstitutionalResource::published()->where('kind', self::KIND)->with('department')
            ->orderBy('sort_order')->orderByDesc('published_at')->orderByDesc('id')->get()
            ->map(fn ($item) => self::present($item, $english, $profiles));

        $query = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 150) : '';
        $department = is_string($request->query('department')) && ctype_digit($request->query('department')) ? (int) $request->query('department') : null;
        $lecturer = is_string($request->query('lecturer')) ? self::normalize(mb_substr($request->query('lecturer'), 0, 150)) : '';
        $needle = self::normalize($query);

        $matches = $all->filter(function (array $lecture) use ($needle, $department, $lecturer) {
            if ($department !== null && $lecture['department_id'] !== $department) return false;
            if ($lecturer !== '' && $lecture['lecturer_key'] !== $lecturer) return false;
            if ($needle === '') return true;
            $haystack = self::normalize(implode(' ', [$lecture['item']->title_ar, $lecture['item']->title_en, $lecture['lecturer'], $lecture['item']->metadata['lecturer'] ?? '']));
            return str_contains($haystack, $needle);
        });

        $general = $english ? 'General lectures' : 'محاضرات عامة';
        $groups = $matches->groupBy(fn ($lecture) => $lecture['department_id'] ?? 0)
            ->map(fn ($lectures) => ['title' => $lectures->first()['department'] ?? $general, 'department_id' => $lectures->first()['department_id'], 'lectures' => $lectures->values()])->values();

        return [
            'groups' => $groups,
            'matchCount' => $matches->count(),
            'totals' => ['lectures' => $all->count(), 'departments' => $all->pluck('department_id')->filter()->unique()->count(), 'lecturers' => $all->pluck('lecturer_key')->filter()->unique()->count()],
            'departmentOptions' => $all->filter(fn ($l) => $l['department_id'])->mapWithKeys(fn ($l) => [$l['department_id'] => $l['department']])->sort(),
            'lecturerOptions' => $all->filter(fn ($l) => $l['lecturer_key'] !== '')->mapWithKeys(fn ($l) => [$l['lecturer_key'] => $l['lecturer']])->sort(),
            'query' => $query, 'selectedDepartment' => $department, 'selectedLecturer' => $lecturer,
        ];
    }

    /** Lectures given by the lecturer of a faculty profile. */
    public static function forProfile(InstitutionalResource $profile, bool $english): Collection
    {
        $key = self::normalize($profile->title_ar);
        $profiles = collect([$key => $profile]);
        return InstitutionalResource::published()->where('kind', self::KIND)->with('department')
            ->orderBy('sort_order')->orderByDesc('published_at')->orderByDesc('id')->get()
            ->filter(fn ($item) => !empty($item->metadata['faculty_id'])
                ? (int) $item->metadata['faculty_id'] === (int) $profile->id
                : self::normalize($item->metadata['lecturer'] ?? '') === $key)
            ->map(fn ($item) => self::present($item, $english, $profiles))->values();
    }

    /** A readable download name, e.g. "lecture-1-biostatistics.pdf". */
    public static function filename(InstitutionalResource $item, string $path): string
    {
        $base = Str::limit(Str::slug($item->title_en ?: ''), 80, '') ?: 'lecture-'.$item->id;
        return $base.'.'.strtolower(pathinfo($path, PATHINFO_EXTENSION));
    }
}

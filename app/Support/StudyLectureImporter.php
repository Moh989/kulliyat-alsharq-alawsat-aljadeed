<?php

namespace App\Support;

use App\Models\{ContentOrigin, InstitutionalResource};
use Illuminate\Support\Facades\{DB, Storage};

/** Add an audited public-source snapshot once. Never overwrite a CMS edit on a rerun. */
final class StudyLectureImporter
{
    public const SOURCE = 'https://academic.meuc.edu.iq/showlectures';

    private const TITLES = [
        657=>'Lecture 1: Biostatistics', 658=>'Lecture 1: Mathematics',
        659=>'Lecture 1: Biophysics', 683=>'Methods of studying religions',
        684=>'Theology', 694=>'Arabic literature in Andalusia',
        696=>'Human rights in Iraqi constitutions',
        697=>'Strategic management of human rights in Iraqi constitutions',
        698=>'The concept of the 2005 Constitution', 703=>'The concept and objectives of human rights',
        704=>'Lectures on analysing the Quranic text', 705=>'Arabic: the language of the Holy Quran',
        706=>'Lectures in general Arabic',
    ];

    public function run(array $manifest, string $directory, bool $apply = false): array
    {
        if (($manifest['source'] ?? '') !== self::SOURCE || empty($manifest['lectures'])) throw new \RuntimeException('Invalid lecture manifest.');
        $profiles = Lectures::profiles();
        $prepared = []; $seen = [];
        foreach ($manifest['lectures'] as $row) {
            $id = (int) ($row['source_id'] ?? 0);
            if ($id < 1 || isset($seen[$id]) || trim($row['title_ar'] ?? '') === '') throw new \RuntimeException('Invalid or duplicated lecture.');
            $seen[$id] = true;
            $profile = $profiles->get(Lectures::normalize($row['lecturer'] ?? ''));
            if (!$profile) throw new \RuntimeException('No matching faculty profile for lecture '.$id);
            $url = parse_url($row['url'] ?? '');
            if (($url['scheme'] ?? '') !== 'https' || ($url['host'] ?? '') !== 'academic.meuc.edu.iq'
                || isset($url['user']) || isset($url['port']) || !str_starts_with($url['path'] ?? '', '/storage/')) throw new \RuntimeException('Unexpected attachment URL.');
            $source = null; $document = null;
            if (!empty($row['file'])) {
                if (!preg_match('/^lecture-'.$id.'\.(pdf|docx?|pptx?)$/D', $row['file'])) throw new \RuntimeException('Invalid cached file name.');
                $source = $directory.'/'.$row['file'];
                if (!is_file($source) || is_link($source) || filesize($source) !== (int) $row['bytes']
                    || !hash_equals($row['sha256'], hash_file('sha256', $source))) throw new \RuntimeException('Attachment checksum failed: '.$id);
                $document = 'institutional-documents/lecture-'.$id.'-'.$row['sha256'].'.'.pathinfo($source, PATHINFO_EXTENSION);
            } elseif (($row['unavailable_reason'] ?? '') !== 'upstream_404') {
                throw new \RuntimeException('An upstream connection error must be retried before importing.');
            }
            $origin = ContentOrigin::where('source_key', 'academic-lecture-'.$id)->first();
            $existing = InstitutionalResource::where('slug', 'study-lecture-'.$id)->first();
            if ($origin && (!$existing || (int) $origin->local_id !== (int) $existing->id)) throw new \RuntimeException('Import provenance mismatch: '.$id);
            if ($existing && (!$origin || $existing->kind !== Lectures::KIND)) throw new \RuntimeException('Unrelated content occupies lecture slug: '.$id);
            $prepared[] = compact('id','row','profile','source','document','existing');
        }
        $report = ['mode'=>$apply?'apply':'dry-run', 'total'=>count($prepared), 'created'=>0, 'preserved'=>0,
            'available_files'=>count(array_filter($prepared, fn($p)=>$p['source'] !== null)),
            'missing_source_files'=>array_values(array_map(fn($p)=>$p['id'], array_filter($prepared, fn($p)=>$p['source'] === null)))];
        if (!$apply) return $report;

        $written = []; $audit = app(ContentAudit::class); $audit->batch = true;
        try {
            DB::transaction(function () use ($prepared, &$report, &$written, $audit) {
                foreach ($prepared as $p) {
                    if ($p['existing']) { $report['preserved']++; continue; }
                    if ($p['source'] && !Storage::disk('local')->exists($p['document'])) {
                        $stream = fopen($p['source'], 'rb');
                        try { if (!Storage::disk('local')->put($p['document'], $stream)) throw new \RuntimeException('Could not save lecture file.'); }
                        finally { fclose($stream); }
                        $written[] = $p['document'];
                    }
                    if ($p['document'] && !hash_equals($p['row']['sha256'], hash_file('sha256', Storage::disk('local')->path($p['document'])))) throw new \RuntimeException('Stored lecture file checksum failed.');
                    $row = $p['row'];
                    $item = InstitutionalResource::create([
                        'kind'=>Lectures::KIND, 'slug'=>'study-lecture-'.$p['id'],
                        'title_ar'=>$row['title_ar'], 'title_en'=>self::TITLES[$p['id']] ?? $row['title_ar'],
                        'body_ar'=>'', 'body_en'=>'', 'department_id'=>$p['profile']->department_id,
                        'sort_order'=>(int)$row['sort_order'], 'show_on_home'=>false,
                        'source_url'=>self::SOURCE, 'document'=>$p['document'],
                        'status'=>'published', 'reviewed_at'=>now(),
                        // No original publication date or academic year is supplied by the source.
                        'metadata'=>['lecturer'=>$row['lecturer'], 'faculty_id'=>(string)$p['profile']->id,
                            'lecture_source_id'=>$p['id'], 'lecture_file_source'=>$row['url'],
                            'lecture_file_sha256'=>$row['sha256'] ?? null,
                            'lecture_file_state'=>$p['document']?'local':'upstream_404'],
                    ]);
                    ContentOrigin::create(['kind'=>Lectures::KIND, 'source_key'=>'academic-lecture-'.$p['id'],
                        'source_url'=>self::SOURCE, 'local_table'=>'institutional_resources', 'local_id'=>$item->id,
                        'sha256'=>hash('sha256', json_encode($row, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)),
                        'fetched_at'=>now(), 'metadata'=>['source_id'=>$p['id'], 'file_status'=>$row['http_status'], 'manual_override'=>false],
                    ]);
                    $report['created']++;
                }
                $audit->flush();
            });
        } catch (\Throwable $error) {
            foreach ($written as $path) Storage::disk('local')->delete($path);
            throw $error;
        } finally { $audit->discard(); }
        return $report;
    }
}

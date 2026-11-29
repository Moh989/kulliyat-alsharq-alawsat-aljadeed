<?php

namespace App\Support;

use App\Models\ContentOrigin;
use App\Models\InstitutionalFeedback;
use App\Models\InstitutionalResource;
use App\Models\InstitutionalStatistic;
use App\Models\MinistryEvidence;
use App\Models\Post;

final class MinistryAudit
{
    public static function rubric(): array
    {
        return json_decode(file_get_contents(resource_path('data/ministry-requirements.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    public static function indicators(): array
    {
        $rubric = self::rubric();
        $indicators = [];
        foreach ($rubric['groups'] as $group) foreach ($group['indicators'] as $indicator) $indicators[$indicator['code']] = $indicator;
        foreach ($rubric['bonus'] as $indicator) $indicators[$indicator['code']] = $indicator;
        return $indicators;
    }

    public static function report(): array
    {
        $published = InstitutionalResource::published()->get(['kind', 'academic_year', 'department_id', 'body_en', 'source_url', 'metadata']);
        $latestNews = Post::orderByDesc('created_at')->first(['created_at']);
        $evidence = MinistryEvidence::get()->keyBy('indicator');
        return [
            'rubric' => self::rubric(), 'evidence' => $evidence,
            'resources' => $published->countBy('kind'),
            'published_count' => $published->count(), 'sources' => ContentOrigin::count(),
            'statistic_years' => InstitutionalStatistic::where('status', 'published')->distinct()->pluck('academic_year'),
            'news_age_days' => $latestNews ? $latestNews->created_at->diffInDays(now()) : null,
            'overdue_messages' => InstitutionalFeedback::whereNotIn('status', ['resolved', 'closed'])->where('due_at', '<', now())->count(),
            'verified_count' => $evidence->where('state', 'verified')->count(),
            'indicator_count' => count(self::indicators()),
            'mail_ready' => !in_array(config('mail.default'), ['log', 'array'], true),
            'official' => OfficialContent::manifest(),
        ];
    }
}

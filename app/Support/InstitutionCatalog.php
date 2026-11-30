<?php

namespace App\Support;

final class InstitutionCatalog
{
    public static function sections(): array
    {
        return SiteContent::directory();
    }

    public static function kinds(): array
    {
        return config('institution.kinds');
    }

    public static function officialUrl(?string $url): bool
    {
        $parts = parse_url((string) $url);
        $host = strtolower($parts['host'] ?? '');
        return is_array($parts) && ($parts['scheme'] ?? '') === 'https'
            && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['port'])
            && ($host === 'meuc.edu.iq' || str_ends_with($host, '.meuc.edu.iq'));
    }

    public static function metadataFields(): array
    {
        return [
            'official_email' => ['البريد الرسمي', 'Official email'],
            'lecturer' => ['اسم التدريسي (للمحاضرات)', 'Lecturer (for lectures)'],
            'faculty_id' => ['البروفايل المرتبط بالمحاضرة', 'Linked faculty profile'],
            'specialism' => ['التخصص العام والدقيق', 'Specialism'],
            'qualification' => ['الشهادة واللقب العلمي', 'Qualification and academic rank'],
            'scholar_url' => ['رابط Google Scholar', 'Google Scholar profile'],
            'orcid_url' => ['رابط ORCID', 'ORCID profile'],
            'scopus_url' => ['رابط Scopus للباحث', 'Scopus author profile'],
            'wos_url' => ['رابط Web of Science / Publons', 'Web of Science / Publons profile'],
            'researchgate_url' => ['رابط حساب ResearchGate', 'ResearchGate profile'],
            'authors' => ['الباحثون أو المؤلفون', 'Authors'],
            'publisher' => ['جهة النشر أو الجهة المانحة', 'Publisher or awarding body'],
            'doi' => ['DOI / معرّف البحث', 'DOI'],
            'indexing' => ['الفهرسة: Scopus / Clarivate / Local / Other', 'Indexing'],
            'issue' => ['رقم العدد أو الإصدار', 'Issue or edition'],
            'degree' => ['الدرجة العلمية أو البرنامج', 'Degree or programme'],
            'credits' => ['عدد الوحدات أو الأرصدة', 'Credits'],
            'duration' => ['مدة الدراسة', 'Study duration'],
            'start_date' => ['تاريخ البداية', 'Start date'],
            'end_date' => ['تاريخ النهاية', 'End date'],
            'organizer' => ['الجهة المنظمة', 'Organizer'],
            'venue' => ['مكان الانعقاد', 'Venue'],
            'service_type' => ['نوع المنصة: LMS / SIS / ERP / Payment / Other', 'Platform type'],
            'sdg' => ['رقم هدف التنمية المستدامة (1–17)', 'SDG number (1–17)'],
        ];
    }
}

<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

/** Shared, uncached slider configuration. Existing image/news sources remain valid. */
final class HomeSlider
{
    public static function path(): string
    {
        return storage_path('app/meuc-home-slider.json');
    }

    public static function legacyImage(): string
    {
        $path = storage_path('app/meuc-home-slider.txt');
        $name = is_readable($path) ? trim(File::get($path)) : '';
        if (preg_match('/\Ameuc-home-[a-f0-9]{32}\.(?:jpg|png)\z/', $name) && is_file(public_path('uploads/'.$name))) {
            return 'uploads/'.$name;
        }
        return CampusPhoto::path();
    }

    public static function emptySlide(): array
    {
        return [
            'id' => '', 'enabled' => true, 'image' => '', 'position' => 'start',
            'vertical' => 'center', 'title_size' => 'medium', 'overlay' => 68,
            'focal_x' => 50, 'focal_y' => 50, 'mobile_focal_x' => 50, 'mobile_focal_y' => 50,
            'eyebrow_ar' => '', 'eyebrow_en' => '', 'title_ar' => '', 'title_en' => '',
            'description_ar' => '', 'description_en' => '',
            'button_ar' => '', 'button_en' => '', 'button_url' => '',
            'secondary_ar' => '', 'secondary_en' => '', 'secondary_url' => '',
        ];
    }

    public static function defaults(): array
    {
        $ar = json_decode(File::get(resource_path('languages/ar.json')), true);
        $en = json_decode(File::get(resource_path('languages/en.json')), true);
        $intro = array_replace(self::emptySlide(), [
            'id' => 'intro', 'image' => self::legacyImage(),
            'eyebrow_ar' => 'هنا تبدأ حكاية المستقبل', 'eyebrow_en' => 'A NEW CHAPTER STARTS HERE',
            'title_ar' => 'كلية الشرق الأوسط الجامعة', 'title_en' => 'Middle East University College',
            'description_ar' => $ar['WELCOME1']."\n".$ar['WELCOME2'],
            'description_en' => $en['WELCOME1']."\n".$en['WELCOME2'],
            'button_ar' => 'القبول والتسجيل', 'button_en' => 'Admissions', 'button_url' => '/faq',
            'secondary_ar' => 'اكتشف الأقسام', 'secondary_en' => 'Explore departments', 'secondary_url' => '/#academic-departments',
        ]);
        return [
            'settings' => [
                'enabled' => true, 'autoplay' => true, 'pause_on_hover' => true, 'include_news' => true,
                'interval' => 8, 'transition_ms' => 1200, 'effect' => 'dynamic',
                'mouse_effect' => true, 'mouse_strength' => 18, 'ken_burns' => true, 'glyphs' => true,
                'show_controls' => true, 'show_pagination' => true, 'height' => 680, 'mobile_height' => 660,
            ],
            'slides' => [$intro],
        ];
    }

    public static function load(): array
    {
        $defaults = self::defaults();
        if (!is_readable(self::path())) return $defaults;
        $data = json_decode(File::get(self::path()), true);
        if (!is_array($data) || !is_array($data['slides'] ?? null)) return $defaults;
        return [
            'settings' => array_replace($defaults['settings'], $data['settings'] ?? []),
            'slides' => array_map(fn ($slide) => array_replace(self::emptySlide(), $slide), $data['slides']),
        ];
    }

    public static function revision(): string
    {
        return hash('sha256', is_readable(self::path()) ? File::get(self::path()) : 'initial');
    }

    /** Lock plus revision prevents one editor from silently overwriting another tab. */
    public static function change(callable $change, ?string $revision = null): void
    {
        $lock = fopen(storage_path('app/meuc-home-slider.lock'), 'c');
        if (!$lock || !flock($lock, LOCK_EX)) throw new \RuntimeException('تعذّر قفل إعدادات السلايدر.');
        try {
            if ($revision !== null && !hash_equals(self::revision(), $revision)) {
                throw ValidationException::withMessages(['revision' => 'تغيّرت الإعدادات من نافذة أخرى. حدّث الصفحة ثم أعد المحاولة.']);
            }
            $data = $change(self::load());
            File::replace(self::path(), json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n");
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public static function syncLegacyImage(string $image): void
    {
        if (!is_readable(self::path())) return;
        self::change(function ($data) use ($image) {
            foreach ($data['slides'] as &$slide) {
                if ($slide['id'] === 'intro') $slide['image'] = $image;
            }
            unset($slide);
            return $data;
        });
    }

    public static function slides(array $data, $news, string $language, int $newsLimit = 10): array
    {
        if (!$data['settings']['enabled']) return [];
        $suffix = $language === 'en' ? 'en' : 'ar';
        $slides = [];
        foreach ($data['slides'] as $slide) {
            if (!$slide['enabled']) continue;
            $localized = $slide;
            foreach (['eyebrow', 'title', 'description', 'button', 'secondary'] as $field) {
                $localized[$field] = $slide[$field.'_'.$suffix] ?: $slide[$field.'_ar'];
            }
            $slides[] = $localized;
        }
        if ($data['settings']['include_news']) {
            foreach ($news->take(max(0, $newsLimit)) as $post) {
                $slides[] = array_replace(self::emptySlide(), [
                    'id' => 'news-'.$post->id, 'image' => 'uploads/'.$post->post_photo,
                    'title' => $suffix === 'en' ? ($post->post_title_en ?: $post->post_title) : $post->post_title,
                    'eyebrow' => $suffix === 'en' ? 'FROM THE COLLEGE' : 'من أخبار الكلية',
                    'description' => '', 'button' => $suffix === 'en' ? 'Read the story' : 'اقرأ التفاصيل',
                    'button_url' => route('news_detail', $post->id), 'secondary' => '',
                ]);
            }
        }
        return $slides;
    }
}

<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * The home page "academic departments" explorer: section on/off, department order, and per department
 * its visibility and photo (focal point and shade). Managed in Admin → استوديو الأقسام.
 * Kept in storage/app like the slider and counters, so the live database needs no migration.
 */
final class HomeDepartments
{
    public const IMAGE_DIR = 'uploads/departs';

    public static function path(): string
    {
        return storage_path('app/meuc-home-departments.json');
    }

    public static function defaults(): array
    {
        return ['enabled' => true, 'order' => [], 'items' => []];
    }

    public static function emptyItem(): array
    {
        return ['visible' => true, 'image' => '', 'image_small' => '', 'focal_x' => 50, 'focal_y' => 50, 'overlay' => 55];
    }

    public static function load(): array
    {
        $data = is_readable(self::path()) ? json_decode(File::get(self::path()), true) : null;
        $data = is_array($data) ? array_replace(self::defaults(), $data) : self::defaults();
        $items = [];
        foreach ((array) $data['items'] as $id => $item) {
            if (is_array($item) && (int) $id > 0) $items[(string) (int) $id] = self::normaliseItem($item);
        }
        return [
            'enabled' => (bool) $data['enabled'],
            'order' => array_values(array_unique(array_filter(array_map('intval', (array) $data['order'])))),
            'items' => $items,
        ];
    }

    private static function normaliseItem(array $item): array
    {
        $item = array_replace(self::emptyItem(), array_intersect_key($item, self::emptyItem()));
        $item['visible'] = (bool) $item['visible'];
        $item['focal_x'] = max(0, min(100, (int) $item['focal_x']));
        $item['focal_y'] = max(0, min(100, (int) $item['focal_y']));
        $item['overlay'] = max(20, min(90, (int) $item['overlay']));
        $item['image'] = self::safeImage((string) $item['image']);
        $item['image_small'] = $item['image'] === '' ? '' : (self::safeImage((string) $item['image_small']) ?: $item['image']);
        return $item;
    }

    /** Accept only files this feature wrote, so the JSON can never point the page at another path. */
    private static function safeImage(string $path): string
    {
        return preg_match('~^uploads/departs/meuc-depart-[a-f0-9]{24}(?:-sm)?\.jpg$~', $path) && is_file(public_path($path)) ? $path : '';
    }

    public static function item(array $data, int $id): array
    {
        return $data['items'][(string) $id] ?? self::emptyItem();
    }

    public static function revision(): string
    {
        return hash('sha256', is_readable(self::path()) ? File::get(self::path()) : 'initial');
    }

    /** Lock plus revision: a second admin tab cannot silently overwrite the first one's changes. */
    public static function change(callable $change, ?string $revision = null): void
    {
        $lock = fopen(storage_path('app/meuc-home-departments.lock'), 'c');
        if (!$lock || !flock($lock, LOCK_EX)) throw new \RuntimeException('تعذّر قفل إعدادات الأقسام.');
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

    /**
     * Departments in the saved order (any not yet ordered follow, by id), each as
     * {model, home}. With $visibleOnly, departments hidden in the studio are left out.
     */
    public static function arrange(Collection $departs, ?array $data = null, bool $visibleOnly = true): Collection
    {
        $data ??= self::load();
        $rank = array_flip($data['order']);
        $items = $departs
            ->sortBy(fn ($depart) => $rank[(int) $depart->id] ?? 1000000 + (int) $depart->id)
            ->values()
            ->map(fn ($depart) => (object) ['model' => $depart, 'home' => self::item($data, (int) $depart->id)]);
        return $visibleOnly ? $items->filter(fn ($item) => $item->home['visible'])->values() : $items;
    }

    /**
     * Saves an upload as two JPEGs (≤1400 px for the large panel, ≤800 px for cards and
     * thumbnails), with a fixed extension and a random name. Returns [large, small].
     */
    public static function storeImage(UploadedFile $file): array
    {
        $manager = new ImageManager(new Driver());
        $base = 'meuc-depart-'.bin2hex(random_bytes(12));
        $large = self::IMAGE_DIR.'/'.$base.'.jpg';
        $small = self::IMAGE_DIR.'/'.$base.'-sm.jpg';
        File::ensureDirectoryExists(public_path(self::IMAGE_DIR));
        try {
            $manager->read($file->getRealPath())->scaleDown(1400, 1400)->toJpeg(82)->save(public_path($large));
            $manager->read($file->getRealPath())->scaleDown(800, 800)->toJpeg(80)->save(public_path($small));
        } catch (\Throwable $error) {
            File::delete([public_path($large), public_path($small)]);
            throw ValidationException::withMessages(['image' => 'تعذّرت معالجة الصورة. جرّب صورة JPG أو PNG أخرى بحجم أصغر.']);
        }
        return [$large, $small];
    }

    public static function deleteImages(array $item): void
    {
        foreach (['image', 'image_small'] as $key) {
            if (($item[$key] ?? '') !== '') File::delete(public_path($item[$key]));
        }
    }
}

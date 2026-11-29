<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Depart;
use App\Support\HomeDepartments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/** استوديو الأقسام: the home page departments section (order, visibility, photos). */
final class AdminHomeDepartmentsController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(Auth::guard('admin')->user()->user_type === 'admin', 403);
            return $next($request);
        });
    }

    /** The departments the home section draws from: academic, top level (same query as the front end). */
    private function departs()
    {
        return Depart::where('depart_category', 'educational')->whereNull('parent_id')->orderBy('id')->get();
    }

    public function index(Request $request)
    {
        $data = HomeDepartments::load();
        $items = HomeDepartments::arrange($this->departs(), $data, false);
        $selected = $items->firstWhere('model.id', (int) $request->query('depart')) ?? $items->first();
        $revision = HomeDepartments::revision();
        return view('admin.home-departments', compact('data', 'items', 'selected', 'revision'));
    }

    public function settings(Request $request)
    {
        $data = $request->validate(['revision' => ['required', 'string', 'size:64'], 'enabled' => ['required', 'boolean']]);
        HomeDepartments::change(function ($settings) use ($data) {
            $settings['enabled'] = (bool) $data['enabled'];
            return $settings;
        }, $data['revision']);
        return redirect()->route('admin_home_departments', ['depart' => $request->query('depart')])
            ->with('success', $data['enabled'] ? 'قسم الأقسام الأكاديمية ظاهر في الرئيسية.' : 'تم إخفاء قسم الأقسام الأكاديمية من الرئيسية.');
    }

    public function update(Request $request, int $id)
    {
        abort_unless($this->departs()->contains('id', $id), 404);
        $data = $request->validate([
            'revision' => ['required', 'string', 'size:64'],
            'visible' => ['required', 'boolean'],
            'remove_image' => ['nullable', 'boolean'],
            'focal_x' => ['required', 'integer', 'between:0,100'],
            'focal_y' => ['required', 'integer', 'between:0,100'],
            'overlay' => ['required', 'integer', 'between:20,90'],
            'image' => ['nullable', 'file', 'image', 'mimetypes:image/jpeg,image/png,image/webp', 'max:8192', 'dimensions:min_width=800,min_height=500,max_width=6000,max_height=6000'],
        ], [
            'image.max' => 'الحد الأقصى للصورة 8 ميغابايت.',
            'image.dimensions' => 'الصورة بين 800 × 500 و6000 × 6000 بكسل.',
            'image.mimetypes' => 'استخدم صورة JPG أو PNG أو WebP.',
        ]);

        $newImages = $request->hasFile('image') ? HomeDepartments::storeImage($request->file('image')) : null;
        $oldItem = null;
        try {
            HomeDepartments::change(function ($settings) use ($id, $data, $newImages, &$oldItem) {
                $item = HomeDepartments::item($settings, $id);
                $oldItem = $item;
                $item['visible'] = (bool) $data['visible'];
                foreach (['focal_x', 'focal_y', 'overlay'] as $key) $item[$key] = (int) $data[$key];
                if ($newImages) {
                    [$item['image'], $item['image_small']] = $newImages;
                } elseif (!empty($data['remove_image'])) {
                    $item['image'] = $item['image_small'] = '';
                }
                $settings['items'][(string) $id] = $item;
                return $settings;
            }, $data['revision']);
        } catch (\Throwable $error) {
            if ($newImages) HomeDepartments::deleteImages(['image' => $newImages[0], 'image_small' => $newImages[1]]);
            throw $error;
        }
        // Old files go only after the new settings are safely written.
        if ($oldItem && ($newImages || !empty($data['remove_image']))) HomeDepartments::deleteImages($oldItem);

        $message = $newImages ? 'تم رفع صورة القسم وحفظ إعداداته.' : (!empty($data['remove_image']) ? 'تمت إزالة صورة القسم.' : 'تم حفظ إعدادات القسم.');
        return redirect()->route('admin_home_departments', ['depart' => $id])->with('success', $message);
    }

    public function reorder(Request $request)
    {
        $data = $request->validate([
            'revision' => ['required', 'string', 'size:64'],
            'order' => ['required', 'array', 'max:200'],
            'order.*' => ['required', 'integer', 'distinct'],
        ]);
        $ids = $this->departs()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $order = array_map('intval', $data['order']);
        if (count($ids) !== count($order) || array_diff($ids, $order) || array_diff($order, $ids)) {
            throw ValidationException::withMessages(['order' => 'قائمة الأقسام تغيّرت. حدّث الصفحة ثم أعد الترتيب.']);
        }
        HomeDepartments::change(function ($settings) use ($order) {
            $settings['order'] = $order;
            return $settings;
        }, $data['revision']);
        return redirect()->route('admin_home_departments', ['depart' => $request->query('depart')])->with('success', 'تم حفظ ترتيب الأقسام.');
    }
}

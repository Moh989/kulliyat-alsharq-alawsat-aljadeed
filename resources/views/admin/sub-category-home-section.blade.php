<div class="form-group mb-3">
    <label for="category-home-section">مكان عرض التصنيف في الرئيسية</label>
    <select id="category-home-section" name="home_section" class="form-control">
        <option value="news" @selected(old('home_section', $sub_category_single->home_section ?? 'news') === 'news')>آخر الأخبار</option>
        <option value="announcements" @selected(old('home_section', $sub_category_single->home_section ?? 'news') === 'announcements')>الإعلانات</option>
    </select>
    <small class="form-text text-muted">تظهر منشورات التصنيف في القسم المختار عند تفعيل عرضه في الرئيسية.</small>
</div>

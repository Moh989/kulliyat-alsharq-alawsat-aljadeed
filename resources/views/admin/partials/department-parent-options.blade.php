@php
    $departmentParentItems = $departs->map(fn($item) => $item->only(['id','depart_title','depart_type','depart_category','parent_id']))->values();
    $departmentParentCurrent = isset($depart_single) ? (int)$depart_single->id : null;
    $departmentParentInitial = old('parent_id', isset($depart_single) ? $depart_single->parent_id : null);
@endphp
<script>
document.addEventListener('DOMContentLoaded', function () {
    const type = document.getElementById('depart_type');
    const category = document.getElementById('depart_category');
    const group = document.getElementById('parent_group');
    const select = document.getElementById('parent_id');
    if (!type || !category || !group || !select) return;
    const items = @json($departmentParentItems);
    const allowed = @json(\App\Models\Depart::getAllowedParentTypes());
    const names = @json(\App\Models\Depart::getTypes());
    const currentId = @json($departmentParentCurrent);
    const initialParent = @json($departmentParentInitial);
    const byId = new Map(items.map(item => [String(item.id), item]));
    function isDescendant(item) {
        const seen = new Set();
        while (item) {
            if (currentId && (String(item.id) === String(currentId) || String(item.parent_id) === String(currentId))) return true;
            if (seen.has(String(item.id))) return true;
            seen.add(String(item.id));
            item = byId.get(String(item.parent_id));
        }
        return false;
    }
    function update(selected = select.value) {
        const parentTypes = allowed[type.value] || [];
        select.replaceChildren(new Option('-- بدون تبعية (تشكيل رئيسي) --', ''));
        group.style.display = parentTypes.length ? 'block' : 'none';
        items.filter(item => item.depart_category === category.value && parentTypes.includes(item.depart_type) && !isDescendant(item)).forEach(item => {
            select.add(new Option(item.depart_title + ' (' + (names[item.depart_type] || item.depart_type) + ')', item.id, false, String(item.id) === String(selected)));
        });
    }
    type.addEventListener('change', () => update());
    category.addEventListener('change', () => update());
    update(initialParent ?? '');
});
</script>

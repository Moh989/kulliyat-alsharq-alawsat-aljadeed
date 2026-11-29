<div class="card"><div class="card-body"><form action="{{ route('admin_department_sliders') }}" method="get" class="meuc-content-shortcuts">
    <label for="slider-department" class="mb-0">القسم</label><select class="form-control" id="slider-department" name="department" style="width:auto;max-width:100%;flex:1;min-width:160px" required><option value="">اختر القسم لإدارة سلايدره</option>
    @foreach($departments->groupBy('depart_category') as $category=>$group)<optgroup label="{{ $category==='educational'?'الأقسام الأكاديمية':'الأقسام الإدارية والشعب والوحدات' }}">@foreach($group as $item)<option value="{{ $item->id }}" @selected(isset($department)&&$department->id===$item->id)>{{ $item->depart_title }}</option>@endforeach</optgroup>@endforeach
    </select><button class="btn btn-primary" type="submit">فتح سلايدر القسم</button>
    @if(isset($department))<a class="btn btn-outline-primary" href="{{ route('admin_department_sliders') }}">كل سلايدرات الأقسام</a>@endif
    @if(isset($department))<a class="btn btn-outline-primary" href="{{ route('admin_editorial_revisions',['type'=>'site_content','q'=>'سلايدر القسم — '.$department->depart_title]) }}">عرض التعديلات</a>@endif
</form></div></div>

@php $user=$user_data??null; @endphp
<div class="card"><div class="card-body"><form method="post" enctype="multipart/form-data" action="{{ $user?route('admin_user_update',$user->id):route('admin_user_store') }}">@csrf
<div class="row">
<div class="col-12 col-md-6 mb-3"><label for="user-name">اسم المستخدم *</label><input id="user-name" class="form-control" name="name" required value="{{ old('name',$user?->name) }}"></div>
<div class="col-12 col-md-6 mb-3"><label for="user-email">البريد الإلكتروني *</label><input id="user-email" class="form-control" type="email" name="email" dir="ltr" required value="{{ old('email',$user?->email) }}"></div>
<div class="col-12 col-md-6 mb-3"><label for="user-password">كلمة المرور {{ $user?'(اتركها فارغة للإبقاء على الحالية)':'*' }}</label><input id="user-password" class="form-control" type="password" name="password" autocomplete="new-password" @required(!$user)></div>
<div class="col-12 col-md-6 mb-3"><label for="user-password-confirm">تأكيد كلمة المرور</label><input id="user-password-confirm" class="form-control" type="password" name="retype_password" autocomplete="new-password"></div>
<div class="col-12 col-md-6 mb-3"><label for="user_type">صلاحية المستخدم *</label><select id="user_type" class="form-control" name="user_type" required>@foreach(\App\Support\Editorial::ROLES as $key=>$label)<option value="{{ $key }}" @selected(old('user_type',$user?->user_type??'publisher')===$key)>{{ $label }}</option>@endforeach</select></div>
<div class="col-12 col-md-6 mb-3"><label for="user-department">تخصيص الناشر لقسم (اختياري)</label><select id="user-department" class="form-control" name="depart_id"><option value="">غير مخصص لقسم</option>@foreach($deaprts as $department)<option value="{{ $department->id }}" @selected((string)old('depart_id',$user?->depart_id)===(string)$department->id)>{{ $department->depart_title }}</option>@endforeach</select><small>يُستخدم للناشر فقط. المدقق والمدير يديران المحتوى عبر الأقسام.</small></div>
<div class="col-12 mb-3"><label for="user-photo">صورة المستخدم</label><input id="user-photo" class="form-control" type="file" name="photo" accept="image/jpeg,image/png,image/gif"></div>
</div>
<div class="alert alert-light border"><p><strong>مدير الموقع:</strong> كامل الصلاحيات وإدارة الحسابات وسجل التعديلات.</p><p><strong>الناشر:</strong> يجهز المحتوى وينشره؛ بعد النشر يقدم طلب تصحيح نص أو استبدال مرفق.</p><p class="mb-0"><strong>المدقق:</strong> يراجع المحتوى ويعدله وينشره، ويقبل طلبات التعديل أو يرفضها مع ذكر السبب. إدارة الحسابات والإعدادات العامة للمدير.</p></div>
<button class="btn btn-primary">حفظ المستخدم</button>
</form></div></div>

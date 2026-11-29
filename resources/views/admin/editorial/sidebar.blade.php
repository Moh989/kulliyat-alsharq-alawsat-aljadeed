@foreach(['admin_editorial'=>['fa-clipboard-check','مركز النشر والمراجعة'],'admin_post_show'=>['fa-newspaper','الأخبار والإعلانات'],'admin_dynamicPages_show'=>['fa-copy','الصفحات الديناميكية'],'admin_ministry_resources'=>['fa-folder-open','المحتوى المؤسسي'],'admin_editorial_requests'=>['fa-inbox',\App\Support\Editorial::reviewer()?'طلبات الناشرين':'طلباتي ونتائجها']] as $key=>$item)<li><a class="nav-link" href="{{ route($key) }}"><i class="fas {{ $item[0] }}"></i><span>{{ $item[1] }}</span></a></li>@endforeach
@if(\App\Support\Editorial::reviewer())
<li><a class="nav-link" href="{{ route('admin_content_home') }}"><i class="fas fa-home"></i><span>نصوص الصفحة الرئيسية</span></a></li>
<li><a class="nav-link" href="{{ route('admin_content_contact') }}"><i class="fas fa-address-book"></i><span>الاتصال والفوتر</span></a></li>
<li><a class="nav-link" href="{{ route('admin_editorial_revisions') }}"><i class="fas fa-history"></i><span>عرض التعديلات</span></a></li>
@foreach(['admin_depart_show'=>'محتوى الأقسام','admin_video_show'=>'مكتبة الفيديو','admin_album_show'=>'ألبومات الصور','admin_photo_show'=>'الصور','admin_top_student_show'=>'الطلبة الأوائل','admin_graduate_show'=>'الخريجون','admin_faq_show'=>'الأسئلة الشائعة'] as $key=>$label)<li><a class="nav-link" href="{{ route($key) }}"><i class="fas fa-edit"></i><span>{{ $label }}</span></a></li>@endforeach
@endif

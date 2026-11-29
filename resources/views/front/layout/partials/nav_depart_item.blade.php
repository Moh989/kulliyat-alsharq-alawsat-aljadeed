@php $hasChildren = $depart->childrenRecursive->isNotEmpty(); @endphp
<li>
    @if($hasChildren)<details><summary>{{ $isEnglish ? ($depart->depart_title_en ?: $depart->depart_title) : $depart->depart_title }}</summary><ul>
        <li><a href="{{ route('departs',$depart->id) }}">{{ $isEnglish ? 'Department overview' : 'عن القسم' }}</a></li>
        @foreach($depart->childrenRecursive as $child)@include('front.layout.partials.nav_depart_item',['depart'=>$child])@endforeach
    </ul></details>
    @else<a href="{{ route('departs',$depart->id) }}" @if(request()->is('departs/'.$depart->id)) aria-current="page" @endif>{{ $isEnglish ? ($depart->depart_title_en ?: $depart->depart_title) : $depart->depart_title }}</a>@endif
</li>

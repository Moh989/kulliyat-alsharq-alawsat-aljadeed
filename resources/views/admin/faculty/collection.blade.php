<div data-faculty-collection="{{ $group }}"><div data-faculty-rows>@foreach(is_array($rows)?$rows:[] as $index=>$row)@include('admin.faculty.rows')@endforeach</div>
<p class="text-muted" data-faculty-empty @if(count(is_array($rows)?$rows:[])) hidden @endif>لا توجد عناصر مضافة.</p>
<button type="button" class="btn btn-outline-primary" data-faculty-add>{{ $label }}</button>
<template data-faculty-template>@include('admin.faculty.rows',['index'=>'__INDEX__','row'=>[]])</template></div>

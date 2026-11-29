@extends('admin.layout.app')
@section('heading', 'إضافة خبر')
@section('button')<a class="btn btn-primary" href="{{ route('admin_post_show') }}">عرض الأخبار</a>@endsection
@section('main_content')
@include('admin.posts.form')
@endsection

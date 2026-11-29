@extends('admin.layout.app')
@section('heading', 'إضافة مستخدم')
@section('button')<a class="btn btn-primary" href="{{ route('admin_user_show') }}">عرض المستخدمين</a>@endsection
@section('main_content')
@include('admin.users.form')
@endsection

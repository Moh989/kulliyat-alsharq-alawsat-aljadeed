@extends('admin.layout.app')
@section('heading','إضافة صفحة جديدة')
@section('button')
<a href="{{ route('admin_dynamicPages_show') }}" class="btn btn-primary">عرض الصفحات الديناميكية</a>
@endsection
@section('main_content')
@include('admin.dynamicPages.form')
<script src="{{ asset('meuc-design/page-placement.js') }}?v=20261126" defer></script>
@endsection

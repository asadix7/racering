@extends('frontend.layouts.master')
@section('title','وبلاگ')
@section('content')
    @include('frontend.partials.blog-archive', [
        'pageTitle'  => request()->filled('s') ? 'نتایج جستجو' : 'آخرین مطالب',
        'activeAll'  => true,
    ])
@endsection

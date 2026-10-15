@extends('frontend.layouts.master')
@section('title','وبلاگ')
@section('content')
    @include('frontend.partials.blog-archive', [
        'pageTitle' => request()->filled('s') ? 'نتایج جستجو' : 'مقالات',
        'pageLabel' => request()->filled('s') ? null : 'دسته بندی',
    ])
@endsection

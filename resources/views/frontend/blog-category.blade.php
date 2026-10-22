@extends('frontend.layouts.master')
@section('title',"بلاگ | {$currentCategory->name}")
@section('content')
    @include('frontend.partials.blog-archive', [
        'pageTitle'        => $currentCategory->name,
        'pageLabel'        => 'دسته بندی',
        'pageDescription'  => \Illuminate\Support\Str::limit(trim(strip_tags((string) $currentCategory->description)), 300),
        'activeCategoryId' => $currentCategory->id,
    ])
@endsection

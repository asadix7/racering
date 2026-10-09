@extends('frontend.layouts.master')
@section('title',"بلاگ | {$currentCategory->name}")
@section('content')
    @include('frontend.partials.blog-archive', [
        'pageTitle'        => $currentCategory->name,
        'activeCategoryId' => $currentCategory->id,
    ])
@endsection

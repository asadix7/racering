@extends('frontend.layouts.master')
@section('title',"بلاگ | {$slug}")
@section('content')
    @include('frontend.partials.blog-archive', [
        'pageTitle' => $slug,
        'pageLabel' => 'برچسب',
    ])
@endsection

@extends('frontend.dashboard.layouts.master')
@section('title','ایجاد مسابقه جدید')
@section('head')

@endsection
@section('content')


    <div class="create-match-body">
        <div class="create-match-body__header">
            <h4 class="create-match-body__header-text">ساخت مسابقه</h4>
            <hr>
        </div>
        <div class="create-match-body__form d-flex" style="justify-content: space-evenly;">

            @foreach($types as $type)
                <a class="bg-success text-white p-2 font-weight-bold" style="border-radius: 5px" href="{{ route($type->routeName,['type'=>$type->name]) }}"> مسابقات {{$type->title}}  </a>

            @endforeach



         </div>
    </div>
@endsection


@section('script')

    @include('frontend.layouts.alerts')

@endsection


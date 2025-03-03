@extends('frontend.layouts.master')
@section('title',$page->title)
@section('content')
    <section class="about-us">
        <div data-tabindex="page">
            <div class="about-us__title">
                <div class="container">
                    <div class="about-us__title-right">
                        <h1>{{$page->title}}</h1>
                        <div class="tab-title about-us__tab-title">
                            @foreach($sections as $id => $section)
                            <div data-tab="tab{{$id}}" data-parent="page" class="about-us__tab-ttl {{$id == 0?'active':''}}">
                                {{$section['title']}}
                            </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="about-us__title-left d-none d-md-flex">
                        @if($importantPages->count() > 0)
                            <h2>دیگر صفحات مهم</h2>
                            <ul>
                                @foreach($importantPages->take(3) as $pPage)
                                    <li>
                                        <a href="{{$pPage->url()}}" title="{{$pPage->title}}">{{$pPage->title}}</a>
                                    </li>
                                @endforeach
                                @if($importantPages->count() > 3)
                                    <li class="guid">
                                        <a><i class="icon-points"></i></a>
                                        <ul>
                                            @foreach($importantPages->skip(3) as $pPage)
                                                <li>
                                                    <a href="{{$pPage->url()}}" title="{{$pPage->title}}">{{$pPage->title}}</a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </li>
                                @endif
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
            <div class="container">
                <div class="about-us__content">
                    <div class="tab-content about-us__tab-content">
                        @foreach($sections as $id => $section)
                            <div data-tabc="tab{{$id}}" data-parent="page" class="about-us__tab-cntn">
                                {!! doShortCodes($section['content']) !!}
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
</section>
@endsection

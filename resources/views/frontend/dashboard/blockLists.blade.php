@extends('frontend.dashboard.layouts.master')
@section('title','بلاک لیست')
@section('content')
    <div class="history-game-body">
        <div class="history-game-body__header tickets-body__header-left">
            <h4 class="header__text">بلاک لیست من</h4>
        </div>

            @foreach($lists as $blockUser)
                <div class="col-md-3 col-6">
                    <div class="rankings-game-item">
                        <span class="rankings-game-item__like toggleFollowEvent active" data-type="User" data-id="16"><i class="icon-heart1"></i></span>
                        <div class="rankings-game-item__pic">
                            <a href="{{ route('users.profile',$blockUser->username) }}">
                                <img src="{{ $blockUser->avatar()}}" alt="{{ $blockUser->displayName }}" onerror="this.src='/assets/img/default.jpg'">
                            </a>
                        </div>
                        <div class="rankings-game-item__title">
                            <a href="{{ route('users.profile',$blockUser->username) }}">{{ $blockUser->displayName }}</a>
                            <a href="{{ route('users.profile',$blockUser->username) }}">{{ $blockUser->username}}@</a>
                        </div>
                       <div class="rankings-game-item__more">
                            <a href="{{ route('users.profile',$blockUser->username) }}">مشاهده پروفایل</a>
                            <a href="{{ route('unblock.user',$blockUser->id) }}">آنبلاک</a>
                        </div>
                    </div>
                </div>


                </div>
            @endforeach
        </div>

    </div>
@endsection




@if($medals->isNotEmpty())

    <div data-tabc="apps-b1" data-parent="popular">
        @if($medals->isNotEmpty())
            <div class="row p24">
                @foreach($medals->take(3) as $key=>$medal)
                    <div class="{{$key>0 ? 'col-lg-12' : 'col-lg-13'}} col-xl-8 col-xs-22">
                        <div class="results_beraket">
                            <div class="results_beraket__top">
                                <div class="results_beraket__top-right">
                                    <h2 style="flex-wrap: wrap">{{$medal->participant->displayName()}}

                                        <em><a href="{{$medal->participant->user->url()}}">{{$medal->participant->participant->username()}}</a></em>
                                        <div class="w-100" style="margin-left: 3px;display: flex;flex-wrap: wrap;font-size: 13px;color: grey;">
                                            <p style="margin-left: 3px;font-weight:bold;/*! font-size: 20px */">(به رتبه
                                            </p><p style="margin-left: 3px;color: red;display: inline;/*! font-size: 20px */">{{$medal->participant->placement()}}</p><p style="/*! font-size: 20px */">     دست یافت)</p></div>
                                    </h2>

                                    <span>
                                        <ins>{{$medal->participant->countWins()}}</ins>
                                        برد
                                    </span>
                                    <span>
                                        <ins>{{$medal->participant->countLoses()}}</ins>
                                        باخت
                                    </span>
                                    <span>
                                        <ins>{{$medal->participant->countDraws()}}</ins>
                                        تساوی
                                    </span>
                                </div>
                                <div class="results_beraket__top-left">
                                    <div class="profile__img">
                                        <figure>
                                            <img src="{{$medal->participant->participant->avatar()}}" alt="{{$medal->participant->displayName()}}"  onerror="this.src='/assets/img/default.jpg'">
                                        </figure>
                                        <span class="profile__img-rate icon-rank-back2 rate-{{$medal->participant->placement}}">
                                            <span class="rate__icon icon-rank-front">
                                                <span class="rate__number rate__number--one"><em>{{$medal->participant->placement}}</em></span>
                                            </span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="results_beraket__buttom">
                                @if($medal->participant->participant->getMorphClass() == 'User')
                                    <div class="results_beraket__buttom-right">
                                        <button class="i-follow toggleFollowEvent {{has_like($medal->participant->participant,'active')}}" data-type="{{$medal->participant->participant->getMorphClass()}}" data-id="{{$medal->participant->participant->id}}" type="button">
                                            @if(has_like($medal->participant->participant,'active'))
                                                <i class="icon-heart"></i>
                                                دنبال شده
                                            @else
                                                <i class="icon-heart1"></i>
                                                دنبال میکنم
                                            @endif

                                        </button>
                                        <a class="send-mass" href="{{$medal->participant->participant->chatUrl()}}" title="{{$medal->participant->displayName()}}">
                                            <i class="icon-message2"></i>
                                            ارسال پیام
                                        </a>
                                    </div>
                                @else
                                    <div class="results_beraket__buttom-right hidden">
                                        <button class="i-follow" type="button" disabled>
                                            @if(has_like($medal->participant->participant,'active'))
                                                <i class="icon-heart"></i>
                                                دنبال شده
                                            @else
                                                <i class="icon-heart1"></i>
                                                دنبال میکنم
                                            @endif

                                        </button>
                                        <button class="send-mass" type="button" disabled>
                                            <i class="icon-message2"></i>
                                            ارسال پیام
                                        </button>
                                    </div>
                                @endif
                                <div class="results_beraket__buttom-left">
                                    <ins>{{$medal->participant->getUserAchievementScore()}}  </ins>
                                    <ins>
                                        @isset($awards)
                                            @isset($awards->all()[$key])
                                            {{number_format($awards->all()[$key]["amount"])}}
                                            @else
                                                -
                                            @endisset
                                        @else
                                            _
                                        @endisset

                                    </ins>

                                    <div class="results_beraket__buttom-first-one">
                                        <span>جایزه <em>تومان</em></span>
                                        <span></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
        @if($medals->count() > 3)
            @foreach($medals as $medal)
                <div class="fourth-results-onwards">
                                        <span class="fourth-results-onwards__number">
                                            {{$medal->participant->placement()}}
                                        </span>
                    <div class="fourth-results-onwards__winner-info">
                        <div class="fourth-results-onwards__winner-info-right">
                            <img src="{{$medal->participant->participant->avatar()}}"  onerror="this.src='/assets/img/default.jpg'">
                            <div class="results_beraket__top-right results_beraket__top-right--winner-name">
                                <h2>{{$medal->participant->displayName()}}
                                    <em>{{$medal->participant->participant->username()}}</em>
                                </h2>
                                <span>
                                                        <ins>{{$medal->participant->countWins()}}</ins>
                                                        برد
                                                    </span>
                                <span>
                                                        <ins>{{$medal->participant->countLoses()}}</ins>
                                                        باخت
                                                    </span>
                                <span>
                                                        <ins>{{$medal->participant->countDraws()}}</ins>
                                                        تساوی
                                                    </span>
                            </div>
                        </div>
                        <div class="fourth-results-onwards__winner-info-left">
                            @if($medal->participant->participant->getMorphClass() == 'User')
                                <div class="results_beraket__buttom-right">
                                    <button class="i-follow toggleFollowEvent {{has_like($medal->participant->participant,'active')}}" data-type="{{$medal->participant->participant->getMorphClass()}}" data-id="{{$medal->participant->participant->id}}" type="button">
                                        @if(has_like($medal->participant->participant,'active'))
                                            <i class="icon-heart"></i>
                                            دنبال شده
                                        @else
                                            <i class="icon-heart1"></i>
                                            دنبال میکنم
                                        @endif

                                    </button>
                                    <a class="send-mass" href="{{$medal->participant->participant->chatUrl()}}" title="{{$medal->participant->displayName()}}">
                                        <i class="icon-message2"></i>
                                        ارسال پیام
                                    </a>
                                </div>
                            @else
                                <div class="results_beraket__buttom-right hidden">
                                    <button class="i-follow" type="button" disabled>
                                        @if(has_like($medal->participant->participant,'active'))
                                            <i class="icon-heart"></i>
                                            دنبال شده
                                        @else
                                            <i class="icon-heart1"></i>
                                            دنبال میکنم
                                        @endif

                                    </button>
                                    <button class="send-mass" type="button" disabled>
                                        <i class="icon-message2"></i>
                                        ارسال پیام
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        @endif
        <div class="see-full-results">
            <span onclick="$('.tab-title-berakrt[data-tab=rankingTab]').click()" class="see-full-results__text">لیست جوایز
               <i class="icon-arr-l-no-d1"></i>
            </span>
            @if($medals->isNotEmpty())
                <em>
                  {{--  تعداد برنده ها--}}
                    <ins class="see-full-results__winner-number">{{--{{$medal->count()}}--}}</ins>
                </em>
            @else
                <em></em>
            @endif
        </div>
    </div>

@else

    <div data-tabc="apps-b1" data-parent="popular">
        @if($awards->isNotEmpty())
            <div class="row p24">
                @foreach($awards->all() as $key => $award)

                    <div class="col-md-15 col-xl-8 col-xs-22">
                        <div class="results_beraket">
                            <div class="results_beraket__top">
                                <div class="results_beraket__top-right">
                                    <h2>{{$award["name"]}}
                                        <em></em>
                                    </h2>
                                    <span>
                                        <ins>-</ins>
                                        برد
                                    </span>
                                    <span>
                                        <ins>-</ins>
                                        باخت
                                    </span>
                                    <span>
                                        <ins>-</ins>
                                         تساوی
                                     </span>
                                </div>
                                <div class="results_beraket__top-left">
                                    <div class="profile__img">
                                        <figure>
                                            <img src="" >
                                        </figure>
                                        <span class="profile__img-rate icon-rank-back2 rate-{{$key+1}} ">
                                            <span class="rate__icon icon-rank-front">
                                                <span class="rate__number rate__number--one "><em>نفر {{ number2string($key+1) }}</em></span>
                                            </span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="results_beraket__buttom">
                                <div class="results_beraket__buttom-right hidden">
                                    <button class="i-follow" type="button" disabled>
                                            <i class="icon-heart1"></i>
                                            دنبال میکنم
                                    </button>
                                    <button class="send-mass" type="button" disabled>
                                        <i class="icon-message2"></i>
                                        ارسال پیام
                                    </button>
                                </div>
                                <div class="results_beraket__buttom-left">
                                    <ins>{{number_format($award["amount"])}} </ins>
                                    <div class="results_beraket__buttom-first-one">
                                        <span>جایزه <em>تومان</em></span>
                                        <span></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                @endforeach
            </div>
        @endif
    </div>

@endif





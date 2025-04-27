<div class="hamburger-menu">
    <button class="hamburger-toggle" aria-label="Toggle Menu">
        <span></span>
        <span></span>
        <span></span>
    </button>
<div class="right-sidebar tab-title">
    <div class="right-sidebar__profile">
        <div class="profile-top">
            <div class="profile-top__img">
                <div class="profile-top__img-container">
                    <img src="{{$user->avatar('xs')}}"    onerror="this.src='/assets/img/default.jpg'" alt="{{$user->displayName(false)}}">
                </div>
                <div class="profile-top__img-wave"><span class="icon-wave3"></span></div>
            </div>
            <div class="profile-top__info">
                <div class="profile-top__info-name">
                    <p>{{$user->displayName(true)}}</p>
                    <a href="{{route('dashboard.notifications')}}" class="profile-top__info-name-notification">
                        @if(($count = $user->getUnreadNotifications()->count()) > 0)
                            <span class="profile-top__info-name-num">{{$count}}</span>
                        @endif
                        <span class="profile-top__info-name-icon icon-notification"></span>
                    </a>
                </div>
                <div class="profile-top__info-rate">
                    <span class="profile-top__info-rate-title">رتبه من</span>
                    <div>
                        <span class="profile-top__info-rate-number">{{$user->placement()}}</span>
                        <span class="profile-top__info-rate-icon icon-chart"></span>
                    </div>
                </div>
                <div class="profile-top__info-id">
                    <span>آی دی من</span><a href="{{$user->url()}}">{{$user->username}} @</a>
                </div>
            </div>
        </div>
        <div class="profile-bottom">
            <div class="profile-bottom__status"><span class="profile-bottom__status-icon icon-message2"></span><span
                    class="profile-bottom__status-text">استاتوس من</span></div>
            <div class="profile-bottom__bio"><p style="overflow: auto"> {{$user->status()}}</p></div>
            <div class="profile-bottom__edit">
                <a><span class="icon-pen-border-square"></span><em>ویرایش</em></a>
                <hr>
            </div>
        </div>
    </div>
    <div class="right-sidebar__create-match">
        <a href="{{route('dashboard.competitions.create')}}" class="right-sidebar__create-match-link">
            <span class="right-sidebar__create-match-icon icon-cup"></span>
            <span class="right-sidebar__create-match-text">ایجاد مسابقه</span>
            <span class="right-sidebar__create-match-arrow icon-arr-l-no-l"></span>
        </a>
    </div>
        <a href="{{route('dashboard.wallet')}}" class="right-sidebar__wallet">
            <div class="right-sidebar__wallet-link">
                <span class="right-sidebar__wallet-icon icon-cart"></span>
                <span class="right-sidebar__wallet-text">کیف پول</span>
                <span class="right-sidebar__wallet-value-text">{{number_format($user->wallet)}}</span>
                <span class="right-sidebar__wallet-value-unit">تومان</span>
            </div>
            <div class="right-sidebar__wallet-link">
                <span class="right-sidebar__wallet-icon icon-cart"></span>
                <span class="right-sidebar__wallet-text">کیف پول هدیه </span>
                <span class="right-sidebar__wallet-value-text">{{number_format($user->getGiftWallet())}}</span>
                <span class="right-sidebar__wallet-value-unit">تومان</span>
            </div>
        </a>
    <div class="right-sidebar__nav">
        <ul class="right-sidebar__nav-list">
            <li class="right-sidebar__nav-list-item">
                <a href="{{route('users.profile',auth()->user()->username ?? "")}}" class="right-sidebar__nav-list-item-link">

                    <i class="icon-user1"></i>
                    <span class="right-sidebar__nav-list-item-link-text">پروفایل من</span>
                    <span class="right-sidebar__nav-list-item-link-arrow icon-arr-l-no-l"></span>
                </a>
            </li>
            <li class="right-sidebar__nav-list-item">
                    <a href="{{route('dashboard')}}" class="right-sidebar__nav-list-item-link">
                        <span class="right-sidebar__nav-list-item-link-icon icon-windows"></span>
                        <span class="right-sidebar__nav-list-item-link-text">پیشخوان</span>
                        <span class="right-sidebar__nav-list-item-link-arrow icon-arr-l-no-l"></span>
                    </a>
            </li>
            <li class="right-sidebar__nav-list-item">
                    <a href="{{route('dashboard.competitions.plays')}}" class="right-sidebar__nav-list-item-link">
                        <span class="right-sidebar__nav-list-item-link-icon icon-chart"></span>
                        <span class="right-sidebar__nav-list-item-link-text">لیست تورنومنت ها</span>
                        <span class="right-sidebar__nav-list-item-link-arrow icon-arr-l-no-l"></span>
                    </a>
            </li>
            <li class="right-sidebar__nav-list-item">
                    <a href="{{route('dashboard.competitions')}}" class="right-sidebar__nav-list-item-link">
                        <span class="right-sidebar__nav-list-item-link-icon icon-back-to-prev-head"></span>
                        <span class="right-sidebar__nav-list-item-link-text">مسابقات ایجاد شده توسط من</span>
                        <span class="right-sidebar__nav-list-item-link-arrow icon-arr-l-no-l"></span>
                    </a>
            </li>

            @if(auth()?->user()?->isVIP())

                <li class="right-sidebar__nav-list-item">
                    <a href="{{route('dashboard.competitionCoupon.list')}}" class="right-sidebar__nav-list-item-link">
                        <span class="right-sidebar__nav-list-item-link-icon icon-back-to-prev-head"></span>
                        <span class="right-sidebar__nav-list-item-link-text">  کد تخفیف برای شرکت کنندگان</span>

                    </a>
                </li>

            @endif


            <li class="right-sidebar__nav-list-item">
                <a href="{{route('dashboard.banUsers')}}" class="right-sidebar__nav-list-item-link">
                    <span class="right-sidebar__nav-list-item-link-icon icon-heart1"></span>
                    <span class="right-sidebar__nav-list-item-link-text">لیست محروم ها </span>
                    <span class="right-sidebar__nav-list-item-link-arrow icon-arr-l-no-l"></span>
                </a>
            </li>


            <li class="right-sidebar__nav-list-item">
                    <a href="{{route('dashboard.matches')}}" class="right-sidebar__nav-list-item-link">
                        <span class="right-sidebar__nav-list-item-link-icon icon-back-to-prev-head"></span>
                        <span class="right-sidebar__nav-list-item-link-text">برنامه بازی های من</span>
                        <span class="right-sidebar__nav-list-item-link-arrow icon-arr-l-no-l"></span>
                    </a>
            </li>
            <li class="right-sidebar__nav-list-item">
                <a href="{{route('dashboard.complaints')}}" class="right-sidebar__nav-list-item-link">
                    <span class="right-sidebar__nav-list-item-link-icon icon-back-to-prev-head"></span>
                    <span class="right-sidebar__nav-list-item-link-text"> اعتراضات</span>
                    <div class="right-sidebar__nav-list-item-link-unread">
                        <span class="right-sidebar__nav-list-item-link-unread-value">{{$unreadComplaintCount ?? 0}}</span>
                    </div>
                </a>
            </li>

            <li class="right-sidebar__nav-list-item">
                    <a href="{{route('dashboard.awards')}}" class="right-sidebar__nav-list-item-link">
                        <span class="right-sidebar__nav-list-item-link-icon icon-star"></span>
                        <span class="right-sidebar__nav-list-item-link-text">جوایز من</span>
                        <span class="right-sidebar__nav-list-item-link-arrow icon-arr-l-no-l"></span>
                    </a>
            </li>
            <li class="right-sidebar__nav-list-item">
                    <a href="{{route('dashboard.competitions.followings')}}" class="right-sidebar__nav-list-item-link">
                        <span class="right-sidebar__nav-list-item-link-icon icon-heart1"></span>
                        <span class="right-sidebar__nav-list-item-link-text">مسابقات دنبال شده</span>
                        <span class="right-sidebar__nav-list-item-link-arrow icon-arr-l-no-l"></span>
                    </a>
            </li>

            <li class="right-sidebar__nav-list-item">
                <a href="{{route('dashboard.blogs.followings')}}" class="right-sidebar__nav-list-item-link">
                    <span class="right-sidebar__nav-list-item-link-icon icon-heart1"></span>
                    <span class="right-sidebar__nav-list-item-link-text">پست های ذخیره شده</span>
                    <span class="right-sidebar__nav-list-item-link-arrow icon-arr-l-no-l"></span>
                </a>
            </li>
            <li class="right-sidebar__nav-list-item">
                <a href="{{route('dashboard.followings')}}" class="right-sidebar__nav-list-item-link">
                    <span class="right-sidebar__nav-list-item-link-icon icon-user1"></span>
                    <span class="right-sidebar__nav-list-item-link-text">دوستان من </span>
                    <span class="right-sidebar__nav-list-item-link-arrow icon-arr-l-no-l"></span>
                </a>
            </li>
            <li class="right-sidebar__nav-list-item">
                <a href="{{route('dashboard.payments')}}"
                   class="right-sidebar__nav-list-item-link">
                    <span class="right-sidebar__nav-list-item-link-icon icon-paper"></span>
                    <span class="right-sidebar__nav-list-item-link-text">سوابق مالی من</span>
                    <span class="right-sidebar__nav-list-item-link-arrow icon-arr-l-no-l"></span>
                </a>
            </li>
            <li class="right-sidebar__nav-list-item">
                    <a href="{{route('dashboard.notifications')}}" class="right-sidebar__nav-list-item-link">
                        <span class="right-sidebar__nav-list-item-link-icon icon-message2"></span>
                        <span class="right-sidebar__nav-list-item-link-text">اعلانات</span>
                        @if(($count = $user->unreadNotifications()->whereIn('type',config('app.dashboard.notificationTypes'))->count()) > 0)
                            <div class="right-sidebar__nav-list-item-link-unread">
                                <span class="right-sidebar__nav-list-item-link-unread-value">{{$count}}</span>
                            </div>
                        @endif
                        <span class="right-sidebar__nav-list-item-link-arrow icon-arr-l-no-l"></span>
                    </a>
            </li>
            <li class="right-sidebar__nav-list-item">
                <a href="{{route('chats')}}" class="right-sidebar__nav-list-item-link">
                    <span class="right-sidebar__nav-list-item-link-icon icon-message2"></span>
                    <span class="right-sidebar__nav-list-item-link-text">چت</span>
                        <div class="right-sidebar__nav-list-item-link-unread">
                            <span class="right-sidebar__nav-list-item-link-unread-value">{{$unreadMessageCount ?? 0}}</span>
                        </div>
                    <span class="right-sidebar__nav-list-item-link-arrow icon-arr-l-no-l"></span>
                </a>
            </li>


            <li class="right-sidebar__nav-list-item">
                    <a href="{{route('dashboard.tickets')}}" class="right-sidebar__nav-list-item-link">
                        <span class="right-sidebar__nav-list-item-link-icon icon-help"></span>
                        <span class="right-sidebar__nav-list-item-link-text">پشتیبانی</span>
                        <div class="right-sidebar__nav-list-item-link-unread">
                            <span class="right-sidebar__nav-list-item-link-unread-value"></span>
                        </div>
                        <span class="right-sidebar__nav-list-item-link-arrow icon-arr-l-no-l"></span>
                    </a>
            </li>
            <li class="right-sidebar__nav-list-item">
                    <a href="{{route('dashboard.settings')}}" class="right-sidebar__nav-list-item-link">
                        <span class="right-sidebar__nav-list-item-link-icon icon-setting"></span>
                        <span class="right-sidebar__nav-list-item-link-text">تنظیمات حساب کاربری</span>
                        <div class="right-sidebar__nav-list-item-link-unread">
                            <span class="right-sidebar__nav-list-item-link-unread-value"></span>
                        </div>
                        <span class="right-sidebar__nav-list-item-link-arrow icon-arr-l-no-l"></span>
                    </a>
            </li>

            <li class="right-sidebar__nav-list-item">
                <a href="{{route('dashboard.block.list')}}" class="right-sidebar__nav-list-item-link">
                    <span class="right-sidebar__nav-list-item-link-icon icon-setting"></span>
                    <span class="right-sidebar__nav-list-item-link-text">بلاک لیست</span>
                    <div class="right-sidebar__nav-list-item-link-unread">
                        <span class="right-sidebar__nav-list-item-link-unread-value"></span>
                    </div>
                    <span class="right-sidebar__nav-list-item-link-arrow icon-arr-l-no-l"></span>
                </a>
            </li>

            <li class="right-sidebar__nav-list-item">
                <a href="{{route('dashboard.logout')}}" class="right-sidebar__nav-list-item-link">
                    <span class="right-sidebar__nav-list-item-link-icon icon-logout"></span>
                    <span class="right-sidebar__nav-list-item-link-text">خروج از حساب کاربری</span>
                    <span class="right-sidebar__nav-list-item-link-arrow icon-arr-l-no-l"></span>
                </a>
            </li>
        </ul>
    </div>
        <a href="{{route('dashboard.pro')}}" class="right-sidebar__pro">
            <span class="right-sidebar__pro-text">ارتقا حساب کاربری به پیشرفته</span>
            <span class="right-sidebar__pro-icon icon-pro"></span>
        </a>
</div>
</div>
<script>
    $(document).ready(function() {
        var $toggleButton = $('.hamburger-toggle');
        var $sidebar = $('.right-sidebar');
        var $menuWrapper = $('.hamburger-menu');

        if (!$toggleButton.length || !$sidebar.length || !$menuWrapper.length) {
            console.error('Hamburger menu elements not found');
            return;
        }

        $toggleButton.on('click', function() {
            console.log('Hamburger clicked'); // Debug for Opera
            $sidebar.toggleClass('is-open');
            $toggleButton.toggleClass('is-active');
            $menuWrapper.toggleClass('is-open');
            $('body').css('overflow', $sidebar.hasClass('is-open') ? 'hidden' : '');
        });

        $menuWrapper.on('click', function(event) {
            if ($(event.target).is($menuWrapper)) {
                console.log('Overlay clicked'); // Debug for Opera
                $sidebar.removeClass('is-open');
                $toggleButton.removeClass('is-active');
                $menuWrapper.removeClass('is-open');
                $('body').css('overflow', '');
            }
        });
    });
</script>
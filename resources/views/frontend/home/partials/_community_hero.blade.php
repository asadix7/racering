<section class="gamer-community-hero d-none d-xl-block" aria-label="جامعه گیمرها">

    <div class="gch-bg-gradient" aria-hidden="true"></div>
    <div class="gch-bg-pattern" aria-hidden="true"></div>
    <div class="gch-bg-overlay" aria-hidden="true"></div>

    <div class="gch-heading">
    <div class="gch-right-col">
        <h1 class="gch-title">نبض بازی، در قلب جامعه گیمرها</h1>
        <p class="gch-sub">اینجا فقط یک پلتفرم نیست؛ پاتوق اختصاصی شماست.</p>
        <p class="gch-body">لحظات نابتان را به اشتراک بگذارید، با رقبای قدیمی گپ بزنید و از آخرین پیروزی‌های دنیای گیم باخبر شوید. از کری‌خوانی‌های دوستانه تا اعلام قهرمانی‌های بزرگ تورنمنت‌ها، همه چیز در «فید» شما زنده است.</p>
        <a href="{{ route('competitions') }}" class="gch-cta-btn">
            ورود به دنیای گیمرها
            <img src="{{ asset('assets/img/community-hero/icon-arrow-left.svg') }}" alt="" width="24" height="24">
        </a>
    </div>

    <div class="gch-left-col">
        <div class="gch-stack">
            <div class="gch-track">

            <div class="gch-scard gch-voice" id="gchVoiceCard">
                <div class="gch-voice-header">
                    <div class="gch-avatar-wrap">
                        <img src="{{ asset('assets/img/community-hero/avatar-samira.png') }}" alt="سمیرا رضایی" class="gch-avatar-photo">
                    </div>
                    <div class="gch-voice-meta">
                        <div class="gch-voice-name">سمیرا رضایی</div>
                        <div class="gch-voice-label">توضیح قوانین مسابقه در قالب ویس</div>
                    </div>

                </div>
                <div class="gch-player-row">
                    <div class="gch-waveform" id="gchWaveform"></div>
                    <div class="gch-play-btn">
                        <img src="{{ asset('assets/img/play-circle-bold.svg') }}" alt="پخش" width="24" height="24">
                    </div>
                </div>
            </div>

            <div class="gch-scard gch-news" id="gchNewsCard">
                <div class="gch-news-row">
                    <div style="flex:1">
                        <div class="gch-news-text text-center">تیم عقاب قهرمان تورنومنت فوتسال شرق تهران شد.</div>
                        <div class="gch-news-visual">
                            <img class="gch-news-confetti" src="{{ asset('assets/img/community-hero/confetti.svg') }}" alt="" aria-hidden="true">
                            <img class="gch-news-trophy" src="{{ asset('assets/img/community-hero/trophy.png') }}" alt="جام قهرمانی">
                        </div>
                    </div>
                </div>
            </div>

            <div class="gch-scard gch-repost" id="gchRepostCard">
                <div class="gch-repost-header">
                    <img src="{{ asset('assets/img/community-hero/icon-repeat.svg') }}" alt="" width="20" height="20">
                    <span>بازنشر توسط محمد علیمردانی</span>
                </div>
                <p class="gch-repost-caption">تبریک به تیم عقاب ❤️</p>
                <div class="gch-repost-inner">
                    <div class="gch-voice-header" style="margin-bottom:8px">
                        <div class="gch-avatar-wrap">
                            <img src="{{ asset('assets/img/community-hero/avatar-gamer.png') }}" alt="محمدرضا" class="gch-avatar-photo">
                        </div>
                        <div class="gch-voice-meta">
                            <div class="gch-voice-name">محمدرضا gamer</div>
                        </div>

                    </div>
                    <p class="gch-repost-inner-text">شب عالی ای بود در کنار بهترین تیم ها</p>
                    <div class="gch-repost-photo-wrap">
                        <img src="{{ asset('assets/img/community-hero/match-photo.png') }}" alt="عکس مسابقه" class="gch-repost-photo-img">
                    </div>
                </div>
                <div class="gch-repost-divider"></div>
                <div class="gch-repost-actions">
                    <div class="gch-action-item">
                        <img src="{{ asset('assets/img/community-hero/icon-like.svg') }}" alt="" width="20" height="20">
                        <span>۶۳</span>
                    </div>
                    <div class="gch-action-item">
                        <img src="{{ asset('assets/img/community-hero/icon-repeat.svg') }}" alt="" width="20" height="20">
                        <span>6</span>
                    </div>
                    <div class="gch-action-item">
                        <img src="{{ asset('assets/img/community-hero/icon-chat.svg') }}" alt="" width="20" height="20">
                        <span>18</span>
                    </div>
                </div>
            </div>

            </div>{{-- /.gch-track --}}
        </div>
    </div>
    </div>{{-- /.gch-heading --}}

</section>

@include('frontend.layouts.script-asset', ['scriptAsset' => 'home-community'])

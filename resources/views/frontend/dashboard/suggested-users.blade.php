@extends('frontend.dashboard.layouts.master')
@section('title','داشبورد')
@section('content')

    <div class="suggested-users-container">
    <div class="section-header d-flex justify-content-start align-items-center mb-4">
        <span class="icon-arr-right" style="cursor: pointer; font-size: 20px;"></span>

        <h2 class="section-title mb-0 mr-1" style="margin-right: 10px">کاربران پیشنهادی</h2>
{{--        <a href="#" class="back-to-prev-btn">--}}
{{--            <span class="icon-arrow-left"></span> </a>--}}
    </div>

    <div class="users-grid">
            @foreach($suggestedUsers as $user)
                <div class="user-suggestion-card">
                    <div class="avatar-wrapper">
                        <img src="{{ $user->avatar() ?? '/assets/img/default.jpg' }}" onerror="this.src='/assets/img/default.jpg'" alt="{{ $user->name }}" class="user-avatar-img">
                    </div>
                    <div class="text-wrapper">
                    <h3 class="user-display-name">{{ $user->displayName(false) }}</h3>

                    <div class="user-badge-tag">
                        @if(count($skills = $user->gameSkills(1)))

                        حرفه‌ای در {{$skills->first()->name}}
                        @endif
                    </div>

                    <div class="user-rank-info">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M5.99998 14.6663H9.99998C13.3333 14.6663 14.6666 13.333 14.6666 9.99967V5.99967C14.6666 2.66634 13.3333 1.33301 9.99998 1.33301H5.99998C2.66665 1.33301 1.33331 2.66634 1.33331 5.99967V9.99967C1.33331 13.333 2.66665 14.6663 5.99998 14.6663Z" stroke="#F7F7F7" stroke-width="0.666667" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M10.3333 12.3337C11.0667 12.3337 11.6667 11.7337 11.6667 11.0003V5.00033C11.6667 4.26699 11.0667 3.66699 10.3333 3.66699C9.6 3.66699 9 4.26699 9 5.00033V11.0003C9 11.7337 9.59333 12.3337 10.3333 12.3337Z" stroke="#F7F7F7" stroke-width="0.666667" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M5.66665 12.333C6.39998 12.333 6.99998 11.733 6.99998 10.9997V8.66634C6.99998 7.93301 6.39998 7.33301 5.66665 7.33301C4.93331 7.33301 4.33331 7.93301 4.33331 8.66634V10.9997C4.33331 11.733 4.92665 12.333 5.66665 12.333Z" stroke="#F7F7F7" stroke-width="0.666667" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        </span> <span class="rank-text">رتبه جهانی: {{ $user->placement() }}</span>
                    </div>
                    </div>
                    <button type="button" class="btn-follow-user">دنبال کردن</button>
                </div>
            @endforeach
    </div>
</div>
@endsection
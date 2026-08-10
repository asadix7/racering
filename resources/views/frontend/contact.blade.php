@extends('frontend.layouts.master')

@section('title', 'تماس ما - آتوریت')

@push('styles')
@endpush

@section('content')
    <header class="container pt-4 mt-4">
        {{--        <div class="d-flex justify-content-start align-items-center gap-2">--}}
        {{--            <a href="#" class="nav-link"><i class="bi bi-house-door-fill"></i></a>--}}
        {{--            <span class="text-muted small">&lsaquo;</span>--}}
        {{--            <a href="#" class="nav-link fw-bold">تماس با ما</a>--}}

        <div class="d-flex justify-content-start align-items-center gap-2">
            <a href="{{ route('home') }}">
                <img src="{{asset('assets/img/home.svg')}}" alt="">
            </a>
            <i class="fa-solid fa-chevron-left mx-1" style="font-size: 10px;color:var(--text-primary)"></i>
            <a href="#" style="color:var(--text-primary);">تماس با ما</a>
            {{--            </div>--}}
        </div>
    </header>
    <section class="contact">

    <div class="bg-blob-left">
        <svg width="100%" height="100%" viewBox="0 0 625 611" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M625 373.5C539.5 486.5 90 572 -60 611C-338.846 611 -441 302.935 -441 152.281C-441 1.62599 2.15417 0 281 0C559.846 0 465 255.251 625 373.5Z" fill="#00B442" fill-opacity="1"/>
        </svg>
    </div>

    <div class="bg-blob-right">
        <svg width="100%" height="100%" viewBox="0 0 541 654" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M1009 283.03C1009 433.685 669.962 654 391.116 654C112.27 654 0 315.435 0 164.781C0 14.1259 440.965 0 719.811 0C998.657 0 1009 132.375 1009 283.03Z" fill="#FDD8E1" fill-opacity="1"/>
        </svg>
    </div>



    <main class="container my-auto d-flex flex-column align-items-center justify-content-center text-center">

        <h1 class="fw-bold display-4 mb-1">تماس با ما</h1>
        <div class="title-accent"></div>

        <p class="text-muted-custom px-3 mb-5" style="max-width: 650px; font-size: 0.95rem; line-height: 1.8;">
            برای دریافت اطلاعات بیشتر، ثبت درخواست یا ارسال پیشنهاد و انتقاد، از راه‌های ارتباطی زیر استفاده کنید. کارشناسان ما در اسرع وقت پاسخگوی شما خواهند بود.
        </p>

        <div class="contact-card p-4 p-md-5 shadow-sm mb-4 text-end">
            <div class="d-flex flex-column gap-4 container-fluid pe-0">

                <div class="contact-item row align-items-center">
                    <div class="col-auto">
                        <img src="{{asset('assets/img/contact/location.svg')}}" alt="">
                    </div>
                    <div class="col text-start ps-0">
                        خیابان ولی‌عصر ، روبه‌روی اداره پست، مجتمع تجاری فرهنگیان ، واحد F40
                    </div>
                </div>

                <div class="contact-item row align-items-center">
                    <div class="col-auto">
                        <img src="{{asset('assets/img/contact/call.svg')}}" alt="">
                    </div>
                    <div class="col text-start ps-0" style="direction: ltr;">
                        09100149100
                    </div>
                </div>

                <div class="contact-item row align-items-center">
                    <div class="col-auto">
                        <img src="{{asset('assets/img/contact/mail.svg')}}" alt="">
                    </div>
                    <div class="col text-start ps-0" style="direction: ltr;">
                        support@Atorit.com
                    </div>
                </div>

            </div>
        </div>

        <a href="{{route('faq')}}" class="btn btn-accent shadow-sm">سوالات متداول</a>
    </main>
    </section>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

@endsection

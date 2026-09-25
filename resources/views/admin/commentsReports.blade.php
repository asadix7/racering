@inject('requestData', 'Illuminate\Http\Request')
@extends('admin.layouts.master')
@section('title','گزارش تخلف')
@section('content')
    <style>
        .comment-filter .active {
            background-color: #fff;
            color: black;
        }
    </style>
    <div class="main-content side-content pt-0 mt-3">
        <div class="container-fluid ">
            <div class="inner-body">
                <div class="page-header comment-filter">
                    <h2 class="main-content-title tx-24 mg-b-5">گزارش تخلف</h2>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                        <li class="breadcrumb-item" aria-current="page">گزارشات</li>
                    </ol>
                </div>
                <div class="row row-sm">
                    <div class="col-sm-12 col-md-12 col-lg-12 col-xl-12 grid-margin">
                        <div class="card">
                            <div class="card-body">
                                <div class="tab-content mt-3" id="nav-tabContent">
                                    <div role="tabpanel">
                                        <div class="row row-sm">
                                            @if($reports->count() > 0)
                                                <ul class="comments">
                                                    @foreach($reports as $report)
                                                        @php
                                                            $reportable     = $report->reportable;
                                                            $reportableType = class_basename($report->reportable_type ?? '');

                                                            if (!$reportable) {
                                                                $commentLink   = '#';
                                                                $title         = 'آیتم حذف شده';
                                                                $content       = 'این آیتم از سیستم حذف شده است';
                                                                $publisherName = '—';
                                                                $publishedAt   = null;
                                                                $typeLabel     = $reportableType;
                                                            } elseif ($reportableType === 'Comment') {
                                                                $commentLink   = $reportable->commentable
                                                                    ? $reportable->commentable->url() . "?did={$reportable->id}&comment={$reportable->id}"
                                                                    : '#';
                                                                $title         = $reportable->title();
                                                                $content       = $reportable->content;
                                                                $publisherName = optional($reportable->user)->UserRealName() ?? '—';
                                                                $publishedAt   = $reportable->created_at;
                                                                $typeLabel     = 'نظر';
                                                            } elseif ($reportableType === 'Tweet') {
                                                                $tweetUser     = $reportable->user;
                                                                $isReply       = !is_null($reportable->parent_id);
                                                                $linkTweetId   = $isReply ? $reportable->parent_id : $reportable->id;
                                                                $commentLink   = route('dashboard.tweets.show', $linkTweetId) . ($isReply ? '#cm-' . $reportable->id : '');
                                                                $title         = $reportable->title ?? ($isReply ? 'کامنت پست' : 'پست');
                                                                $tweetContent  = $reportable->content ?? [];
                                                                if (!empty($tweetContent['text'])) {
                                                                    $content = $tweetContent['text'];
                                                                } elseif (!empty($tweetContent['competition_id'])) {
                                                                    $content = 'اعلان مسابقه (شناسه: ' . $tweetContent['competition_id'] . ')';
                                                                } else {
                                                                    $content = implode(' | ', array_filter(array_values($tweetContent)));
                                                                }
                                                                $publisherName = optional($tweetUser)->UserRealName() ?? '—';
                                                                $publishedAt   = $reportable->created_at;
                                                                $typeLabel     = $isReply ? 'کامنت پست' : 'پست';
                                                            } else {
                                                                $commentLink   = '#';
                                                                $title         = 'نوع ناشناخته';
                                                                $content       = '';
                                                                $publisherName = '—';
                                                                $publishedAt   = null;
                                                                $typeLabel     = $reportableType;
                                                            }

                                                            $reporterName = optional($report->user)->displayName()
                                                                ?? optional($report->user)->fname
                                                                ?? '—';
                                                        @endphp
                                                        <li data-id="{{ $report->id }}">
                                                            <div class="head">
                                                                <span class="title">
                                                                    <a href="{{ $commentLink }}">
                                                                        {{ $title }}
                                                                        <small class="text-muted">({{ $typeLabel }})</small>
                                                                    </a>
                                                                </span>
                                                                <span class="title">کاربر منتشر کننده: {{ $publisherName }}</span>
                                                                @if($publishedAt)
                                                                    <span class="title">تاریخ انتشار: {{ Pdate($publishedAt) }}</span>
                                                                @endif
                                                                <span class="title">گزارش دهنده: {{ $reporterName }}</span>
                                                                <span class="title">تاریخ گزارش: {{ Pdate($report->created_at) }}</span>
                                                                @if($publishedAt)
                                                                    <span class="time">{{ verta($publishedAt)->format('Y-n-j H:i') }}</span>
                                                                @endif
                                                            </div>
                                                            @if($report->message)
                                                                <div class="content" style="background:#fff3cd;border-right:3px solid #ffc107;padding:6px 10px;margin-bottom:6px;border-radius:4px;">
                                                                    <strong>دلیل گزارش:</strong> {{ $report->message }}
                                                                </div>
                                                            @endif
                                                            <div class="content">{{ $content }}</div>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <p class="text-muted">نتیجه ای یافت نشد !</p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                {{$reports->links('admin.layouts.pagination')}}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="request-loader">
        <div class="loader-screen">
            <div class="loader-animation">
                <div class="loader-circle"></div>
            </div>
        </div>
    </div>
@endsection
@section('script')
    <script>
        const token = $('[name=csrf-token]').attr('content');

        function showLoader(){
            $('.request-loader').fadeIn(300);
        }
        function closeLoader(){
            $('.request-loader').fadeOut(300);
        }

        $(document).on('submit','.comments .actions form',function (){
            const form = this;
            event.preventDefault();
            let fd = new FormData(form);
            fd.append('_token', token);
            $.ajax({
                url: $(form).attr('action'),
                type: $(form).attr('method'),
                processData: false,
                contentType: false,
                data: fd,
                beforeSend: function () {
                    showLoader();
                },
                success: function (response) {
                    if (response.ok){
                        Swal.fire({
                            position: 'top-start',
                            icon: 'success',
                            title: response.msg,
                            showConfirmButton: false,
                            timer: 1500
                        });
                        if (fd.get('status') === '-1'){
                            $(form).parents('li').hide(200);
                        }
                    }
                },
                complete: function () {
                    closeLoader();
                }
            });
        });
    </script>
@endsection

@extends('admin.layouts.master')
@section('title','بررسی مسابقه')
@section('content')
    @php
        $isNew = !$competition->isApproved();
        $hasSomethingToReview = ($isNew && $competition->isPendingApproval()) || (!$isNew && $revision);
        $revisionMedia = $revision->media ?? [];
    @endphp
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">
                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5">بررسی مسابقه</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item"><a href="{{route('admin.competitions.all')}}">مسابقات</a></li>
                            <li class="breadcrumb-item" aria-current="page">{{ $competition->title }}</li>
                        </ol>
                    </div>
                    <div class="d-flex">
                        <a href="{{ $competition->url() }}" target="_blank" class="btn btn-outline-primary my-2 ml-2">مشاهده صفحه مسابقه</a>
                        <a href="{{ route('dashboard.competitions.edit', $competition->id) }}" target="_blank" class="btn btn-outline-secondary my-2">ویرایش مستقیم</a>
                    </div>
                </div>

                @if($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif

                <div class="row row-sm">
                    <div class="col-lg-8">
                        <div class="card custom-card">
                            <div class="card-header border-bottom-0">
                                <h5 class="main-content-label mb-0">
                                    @if($isNew)
                                        مسابقه جدید
                                    @else
                                        ویرایش مسابقه منتشر شده
                                    @endif
                                </h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-bordered mb-0">
                                    <tbody>
                                    <tr><th style="width: 180px">عنوان</th><td>{{ $competition->title }}</td></tr>
                                    <tr><th>سازنده</th><td>{{ optional($competition->creator())->displayName() }} ({{ optional($competition->creator())->username }})</td></tr>
                                    <tr><th>بازی</th><td>{{ optional($competition->gameData)->name }}</td></tr>
                                    <tr><th>وضعیت مسابقه</th><td>{{ \App\Enums\CompetitionStatus::getStatusName($competition->status) }}</td></tr>
                                    <tr><th>وضعیت تایید</th><td>{{ $competition->isDraft() ? 'پیش نویس' : $competition->approvalLabel() }}</td></tr>
                                    <tr><th>ظرفیت</th><td>{{ $competition->capacity }}</td></tr>
                                    <tr><th>هزینه ورودی</th><td>{{ number_format((int)$competition->entry_price) }}</td></tr>
                                    <tr><th>زمان شروع</th><td>{{ $competition->start_at ? verta($competition->start_at)->format('Y/m/d H:i') : '-' }}</td></tr>
                                    <tr><th>توضیحات</th><td>{!! nl2br(e(html_entity_decode(strip_tags($competition->content), ENT_QUOTES | ENT_HTML5, "UTF-8"))) !!}</td></tr>
                                    <tr><th>قوانین</th><td>{!! nl2br(e(html_entity_decode(strip_tags($competition->rules()), ENT_QUOTES | ENT_HTML5, "UTF-8"))) !!}</td></tr>
                                    @if($competition->approval_note)
                                        <tr><th>آخرین توضیح مدیریت</th><td>{{ $competition->approval_note }}</td></tr>
                                    @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        @if($revision)
                            <div class="card custom-card">
                                <div class="card-header border-bottom-0">
                                    <h5 class="main-content-label mb-0">تغییرات درخواستی</h5>
                                    <small class="text-muted">ثبت شده {{ verta($revision->updated_at)->formatDifference() }} — تا زمان تایید، اطلاعات قبلی در سایت نمایش داده می‌شود</small>
                                </div>
                                <div class="card-body">
                                    @if(count($changes))
                                        <table class="table table-bordered">
                                            <thead>
                                            <tr><th style="width: 140px">فیلد</th><th>مقدار فعلی</th><th>مقدار جدید</th></tr>
                                            </thead>
                                            <tbody>
                                            @foreach($changes as $change)
                                                <tr>
                                                    <th>{{ $change['label'] }}</th>
                                                    <td class="text-muted">{!! nl2br(e(\Illuminate\Support\Str::limit(html_entity_decode(strip_tags($change['current']), ENT_QUOTES | ENT_HTML5, "UTF-8"), 600))) !!}</td>
                                                    <td class="text-success">{!! nl2br(e(\Illuminate\Support\Str::limit(html_entity_decode(strip_tags($change['proposed']), ENT_QUOTES | ENT_HTML5, "UTF-8"), 600))) !!}</td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    @else
                                        <p class="text-muted">تغییری در فرم تنظیمات ثبت نشده است.</p>
                                    @endif

                                    @if($pendingGallery->count() || !empty($revisionMedia))
                                        <h6 class="mt-3">تغییرات تصاویر و ویدیوها</h6>
                                        <div class="d-flex flex-wrap">
                                            @foreach($pendingGallery as $meta)
                                                <div class="ml-2 mb-2 text-center">
                                                    @if($meta->media->type() === 'video')
                                                        <video src="{{ $meta->media->url() }}#t=0.5" controls preload="metadata" playsinline style="display: block; width: 240px; height: 135px; background: #000; border-radius: 6px"></video>
                                                        <div>
                                                            <span class="badge badge-success">ویدیو جدید</span>
                                                            <a href="{{ $meta->media->url() }}" target="_blank" class="tx-12 mr-1">باز کردن فایل</a>
                                                        </div>
                                                    @else
                                                        <img src="{{ $meta->media->url() }}" alt="" style="width: 140px; height: 90px; object-fit: cover; border-radius: 6px">
                                                        <div><span class="badge badge-success">تصویر جدید</span></div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                        @foreach(['thumbnail' => 'تصویر شاخص', 'banner' => 'بنر'] as $key => $label)
                                            @if(array_key_exists($key, $revisionMedia))
                                                @php $selected = $revisionMedia[$key] ? \App\Models\Media::find($revisionMedia[$key]) : null; @endphp
                                                <p class="mb-1">{{ $label }}:
                                                    @if($selected)
                                                        <a href="{{ $selected->url() }}" target="_blank">تصویر انتخاب شده</a>
                                                    @else
                                                        <span class="text-muted">حذف {{ $label }}</span>
                                                    @endif
                                                </p>
                                            @endif
                                        @endforeach
                                        @if(!empty($revisionMedia['remove']))
                                            <p class="mb-1">حذف از گالری:</p>
                                            <div class="d-flex flex-wrap">
                                                @foreach(\App\Models\Media::whereIn('id', $revisionMedia['remove'])->get() as $removed)
                                                    @if($removed->type() === 'video')
                                                        <video src="{{ $removed->url() }}#t=0.5" controls preload="metadata" playsinline class="ml-2 mb-2" style="width: 240px; height: 135px; background: #000; border-radius: 6px; opacity: .5"></video>
                                                    @else
                                                        <img src="{{ $removed->url() }}" alt="" class="ml-2 mb-2" style="width: 100px; height: 64px; object-fit: cover; border-radius: 6px; opacity: .5">
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        @endif

                        @if($history->count())
                            <div class="card custom-card">
                                <div class="card-header border-bottom-0"><h5 class="main-content-label mb-0">سابقه بررسی ویرایش‌ها</h5></div>
                                <div class="card-body">
                                    <ul class="list-unstyled mb-0">
                                        @foreach($history as $item)
                                            <li class="mb-2">
                                                <span class="badge {{ $item->status == \App\Models\Enums\CompetitionApprovalStatus::APPROVED ? 'badge-success' : 'badge-danger' }}">
                                                    {{ $item->status == \App\Models\Enums\CompetitionApprovalStatus::APPROVED ? 'تایید شده' : 'رد شده' }}
                                                </span>
                                                <small class="text-muted mr-1">{{ $item->reviewed_at ? verta($item->reviewed_at)->format('Y/m/d H:i') : '' }}</small>
                                                @if($item->admin_note)<div class="tx-13">{{ $item->admin_note }}</div>@endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="col-lg-4">
                        <div class="card custom-card">
                            <div class="card-header border-bottom-0"><h5 class="main-content-label mb-0">تصمیم مدیریت</h5></div>
                            <div class="card-body">
                                @if($hasSomethingToReview)
                                    <form method="POST" action="{{ route('admin.competitions.approval', $competition->id) }}" id="approvalForm">
                                        @csrf
                                        <input type="hidden" name="action" id="approvalAction">
                                        <div class="form-group">
                                            <label for="approvalNote">توضیحات / دلیل رد شدن</label>
                                            <textarea class="form-control" name="note" id="approvalNote" rows="6"
                                                      placeholder="این متن در نوتیفیکیشن، ایمیل و تیکت برای کاربر ارسال می‌شود. در صورت رد، وارد کردن دلیل الزامی است.">{{ old('note') }}</textarea>
                                        </div>
                                        <button type="button" class="btn btn-success btn-block js-approval" data-action="approve">
                                            {{ $isNew ? 'تایید و انتشار مسابقه' : 'تایید و اعمال تغییرات' }}
                                        </button>
                                        <button type="button" class="btn btn-danger btn-block js-approval" data-action="reject">
                                            {{ $isNew ? 'رد مسابقه' : 'رد تغییرات' }}
                                        </button>
                                        @if($isNew)
                                            <small class="text-muted d-block mt-2">با رد مسابقه، مبالغ بلوکه شده و کمیسیون به کیف پول سازنده بازگردانده می‌شود.</small>
                                        @endif
                                    </form>
                                @else
                                    <p class="text-muted mb-0">
                                        @if($competition->isDraft())
                                            این مسابقه هنوز پیش نویس است و برای بررسی ارسال نشده.
                                        @elseif($competition->isRejected())
                                            این مسابقه رد شده است. پس از ویرایش توسط سازنده، دوباره برای بررسی ارسال می‌شود.
                                        @else
                                            موردی برای بررسی وجود ندارد.
                                        @endif
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@section("script")
    <script>
        $(document).on('click', '.js-approval', function () {
            const action = $(this).data('action');
            const note = $.trim($('#approvalNote').val());
            if (action === 'reject' && !note) {
                Swal.fire({icon: 'warning', title: 'لطفا دلیل رد شدن را وارد کنید'});
                return;
            }
            Swal.fire({
                title: action === 'approve' ? 'تایید این مورد؟' : 'رد این مورد؟',
                text: 'نتیجه از طریق نوتیفیکیشن، ایمیل، پیامک و تیکت به کاربر اطلاع داده می‌شود.',
                icon: action === 'approve' ? 'question' : 'warning',
                showCancelButton: true,
                confirmButtonText: 'بله',
                cancelButtonText: 'انصراف'
            }).then(function (result) {
                if (result.isConfirmed || result.value) {
                    $('#approvalAction').val(action);
                    $('#approvalForm').submit();
                }
            });
        });
    </script>
@endsection

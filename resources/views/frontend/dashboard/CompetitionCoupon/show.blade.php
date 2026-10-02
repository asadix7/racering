@extends('frontend.dashboard.layouts.master')
@section('title',"تیکت {$ticket->subject}")
@section('content')
    <style>
        .select .selectize-control{
            width: 250px;
        }
    </style>

                <div class="reply-ticket-body">
                    <div class="reply-ticket-body__header">
                        <div class="reply-ticket-body__header-title">تیکت</div>
                        <div class="reply-ticket-body__header-main">
                            <span class="ticket__code">{{$ticket->id}}</span>
                            <span class="ticket__title">{{$ticket->subject}}</span>
                        </div>
                        <div class="reply-ticket-body__header-left">
                            <div class="ticket__date">
                                <span class="ticket__date-title">آخرین بروزرسانی  :</span>
                                <span class="ticket__date-value"> {{verta($lastMessage->created_at)->format('Y . n . j')}}</span>
                            </div>
                            <div class="ticket__status">
                                <span class="ticket__status-title">وضعیت  :</span>
                                <span class="ticket__status-value">{{ \App\Models\Enums\ComplaintStatus::getStatusName($row->status)  }}</span>
                            </div>
                            <div class="ticket__user">
                                <span class="ticket__user-name">{{$lastUser->displayName()}}</span>
                                <img class="ticket__user-profile"
                                     src="{{$lastUser->avatar()}}"
                                     alt="{{$lastUser->displayName()}}">
                            </div>
                        </div>
                    </div>
                    @if($ticket->status === 4)
                        <div class="reply-ticket-body__alert">
                            <span class="ticket-alert__icon icon-alert-tiangle"></span>
                            <span class="ticket-alert__text">این تیکت بسته است و با <em>ارسال پاسخ</em> جدید مجدد باز خواهد شد</span>
                        </div>
                    @endif



                    <?php

                    ?>
                    <div class="reply-ticket-body__main">
                        @if( $canOwnerChangeStatus && !$allowChangeStatus  )

                            <button type="submit" class="btn-show-reply-form col-24"><span class="icon-pen"></span> ارسال پاسخ</button>
                            <div class="reply-form col-24">
                                <form method="POST" action="{{route('dashboard.complaints.reply',$row->id)}}" enctype="multipart/form-data">
                                    @CSRF
                                    <h4>پیام جدید خود را اینجا وارد کنید</h4>
                                    <textarea name="message" class="reply-ticket-tinymce"></textarea>
                                    <div class="attach-container">
                                        <div class="attach-container__header">
                                            <span class="attach-container__header-title">فایل ضمیمه دارید ؟</span>
                                            <span class="attach-container__header-desc">اگر فایل خاصی دارید جهت راهنمایی بیشتر ضمیمه
                        کنید</span>
                                        </div>
                                        <div class="attach-container__main col-24">
                                            <div class="attach-container__main-right col-10">
                                                <div class="attach-card">
                                                    <button type="button" class="attach-card__btn"><span class="icon-folder"></span> انتخاب
                                                        فایل
                                                    </button>
                                                    <input name="attachments[]" type="file"
                                                           class="input-file-attach">
                                                    <span class="attach-card__filename">لطفا فایلی را انتخاب کنید</span>
                                                </div>
                                                <div class="attach-desc">
                                                    <span>حداکثر حجم فایل 10 مگابایت</span>
                                                    <span>png . jpg . pdf . doc . docx . zip . rar . 7z . mp3</span>
                                                </div>
                                            </div>
                                            <div class="attach-container__main-left">
                                                <button type="button" class="attach-plus-btn"><span class="icon-plus"></span></button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="attach-container">
                                        <div class="attach-container__main col-24">

                                            @if($allowChangeStatus && $canOwnerChangeStatus)

                                                <div class="attach-container__main-right col-10">
                                                    <div class="select select--select-cat-tournament" style="with:100%">
                                                        <select name="status">
                                                            <option value="-1">وضیعیت نهایی شکایت</option>
                                                            @foreach($availableStatusForOwner as $value => $name)

                                                                <option {{ $value === (int)$row->status ? 'selected':''}} value="{{ $value }}">{{ $name }}</option>

                                                            @endforeach


                                                        </select>
                                                    </div>
                                                </div>
                                            @endif

                                            @if(!empty($allowRequestToAdmin))

                                                <div class="attach-container__main-right col-10">
                                                    <div class="select select--select-cat-tournament" style="with:100%">
                                                        <span class="attach-container__header-title">درخواست شما رد شده قصد ارجاع به مدیریت کل دارید</span>
                                                        <select name="status">
                                                            <option value="-1">وضیعت رد شده است </option>
                                                            @foreach($allowRequestToAdmin as $value => $name)

                                                                <option {{ $value === (int)$row->status ? 'selected':''}} value="{{ $value }}">{{ $name }}</option>

                                                            @endforeach


                                                        </select>
                                                    </div>
                                                </div>
                                            @endif




                                            <div class="attach-container__main-left">
                                                <button type="submit">ارسال پاسخ</button>

                                            </div>
                                        </div>


                                    </div>



                                </form>
                            </div>

                        @endif

                        <div class="tickets-history col-24">
                            @foreach($ticket->messages()->latest()->get() as $message)
                                @if($message->user_id === $user->id)
                                    <div class="ticket-card me">
                                        <div class="ticket-card__header">
                                            <img class="profile"
                                                 src="{{$message->user()->avatar()}}"
                                                 alt="{{$message->user()->displayName()}}">
                                            <span class="username">خودم</span>
                                            <span class="date">{{verta($message->created_at)->format('Y . n . j')}}</span>
                                        </div>
                                        <div class="ticket-card__body">
                                            <p>{!! $message->content['text'] !!}</p>
                                        </div>
                                        <div class="ticket-card__footer">
                                            <div class="ticket-card__footer-right">
                                            @isset($message->content['attachments'])
                                                <span class="ticket-card__footer-right-titel">فایل های ضمیمه</span>
                                                @foreach($message->content['attachments'] as $attach)
                                                <a href="{{getUploadDir().$attach['path']}}" class="ticket-card__footer-right-attach"><span class="icon-blank-file"></span>
                                                    {{$attach['name']}}</a>
                                                @endforeach
                                            @endisset
                                            </div>
                                        </div>
                                    </div>

                                @else
                                    <div class="ticket-card">
                                        <div class="ticket-card__header">
                                            <img class="profile"
                                                 src="{{$message->user()->avatar()}}"
                                                 alt="{{$message->user()->displayName()}}">
                                            <span class="username">{{$message->user()->displayName()}}</span>
                                            <span class="date">{{verta($lastMessage->created_at)->format('Y . n . j')}}</span>
                                        </div>
                                        <div class="ticket-card__body">
                                            <p>{!! $message->content['text'] !!}</p>
                                        </div>
                                        <div class="ticket-card__footer col-24">
                                            <div class="ticket-card__footer-right">
                                                @isset($message->content['attachments'])
                                                <span class="ticket-card__footer-right-titel">فایل های ضمیمه</span>
                                                    @foreach($message->content['attachments'] as $attach)
                                                        <a href="{{getUploadDir().$attach['path']}}" class="ticket-card__footer-right-attach"><span class="icon-blank-file"></span>{{$attach['name']}}</a>
                                                    @endforeach
                                                @endisset
                                            </div>

                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
@endsection

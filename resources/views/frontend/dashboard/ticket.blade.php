@extends('frontend.dashboard.layouts.master')
@section('title',"تیکت {$ticket->subject}")
@section('body-class','ticket-chat-page')
@section('content')
    @php
        $isClosed = $ticket->status === 4;
        $statusClass = [1 => 'waiting', 2 => 'answered', 3 => 'waiting', 4 => 'closed'][$ticket->status] ?? 'waiting';
        $counterpartName = $counterpart ? $counterpart->displayName() : 'پشتیبانی آتوریت';
        $counterpartAvatar = $counterpart ? $counterpart->avatar() : asset('assets/img/default.jpg');
        // Messages may hold legacy HTML (TinyMCE) — flatten to escaped plain text with line breaks
        $plainText = function ($html) {
            $text = str_ireplace(['</p>', '<br>', '<br/>', '<br />'], "\n", (string) $html);
            return nl2br(e(trim(preg_replace('/\s*\n\s*/', "\n", html_entity_decode(strip_tags($text))))));
        };
        $lastDay = null;
        $lastSender = null;
        $senders = [];
    @endphp
    <div class="ticket-chat {{ $isClosed ? 'is-closed' : '' }}" id="ticket-chat">
        <div class="ticket-chat__header">
            <a class="ticket-chat__back" href="{{ route('dashboard.tickets') }}" aria-label="بازگشت به تیکت ها"></a>
            <img class="ticket-chat__avatar" src="{{ $counterpartAvatar }}" alt="{{ $counterpartName }}" onerror="this.src='/assets/img/default.jpg'">
            <div class="ticket-chat__info">
                <h1 class="ticket-chat__name">{{ $counterpartName }}</h1>
                <span class="ticket-chat__updated">آخرین بروزرسانی: {{ verta($lastMessage ? $lastMessage->created_at : $ticket->created_at)->format('Y/m/d') }}</span>
            </div>
            <span class="support-badge support-badge--{{ $statusClass }}">{{ config("app.ticketStatuses.{$ticket->status}") }}</span>
        </div>

        <div class="ticket-chat__messages" id="ticket-chat-messages">
            @foreach($messages as $message)
                @php
                    $mine = (int) $message->user_id === (int) $user->id;
                    $day = verta($message->created_at);
                    $attachments = $message->content['attachments'] ?? [];
                    $text = $plainText($message->content['text'] ?? '');
                    if (!isset($senders[$message->user_id])) {
                        $sender = $mine ? $user : $message->user();
                        $senders[$message->user_id] = [
                            'name' => $sender ? $sender->displayName() : $counterpartName,
                            'avatar' => $sender ? $sender->avatar() : $counterpartAvatar,
                        ];
                    }
                    $sender = $senders[$message->user_id];
                    $newDay = $lastDay !== $day->format('Y-m-d');
                    // consecutive messages from one sender share a single avatar and name
                    $continued = !$newDay && $lastSender === $message->user_id;
                    $lastSender = $message->user_id;
                @endphp
                @if($newDay)
                    @php $lastDay = $day->format('Y-m-d'); @endphp
                    <div class="ticket-chat__day"><span>{{ $day->format('l، d F') }}</span></div>
                @endif
                <div class="chat-msg {{ $mine ? 'chat-msg--mine' : 'chat-msg--theirs' }} {{ $continued ? 'chat-msg--continued' : '' }}">
                    <img class="chat-msg__avatar" src="{{ $sender['avatar'] }}" alt="" onerror="this.src='/assets/img/default.jpg'">
                    <div class="chat-msg__body">
                        <span class="chat-msg__name">{{ $sender['name'] }}</span>
                    @foreach($attachments as $attach)
                        @php $isImage = ($attach['type'] ?? '') === 'photo' || in_array(strtolower(pathinfo($attach['path'], PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg']); @endphp
                        @if($isImage)
                            <a class="chat-bubble chat-bubble--image" href="{{ getUploadDir().$attach['path'] }}" target="_blank" rel="noopener">
                                <img src="{{ getUploadDir().$attach['path'] }}" alt="{{ $attach['name'] }}">
                                <span class="chat-bubble__time chat-bubble__time--overlay">{{ $day->format('H:i') }}</span>
                            </a>
                        @else
                            <a class="chat-bubble chat-bubble--file" href="{{ getUploadDir().$attach['path'] }}" target="_blank" rel="noopener">
                                <span class="chat-bubble__file-icon" aria-hidden="true"></span>
                                <span class="chat-bubble__text">{{ $attach['name'] }}</span>
                            </a>
                        @endif
                    @endforeach
                    @if($text !== '')
                        <div class="chat-bubble">
                            <p class="chat-bubble__text">{!! $text !!}</p>
                            <span class="chat-bubble__time">
                                {{ $day->format('H:i') }}
                                @if($mine)<i class="chat-bubble__check" aria-hidden="true"></i>@endif
                            </span>
                        </div>
                    @endif
                    </div>
                </div>
            @endforeach
        </div>

        @if($isClosed)
            <div class="ticket-chat__closed">
                <span class="ticket-chat__closed-icon" aria-hidden="true"></span>
                <span>چت توسط پشتیبانی بسته شد.</span>
            </div>
        @else
            <form class="ticket-chat__composer" method="POST" action="{{ route('dashboard.tickets.reply', $ticket->id) }}" enctype="multipart/form-data">
                @csrf
                @if($errors->any())
                    <p class="ticket-chat__error">{{ $errors->first() }}</p>
                @endif
                <ul class="support-attach__files ticket-chat__files" id="ticket-chat-files"></ul>
                <div class="ticket-chat__bar">
                    <button type="button" class="ticket-chat__attach" id="ticket-chat-attach" aria-label="پیوست فایل"></button>
                    <input type="file" name="attachments[]" id="ticket-chat-file" class="support-attach__input" multiple accept=".png,.jpg,.jpeg,.pdf,.doc,.docx,.zip,.rar,.7z,.mp3">
                    <input type="text" name="message" class="ticket-chat__input" placeholder="چیزی بنویسید..." autocomplete="off" required>
                    <button type="submit" class="ticket-chat__send" aria-label="ارسال"></button>
                </div>
            </form>
        @endif
    </div>
@endsection

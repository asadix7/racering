@extends('frontend.dashboard.layouts.master')
@section('title',"اعتراض {$ticket->subject}")
@section('body-class','dl-layout dl-wide ticket-chat-page')
@section('content')
    @php
        $competition = $row->competition;
        $competitor = $row->competitor;
        $matchLink = optional($row->matchable)->getMatchLink();
        $currentLabel = \App\Enums\ComplaintStatus::getStatusName($row->status);
        // owner (or admin) sets the verdict; the other side may only escalate to the admin
        if ($allowChangeStatus && $canOwnerChangeStatus) {
            $statusOptions = $availableStatusForOwner;
            if (!array_key_exists((int) $row->status, $statusOptions)) {
                $statusOptions = [(int) $row->status => $currentLabel] + $statusOptions;
            }
            $statusEditable = true;
        } elseif ($allowRequestToAdmin) {
            $statusOptions = ['' => $currentLabel] + $allowRequestToAdmin;
            $statusEditable = true;
        } else {
            $statusOptions = [(int) $row->status => $currentLabel];
            $statusEditable = false;
        }
        $canReply = $canOwnerChangeStatus;
        // Messages may hold legacy HTML (TinyMCE) — flatten to escaped plain text with line breaks
        $plainText = function ($html) {
            $text = str_ireplace(['</p>', '<br>', '<br/>', '<br />'], "\n", (string) $html);
            return nl2br(e(trim(preg_replace('/\s*\n\s*/', "\n", html_entity_decode(strip_tags($text))))));
        };
        $lastDay = null;
        $lastSender = null;
        $senders = [];
    @endphp
    <div class="ticket-chat cmp-chat" id="ticket-chat">
        <div class="ticket-chat__header cmp-chat__header">
            <a class="ticket-chat__back cmp-chat__back" href="{{ route('dashboard.complaints') }}" aria-label="بازگشت به اعتراضات"></a>
            <div class="ticket-chat__info cmp-chat__info">
                <h1 class="ticket-chat__name cmp-chat__name"><em>شاکی:</em> {{ $row->user->displayName(false) }}</h1>
                @if($competitor)
                    <span class="cmp-chat__chip cmp-chat__chip--mobile"><em>متشاکی:</em> {{ $competitor->displayName(false) }}</span>
                @endif
                <span class="ticket-chat__updated">آخرین بروزرسانی: {{ verta($lastMessage ? $lastMessage->created_at : $ticket->created_at)->format('Y/m/d') }}</span>
            </div>
            @if($competitor)
                <span class="cmp-chat__chip"><em>متشاکی:</em> {{ $competitor->displayName(false) }}</span>
            @endif
            <label class="cmp-chat__status">
                <span class="cmp-chat__status-label">وضعیت اعتراض</span>
                <span class="cmp-chat__select">
                    <select name="status" form="cmp-reply-form" id="cmp-status" @unless($statusEditable && $canReply) disabled @endunless>
                        @foreach($statusOptions as $value => $label)
                            <option value="{{ $value }}" {{ (string) $value === (string) $row->status ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </span>
            </label>
            <div class="cmp-chat__more">
                <button type="button" class="cmp-chat__more-btn" id="cmp-more" aria-label="گزینه‌ها" aria-expanded="false"></button>
                <ul class="cmp-chat__menu" id="cmp-more-menu">
                    <li><a href="{{ $competition->url() }}">مشاهده مسابقه</a></li>
                    @if($matchLink)
                        <li><a href="{{ $matchLink }}">مشاهده بازی</a></li>
                    @endif
                </ul>
            </div>
        </div>

        <div class="ticket-chat__messages" id="ticket-chat-messages">
            @foreach($ticket->messages()->oldest()->get() as $message)
                @php
                    $mine = $message->user_id === $user->id;
                    $day = verta($message->created_at);
                    $attachments = $message->content['attachments'] ?? [];
                    $text = $plainText($message->content['text'] ?? '');
                    if (!isset($senders[$message->user_id])) {
                        $sender = $mine ? $user : $message->user();
                        $senders[$message->user_id] = [
                            'name' => $sender ? $sender->displayName() : '',
                            'avatar' => $sender ? $sender->avatar() : asset('assets/img/default.jpg'),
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
                        @php $isImage = in_array(strtolower(pathinfo($attach['name'], PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg']); @endphp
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

        @if($canReply)
            <form class="ticket-chat__composer" id="cmp-reply-form" method="POST" action="{{ route('dashboard.complaints.reply', $row->id) }}" enctype="multipart/form-data">
                @csrf
                @if($errors->any())
                    <p class="ticket-chat__error">{{ $errors->first() }}</p>
                @endif
                <ul class="support-attach__files ticket-chat__files" id="ticket-chat-files"></ul>
                <div class="ticket-chat__bar">
                    <button type="button" class="ticket-chat__attach" id="ticket-chat-attach" aria-label="پیوست فایل"></button>
                    <input type="file" name="attachments[]" id="ticket-chat-file" class="support-attach__input" multiple accept=".png,.jpg,.jpeg,.pdf,.doc,.docx,.zip,.rar,.7z,.mp3">
                    <input type="text" name="message" class="ticket-chat__input" id="cmp-message" placeholder="چیزی بنویسید..." autocomplete="off" required>
                    <button type="submit" class="ticket-chat__send" aria-label="ارسال"></button>
                </div>
            </form>
        @else
            <div class="ticket-chat__closed">
                <span class="ticket-chat__closed-icon" aria-hidden="true"></span>
                <span>رسیدگی به این اعتراض به ادمین سپرده شده است.</span>
            </div>
        @endif
    </div>
@endsection

@section('script')
    <script>
        $(function () {
            var $more = $('#cmp-more');
            var $menu = $('#cmp-more-menu');
            $more.on('click', function (e) {
                e.stopPropagation();
                var open = $menu.toggleClass('is-open').hasClass('is-open');
                $more.attr('aria-expanded', open ? 'true' : 'false');
            });
            $(document).on('click', function () {
                $menu.removeClass('is-open');
                $more.attr('aria-expanded', 'false');
            });

            // custom dropdown replaces the native <select> popup
            var $select = $('#cmp-status');
            var $wrap = $select.closest('.cmp-chat__select');
            var $list = $('<ul class="cmp-chat__options" role="listbox"></ul>');
            var $toggle = $('<button type="button" class="cmp-chat__select-btn" aria-haspopup="listbox" aria-expanded="false"></button>');
            $select.find('option').each(function () {
                $('<li role="option" class="cmp-chat__option"></li>').text($(this).text()).attr('data-value', this.value)
                    .toggleClass('is-selected', this.selected).appendTo($list);
            });
            $toggle.text($select.find('option:selected').text()).prop('disabled', $select.prop('disabled'));
            $wrap.addClass('is-custom').append($toggle, $list);
            $toggle.on('click', function (e) {
                e.stopPropagation();
                var open = $wrap.toggleClass('is-open').hasClass('is-open');
                $toggle.attr('aria-expanded', open ? 'true' : 'false');
            });
            $list.on('click', '.cmp-chat__option', function () {
                $list.children().removeClass('is-selected');
                $(this).addClass('is-selected');
                $toggle.text($(this).text());
                $select.val($(this).attr('data-value')).trigger('change');
                $wrap.removeClass('is-open');
                $toggle.attr('aria-expanded', 'false');
            });
            $(document).on('click', function () {
                $wrap.removeClass('is-open');
                $toggle.attr('aria-expanded', 'false');
            });

            // a new status is saved together with the next message
            $('#cmp-status').on('change', function () {
                $('#cmp-message').attr('placeholder', 'برای ثبت وضعیت، پیامی بنویسید...').trigger('focus');
            });
        });
    </script>
@endsection

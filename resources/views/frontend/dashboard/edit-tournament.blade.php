@extends('frontend.dashboard.layouts.master')
@section('title',"مدیریت {$competition->title}")
@section('body-class','dl-layout dl-wide mgt-layout')
@section('head')
    <link rel="stylesheet" href="{{ asset('assets/vendor/mapir') }}/css/mapp.min.css">
    <link rel="stylesheet" href="{{ asset('assets/vendor/mapir') }}/css/fa/style.css">
@endsection
@section('content')
    @php
        $ico      = fn ($file) => asset('assets/img/icons/' . $file);
        $mgtThumb = $competition->thumbnail('sm-thumb');
        $mgtThumb = is_object($mgtThumb) ? $mgtThumb->url('sm-thumb') : $mgtThumb;
        $mgtGame  = optional($competition->game())->name('fa');
    @endphp
    {{-- Manage tournament (Figma Atorit-Website: manage 4038:180149, gallery 4182:183180,
         announcements 4182:186362, settings 5516:222703 / 5516:223520). Dark default, light via body.light-mode. --}}
    <div class="mgt dl-page" data-mgt data-active="manage" data-now="{{ now()->timestamp }}" data-comp-start="{{ $competition->start_at ? $competition->timestamp() : 0 }}">
        @include('frontend.dashboard.manage-tournament._alerts')
        <div class="mgt__card">
        @include('frontend.dashboard.manage-tournament._head')

        <div class="mgt-pane is-active" id="mgt-pane-manage" role="tabpanel" aria-labelledby="mgt-tab-manage" data-mgt-pane="manage">
            @include('frontend.dashboard.manage-tournament._manage')
        </div>
        <div class="mgt-pane mgt-pane--matches" id="mgt-pane-matches" role="tabpanel" aria-labelledby="mgt-tab-matches" data-mgt-pane="matches" hidden>
                    @if(!$competition->is_fake)
                        @if($competition->isNotEnded() && !$competition->isCanceled() && $competition->isNotStarted() && $competition->haveMatches())
                            <div class="mgt-alert mgt-startnote" data-mgt-startnote="start-first">
                                <img class="mgt-alert__icon" src="{{ $ico('mgt-info-square.svg') }}" alt="" width="24" height="24">
                                <p>
                                    زمان بازی‌ها باید بعد از زمان شروع مسابقه باشد و ثبت نتیجه تنها پس از شروع مسابقه ممکن است. برای شروع، به
                                    <button type="button" class="mgt-alert__link" data-mgt-tab="manage">صفحه مدیریت</button>
                                    بروید و دکمه «شروع مسابقه» را بزنید، یا تا رسیدن زمان شروع تنظیم‌شده صبر کنید تا مسابقه خودکار شروع شود.
                                </p>
                            </div>
                        @endif
                        {{-- league / group / knockout views carry their own header actions (Figma 5480:216417, 5480:216420, 4947:281652) --}}
                        {!! $matchesView !!}
                    @else

                        <button class="btn btn-success text-white font-weight-bold p-2 add-step-btn" style="border-radius: 5px;">اضافه کردن مرحله</button>
                        <div class="matches-body"
                             data-competition-type="{{$competition->type}}">
                            @if(count($fakeMatches ?? []) > 0)
                                @foreach($fakeMatches as $step => $matches)

                                    <div class="step-title mb-3" data-step="{{$step}}">
                                        <hr>
                                        <button
                                                class="set-time-grouping"
                                                type="button">مرحله  {{$loop->iteration}}
                                        </button>
                                        <hr>
                                    </div>
                                    <button class="btn btn-success text-white font-weight-bold p-2 add-new-match" style="border-radius: 5px;">
                                        اضافه کردن مسابقه

                                    </button>

                                    <div class="match-item justify-content-center">
                                        <div class="match-order">ترتیب</div>
                                        <div class="match-host">میزبان</div>
                                        <div class="match-time">امتیاز میزبان</div>
                                        <div class="match-guest">میهمان</div>
                                        <div class="match-time">امتیاز میهمان</div>
                                        <div class="match-status">وضعیت</div>
                                        <div class="match-actions">عملیات ها</div>
                                    </div>


                                    @php
                                        /** @var \App\Models\Traits\MatchModelTrait $match */

                                    @endphp
                                    @foreach($matches as  $match)




                                        <div class="match-item ended justify-content-center" data-id="{{$match->id}}"
                                             {{--data-start="{{$match->timestamp()}}"--}}
                                             data-result="{{json_encode($match->toArray())}}">
                                            <div class="match-order">{{$loop->iteration}}</div>
                                            <div class="match-host">
                                                <a href="#">{{$match->host_name}}</a>
                                            </div>
                                            <div class="match-host">
                                                <a href="#">{{ $match->host_score ?? '-' }}</a>
                                            </div>
                                            <div class="match-guest">
                                                <a href="#">{{$match->guest_name}}</a>
                                            </div>
                                            <div class="match-guest">
                                                <a href="#">{{ $match->guest_score ?? '-' }}</a>
                                            </div>
                                            {{--<div class="match-time">{!! $match->time() !!}</div>--}}
                                            <div class="match-status">
                                                @if (is_null($match->winner))
                                                    ثبت نشده
                                                @elseif ($match->winner === 'tie')
                                                    مساوی
                                                @else
                                                    <span class='d-block'>(<a class="winner-name" href="#"> <i class="icon-crown"></i> {{$match->winner}} </a>)</span>
                                                @endif

                                            </div>
                                            <div class="match-actions step-title"  data-step="{{$step+1}}">
                                                <button class="add-new-match"
                                                        type="button">تعیین نتیجه
                                                </button>
                                            </div>
                                        </div>

                                    @endforeach

                                @endforeach
                            @else
                                <p>مسابقه ای وجود ندارد</p>
                            @endif

                        </div>


                        @stack('MatchTimeConversation')



                        <script>

                            //Set Match Time
                            $(document).on('click', '.set-time-grouping', function () {
                                const match = $(this).parents('.match-item');
                                const id = $(this).data('id');
                                const start_at = match.data('start') || '';
                                const stepNo = $(this).closest('.step-title').data('step') || '';
                                let popup = '#set-time';
                                const html = `
    <div class="popup">
        <div class="content box-div">
            <div class="box-div__header">
                <h2>تعیین زمان پایان بازی های این مرحله  </h2>
                <i class="icon-close"></i>
            </div>
            <div class="box-div__form">
                <form onsubmit="ajaxForm(this)" data-action="set-time" action="{{route('dashboard.competitions.action',$competition->id)}}" method="POST">
                    <label>
                        زمان شروع مسابقه
                        <input class="pickedTime" type="hidden" name="start_at" value="${start_at}">
                        <div id="timePicker"></div>
                    </label>
                    <div class="actions">
                        <button class="success" type="submit">تنظیم زمان</button>
                    </div>
                     <input type="hidden" name="match_id" value="set-time-grouping">
                     <input type="hidden" name="step" value="${stepNo}">

                </form>
            </div>
        </div>
    </div>`;
                                $(popup).html(html);
                                //datepicker for set time of matches
                                $(popup).find('#timePicker').pDatepicker({
                                    inline: true,
                                    formatter: function (unix) {
                                        $('#set-time input.pickedTime').val(parseInt(parseInt(unix) / 1000));
                                    },
                                    calendarType: 'persian',
                                    toolbox: {
                                        calendarSwitch: {
                                            enabled: true
                                        }
                                    },
                                    navigator: {
                                        scroll: {
                                            enabled: false
                                        }
                                    },
                                    maxDate: new persianDate().add('month', 3).valueOf(),
                                    minDate: new persianDate().add('hour', 1).valueOf(),
                                    timePicker: {
                                        enabled: true,
                                        meridian: {
                                            enabled: false
                                        },
                                        second: {
                                            enabled: false
                                        }
                                    }
                                });
                                showPopup(popup);
                            });
                        </script>


                    @endif
        </div>
        @if($competition->canManage('gallery'))
        <div class="mgt-pane" id="mgt-pane-gallery" role="tabpanel" aria-labelledby="mgt-tab-gallery" data-mgt-pane="gallery" hidden>
            @include('frontend.dashboard.manage-tournament._gallery')
        </div>
        @endif
        @if($competition->canManage('description'))
        <div class="mgt-pane" id="mgt-pane-announcements" role="tabpanel" aria-labelledby="mgt-tab-announcements" data-mgt-pane="announcements" hidden>
            @include('frontend.dashboard.manage-tournament._announcements')
        </div>
        @endif
        @if($competition->canManageAdmins())
        <div class="mgt-pane" id="mgt-pane-settings" role="tabpanel" aria-labelledby="mgt-tab-settings" data-mgt-pane="settings" hidden>
            @include('frontend.dashboard.manage-tournament._settings')
        </div>
        @elseif($competition->canManage('description') || $competition->canManage('postpone') || $competition->canManage('entry_prizes'))
        <div class="mgt-pane" id="mgt-pane-settings" role="tabpanel" aria-labelledby="mgt-tab-settings" data-mgt-pane="settings" hidden>
            @include('frontend.dashboard.manage-tournament._settings-limited')
        </div>
        @endif
        </div>
    </div>
    <div id="add-participant" class="overlay">
        <div class="popup">
            <div class="content box-div">
                <div class="box-div__header">
                    <h2>گزینه ای را انتخاب کنید</h2>
                    <i class="icon-close"></i>
                </div>
                <div class="box-div__steps">
                    <div class="step active first-step" data-step-section="select">
                        <button data-step-id="registered" type="button" class="switch-step registered">کاربر عضو
                            <span>{{config('app.name')}}</span> است
                        </button>

                    </div>
                    <div class="step" data-step="2" data-step-section="registered">
                        <div class="box-div__form">
                            <button data-step-id="select" type="button" class="switch-step return"><i
                                        class="icon-arr-right"></i> بازگشت
                            </button>
                            <form method="POST" data-action="invite" onsubmit="ajaxForm(this)" action="{{route('dashboard.competitions.action',$competition->id)}}">
                                <input name="type" type="hidden" value="registered">
                                <div class="invite-container">
                                    <label>
                                        ارسال دعوت نامه به کاربران
                                        <input id="invite_input" name="invite_to" placeholder="username" type="text">
                                        <input name="invite_type" value="User" type="hidden">
                                    </label>
                                    <ul class="invite-list">
                                    </ul>
                                </div>
                                <div class="actions">
                                    <button class="success" type="submit">دعوت به مسابقه</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="step" data-step="2" data-step-section="unregistered">
                        <button data-step-id="select" type="button" class="switch-step return"><i
                                    class="icon-arr-right"></i> بازگشت
                        </button>
                        <div class="box-div__form">
                            <form method="POST" data-action="invite" onsubmit="ajaxForm(this)"
                                  action="{{route('dashboard.competitions.action',$competition->id)}}">
                                <input name="type" type="hidden" value="unregistered">
                                <label>
                                    نام
                                    <input name="name" type="text">
                                </label>
                                <label>
                                    شماره تماس
                                    <input name="phone" type="number">
                                </label>
                                <div class="actions">
                                    <button class="info" type="submit">افزودن به مسابقه</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @if($competition->canUseAdminFeature())
        <div id="add-admin" class="overlay">
            <div class="popup">
                <div class="content box-div">
                    <div class="box-div__header">
                        <h2 data-mgt-admin-title>افزودن ادمین</h2>
                        <i class="icon-close"></i>
                    </div>
                    <div class="box-div__form">
                        <form method="POST" data-action="invite-admin" onsubmit="ajaxForm(this)" action="{{ route('dashboard.competitions.action', $competition->id) }}">
                            <input type="hidden" name="id" value="">
                            <div class="invite-container" data-mgt-admin-search>
                                <label>
                                    ارسال دعوت نامه ادمین به کاربر
                                    <input id="admin_invite_input" class="js-user-search" name="invite_to" placeholder="username" type="text" autocomplete="off">
                                </label>
                                <ul class="invite-list"></ul>
                            </div>
                            <p class="mgt-admin-form__name" data-mgt-admin-name hidden></p>
                            <fieldset class="mgt-perm-grid">
                                <legend>دسترسی‌ها</legend>
                                @foreach(\App\Enums\CompetitionAdminPermission::cases() as $permission)
                                    <label class="mgt-perm-option{{ $permission === \App\Enums\CompetitionAdminPermission::FULL ? ' mgt-perm-option--full' : '' }}">
                                        <input type="checkbox" name="permissions[]" value="{{ $permission->value }}"
                                               {!! $permission === \App\Enums\CompetitionAdminPermission::FULL ? 'data-mgt-perm-full' : '' !!}>
                                        <span>{{ $permission->label() }}</span>
                                    </label>
                                @endforeach
                            </fieldset>
                            <div class="actions">
                                <button class="success" type="submit" data-mgt-admin-submit>ارسال دعوت نامه</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
    <div id="set-time" class="overlay"></div>
    <div id="set-result" class="overlay"></div>
    <div id="set-media-info" class="overlay"></div>
    <div id="restrict-reason" class="overlay"></div>
@endsection

@section('script')

    <script type="text/javascript" src="{{ asset('assets/vendor/mapir') }}/js/mapp.env.js"></script>
    <script type="text/javascript" src="{{ asset('assets/vendor/mapir') }}/js/mapp.min.js"></script>


    <script>
        $(document).on('click', '.add-step-btn', function() {
            let stepNumber = $('.step-title').length + 1;

            const html = `
        <div class="step-title mb-3" data-step="${stepNumber}">
            <hr>
            <button
                    class="set-time-grouping"
                    type="button">
                مرحله ${stepNumber}
            </button>
            <hr>
        </div>
                                    <button class="btn btn-success text-white font-weight-bold p-2 add-new-match" style="border-radius: 5px;">

اضافه کردن مسابقه
</button>

    `;

            $('.matches-body').append(html);
        });
    </script>
    <script>
        // Postpone popup: the picker is built when the popup opens (the manage pane is re-rendered after live refreshes)
        function initPostponePicker() {
            const $postpone = $('#postpone-competition .startAt');
            if (!$postpone.length || typeof $postpone.pDatepicker !== 'function' || $postpone.data('ppInit')) return;
            $postpone.data('ppInit', true);
            const picker = $postpone.pDatepicker({
                format: 'HH:mm YYYY/MM/DD',
                calendarType: 'persian',
                autoClose: true,
                toolbox: {calendarSwitch: {enabled: true}},
                navigator: {scroll: {enabled: false}},
                maxDate: new persianDate().add('month', 3).valueOf(),
                minDate: new persianDate().add('hour', 1).valueOf(),
                timePicker: {enabled: true, meridian: {enabled: false}, second: {enabled: false}},
                formatter: function (unix) { const p = new persianDate(unix); p.formatPersian = true; return p.format(this.format); },
                onSelect: function (unix) { $('#postpone-competition .startAtAlt').val(Math.floor(unix / 1000)); },
            });
            const current = parseInt($('#postpone-competition .startAtAlt').val());
            if (current) picker.setDate(current * 1000);
        }

        $(document).on('click', '#postpone-button', function () {
            initPostponePicker();
            showPopup('#postpone-competition');
        });

        $(document).on('click', '#postpone', function () {
            const settingsForm = $('#mgt-settings');
            const startAt = $('#postpone-competition .startAtAlt').val();
            if (!settingsForm.length || !startAt) return;
            // the settings form carries the rest of the competition data; only the start time changes
            const $start = settingsForm.find('input[name="start_at"]');
            if ($start.length) {
                $start.val(startAt);
            } else {
                settingsForm.append($('<input type="hidden" name="start_at">').val(startAt));
            }
            settingsForm[0].submit();
        });




        const token = $('meta[name=csrf-token]').attr('content');
        const competitionType = parseInt($('.matches-body').attr('data-competition-type'));




        //Invite Exists Users (player invite and admin invite share the search)
        let typingTimer;
        let doneTypingInterval = 500;
        const userListOf = (input) => $(input).closest('.invite-container').find('.invite-list');

        $(document).on('keyup', '#invite_input, #admin_invite_input', function () {
            const input = this;
            const $list = userListOf(input);
            clearTimeout(typingTimer);
            typingTimer = setTimeout(function () {
                let textContent = $(input).val();
                if (textContent.length > 0) {
                    let usernameRegex = /^[a-zA-Z0-9]+$/;
                    if (usernameRegex.test(textContent)) {
                        searchUsers(input);
                    } else if ($list.is(":visible")) {
                        $list.hide(100);
                    }
                } else if ($list.is(":visible")) {
                    $list.hide(100);
                }
            }, doneTypingInterval);
        }).on('keydown', '#invite_input, #admin_invite_input', function () {
            clearTimeout(typingTimer);
        });

        function searchUsers(element) {
            const container = userListOf(element);
            let value = $(element).val();
            let data = {'username': value};
            $.ajax({
                url: `{{route('api.users.search')}}`,
                type: "GET",
                data: data,
                success: function (response) {
                    let htmlRender = ``;
                    if (response.users.length) {
                        response.users.forEach(function (user, index) {
                            htmlRender += `<li data-value='${encodeURIComponent(JSON.stringify(user))}' onclick="setUserContent(this)" tabindex="${index}">
                                                <div class="avatar">
                                                    <img src="${user.avatar}">
                                                </div>
                                                <div class="info">
                                                    <span class="name">${user.displayName}</span>
                                                    <span class="username">${user.username.replace(value, `<b>${value}</b>`)}</span>
                                                </div>
                                                <span class="type">${user.type}</span>
                                            </li>`;
                        });
                        $(container).html(htmlRender);
                        if (!$(container).is(':visible')) {
                            $(container).show(100);
                        }
                    } else if ($(container).is(':visible')) {
                        $(container).hide(100);
                    }
                },
            });
        }

        function setUserContent(elem) {
            let data = JSON.parse(decodeURIComponent($(elem).data('value')));
            const $wrap = $(elem).closest('.invite-container');
            $wrap.find('input[name="invite_to"]').val(data.username);
            $wrap.find('.invite-list').hide(100);
        }

        // Competition admins: one modal for inviting (invite-admin) and editing permissions (update-admin)
        (function () {
            const $modal = $('#add-admin');
            if (!$modal.length) return;
            const $form = $modal.find('form');
            const $full = $form.find('[data-mgt-perm-full]');
            const $others = $form.find('input[name="permissions[]"]').not($full);

            function syncFull() {
                const full = $full.prop('checked');
                $others.prop('disabled', full);
                if (full) $others.prop('checked', true);
            }
            $full.on('change', function () {
                if (!this.checked) $others.prop('checked', false);
                syncFull();
            });

            function open(mode, data) {
                $form[0].reset();
                $form.find('.invite-list').hide();
                const editing = mode === 'edit';
                $form.attr('data-action', editing ? 'update-admin' : 'invite-admin');
                $form.find('input[name="id"]').val(editing ? data.id : '');
                $form.find('[data-mgt-admin-search]').prop('hidden', editing);
                $form.find('[data-mgt-admin-name]').prop('hidden', !editing).text(editing ? data.name : '');
                $modal.find('[data-mgt-admin-title]').text(editing ? 'ویرایش دسترسی ادمین' : 'افزودن ادمین');
                $form.find('[data-mgt-admin-submit]').text(editing ? 'ذخیره دسترسی‌ها' : 'ارسال دعوت نامه');
                (editing ? data.permissions : []).forEach((value) => {
                    $form.find(`input[name="permissions[]"][value="${value}"]`).prop('checked', true);
                });
                syncFull();
                showPopup('#add-admin');
            }

            $(document).on('click', '[data-mgt-admin-open]', function () { open('invite'); });
            $(document).on('click', '[data-mgt-admin-edit]', function () {
                open('edit', {
                    id: $(this).attr('data-id'),
                    name: $(this).attr('data-name'),
                    permissions: JSON.parse($(this).attr('data-permissions') || '[]'),
                });
            });
        })();

        // Gallery / Dropzone — the drop box is #dropzone, previews use the Figma media card (#mgtMediaTpl)
        Dropzone.autoDiscover = false;
        const mgtVideoTypes = ['mp4', 'avi', 'mkv', 'mov'];
        function mgtSyncGallery() {
            $('[data-mgt-uploaded-label]').prop('hidden', !$('#mgtGalleryList .mgt-media__item').length);
        }
        function mgtMarkMedia(el, media) {
            const type = String(media.type || '').toLowerCase();
            $(el).attr({
                'data-id': media.id, 'data-alt': media.description, 'data-name': media.name,
                'data-size': media.size, 'data-type': type, 'data-url': JSON.stringify(media.url),
            }).toggleClass('is-video', mgtVideoTypes.includes(type))
                .toggleClass('is-pending', !!media.pending)
                .toggleClass('is-pending-removal', !!media.pendingRemoval);
        }
        var myDropzone = new Dropzone("div#dropzone", {
            paramName: "file",
            acceptedFiles: `.{{ implode(',.', config('app.media.competitions.validMimes')) }}`,
            maxFilesize: {{ \App\Competition\Commands\UploadMediaCompetitionCommand::maxVideoSize(auth()->user()) / 1024 }},
            timeout: 0, // large videos take longer than Dropzone's default 30s
            url: `{{ route('dashboard.competitions.action', [$competition->id, 'action' => 'upload-media']) }}`,
            uploadMultiple: true,
            parallelUploads: 1,
            previewsContainer: '#mgtGalleryList',
            previewTemplate: document.getElementById('mgtMediaTpl').innerHTML,
            thumbnailWidth: 364,
            thumbnailHeight: 242,
            init: loadGallery,
            // Reject before queueing: cancelling inside `sending` only shows Dropzone's "Upload canceled."
            accept: function (file, done) {
                const imageMaxMb = {{ (int) config('app.media.competitions.maxFileSize') / 1024 }};
                const isVideo = mgtVideoTypes.includes(file.name.split('.').pop().toLowerCase());
                if (!isVideo && file.size > imageMaxMb * 1024 * 1024) return done(`حجم تصویر نباید بیشتر از ${imageMaxMb} مگابایت باشد`);
                done({!! $competition->canUpload() ? '' : "'آپلود رسانه برای مسابقه تمام‌شده یا لغوشده امکان‌پذیر نیست'" !!});
            },
            sending: function (file, xhr, formData) {
                formData.append("_token", token);
            },
            success: function (file, response) {
                mgtMarkMedia(file.previewElement, response.result);
                $(file.previewElement).addClass('dz-success dz-complete');
                if (response.msg) showDashToast('success', response.msg);
            },
            removedfile: function (file) {
                const $el = $(file.previewElement);
                const media_id = $el.attr('data-id');
                const drop = function () { $el.remove(); mgtSyncGallery(); };
                if (typeof media_id === 'undefined') return drop();
                $.ajax({
                    url: `{{ route('dashboard.competitions.action', [$competition->id, 'action' => 'remove-media']) }}`,
                    type: "POST",
                    data: {_token: token, id: media_id},
                    beforeSend: showLoader,
                    success: function (response) {
                        if (!response.ok) return showDashToast('error', response.msg);
                        if (response.pending) {
                            $el.addClass('is-pending-removal');
                            return showDashToast('success', response.msg);
                        }
                        drop();
                    },
                    error: function (xhr) { showError(xhr.status); },
                    complete: closeLoader,
                });
            },
            dictFileTooBig: "حجم فایل شما بیشتر از حد مجاز است",
            dictInvalidFileType: "فایل وارد شده معتبر نمیباشد",
            dictResponseError: "خطایی از سمت سرور دریافت شد",
            dictCancelUpload: "لغو آپلود",
            dictCancelUploadConfirmation: "آیا شما از لغو آپلود اطمینان دارید ؟",
            dictMaxFilesExceeded: "شما حداکثر تعداد فایل برای آپلود را استفاده نموده اید"
        });

        myDropzone.on('addedfile', mgtSyncGallery);

        myDropzone.on('error', function (file, response) {
            const msg = typeof response === 'string' ? response : (response && response.msg) || 'خطا در آپلود فایل';
            $(file.previewElement).addClass('dz-error').find('[data-dz-errormessage]').text(msg);
            showDashToast('error', msg);
        });

        function loadGallery() {
            const dz = this;
            JSON.parse($('input#gallery-data').val()).forEach(function (media) {
                const mockFile = {name: media.name, size: media.size, accepted: true};
                dz.files.push(mockFile);
                dz.emit('addedfile', mockFile);
                dz.emit('thumbnail', mockFile, media.url.dropzone || media.url[Object.keys(media.url)[0]]);
                dz.emit('complete', mockFile);
                $(mockFile.previewElement).addClass('dz-success dz-complete')
                    .toggleClass('asThumbnail', !!media.asThumbnail).toggleClass('asBanner', !!media.asBanner);
                mgtMarkMedia(mockFile.previewElement, media);
            });
            mgtSyncGallery();
        }

        // Video card: play opens the original file
        $(document).on('click', '.mgt-media__play', function (e) {
            e.stopPropagation();
            const url = JSON.parse($(this).closest('.mgt-media__item').attr('data-url') || '{}');
            const src = url.original || url[Object.keys(url)[0]];
            if (src) window.open(src, '_blank', 'noopener');
        });

        $(document).on('click', '.dz-preview[data-type=png],.dz-preview[data-type=jpg],.dz-preview[data-type=jpeg]', function () {
            const media = $(this);
            let popup = '#set-media-info';
            const url = JSON.parse(media.attr('data-url'));
            if (typeof url.original === 'undefined') {
                url.original = url[Object.keys(url)[0]];
            }
            const html = `
     <div class="popup">
                <div class="content box-div">
                    <div class="box-div__header">
                        <h2>مشخصات رسانه</h2>
                        <i class="icon-close"></i>
                    </div>
                    <div class="box-div__form">
                        <form onsubmit="ajaxForm(this)" data-action="media-info" action="{{route('dashboard.competitions.action',$competition->id)}}" method="POST">
                            <input type="hidden" name="id" value="${media.attr('data-id')}">
                            <label>
                                تصویر اصلی
                                <div style="display:flex;justify-content:center;"><img src="${url.original}"></div>
                            </label>
                            <label>
                                متن جایگزین
                                <input type="text" placeholder="متن تصویر را بنویسید" name="alt" value="${typeof media.attr('data-alt') == 'undefined' ? '' : media.attr('data-alt')}">
                            </label>
                            <label class="checkbox">
                                <input name="asThumbnail" id="asThumbnail" value="1" type="checkbox" ${media.hasClass('asThumbnail') ? 'checked' : ''}>
                                گزینش به عنوان تصویر شاخص
                            </label>
                            <label class="checkbox">
                                <input name="asBanner" id="asBanner" value="1" type="checkbox" ${media.hasClass('asBanner') ? 'checked' : ''}>
                                گزینش به عنوان بنر مسابقه
                            </label>
                            <div class="actions">
                                <button class="success" type="submit">ذخیره</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            `;
            $(popup).html(html);
            showPopup(popup);
        });
        /* End dropzone */

        $(document).on('click', '.switch-step', function () {
            const step_id = $(this).data('step-id');
            $(`.step`).hide(200);
            $(`[data-step-section=${step_id}]`).show(200);
        });

        //Set Match Time
        $(document).on('click', '.set-time', function () {
            const match = $(this).parents('.match-item');
            const id = match.data('id');
            const start_at = match.data('start');


            const action =  id=="set-time-grouping" ? "set-time"  :   "set-match-time"  ;


            let popup = '#set-time';
            const html = `
            <div class="popup">
                <div class="content box-div">
                    <div class="box-div__header">
                        <h2>تعیین زمان برگذاری مسابقه</h2>
                        <i class="icon-close"></i>
                    </div>
                    <div class="box-div__form">
                        <form onsubmit="ajaxForm(this)" data-action="${action}" action="{{route('dashboard.competitions.action',$competition->id)}}" method="POST">
                            <label>
                                شناسه مسابقه
                                <code>${id}</code>
                                <input type="hidden" name="match_id" value="${id}">
                            </label>
                            <label>
                                زمان شروع مسابقه
                                <input class="pickedTime" type="hidden" name="start_at" value="${start_at}">
                                <div id="timePicker"></div>
                            </label>
                            <div class="actions">
                                <button class="success" type="submit">تنظیم زمان</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>`;
            $(popup).html(html);
            //datepicker for set time of matches
            $(popup).find('#timePicker').pDatepicker({
                inline: true,
                formatter: function (unix) {
                    $('#set-time input.pickedTime').val(parseInt(parseInt(unix) / 1000));
                },
                calendarType: 'persian',
                toolbox: {
                    calendarSwitch: {
                        enabled: true
                    }
                },
                navigator: {
                    scroll: {
                        enabled: false
                    }
                },
                maxDate: new persianDate().add('month', 3).valueOf(),
                minDate: new persianDate().add('hour', 1).valueOf(),
                timePicker: {
                    enabled: true,
                    meridian: {
                        enabled: false
                    },
                    second: {
                        enabled: false
                    }
                }
            });
            showPopup(popup);
        });

        // Set Restrict Reasons
        $(document).on('click','.restriction',function (){

            const action = $(this).attr('data-action');
            if (action === "restrict") {
                const participant_id = $(this).attr('data-player');
                const popup = '#restrict-reason';
                const html = `
                <div class="popup">
                    <div class="content box-div">
                        <div class="box-div__header">
                            <h2>دلیل محرومیت را وارد کنید</h2>
                            <i class="icon-close"></i>
                        </div>
                        <div class="box-div__form">
                            <form onsubmit="ajaxForm(this)" data-action="restrict" action="{{route('dashboard.competitions.action',$competition->id)}}" method="POST">
                                <input type="hidden" name="player" value="${participant_id}">

                                <div >
                                   <label for="c2">محرومیت زمانی  </label>
                                      <input name="isPeriod" value="1" id="c2" checked type="radio">
                                    <label >
                                           <input  type="text" class="deprivaion" placeholder="تا تاریخ">
                                           <input  name="restrictTo" type="hidden" class="" placeholder="تا تاریخ">
                                     </label>
                                </div>
                                <div >
                                       <input name="isPeriod" value="0" id="c2"  type="radio">
                                       <label for="c2">
                                       محرومیت دائم برای همه مسابقات من</label>
                                </div>

                                <label>
                                    دلیل محرومیت
                                    <textarea name="reason" placeholder="..."></textarea>
                                </label>
                                <div class="actions">
                                    <button class="success" type="submit">محروم کردن</button>
                                </div>
                            </form>
                        </div>
                    </div>`;
                $(popup).html(html);
                showPopup(popup);
                $(".deprivaion").pDatepicker({
                    "format": "HH:mm YYYY/MM/DD",
                    formatter: function (unix) {
                        $('input[name=restrictTo]').val(parseInt(parseInt(unix) / 1000));
                        let self = this;
                        let pdate = new persianDate(unix);
                        pdate.formatPersian = this.persianDigit;
                        return pdate.format(self.format);
                    },
                    initialValue: false,
                    calendarType: 'persian',
                    toolbox: {
                        calendarSwitch: {
                            enabled: true
                        }
                    },
                    navigator: {
                        scroll: {
                            enabled: false
                        }
                    },
                    maxDate: new persianDate().add('month', 3).valueOf(),
                    minDate: new persianDate().add('hour', 1).valueOf(),
                    timePicker: {
                        enabled: false,
                        meridian: {
                            enabled: false
                        },
                        second: {
                            enabled: false
                        }
                    }
                });

                /*     $(".deprivaion").persianDatepicker({
                         observer: true,
                         calendarType: 'gregorian',
                         format: "YYYY/MM/DD",
                         autoClose: true,
                         toolbox: {
                             calendarSwitch: {
                                 enabled: false
                             }
                         },
                         navigator: {
                             scroll: {
                                 enabled: false
                             }
                         },
                         setDate: null // تنظیم پیش‌فرض به خالی بودن
                     });*/

                $('input[name=isPeriod]').on('change', function () {
                    $('.deprivaion').toggle(200);
                });




            }else {
                actions(this);
            }
        });

        // Set Match Result
        $(document).on('click', '.add-new-match', function () {
            const match = $(this).parents('.match-item');
            const id = match.data('id');
            let result = []
            if (match.length>0) {
                result = JSON.parse(match.attr('data-result'));
            }

            let step = $(this).prevAll('.step-title').first().data('step');
            if(step ===undefined){
                step = $(this).parent().data('step');

            }
            console.log(step)

            let popup = '#set-result';
            const html = `
<div class="popup">
    <div class="content box-div">
        <div class="box-div__header">
            <h2>تعیین نتیجه مسابقه</h2>
            <i class="icon-close"></i>
        </div>

        <div class="box-div__form">
            <form onsubmit="ajaxForm(this)" data-action="add-match" action="{{route('dashboard.competitions.action',$competition->id)}}" method="POST" style="flex-direction: row; flex-wrap:wrap">
                <input type="hidden" name="step" value="${step}">
                <input type="hidden" name="competition_id" value="{{$competition->id}}">

                <input type="hidden" name="id" value="${result.id || ''}">

                <label class="col-lg-11 ml-2">
                    اطلاعات میزبان
                    <input type="text" name="host_name" placeholder="نام میزبان" value="${result?.host_name ?  result.host_name : ''}">
                    <input class="host_score" type="number" name="host_score" placeholder="امتیاز میزبان" value="${result?.host_score ?? ''}">
                </label>

                <label class="col-lg-11">
                    اطلاعات میهمان
                    <input type="text" name="guest_name" placeholder="نام میهمان" value="${result?.guest_name ?  result.guest_name : ''}">
                    <input class="guest_score" type="number" name="guest_score" placeholder="امتیاز میهمان" value="${result?.guest_score ?? ''}">
                </label>

                <label class="col-lg-24">
                    برنده مسابقه

                    <div class="choose-winner">
                        <input name="winner" id="host" value="host" type="radio" ${result.winner === result.host_name ? 'checked' : ''}/>
                        <label for="host">میزبان</label>

                        <input name="winner" id="tie" value="tie" type="radio" ${result.winner === 'tie' ? 'checked' : ''}/>
                        <label for="tie">مساوی</label>

                        <input name="winner" id="guest" value="guest" type="radio" ${result.winner === result.guest_name ? 'checked' : ''}/>
                        <label for="guest">میهمان</label>
                    </div>
                </label>


                <div class="actions mx-auto">
                    <button class="success" type="submit">ثبت نتیجه</button>
                </div>

            </form>
        </div>

    </div>
</div>
    `;
            $(popup).html(html);
            showPopup(popup);

        });

        $(document).on('click', '.set-result', function () {
            if ($(this).hasClass('disabled')) return;
            const match = $(this).parents('.match-item');
            const id = match.data('id');
            const result = JSON.parse(match.attr('data-result'));
            let haveBye = !(result.host.exists) || !(result.guest.exists);

            // iS League

            let popup = '#set-result';
            const esc = (v) => $('<div>').text(v == null ? '' : v).html();
            const side = (key, label) => {
                const p = result[key];
                if (!p.exists) {
                    return `<div class="mgt-result__side"><span class="mgt-result__label">${label}</span>
                        <div class="mgt-result__name is-empty">${label} ندارد</div>
                        <input class="${key}_score" type="hidden" name="${key}_score" value="0"></div>`;
                }
                return `<div class="mgt-result__side"><span class="mgt-result__label">${label}</span>
                    <a class="mgt-result__name" href="${esc(p.url)}" target="_blank">${esc(p.displayName)}</a>
                    <div class="mgt-result__stepper">
                        <button type="button" class="mgt-result__step" data-mgt-score="-1" aria-label="کاهش امتیاز ${label}"><img src="{{ asset('assets/img/icons/mgt-minus.svg') }}" alt=""></button>
                        <input class="${key}_score" type="number" inputmode="numeric" name="${key}_score" value="${esc(p.score || 0)}" aria-label="امتیاز ${label}">
                        <button type="button" class="mgt-result__step" data-mgt-score="1" aria-label="افزایش امتیاز ${label}"><img src="{{ asset('assets/img/icons/mgt-plus-20.svg') }}" alt=""></button>
                    </div></div>`;
            };
            const winnerOpt = (val, text, checked) => `<label class="mgt-result__opt"><input name="winner" id="${val}" value="${val}" type="radio" ${checked ? 'checked' : ''}><span>${text}</span></label>`;
            const html = `
            <div class="popup mgt-result">
                <div class="content box-div">
                    <div class="box-div__header">
                        <h2>تعیین نتیجه مسابقه</h2>
                        <i class="icon-close" role="button" aria-label="بستن"></i>
                    </div>
                    <div class="box-div__form">
                        <form onsubmit="ajaxForm(this)" data-action="set-result" action="{{route('dashboard.competitions.action',$competition->id)}}" method="POST">
                            <p class="mgt-result__sub">نتیجه نهایی مسابقه را ثبت کنید.</p>
                            <div class="mgt-result__id">
                                <span>شناسه مسابقه</span>
                                <span class="mgt-result__id-val"><code>${id}</code>
                                    <button type="button" class="mgt-result__copy" data-mgt-copy="${id}" aria-label="کپی شناسه"><img src="{{ asset('assets/img/icons/mgt-copy.svg') }}" alt=""></button></span>
                                <input type="hidden" name="match_id" value="${id}">
                            </div>
                            <div class="mgt-result__vs set-score">
                                ${side('host', 'میزبان')}
                                <div class="mgt-result__versus"><span>VS</span></div>
                                ${side('guest', 'میهمان')}
                            </div>
                            <div class="mgt-result__winner">
                                <span class="mgt-result__label mgt-result__label--lg">برنده مسابقه</span>
                                <div class="mgt-result__opts choose-winner">
                                    ${result.host.exists ? winnerOpt('host', 'میزبان', result.winner === 'host' || !result.guest.exists) : ''}
                                    ${competitionType !== 1 && result.host.exists && result.guest.exists ? winnerOpt('tie', 'مساوی', result.winner === 'tie') : ''}
                                    ${result.guest.exists ? winnerOpt('guest', 'میهمان', result.winner === 'guest' || !result.host.exists) : ''}
                                </div>
                            </div>
                            <label class="ct-check mgt-result__end">
                                <input name="is_end" value="1" ${(result.status.code === 5 || haveBye) ? 'checked' : ''} type="checkbox">
                                <span>مسابقه به پایان رسید</span>
                            </label>
                            <p class="mgt-result__note">در ثبت نتیجه دقت کنید؛ با فعال کردن این گزینه مسابقه به پایان می‌رسد.</p>
                            <button class="mgt-btn mgt-btn--primary mgt-btn--block" type="submit">ثبت نتیجه</button>
                        </form>
                    </div>
                </div>
            </div>`;
            $(popup).html(html);
            showPopup(popup);
        });

        // Score stepper (set-result modal)
        $(document).on('click', '.mgt-result__step', function () {
            const $input = $(this).siblings('input');
            $input.val(Math.max(0, (parseInt($input.val(), 10) || 0) + Number($(this).data('mgt-score')))).trigger('input');
        });

        // Number Input Validation
        $(document).on('input', '.set-score input', function () {
            const value = $(this).val();
            if (!/^[\-]?\d*\.?\d*$/.test(value)) {
                $(this).val(value.slice(0, -1)); // حذف آخرین کاراکتر نامعتبر
            }
        });

        // Auto-check winner
        $(document).on('input', '.set-score input', function () {
            updateWinner();
        });

        function updateWinner() {
            let hostScore = parseInt($('.set-score input.host_score').val()) || 0;
            let guestScore = parseInt($('.set-score input.guest_score').val()) || 0;

            if (hostScore > guestScore) {
                $('.choose-winner input#host').prop('checked', true);
            } else if (hostScore < guestScore) {
                $('.choose-winner input#guest').prop('checked', true);
            } else {
                $('.choose-winner input#tie').prop('checked', true); // در صورت تساوی
            }
        }

        // Auto-check winner on scroll (mousewheel)


        const slugInput = `#form-match__address`;
        const availableMessage = `.slug-available`;

        $(document).on('keyup', slugInput, function () {
            $(availableMessage).html('<span class="form-match__address-icon icon-reload2"></span><span class="form-match__address-message">در حال بررسی ...</span>');
            clearTimeout(typingTimer);
            typingTimer = setTimeout(function () {
                if ($(slugInput).val() !== '') {
                    $.ajax({
                        url: `{{route('dashboard.competitions.ajaxForm')}}`,
                        type: "GET",
                        data: {
                            action: 'check_slug',
                            slug: $(slugInput).val(),
                        },
                        success: function (response) {
                            $(slugInput).val(response.slug);
                            if (response.ok) {
                                $(availableMessage).html('<span class="form-match__address-icon icon-check"></span><span class="form-match__address-message">تبریک ، آدرس باز است.</span>');
                            } else if (response.slug !== $(slugInput).attr('data-value')) {
                                $(availableMessage).html('<span class="form-match__address-icon  icon-alert-tiangle"></span><span class="form-match__address-message">آدرس تکراری است.</span>');
                            } else {
                                $(availableMessage).html('');
                            }
                        }
                    });
                } else {
                    $(availableMessage).html('');
                }
            }, doneTypingInterval);
        }).on('keydown', slugInput, function () {
            clearTimeout(typingTimer);
        });

        // Set Callback & Confirm Alert for action ajax buttons & forms
        const confirmables = {
            // Figma 5477:212963 / 5477:213259 (card modal; white vs red info icon)
            start: {
                variant: 'card',
                className: 'dash-modal--mgt',
                title: 'آیا از شروع زودهنگام مسابقه اطمینان دارید ؟',
                description: 'مسابقه بطور خودکار در زمان تعیین شده در تنظیمات شروع خواهد شد ، در صورت تایید این زمان درنظر گرفته نخواهد شد و مسابقه از زمان تایید درنظر گرفته میشود .',
                note: 'دقت کنید که در صورت تایید امکان بازگشت و ثبت نام شرکت کننده جدید نخواهد بود!',
                confirmText: 'شروع مسابقه',
                cancelText: 'لغو',
            },
            cancel: {
                variant: 'card',
                className: 'dash-modal--mgt dash-modal--mgt-danger',
                title: 'آیا از لغو مسابقه اطمینان دارید ؟',
                description: 'کارمزد از درآمد بدست آمده کم شده و به حساب شرکت کنندگان برگشت داده میشود.',
                confirmText: 'لغو مسابقه',
                cancelText: 'برگشت',
            },
            // Figma 5419:210391 (shuffle) — same card for the league draw
            shuffle: {
                variant: 'card',
                className: 'dash-modal--mgt',
                title: 'چینش تمام مسابقات بصورت تصادفی انجام میشود',
                description: 'این اقدام غیرقابل بازگشت است و در گزارشات مسابقه ثبت خواهد شد',
                confirmText: 'تایید',
                cancelText: 'لغو',
            },
            drawLeague: {
                variant: 'card',
                className: 'dash-modal--mgt',
                title: 'قرعه کشی و هفته بندی لیگ انجام میشود',
                description: 'این اقدام غیرقابل بازگشت است و در گزارشات مسابقه ثبت خواهد شد',
                confirmText: 'تایید',
                cancelText: 'لغو',
            },
            "new-step": {
                variant: 'card',
                className: 'dash-modal--mgt',
                title: 'دقت کنید که تمامی نتایج به درستی ثبت شده باشد',
                description: 'این اقدام غیرقابل بازگشت است و در گزارشات مسابقه ثبت خواهد شد',
                confirmText: 'تایید',
                cancelText: 'لغو',
            },
            "cancel-invite": {
                icon: 'info',
                title: 'آیا از لغو این دعوتنامه اطمینان دارید ؟'
            },
            "cancel-admin-invite": {
                icon: 'info',
                title: 'آیا از لغو دعوتنامه این ادمین اطمینان دارید ؟'
            },
            "remove-admin": {
                icon: 'info',
                title: 'آیا از حذف این ادمین اطمینان دارید ؟'
            }
        };
        const reloadAfterAdminChange = (response) => {
            if (!response.ok) return;
            closePopup('#add-admin');
            setTimeout(() => location.reload(), 700);
        };
        const callbacks = {
            start: (elem,data,response) => {
                if (response.ok) window.mgtRefresh();
            },
            cancel: (elem,data,response) => {
                if (response.ok) {
                    setTimeout(() => {
                        location = "#settings";
                        location.reload(true);
                    }, 1000);
                }
            },
            "new-step": (elem, data, response) => {
                if (response.ok) {
                    setTimeout(() => window.location.reload(), 600);
                }
            },
            "add-match": (elem, data, response) => {
                if (response.ok) {
                    closePopup('#set-result');
                    setTimeout(() => window.mgtRefresh(), 600);
                }
            },
            // "set-match-time": (elem,data,response) => {
            //     if (response.ok) {
            //         setTimeout(() => {
            //             location = "#matches";
            //             if(response.isLeague){
            //                 location = "#matches?id="+response.isLeague;
            //             }
            //             location.reload(true);
            //         }, 1000);
            //     }
            // },
            "shuffle": (elem, data, response) => {
                if (response.ok) {
                    showLoader();
                    setTimeout(() => window.mgtRefresh(() => { closeLoader(); drawGuide('bracket'); }), 600);
                }
            },
            "drawLeague": (elem, data, response) => {
                if (response.ok) {
                    showLoader();
                    setTimeout(() => window.mgtRefresh(() => { closeLoader(); drawGuide('league'); }), 600);
                }
            },
            "set-time": (elem, data, response) => {
                if (response.ok) {
                    closePopup('#set-time');
                    window.mgtRefresh();
                }
            },
            "showMatches": (elem, data, response) => {
                if (response.ok) {
                    if ($(elem).data('id')) window.mgtRememberWeek($(elem).data('id'));
                    $(elem).addClass('is-active').attr('aria-pressed', 'true')
                        .siblings('.mgt-chipcard').removeClass('is-active').attr('aria-pressed', 'false');
                    $("#showMatch").html(response.html);
                    if (window.mgtInitTables) window.mgtInitTables($("#showMatch"));
                    if (window.mgtScheduleMatchTimers) window.mgtScheduleMatchTimers();
                }
            },
            "set-result": (elem, data, response) => {
                if (response.ok) {
                    closePopup('#set-result');
                    // swap the panes in place: the row, the stage buttons and the start / draw notes all follow the new result
                    window.mgtRefresh();
                }
            },
            makeGroups: (elem, data, response) => {
                if (response.ok) {
                    showDashConfirm({
                        variant: 'card',
                        className: 'dash-modal--mgt dash-modal--mgt-success',
                        title: 'گروه بندی با موفقیت انجام شد!',
                        confirmText: 'ادامه',
                        cancelText: 'ادامه',
                    }).then(() => window.mgtRefresh(() => drawGuide('groups')));
                }
            },
            restrict: (elem, data, response) => {
                if (response.ok) {
                    const player = $(elem).find('input[name=player]').val();
                    const restrictButton = $(`.restriction[data-player=${player}]`);
                    closePopup("#restrict-reason");
                    restrictButton.text("لغو محرومیت");
                    restrictButton.attr('data-action', 'unrestrict');
                }
            },
            unrestrict: (elem, data, response) => {
                if (response.ok){
                    $(elem).text("محرومیت");
                    $(elem).attr('data-action', 'restrict');
                }
            },
            "cancel-invite": (elem, data, response) => {
                if (response.ok) {
                    $(elem).parents('.invite-item').hide(200);
                }
            },
            "set-match-time": (elem, data, response) => {
                if (response.ok) {
                    closePopup('#set-time');
                    window.mgtRefresh();
                }
            },
            "accept-match-time": (elem, data, response) => {
                if (response.ok) {
                    closePopup('#set-time');
                    window.mgtRefresh();
                }
            },
            "invite": (elem, data, response) => {
                $(elem)[0].reset();
            },
            "invite-admin": (elem, data, response) => reloadAfterAdminChange(response),
            "update-admin": (elem, data, response) => reloadAfterAdminChange(response),
            "cancel-admin-invite": (elem, data, response) => reloadAfterAdminChange(response),
            "remove-admin": (elem, data, response) => reloadAfterAdminChange(response),
            // "set-result": (elem, data, response) => {
            //     setTimeout(() => {
            //         location = "#matches";
            //         if(response.isLeague){
            //             location = "#matches?id="+response.isLeague;
            //         }
            //         location.reload(true);
            //         let match = $(`.match-item[data-id=${data.get('match_id')}]`);
            //         match.attr('data-start', data.get('start_at'));
            //         match.find('.match-time').text(response.time);
            //
            //     }, 1000);

                // if (response.ok) {
                //     let match = $(`.match-item[data-id=${data.get('match_id')}]`);
                //     match.attr('data-result', JSON.stringify(response.result));
                //     match.find('.match-status').html(response.result.status.message);
                //     if (response.result.status.code === 5) {
                //         match.addClass('ended');
                //     } else {
                //         match.removeClass('ended');
                //     }
                // }
                // if($(`.match-item:not(.ended):not(:first-child)`).length){
                //     $(`button[data-action=new-step]`).prop('disabled',true);
                //     $(`button[data-action=shuffle]`).prop('disabled',false);
                // }else {
                //     $(`button[data-action=new-step]`).prop('disabled',false);
                //     $(`button[data-action=shuffle]`).prop('disabled',true);
                // }
            // },
            "media-info": (elem, data, response) => {
                let media = $(`.dz-preview[data-id=${response.result.id}]`);
                media.attr('data-alt', response.result.description);
                if (response.result.asThumbnail) {
                    $(`.dz-preview.asThumbnail`).removeClass('asThumbnail');
                    media.addClass('asThumbnail');
                } else {
                    media.removeClass('asThumbnail');
                }
                if (response.result.asBanner) {
                    $(`.dz-preview.asBanner`).removeClass('asBanner');
                    media.addClass('asBanner');
                } else {
                    media.removeClass('asBanner');
                }
            }
        }

        // After a draw / grouping: walk the organizer through what to do next
        function drawGuide(kind) {
            const steps = {
                bracket: {
                    title: 'قرعه‌کشی انجام شد',
                    description: 'مراحل بعدی: ۱) برای هر مسابقه زمان برگزاری را با دکمه «تعیین زمان» مشخص کنید. ۲) در صورت نیاز «زمان پایان مرحله» را تعیین کنید. ۳) بعد از رسیدن زمان هر بازی، نتیجه را ثبت کنید و در پایان مرحله روی «ثبت نتایج» بزنید.',
                },
                league: {
                    title: 'قرعه‌کشی و هفته‌بندی انجام شد',
                    description: 'مراحل بعدی: ۱) برای هر هفته «زمان پایان هفته» را تعیین کنید. ۲) زمان بازی‌های هر هفته را مشخص کنید. ۳) هفته‌ها به ترتیب برگزار می‌شوند؛ نتیجه‌ی هفته بعد پس از پایان هفته قبل قابل ثبت است. ۴) پس از ثبت همه‌ی نتایج، «ثبت و اتمام لیگ» را بزنید.',
                },
                groups: {
                    title: 'گروه‌بندی انجام شد',
                    description: 'مراحل بعدی: ۱) «زمان پایان مرحله» گروهی را تعیین کنید. ۲) زمان بازی‌های هر گروه را مشخص کنید و نتایج را ثبت کنید. ۳) بعد از پایان بازی‌ها، «ثبت نتایج» را بزنید تا قرعه‌کشی چارت حذفی فعال شود.',
                },
            }[kind];
            showDashConfirm({
                variant: 'card',
                className: 'dash-modal--mgt dash-modal--mgt-success',
                title: steps.title,
                description: steps.description,
                note: 'برای شروع رسمی مسابقه، در تب «مدیریت» روی «شروع مسابقه» بزنید یا تا زمان شروع تنظیم‌شده صبر کنید.',
                confirmText: 'متوجه شدم',
                cancelText: 'بستن',
            });
        }

        // An action blocked by an ordering rule (e.g. "draw first", "finish week 1 first"):
        // explain in a popup and, on confirm, take the organizer to the page that unblocks it.
        function guideTo(response) {
            const target = response.redirect || {};
            showDashConfirm({
                variant: 'card',
                className: 'dash-modal--mgt dash-modal--mgt-danger',
                title: response.msg,
                confirmText: 'تایید',
                cancelText: 'بستن',
            }).then((confirmed) => {
                if (!confirmed) return;
                if (typeof closePopup === 'function') closePopup('#set-result');
                $('[data-mgt-tab="' + (target.tab || 'matches') + '"]').first().trigger('click');
                if (target.week_id) {
                    const $chip = $('.mgt-chipcard[data-id="' + target.week_id + '"]');
                    if ($chip.length) {
                        actions($chip[0]);
                        $chip[0].scrollIntoView({behavior: 'smooth', block: 'center'});
                    }
                }
            });
        }

        // Action Buttons
        function actions(elem) {
            let action = $(elem).attr('data-action');
            if ($(elem).is('[data-blocked]')) return showDashToast('error', $(elem).attr('data-blocked'));
            // nothing drawn yet: skip the "start early" question, the server answers with the draw guidance popup
            if (action === 'start' && $(elem).is('[data-needs-draw]')) return actionRequest(elem);
            if (action in confirmables) {
                showDashConfirm(Object.assign({
                    title: confirmables[action].title || '',
                    confirmText: 'تایید',
                    cancelText: 'لغو',
                    danger: true,
                }, confirmables[action].variant ? confirmables[action] : {})).then((confirmed) => {
                    if (confirmed) {
                        actionRequest(elem);
                    }
                });
            }
            else {
                actionRequest(elem);
            }
        }
        function actionRequest(elem) {
            let data = {
                ...getDataAttributes(elem),
                _token: token
            };



            $.ajax({
                url: `{{route('dashboard.competitions.action',$competition->id)}}`,
                type: "POST",
                data: data,
                beforeSend: function () {
                    showLoader();
                },
                success: function (response) {
                    if (!response.ok && response.redirect) return guideTo(response);
                    showDashToast(response.ok ? 'success' : 'error', response.msg);
                    if (data.action in callbacks) {
                        callbacks[data.action](elem, data, response);
                    }
                },
                error: function (xhr) {
                    showError(xhr.status);
                },
                complete: function () {
                    closeLoader();
                }
            });
        }

        // Action Forms
        function ajaxForm(form) {
            event.preventDefault();
            let action = $(form).attr('data-action');
            if (action in confirmables) {
                showDashConfirm({
                    title: confirmables[action].title || '',
                    confirmText: 'تایید',
                    cancelText: 'لغو',
                    danger: true,
                }).then((confirmed) => {
                    if (confirmed) {
                        formRequest(form, action);
                    }
                });
            } else {
                formRequest(form, action);
            }
        }

        function formRequest(form, action) {
            let fd = new FormData(form);
            fd.append('_token', token);
            fd.append('action', action);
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
                    $('#add-participant').removeClass('active');
                    if (!response.ok && response.redirect) return guideTo(response);
                    showDashToast(response.ok ? 'success' : 'error', response.msg);
                    if (action in callbacks) {
                        callbacks[action](form, fd, response);
                    }
                },
                error: function (xhr) {
                    showError(xhr.status);
                },
                complete: function () {
                    closeLoader();
                }
            });
        }

        function getDataAttributes(elem, dataAttributes = ['action', 'player','info', 'id', 'start', 'status']) {
            let results = {};
            dataAttributes.forEach(function (attribute) {
                let dataValue = $(elem).attr(`data-${attribute}`);
                if (typeof dataValue !== 'undefined')
                    results[attribute] = $(elem).attr(`data-${attribute}`);
            });
            return results;
        }

        function num2str(num){
            const strings = ['صفرم','اول','دوم','سوم','چهارم','پنجم','ششم','هفتم','هشتم','نهم','دهم','یازدهم','دوازدهم','سیزدهم','چهاردهم','پانزدهم','شانزدهم','هفدهم','هجدهم','نوزدهم','بیستم'];
            return strings[num];
        }
    </script>
    @include('frontend.dashboard.partials.dl-pager-script')
    @include('frontend.dashboard.manage-tournament._script')



@endsection



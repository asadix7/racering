@extends('frontend.dashboard.layouts.master')
@section('title','ایجاد مسابقه جدید')
@section('body-class','dl-layout ct-layout')
@section('head')
    <link rel="stylesheet" href="{{ asset('assets/vendor/mapir') }}/css/mapp.min.css">
    <link rel="stylesheet" href="{{ asset('assets/vendor/mapir') }}/css/fa/style.css">
@endsection
@section('content')
    @php
        $isFake   = isset($draft) && $draft ? (bool) $draft->is_fake : request('fake') == 'yes';
        $teamSelected = !$isFake && (string) old('is_team', '0') === '1';
        $sInfo    = 2;
        $sSetting = 3;
        $sAwards  = $isFake ? null : 4;
        $sRestr   = $isFake ? 4 : 5;
        $sReview  = $isFake ? 5 : 6;
        $isLeague = $type_of_tournament === \App\Models\Enums\CompetitionTypes::LEAGUE;
        $isGroup  = $type_of_tournament === \App\Models\Enums\CompetitionTypes::GROUP;
        $oldAwards  = array_values((array) old('awards', ['', '']));
        $oldChances = array_values((array) old('retryChances', ['']));
        $ico = fn ($file) => asset('assets/img/icons/' . $file);
    @endphp

    <form id="com_form" class="ct" method="post" action="{{ route('dashboard.competitions.store') }}" novalidate
          data-commission="{{ $commission }}" data-step-first="{{ $sInfo }}" data-step-last="{{ $sReview }}"
          data-error-fields='@json(array_keys($errors->messages()))'>
        @csrf
        <input type="hidden" name="game_type" value="{{ $type_id }}">
        <input type="hidden" name="is_fake" value="{{ $isFake ? 1 : 0 }}">
        <input type="hidden" name="publish" value="1" id="set_draft_type">
        <input type="hidden" name="_description_text" value="{{ old('_description_text', '') }}">
        <input type="hidden" name="_rules_text" value="{{ old('_rules_text', '') }}">
        @if(!empty($draft))
            <input type="hidden" name="draft" value="{{ $draft->id }}">
        @endif

        @include('frontend.dashboard.create-tournament._head', [
            'current' => $sInfo, 'fake' => $isFake, 'backUrl' => route('dashboard.competitions.create'),
        ])

        @if($errors->any())
            <div class="ct__errors" role="alert">
                ایجاد مسابقه انجام نشد:
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ───────────── Step 2: اطلاعات ───────────── --}}
        <section class="ct-step ct-body is-active" data-ct-step="{{ $sInfo }}">
            <h2 class="ct-heading">اطلاعات مسابقه</h2>

            <div class="ct-row">
                <label class="ct-field">
                    <input class="ct-input" id="ct-title" name="title" type="text" value="{{ old('title') }}"
                           placeholder="نام مسابقه" aria-label="نام مسابقه" required>
                </label>
                @unless($isFake)
                    <div class="ct-field ct-field--slug">
                        <div class="ct-slug">
                            <input class="ct-input" id="ct-slug" name="slug" type="text" value="{{ old('slug') }}"
                                   placeholder="آدرس" aria-label="آدرس">
                            <span class="ct-slug__domain">{{ url('/t') }}/</span>
                        </div>
                        <span class="ct-slug__status" data-ct-slug-status aria-live="polite"></span>
                    </div>
                @endunless
            </div>

            <textarea class="ct-textarea" id="ct-description" name="description" placeholder="توضیحات مسابقه"
                      aria-label="توضیحات مسابقه" required>{{ old('_description_text', old('description')) }}</textarea>

            <div class="ct-field">
                <textarea class="ct-textarea" id="ct-rules" name="rules" placeholder="قوانین مسابقه"
                          aria-label="قوانین مسابقه">{{ old('_rules_text', old('rules')) }}</textarea>
                <p class="ct-warn">(در صورت خالی گذاشتن، از قوانین پیش فرض سایت استفاده می‌شود.)</p>
            </div>

            @if($isGroup)
                <div class="ct-row">
                    <label class="ct-field">
                        <span class="ct-field__label">تعداد گروه ها</span>
                        <input class="ct-input" type="number" step="1" min="1" name="count_of_group" required
                               value="{{ old('count_of_group') }}" placeholder="تعداد گروه ها">
                    </label>
                    <label class="ct-field">
                        <span class="ct-field__label">تعداد شرکت کننده در هر گروه</span>
                        <input class="ct-input" type="number" step="1" min="2" name="count_of_each_group_members" required
                               value="{{ old('count_of_each_group_members') }}" placeholder="تعداد شرکت کننده در هر گروه">
                    </label>
                    <label class="ct-field">
                        <span class="ct-field__label">تعداد صعود کننده به مرحله حذفی در هر گروه</span>
                        <input class="ct-input" type="number" step="1" min="1" name="count_of_each_group_goNext" required
                               value="{{ old('count_of_each_group_goNext') }}" placeholder="تعداد صعود کننده در هر گروه">
                    </label>
                </div>
                <div class="ct-group">
                    <span class="ct-label">نوع حذفی</span>
                    @php $mode = old('elimination_mode', 'single'); @endphp
                    <div class="ct-chips">
                        <label class="ct-chip ct-chip--lg"><input type="radio" name="elimination_mode" value="single" {{ $mode === 'single' ? 'checked' : '' }}>تک حذفی</label>
                        <label class="ct-chip ct-chip--lg"><input type="radio" name="elimination_mode" value="double" {{ $mode === 'double' ? 'checked' : '' }}>دو حذفی</label>
                    </div>
                </div>
            @else
                <label class="ct-field ct-field--227">
                    <span class="ct-field__label">ظرفیت شرکت کننده (حداکثر {{ $maxCapacity }} نفر)</span>
                    <span class="ct-select">
                        <select name="capacity" id="form-capacity-input" data-max="{{ $maxCapacity }}" required>
                            <option value="" disabled {{ old('capacity') ? '' : 'selected' }}>انتخاب ظرفیت</option>
                            @for($c = 2; $c <= $maxCapacity; $c += 2)
                                <option value="{{ $c }}" {{ old('capacity') == $c ? 'selected' : '' }}>{{ $c }}</option>
                            @endfor
                        </select>
                        <span class="dl-ico" style="--s:24px;--ico:url('{{ $ico('dl-arrow-down.svg') }}')"></span>
                    </span>
                    @if(!$user->is_VIP && ($proMaxCapacity ?? 0) > $maxCapacity)
                        @include('frontend.dashboard.partials.pro-lock', ['text' => 'ظرفیت بیشتر برای کاربران پرو', 'note' => 'کاربران پرو می‌توانند تا ' . $proMaxCapacity . ' نفر ظرفیت تعیین کنند.'])
                    @endif
                </label>
            @endif

            @if($isLeague || $isGroup)
                <div class="ct-group">
                    <span class="ct-label">اولویت بندی تیم ها در شرایط امتیاز برابر</span>
                    @php $priority = old('priority', 'goal_difference'); @endphp
                    <div class="ct-chips">
                        <label class="ct-chip ct-chip--lg"><input type="radio" name="priority" value="goal_difference" {{ $priority === 'goal_difference' ? 'checked' : '' }}>تفاضل گل</label>
                        <label class="ct-chip ct-chip--lg"><input type="radio" name="priority" value="face_to_face_game" {{ $priority === 'face_to_face_game' ? 'checked' : '' }}>بازی رو در رو</label>
                    </div>
                    <input type="hidden" name="goal_difference" id="goal_difference">
                    <input type="hidden" name="face_to_face_game" id="face_to_face_game">
                </div>
            @else
                <div class="ct-group">
                    <span class="ct-label">برگزاری مسابقه رده بندی بین بازندگان مرحله نیمه نهایی</span>
                    @php $third = (string) old('third_place', '0'); @endphp
                    <div class="ct-chips">
                        <label class="ct-chip ct-chip--lg"><input type="radio" name="third_place" value="1" {{ $third === '1' ? 'checked' : '' }}>بله</label>
                        <label class="ct-chip ct-chip--lg"><input type="radio" name="third_place" value="0" {{ $third !== '1' ? 'checked' : '' }}>خیر</label>
                    </div>
                </div>
            @endif
        </section>

        {{-- ───────────── Step 3: تنظیمات ───────────── --}}
        <section class="ct-step ct-body" data-ct-step="{{ $sSetting }}">
            <h2 class="ct-heading">تنظیمات مسابقه</h2>

            <div class="ct-grid">
                <div class="ct-row ct-row--end">
                    <label class="ct-field ct-field--287">
                        <span class="ct-field__label">بازی مورد نظر</span>
                        <span class="ct-select">
                            <select name="game_id" id="ct-game" @unless($isFake) aria-describedby="ct-team-availability" @endunless required>
                                <option value="" disabled {{ old('game_id') ? '' : 'selected' }}>بازی را انتخاب کنید</option>
                                @foreach($games as $game)
                                    <option value="{{ $game->id }}" data-teams-enabled="{{ (int) $game->teams_enabled }}" {{ old('game_id') == $game->id ? 'selected' : '' }}>{{ $game->name('en') }}</option>
                                @endforeach
                            </select>
                            <span class="dl-ico" style="--s:24px;--ico:url('{{ $ico('dl-arrow-down.svg') }}')"></span>
                        </span>
                        @unless($isFake)
                            <span class="ct-team-game-note" id="ct-team-availability" data-ct-team-availability role="status"></span>
                        @endunless
                    </label>
                    @unless($isFake)
                        <div class="ct-field ct-field--note">
                            <input class="ct-input" id="form-game__entry-input" type="number" step="1000" min="0"
                                   name="entry_price" value="{{ old('entry_price') }}" data-max="{{ $maxEntryPrice }}"
                                   placeholder="هزینه شرکت در مسابقه (بر حسب تومان)" aria-label="هزینه شرکت در مسابقه (بر حسب تومان)">
                            <p class="ct-warn ct-field__note">ورودی رایگان در صورت خالی گذاشتن</p>
                        </div>
                    @endunless
                </div>

                <div class="ct-row">
                    <label class="ct-field">
                        <span class="ct-field__label">زمان شروع</span>
                        <span class="ct-select">
                            <input type="text" id="ct-start" readonly placeholder="زمان شروع را انتخاب کنید" autocomplete="off" required data-alt="start_at">
                            <span class="dl-ico" style="--s:24px;--ico:url('{{ $ico('ct-calendar-2.svg') }}')"></span>
                        </span>
                        <input type="hidden" name="start_at" value="{{ old('start_at') }}">
                    </label>
                    @unless($isFake)
                        <label class="ct-field">
                            <span class="ct-field__label">مهلت ثبت نام</span>
                            <span class="ct-select">
                                <input type="text" id="ct-deadline" readonly placeholder="مهلت ثبت نام را انتخاب کنید" autocomplete="off" data-alt="registration_deadline">
                                <span class="dl-ico" style="--s:24px;--ico:url('{{ $ico('ct-calendar-2.svg') }}')"></span>
                            </span>
                            <input type="hidden" name="registration_deadline" value="{{ old('registration_deadline') }}">
                        </label>
                    @else
                        <span></span>
                    @endunless
                </div>
            </div>

            @unless($isFake)
                <fieldset class="ct-team-settings" data-ct-team-settings>
                    <legend>شیوه شرکت در مسابقه</legend>
                    <div class="ct-row ct-team-roster-row">
                    <label class="ct-field">
                        <span class="ct-field__label">نوع مسابقه</span>
                        <select class="ct-input" name="is_team">
                            <option value="0" @selected(!old('is_team'))>انفرادی</option>
                            <option value="1" @selected(old('is_team'))>تیمی</option>
                        </select>
                    </label>
                    <label class="ct-field" data-ct-team-field @if(!$teamSelected) hidden @endif>
                        <span class="ct-field__label">تعداد بازیکنان اصلی تیم</span>
                        <input class="ct-input" type="number" name="team_starter_count" min="1" max="65535" step="1" @if($teamSelected) required @else disabled @endif value="{{ old('team_starter_count') }}">
                    </label>
                    <label class="ct-field" data-ct-team-field @if(!$teamSelected) hidden @endif>
                        <span class="ct-field__label">تعداد بازیکنان ذخیره تیم</span>
                        <input class="ct-input" type="number" name="team_reserve_count" min="0" max="65535" step="1" @if($teamSelected) required @else disabled @endif value="{{ old('team_reserve_count', 0) }}">
                    </label>
                    </div>
                    @php
                        $refundPolicy = \App\Services\Competition\TeamCompetitionSettings::refundPercentage();
                    @endphp
                    <div class="ct-field ct-field--287" data-ct-team-field @if(!$teamSelected) hidden @endif>
                        <span class="ct-field__label">درصد بازپرداخت انصراف تیم (سیاست مدیریت)</span>
                        <output class="ct-input" data-ct-refund-policy>{{ $refundPolicy }}٪</output>
                        <p class="ct-team-settings-note">این نرخ توسط مدیریت تعیین و هنگام انتشار ثبت می‌شود.</p>
                        <input type="hidden" name="team_refund_policy_quote" min="0" max="100" value="{{ $refundPolicy }}" @disabled(!$teamSelected)>
                    </div>
                    <p class="ct-team-settings-note" data-ct-team-field @if(!$teamSelected) hidden @endif>تیم باید حداقل به تعداد بازیکنان اصلی، عضو واجد شرایط داشته باشد و دقیقاً همین تعداد را در ترکیب اصلی ثبت کند. تعداد ذخیره، سقف مجاز بازیکنان ذخیره است. ظرفیت مسابقه بر حسب تعداد تیم است. انتشار برای مسابقات تیمی عمومی رایگان یا پولی، بدون تلاش مجدد، پیامک یا محدودیت انفرادی فعال است. جایزه نقدی از کیف پول برگزارکننده تأمین می‌شود. کارمزد ایجاد طبق تنظیمات سایت محاسبه می‌شود.</p>
                </fieldset>
            @endunless

            <div class="ct-field ct-field--287 ct-multi" data-ct-multi data-old='@json(array_map('intval', (array) old('platforms', [])))'>
                <span class="ct-field__label" id="ct-platforms-label">پلتفرم ها</span>
                <span class="ct-select">
                    <button type="button" class="ct-select__value is-empty" data-ct-multi-toggle aria-haspopup="listbox"
                            aria-expanded="false" aria-labelledby="ct-platforms-label">انتخاب کنید</button>
                    <span class="dl-ico" style="--s:24px;--ico:url('{{ $ico('dl-arrow-down.svg') }}')"></span>
                </span>
                <div class="ct-multi__menu" role="listbox" aria-multiselectable="true" data-ct-multi-menu>
                    <div class="ct-multi__empty">ابتدا بازی را انتخاب کنید</div>
                </div>
            </div>
        </section>

        {{-- ───────────── Step 4: جوایز ───────────── --}}
        @unless($isFake)
            <section class="ct-step ct-body" data-ct-step="{{ $sAwards }}">
                <button type="button" class="ct-draft" data-ct-draft>
                    ذخیره به عنوان پیش نویس
                    <span class="dl-ico ct-draft__ico" style="--s:13.333px;--ico:url('{{ $ico('ct-save.svg') }}')"></span>
                </button>

                <div class="ct-group ct-group--8">
                    <div class="ct-title-row">
                        <h2 class="ct-heading">تعیین جوایز</h2>
                        <span class="ct-option__desc">(بر حسب تومان)</span>
                    </div>
                    <p class="ct-sub">مبالغ جایزه از موجودی حساب شما کم میشود.</p>
                    @if(!$user->is_VIP)
                        <p class="ct-warn">حداکثر مجموع جوایز برابراست با {{ number_format($MaxTotalAwards) }}</p>
                        @include('frontend.dashboard.partials.pro-lock', ['text' => 'سقف جوایز بیشتر برای کاربران پرو', 'note' => 'کاربران پرو می‌توانند مجموع جوایز بالاتری تعیین کنند.'])
                    @endif
                    <p class="ct-warn">در صورت خالی گذاشتن فیلد جایزه ای برای فرد درنظر گرفته نمیشود</p>
                </div>

                <div class="ct-group ct-group--8 awards" data-ct-awards data-max="{{ $maxAwards }}" data-maxtotal="{{ $MaxTotalAwards }}">
                    @foreach($oldAwards as $index => $award)
                        <input class="ct-input ct-field--432 awards-input" name="awards[{{ $index }}]" value="{{ $award }}"
                               type="number" step="1000" min="1000" placeholder="جایزه نفر {{ number2string($index + 1) }}"
                               aria-label="جایزه نفر {{ number2string($index + 1) }}">
                    @endforeach
                </div>
                <button type="button" class="ct-add" data-ct-add-award>
                    افزودن
                    <img src="{{ $ico('acs-plus.svg') }}" alt="">
                </button>

                <div class="ct-notice">
                    <img src="{{ $ico('fin-info-square-green.svg') }}" alt="">
                    در صورت نیاز به تغییر جایزه پس از ثبت بازی ، نیاز است از طریق تیکت اطلاع دهید
                </div>

                <div class="ct-divider"></div>

                @php $retry = (string) old('hasRetryChances', '0'); @endphp
                <div class="ct-group">
                    <span class="ct-label">امکان خرید جایگاه</span>
                    <div class="ct-chips">
                        <label class="ct-chip ct-chip--sel-thin"><input type="radio" name="hasRetryChances" value="1" data-max="{{ $maxChances }}" {{ $retry === '1' ? 'checked' : '' }} data-ct-toggle="retry">بله</label>
                        <label class="ct-chip ct-chip--sel-thin"><input type="radio" name="hasRetryChances" value="0" {{ $retry !== '1' ? 'checked' : '' }} data-ct-toggle="retry">خیر</label>
                    </div>
                    <div class="ct-group" data-ct-toggle-target="retry">
                        <div class="ct-group ct-group--8">
                            <p class="ct-warn">مبلغ تعیین شده با مبلغ ورودی جمع خواهد شد.</p>
                            <p class="ct-warn">در صورت خالی گذاشتن فیلد در نظر گرفته نمیشود</p>
                        </div>
                        <div class="ct-group ct-group--8" data-ct-chances data-max="{{ $maxChances }}">
                            @foreach($oldChances as $index => $chance)
                                <input class="ct-input ct-field--432 chances-input" name="retryChances[{{ $index }}]" value="{{ $chance }}"
                                       type="number" step="1000" placeholder="هزینه {{ $index + 1 }} تلاش مجدد"
                                       aria-label="هزینه {{ $index + 1 }} تلاش مجدد">
                            @endforeach
                        </div>
                        <button type="button" class="ct-add" data-ct-add-chance>
                            افزودن
                            <img src="{{ $ico('acs-plus.svg') }}" alt="">
                        </button>
                    </div>
                </div>
            </section>
        @endunless

        {{-- ───────────── Step 5: محدودیت‌ها ───────────── --}}
        <section class="ct-step ct-body" data-ct-step="{{ $sRestr }}">
            <button type="button" class="ct-draft" data-ct-draft>
                ذخیره به عنوان پیش نویس
                <span class="dl-ico ct-draft__ico" style="--s:13.333px;--ico:url('{{ $ico('ct-save.svg') }}')"></span>
            </button>
            <h2 class="ct-heading">محدودیت‌ها، مکان و قوانین</h2>

            @php $presence = (string) old('is_presence', '0'); @endphp
            <div class="ct-group">
                <span class="ct-label">مکان مسابقه</span>
                <div class="ct-location">
                    <div class="ct-location__fields">
                        <div class="ct-chips">
                            <label class="ct-chip ct-chip--sel-thin"><input type="radio" name="is_presence" value="0" {{ $presence !== '1' ? 'checked' : '' }} data-ct-toggle="presence">مسابقه آنلاین است</label>
                            <label class="ct-chip ct-chip--sel-thin"><input type="radio" name="is_presence" value="1" {{ $presence === '1' ? 'checked' : '' }} data-ct-toggle="presence">مسابقه حضوری است</label>
                        </div>
                        <div class="ct-location__fields" data-ct-toggle-target="presence">
                            <div class="ct-row ct-row--end">
                                <label class="ct-field">
                                    <span class="ct-field__label">استان شرکت کننده</span>
                                    <span class="ct-select">
                                        <select id="ct-province" name="province" data-ct-province="#ct-city">
                                            <option value="" disabled {{ old('province') ? '' : 'selected' }}>استان را انتخاب کنید</option>
                                            @foreach($provinces as $province)
                                                <option value="{{ $province->id }}" {{ old('province') == $province->id ? 'selected' : '' }}>{{ $province->name }}</option>
                                            @endforeach
                                        </select>
                                        <span class="dl-ico" style="--s:24px;--ico:url('{{ $ico('dl-arrow-down.svg') }}')"></span>
                                    </span>
                                </label>
                                <label class="ct-field">
                                    <span class="ct-field__label">شهر شرکت کننده</span>
                                    <span class="ct-select">
                                        <select id="ct-city" name="city" data-selected="{{ old('city') }}">
                                            <option value="" disabled selected>شهر را انتخاب کنید</option>
                                        </select>
                                        <span class="dl-ico" style="--s:24px;--ico:url('{{ $ico('dl-arrow-down.svg') }}')"></span>
                                    </span>
                                </label>
                            </div>
                            <textarea class="ct-textarea ct-textarea--fill" name="address" maxlength="255"
                                      placeholder="آدرس محل برگزاری" aria-label="آدرس محل برگزاری">{{ old('address') }}</textarea>
                        </div>
                    </div>
                    <div class="ct-location__map" data-ct-toggle-target="presence">
                        <div id="map"></div>
                        <input type="hidden" name="latitude" value="{{ old('latitude') ?? '35.6997021054039' }}">
                        <input type="hidden" name="longitude" value="{{ old('longitude') ?? '51.33811120184514' }}">
                        <div class="ct-notice ct-notice--full">
                            برای انتخاب لوکیشن دقیق محل برگزاری میتوانید در دسکتاپ از دکمه های ترکیبی Ctrl+اسکرول موس و در موبایل و تبلت از زوم دو انگشتی استفاده کنید. و در انتها روی محل مورد نظر کلیک کنید.
                        </div>
                    </div>
                </div>
            </div>

            <div class="ct-divider"></div>

            @unless($isFake)
            @php $restricted = (string) old('have_restrictions', '0'); @endphp
            <div class="ct-group">
                <span class="ct-label">محدودیت ثبت نام برای کاربران</span>
                <div class="ct-chips">
                    <label class="ct-chip ct-chip--sel-thin"><input type="radio" name="have_restrictions" value="1" {{ $restricted === '1' ? 'checked' : '' }} data-ct-toggle="restrict">بله</label>
                    <label class="ct-chip ct-chip--sel-thin"><input type="radio" name="have_restrictions" value="0" {{ $restricted !== '1' ? 'checked' : '' }} data-ct-toggle="restrict">خیر</label>
                </div>
                <div class="ct-restrict" data-ct-toggle-target="restrict">
                    <div class="ct-restrict__row">
                        <label class="ct-field ct-field--287">
                            <span class="ct-field__label">استان شرکت کننده</span>
                            <span class="ct-select">
                                <select id="ct-r-province" name="restric_province" data-ct-province="#ct-r-city">
                                    <option value="" {{ old('restric_province') ? '' : 'selected' }}>بدون محدودیت</option>
                                    @foreach($provinces as $province)
                                        <option value="{{ $province->id }}" {{ old('restric_province') == $province->id ? 'selected' : '' }}>{{ $province->name }}</option>
                                    @endforeach
                                </select>
                                <span class="dl-ico" style="--s:24px;--ico:url('{{ $ico('dl-arrow-down.svg') }}')"></span>
                            </span>
                        </label>
                        <label class="ct-field ct-field--287">
                            <span class="ct-field__label">شهر شرکت کننده</span>
                            <span class="ct-select">
                                <select id="ct-r-city" name="restric_city" data-selected="{{ old('restric_city') }}">
                                    <option value="" selected>بدون محدودیت</option>
                                </select>
                                <span class="dl-ico" style="--s:24px;--ico:url('{{ $ico('dl-arrow-down.svg') }}')"></span>
                            </span>
                        </label>
                    </div>
                    <div class="ct-restrict__row">
                        @php $gender = (string) old('gender', '0'); @endphp
                        <label class="ct-field ct-field--287">
                            <span class="ct-field__label">جنسیت</span>
                            <span class="ct-select">
                                <select name="gender">
                                    <option value="0" {{ $gender === '0' ? 'selected' : '' }}>بدون محدودیت</option>
                                    <option value="1" {{ $gender === '1' ? 'selected' : '' }}>مرد</option>
                                    <option value="2" {{ $gender === '2' ? 'selected' : '' }}>زن</option>
                                </select>
                                <span class="dl-ico" style="--s:24px;--ico:url('{{ $ico('dl-arrow-down.svg') }}')"></span>
                            </span>
                        </label>
                        @foreach(['min_age' => 'سن شرکت کننده از', 'max_age' => 'سن شرکت کننده تا'] as $field => $label)
                            <label class="ct-field ct-field--287">
                                <span class="ct-field__label">{{ $label }}</span>
                                <span class="ct-select">
                                    <select name="{{ $field }}">
                                        <option value="" {{ old($field) ? '' : 'selected' }}>انتخاب کنید</option>
                                        @for($age = 1; $age <= 100; $age++)
                                            <option value="{{ $age }}" {{ old($field) == $age ? 'selected' : '' }}>{{ $age }}</option>
                                        @endfor
                                    </select>
                                    <span class="dl-ico" style="--s:24px;--ico:url('{{ $ico('dl-arrow-down.svg') }}')"></span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <div class="ct-restrict__row">
                        @foreach(['ranking_from' => 'رتبه شرکت کننده از', 'ranking_to' => 'رتبه شرکت کننده تا'] as $field => $label)
                            <label class="ct-field ct-field--287">
                                <span class="ct-field__label">{{ $label }}</span>
                                <span class="ct-select">
                                    <input type="number" min="1" name="{{ $field }}" list="ct-rank-list" value="{{ old($field) }}"
                                           placeholder="وارد کنید یا انتخاب کنید">
                                    <span class="dl-ico" style="--s:24px;--ico:url('{{ $ico('dl-arrow-down.svg') }}')"></span>
                                </span>
                            </label>
                        @endforeach
                        <datalist id="ct-rank-list">
                            @foreach([1, 5, 10, 20, 50, 100] as $rank)
                                <option value="{{ $rank }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                </div>
            </div>

            <div class="ct-divider"></div>
            @endunless

            @php $private = (string) old('is_private', '0'); @endphp
            <div class="ct-group">
                <span class="ct-label">مسابقه خصوصی است</span>
                <div class="ct-chips">
                    <label class="ct-chip ct-chip--sel-thin"><input type="radio" name="is_private" value="1" {{ $private === '1' ? 'checked' : '' }}>بله</label>
                    <label class="ct-chip ct-chip--sel-thin"><input type="radio" name="is_private" value="0" {{ $private !== '1' ? 'checked' : '' }}>خیر</label>
                </div>
            </div>

            @if(!$isFake)
                @php $sms = (string) old('want_send_sms', '0'); @endphp
                <div class="ct-group">
                    <span class="ct-label">مایل به ارسال پیامک به شرکت کننده و کسر آن از حسابم هستم</span>
                    @if($allowSentSMSToParticipants)
                        <div class="ct-chips">
                            <label class="ct-chip ct-chip--sel-thin"><input type="radio" name="want_send_sms" value="1" {{ $sms === '1' ? 'checked' : '' }}>بله</label>
                            <label class="ct-chip ct-chip--sel-thin"><input type="radio" name="want_send_sms" value="0" {{ $sms !== '1' ? 'checked' : '' }}>خیر</label>
                        </div>
                    @else
                        <div class="ct-chips pro-locked-field" aria-disabled="true">
                            <label class="ct-chip ct-chip--sel-thin"><input type="radio" disabled>بله</label>
                            <label class="ct-chip ct-chip--sel-thin"><input type="radio" disabled checked>خیر</label>
                        </div>
                        @include('frontend.dashboard.partials.pro-lock', ['text' => 'ارسال پیامک ویژه کاربران پرو', 'note' => 'ارسال پیامک به شرکت‌کنندگان فقط برای کاربران پرو فعال است.'])
                    @endif
                </div>
            @endif
        </section>

        {{-- ───────────── Step 6: بازبینی ───────────── --}}
        <section class="ct-step ct-review" data-ct-step="{{ $sReview }}">
            <div class="ct-summary">
                <div class="ct-summary__inner" data-ct-summary></div>
            </div>
            <div class="ct-confirm">
                @unless($isFake)
                    <div class="ct-confirm__fee">
                        <span>میزان کارمزد ایجاد مسابقه:</span>
                        <span><span id="commission">0</span> تومان</span>
                    </div>
                @endunless
                <label class="ct-check">
                    <input type="checkbox" name="Acceptrules" value="1" {{ old('Acceptrules') ? 'checked' : '' }}>
                    <span><a href="{{ route('rules') }}" target="_blank">قوانین</a> را مطالعه کردم و میپذیرم</span>
                </label>
            </div>
        </section>

        <div class="ct-divider" data-ct-footer-divider></div>

        <div class="ct-actions">
            <a href="{{ route('dashboard.competitions') }}" class="ct-btn ct-btn--cancel">انصراف</a>
            <div class="ct-actions__main">
                <button type="button" class="ct-btn ct-btn--draft" data-ct-draft data-ct-draft-footer hidden>
                    پیش نویس
                    <span class="dl-ico" style="--s:20px;--ico:url('{{ $ico('ct-save.svg') }}')"></span>
                </button>
                <button type="button" class="ct-btn ct-btn--back" data-ct-prev>
                    <span class="dl-ico" style="--s:20px;--ico:url('{{ $ico('ct-arrow-right.svg') }}')" data-ct-prev-icon></span>
                    <span class="dl-ico" style="--s:20px;--ico:url('{{ $ico('ct-edit.svg') }}')" data-ct-edit-icon hidden></span>
                    <span data-ct-prev-label>مرحله قبل</span>
                </button>
                <button type="button" class="ct-btn ct-btn--primary" data-ct-next>
                    <span data-ct-next-label>ادامه</span>
                    <img data-ct-next-icon src="{{ $ico('ct-arrow-left.svg') }}" alt="">
                </button>
            </div>
        </div>
    </form>

    {{-- Publish confirmation (Figma 3755:211770) --}}
    <div class="ct-modal" id="ct-publish-modal" role="dialog" aria-modal="true" aria-labelledby="ct-modal-title" aria-describedby="ct-modal-desc">
        <div class="ct-modal__overlay" data-ct-modal-close></div>
        <div class="ct-modal__box">
            <div class="ct-modal__header">
                <button type="button" class="ct-modal__close" data-ct-modal-close aria-label="بستن">
                    <span class="dl-ico" style="--s:24px;--ico:url('{{ $ico('dl-modal-x-close.svg') }}')"></span>
                </button>
            </div>
            <div class="ct-modal__content">
                <span class="ct-modal__icon">
                    <span class="dl-ico" style="--s:24px;--ico:url('{{ $ico('ct-info-circle.svg') }}')"></span>
                </span>
                <div class="ct-modal__text">
                    <p class="ct-modal__title" id="ct-modal-title">انتشار مسابقه</p>
                    <p class="ct-modal__desc" id="ct-modal-desc">در صورت تایید، برخی از موارد قابل ویرایش نیستند. لطفا تمامی ورودی ها را با دقت بررسی کنید.</p>
                </div>
                <div class="ct-modal__actions">
                    <button type="button" class="ct-btn ct-btn--primary" data-ct-publish>ذخیره و انتشار</button>
                    <button type="button" class="ct-btn ct-modal__secondary" data-ct-modal-close>ویرایش</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Insufficient wallet balance: cost breakdown + pay through the gateway --}}
    <div class="ct-modal" id="ct-pay-modal" role="dialog" aria-modal="true" aria-labelledby="ct-pay-title" aria-describedby="ct-pay-desc">
        <div class="ct-modal__overlay" data-ct-pay-close></div>
        <div class="ct-modal__box">
            <div class="ct-modal__header">
                <button type="button" class="ct-modal__close" data-ct-pay-close aria-label="بستن">
                    <span class="dl-ico" style="--s:24px;--ico:url('{{ $ico('dl-modal-x-close.svg') }}')"></span>
                </button>
            </div>
            <div class="ct-modal__content">
                <span class="ct-modal__icon">
                    <span class="dl-ico" style="--s:24px;--ico:url('{{ $ico('ct-info-circle.svg') }}')"></span>
                </span>
                <div class="ct-modal__text">
                    <p class="ct-modal__title" id="ct-pay-title">هزینه ایجاد مسابقه</p>
                    <p class="ct-modal__desc" id="ct-pay-desc">موجودی کیف پول شما برای پوشش جوایز و کارمزد ایجاد مسابقه کافی نیست. با پرداخت مبلغ کمبود موجودی از طریق درگاه، مبلغ به کیف پول شما اضافه می‌شود، مسابقه ایجاد می‌شود و به صفحه مدیریت مسابقه منتقل می‌شوید.</p>
                </div>
                <div class="ct-modal__costs" data-ct-pay-costs></div>
                <div class="ct-modal__actions">
                    <button type="button" class="ct-btn ct-btn--primary" data-ct-pay-submit>پرداخت</button>
                    <button type="button" class="ct-btn ct-modal__secondary" data-ct-pay-close>ویرایش</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    @include('frontend.dashboard.create-tournament._script')
    @include('frontend.dashboard.partials.ct-select-enhance')
@endsection

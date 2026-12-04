{{-- Settings tab. Figma 5516:222703 (online) / 5516:223520 (in-person, map); mobile 5594:266138.
     Reuses the create-tournament field primitives (ct-input, ct-select, ct-chip, ct-slug, ct-location…). --}}
@php
    $isAdmin   = $user->isAdmin();
    $type      = (int) $competition->type;          // 1 elimination · 2 league · 3 group
    $isGroup   = $type === \App\Models\Enums\CompetitionTypes::GROUP_ID;
    $isLeague  = $type === \App\Models\Enums\CompetitionTypes::LEAGUE_ID;
    $gcd       = $groupCompetitionData ?? null;
    $arrow     = $ico('dl-arrow-down.svg');
    $calendar  = $ico('ct-calendar-2.svg');
    // TinyMCE-era content is HTML; the Figma field is a plain textarea → edit it as text, saved back as <p> on submit
    $asText    = fn ($html) => trim(html_entity_decode(strip_tags(preg_replace(['~<br\s*/?>~i', '~</p>\s*~i'], ["\n", "\n\n"], (string) $html)), ENT_QUOTES, 'UTF-8'));
    $canEditStart = !$competition->isStarted() && ((!$competition->isHaveParticipant() && $competition->canManage('full')) || $isAdmin);
    $canEditDeadline = !$competition->isStarted();
    $winnerRules  = optional($competition->meta()->firstWhere(['key' => 'winnerRules']))->value;
    $winnerRules  = $winnerRules ? json_decode($winnerRules) : null;
    $priority     = old('priority', ($winnerRules && ($winnerRules->face_to_face_game ?? 2) == 1) ? 'face_to_face_game' : 'goal_difference');
    $awards       = $competition->prizes() ? collect(json_decode($competition->prizes()->value))->values() : collect();
    $retry        = (string) old('hasRetryChances', !empty($competition->retryChances()) ? '1' : '0');
    $presence     = (string) old('is_presence', $competition->is_online ? '0' : '1');
    $r            = $restrictions ?: null;
    $restricted   = (string) old('have_restrictions', ($r && (($r->min_age ?? 0) + ($r->max_age ?? 0) + ($r->gender ?? 0) + ($r->province ?? 0) + ($r->city ?? 0) + ($r->ranking_from ?? 0) + ($r->ranking_to ?? 0)) > 0) ? '1' : '0');
    $private      = (string) old('is_private', $competition->is_public ? '0' : '1');
    $selectedConsoles = $competition->consoles()->get()->pluck('id')->map(fn ($id) => (int) $id)->all();
    $selectOpts   = function ($from, $to, $current) {
        $list = range($from, $to);
        if ($current && !in_array((int) $current, $list)) { $list[] = (int) $current; sort($list); }
        return $list;
    };
@endphp

<form id="mgt-settings" class="mgt-form mgt-settings" method="POST" novalidate
      action="{{ route('dashboard.competitions.action', [$competition->id, 'action' => 'update-settings']) }}"
      data-mgt-html-fields="#mgt-description,#mgt-rules">
    @csrf
    <input type="hidden" name="game_type" value="{{ $competition->type }}">

    {{-- ── اطلاعات مسابقه ── --}}
    <section class="ct-body">
        <h2 class="ct-heading">اطلاعات مسابقه</h2>
        <div class="ct-row">
            <label class="ct-field">
                <input class="ct-input" name="title" type="text" value="{{ old('title', $competition->title) }}" placeholder="نام مسابقه" aria-label="نام مسابقه" required>
            </label>
            <div class="ct-field ct-field--slug">
                <div class="ct-slug mgt-slug">
                    <button type="button" class="mgt-slug__copy" data-mgt-copy="{{ $competition->url() }}" aria-label="کپی آدرس مسابقه" title="کپی آدرس">
                        <span class="dl-ico" style="--s:24px;--ico:url('{{ $ico('mgt-copy.svg') }}')"></span>
                    </button>
                    @if($isAdmin)
                        <input class="ct-input" id="mgt-slug" name="slug" type="text" dir="ltr" value="{{ old('slug', $competition->slug) }}" placeholder="آدرس" aria-label="آدرس">
                    @else
                        <input class="ct-input" type="text" dir="ltr" value="{{ $competition->slug }}" aria-label="آدرس" readonly>
                    @endif
                    <span class="ct-slug__domain">{{ route('competitions.single', '') }}/</span>
                </div>
                @if($isAdmin)<span class="ct-slug__status" data-mgt-slug-status aria-live="polite"></span>@endif
            </div>
        </div>

        <textarea class="ct-textarea" id="mgt-description" name="description" placeholder="توضیحات مسابقه" aria-label="توضیحات مسابقه">{{ old('description', $asText($competition->content)) }}</textarea>

        <div class="ct-field">
            <textarea class="ct-textarea" id="mgt-rules" name="rules" placeholder="قوانین مسابقه" aria-label="قوانین مسابقه">{{ old('rules', $asText($competition->rules())) }}</textarea>
            <p class="ct-warn">(در صورت خالی گذاشتن، از قوانین پیش فرض سایت استفاده می‌شود.)</p>
        </div>

        @if($isGroup)
            @php
                $groups  = old('count_of_group', $gcd->count_of_group ?? '');
                $members = old('count_of_each_group_members', $gcd->count_of_each_group_members ?? '');
                $goNext  = old('count_of_each_group_goNext', $gcd->count_of_each_group_goNext ?? '');
                $mode    = old('elimination_mode', $competition->elimination_mode ?? \App\Models\Competition\Competition::ELIMINATION_SINGLE);
            @endphp
            <div class="mgt-groupbox">
                <div class="mgt-groupbox__text">
                    <h3 class="ct-heading">گروه بندی</h3>
                    <p class="mgt-groupbox__sub">شرایط گروه بندی بازیکنان را مدیریت کنید</p>
                </div>
                <div class="mgt-groupbox__fields">
                    @foreach([
                        ['count_of_group', 'تعداد گروه ها', 'mgt-menu-dots.svg', 1, 32, $groups],
                        ['count_of_each_group_members', 'تعداد شرکت کننده در هر گروه', 'mgt-profile-2user.svg', 2, 32, $members],
                        ['count_of_each_group_goNext', 'تعداد صعود کننده به مرحله حذفی در هر گروه', 'mgt-cup-20.svg', 1, 16, $goNext],
                    ] as [$name, $label, $icon, $from, $to, $current])
                        <label class="ct-field mgt-groupbox__field">
                            <span class="mgt-label-ico">
                                <span class="dl-ico" style="--s:20px;--ico:url('{{ $ico($icon) }}')"></span>
                                {{ $label }}
                            </span>
                            <span class="ct-select">
                                <select name="{{ $name }}" required>
                                    <option value="" disabled {{ $current ? '' : 'selected' }}>انتخاب کنید</option>
                                    @foreach($selectOpts($from, $to, $current) as $n)
                                        <option value="{{ $n }}" {{ (string) $current === (string) $n ? 'selected' : '' }}>{{ $n }}</option>
                                    @endforeach
                                </select>
                                <span class="dl-ico" style="--s:24px;--ico:url('{{ $arrow }}')"></span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="ct-group">
                <span class="ct-heading">نوع حذفی</span>
                <div class="ct-chips">
                    <label class="ct-chip ct-chip--lg"><input type="radio" name="elimination_mode" value="single" {{ $mode === 'single' ? 'checked' : '' }}>تک حذفی</label>
                    <label class="ct-chip ct-chip--lg"><input type="radio" name="elimination_mode" value="double" {{ $mode === 'double' ? 'checked' : '' }}>دو حذفی</label>
                </div>
            </div>
        @else
            @php $capacity = old('capacity', $competition->capacity); @endphp
            <label class="ct-field ct-field--227">
                <span class="ct-field__label">ظرفیت شرکت کننده (حداکثر {{ $maxCapacity }} نفر)</span>
                <span class="ct-select">
                    <select name="capacity" required>
                        @for($c = 2; $c <= max($maxCapacity, (int) $capacity); $c += 2)
                            <option value="{{ $c }}" {{ (int) $capacity === $c ? 'selected' : '' }}>{{ $c }}</option>
                        @endfor
                    </select>
                    <span class="dl-ico" style="--s:24px;--ico:url('{{ $arrow }}')"></span>
                </span>
                @if(!$user->is_VIP && ($proMaxCapacity ?? 0) > $maxCapacity)
                    @include('frontend.dashboard.partials.pro-lock', ['text' => 'ظرفیت بیشتر برای کاربران پرو', 'note' => 'کاربران پرو می‌توانند تا ' . $proMaxCapacity . ' نفر ظرفیت تعیین کنند.'])
                @endif
            </label>
        @endif
    </section>

    @if($isGroup || $isLeague)
        <div class="ct-group mgt-section">
            <span class="ct-heading">اولویت بندی تیم ها در شرایط امتیاز برابر</span>
            <div class="ct-chips">
                <label class="ct-chip ct-chip--lg"><input type="radio" name="priority" value="goal_difference" {{ $priority === 'goal_difference' ? 'checked' : '' }}>تفاضل گل</label>
                <label class="ct-chip ct-chip--lg"><input type="radio" name="priority" value="face_to_face_game" {{ $priority === 'face_to_face_game' ? 'checked' : '' }}>بازی رو در رو</label>
            </div>
            <input type="hidden" name="goal_difference" id="goal_difference">
            <input type="hidden" name="face_to_face_game" id="face_to_face_game">
        </div>
    @else
        @php $third = (string) old('third_place', $competition->third_place ? '1' : '0'); @endphp
        <div class="ct-group mgt-section">
            <span class="ct-heading">برگزاری مسابقه رده بندی بین بازندگان مرحله نیمه نهایی</span>
            <div class="ct-chips">
                <label class="ct-chip ct-chip--sel-thin"><input type="radio" name="third_place" value="1" {{ $third === '1' ? 'checked' : '' }}>بله</label>
                <label class="ct-chip ct-chip--sel-thin"><input type="radio" name="third_place" value="0" {{ $third !== '1' ? 'checked' : '' }}>خیر</label>
            </div>
        </div>
    @endif

    <div class="ct-divider"></div>

    {{-- ── تنظیمات مسابقه ── --}}
    <section class="ct-body">
        <h2 class="ct-heading">تنظیمات مسابقه</h2>
        <div class="ct-grid">
            <div class="ct-row ct-row--end">
                <label class="ct-field">
                    <span class="ct-field__label">بازی مورد نظر</span>
                    @if($isAdmin && count($games ?? []))
                        <span class="ct-select">
                            <select id="mgt-game" name="game_id" aria-label="بازی مورد نظر">
                                @foreach($games as $game)
                                    <option value="{{ $game->id }}" {{ (int) old('game_id', $competition->game_id) === (int) $game->id ? 'selected' : '' }}>{{ $game->name('en') }}</option>
                                @endforeach
                            </select>
                            <span class="dl-ico" style="--s:24px;--ico:url('{{ $arrow }}')"></span>
                        </span>
                    @else
                        <span class="ct-select is-disabled">
                            <select disabled aria-label="بازی مورد نظر"><option selected>{{ optional($competition->game())->name('en') }}</option></select>
                            <span class="dl-ico" style="--s:24px;--ico:url('{{ $arrow }}')"></span>
                        </span>
                    @endif
                </label>
                <label class="ct-field">
                    <span class="ct-field__label">هزینه شرکت در مسابقه (تومان)</span>
                    @if($isAdmin)
                        <input class="ct-input" type="number" step="1000" min="0" name="entry_price" value="{{ old('entry_price', $competition->entry_price) }}" placeholder="0">
                    @else
                        <input class="ct-input" type="text" value="{{ number_format((int) $competition->entry_price) }}" readonly
                               title="در صورت نیاز به تغییر هزینه شرکت در مسابقه پس از ثبت بازی ، نیاز است از طریق تیکت اطلاع دهید">
                    @endif
                </label>
            </div>
            <div class="ct-row">
                <label class="ct-field">
                    <span class="ct-field__label">زمان شروع</span>
                    @if($canEditStart)
                        <span class="ct-select">
                            <input type="text" id="mgt-start" readonly placeholder="زمان شروع را انتخاب کنید" autocomplete="off" data-alt="start_at">
                            <span class="dl-ico" style="--s:24px;--ico:url('{{ $calendar }}')"></span>
                        </span>
                        <input type="hidden" name="start_at" value="{{ old('start_at', $competition->timestamp()) }}">
                    @else
                        <span class="ct-select is-disabled">
                            <input type="text" readonly disabled value="{{ convert2persian(verta($competition->start_at)->format('H:i Y/m/d')) }}">
                            <span class="dl-ico" style="--s:24px;--ico:url('{{ $calendar }}')"></span>
                        </span>
                    @endif
                </label>
                <label class="ct-field">
                    <span class="ct-field__label">مهلت ثبت نام</span>
                    @if($canEditDeadline)
                        <span class="ct-select">
                            <input type="text" id="mgt-deadline" readonly placeholder="مهلت ثبت نام را انتخاب کنید" autocomplete="off" data-alt="registration_deadline">
                            <span class="dl-ico" style="--s:24px;--ico:url('{{ $calendar }}')"></span>
                        </span>
                        <input type="hidden" name="registration_deadline" value="{{ old('registration_deadline', $competition->registration_deadline ? verta($competition->registration_deadline)->timestamp : '') }}">
                    @else
                        <span class="ct-select is-disabled">
                            <input type="text" readonly disabled value="{{ $competition->registration_deadline ? convert2persian(verta($competition->registration_deadline)->format('H:i Y/m/d')) : 'ثبت‌نام بسته شده است' }}">
                            <span class="dl-ico" style="--s:24px;--ico:url('{{ $calendar }}')"></span>
                        </span>
                    @endif
                </label>
            </div>
        </div>

        <div class="ct-field ct-field--287 ct-multi" data-mgt-multi>
            <span class="ct-field__label" id="mgt-platforms-label">پلتفرم ها</span>
            <span class="ct-select">
                <button type="button" class="ct-select__value is-empty" data-mgt-multi-toggle aria-haspopup="listbox" aria-expanded="false" aria-labelledby="mgt-platforms-label">انتخاب کنید</button>
                <span class="dl-ico" style="--s:24px;--ico:url('{{ $arrow }}')"></span>
            </span>
            <div class="ct-multi__menu" role="listbox" aria-multiselectable="true">
                @forelse(optional($competition->game())->consoles()->get() ?? [] as $console)
                    <label class="ct-multi__option" role="option">
                        <input type="checkbox" name="platforms[]" value="{{ $console->id }}" data-name="{{ $console->name('en') }}" {{ in_array((int) $console->id, $selectedConsoles) ? 'checked' : '' }}>
                        {{ $console->name('en') }}
                    </label>
                @empty
                    <div class="ct-multi__empty">پلتفرمی برای این بازی ثبت نشده است</div>
                @endforelse
            </div>
        </div>
    </section>

    <div class="ct-divider"></div>

    {{-- ── تعیین جوایز ── --}}
    <section class="ct-body">
        <div class="ct-group ct-group--8">
            <h2 class="ct-heading">تعیین جوایز</h2>
            <p class="ct-sub">مبالغ جایزه از موجودی حساب شما کم میشود.</p>
            @if(!$user->is_VIP)
                <p class="ct-warn">حداکثر مجموع جوایز برابراست با {{ number_format($MaxTotalAwards) }}</p>
                @include('frontend.dashboard.partials.pro-lock', ['text' => 'سقف جوایز بیشتر برای کاربران پرو', 'note' => 'کاربران پرو می‌توانند مجموع جوایز بالاتری تعیین کنند.'])
            @endif
            <p class="ct-warn">در صورت خالی گذاشتن فیلد جایزه ای برای فرد درنظر گرفته نمیشود</p>
        </div>
        @if($competition->canChangeAwards())
            <div class="mgt-awards awards" data-mgt-awards data-max="{{ $maxAwards }}" data-maxtotal="{{ $MaxTotalAwards }}">
                @forelse($awards as $index => $award)
                    <input class="ct-input ct-field--432 awards-input" name="awards[{{ $index }}]" value="{{ $award->amount ?? '' }}" type="number" step="1000" min="1000"
                           placeholder="جایزه نفر {{ number2string($index + 1) }}" aria-label="جایزه نفر {{ number2string($index + 1) }}">
                @empty
                    <input class="ct-input ct-field--432 awards-input" name="awards[0]" type="number" step="1000" min="1000" placeholder="جایزه نفر اول" aria-label="جایزه نفر اول">
                @endforelse
            </div>
            <button type="button" class="ct-add" data-mgt-add-award>
                افزودن
                <img src="{{ $ico('mgt-plus.svg') }}" alt="">
            </button>
        @else
            @if($awards->filter(fn ($a) => !empty($a->amount))->count())
                <div class="mgt-awards">
                    @foreach($awards as $index => $award)
                        <input class="ct-input ct-field--432" type="text" readonly value="جایزه نفر {{ number2string($index + 1) }}: {{ number_format($award->amount ?? 0) }} تومان">
                    @endforeach
                </div>
            @endif
            <div class="ct-notice">
                <img src="{{ $ico('mgt-info-square.svg') }}" alt="">
                در صورت نیاز به تغییر جایزه پس از ثبت بازی ، نیاز است از طریق تیکت اطلاع دهید
            </div>
        @endif
    </section>

    <div class="ct-divider"></div>

    {{-- ── امکان خرید جایگاه ── --}}
    <div class="ct-group">
        <span class="ct-heading">امکان خرید جایگاه</span>
        <div class="ct-chips">
            <label class="ct-chip ct-chip--sel-thin"><input type="radio" name="hasRetryChances" value="1" data-max="{{ $maxChances }}" {{ $retry === '1' ? 'checked' : '' }} data-ct-toggle="retry">بله</label>
            <label class="ct-chip ct-chip--sel-thin"><input type="radio" name="hasRetryChances" value="0" {{ $retry !== '1' ? 'checked' : '' }} data-ct-toggle="retry">خیر</label>
        </div>
        <div class="ct-group" data-ct-toggle-target="retry">
            <div class="ct-group ct-group--8">
                <p class="ct-warn">مبلغ تعیین شده با مبلغ ورودی جمع خواهد شد.</p>
                <p class="ct-warn">در صورت خالی گذاشتن فیلد در نظر گرفته نمیشود</p>
            </div>
            <div class="mgt-awards" data-mgt-chances data-max="{{ $maxChances }}">
                @forelse($retryChances as $index => $chance)
                    <input class="ct-input ct-field--432 chances-input" name="retryChances[{{ $index }}]" value="{{ $chance }}" type="number" step="1000"
                           placeholder="هزینه {{ $index + 1 }} تلاش مجدد" aria-label="هزینه {{ $index + 1 }} تلاش مجدد">
                @empty
                    <input class="ct-input ct-field--432 chances-input" name="retryChances[0]" type="number" step="1000" placeholder="هزینه 1 تلاش مجدد" aria-label="هزینه 1 تلاش مجدد">
                @endforelse
            </div>
            <button type="button" class="ct-add" data-mgt-add-chance>
                افزودن
                <img src="{{ $ico('mgt-plus.svg') }}" alt="">
            </button>
        </div>
    </div>

    <div class="ct-divider"></div>

    {{-- ── مکان مسابقه ── --}}
    <div class="ct-group">
        <span class="ct-heading">مکان مسابقه</span>
        <div class="ct-location mgt-location">
            <div class="ct-location__fields">
                <div class="ct-chips">
                    {{-- non-admins cannot switch an in-person competition back to online (BaseCompetitionStrategy::updateProcess) --}}
                    <label class="ct-chip ct-chip--sel-thin{{ (!$competition->is_online && !$isAdmin) ? ' is-disabled' : '' }}"><input type="radio" name="is_presence" value="0" {{ $presence !== '1' ? 'checked' : '' }} {{ (!$competition->is_online && !$isAdmin) ? 'disabled' : '' }} data-ct-toggle="presence">مسابقه آنلاین است</label>
                    <label class="ct-chip ct-chip--sel-thin"><input type="radio" name="is_presence" value="1" {{ $presence === '1' ? 'checked' : '' }} data-ct-toggle="presence">مسابقه حضوری است</label>
                </div>
                <div class="ct-location__fields" data-ct-toggle-target="presence">
                    <div class="ct-row ct-row--end">
                        <label class="ct-field">
                            <span class="ct-field__label">استان شرکت کننده</span>
                            <span class="ct-select">
                                <select id="mgt-province" name="province" data-mgt-province="#mgt-city">
                                    <option value="" disabled {{ old('province', $competition->province_id) ? '' : 'selected' }}>استان را انتخاب کنید</option>
                                    @foreach($provinces as $province)
                                        <option value="{{ $province->id }}" {{ old('province', $competition->province_id) == $province->id ? 'selected' : '' }}>{{ $province->name }}</option>
                                    @endforeach
                                </select>
                                <span class="dl-ico" style="--s:24px;--ico:url('{{ $arrow }}')"></span>
                            </span>
                        </label>
                        <label class="ct-field">
                            <span class="ct-field__label">شهر شرکت کننده</span>
                            <span class="ct-select">
                                <select id="mgt-city" name="city" data-selected="{{ old('city', $competition->city_id) }}">
                                    <option value="" disabled selected>شهر را انتخاب کنید</option>
                                </select>
                                <span class="dl-ico" style="--s:24px;--ico:url('{{ $arrow }}')"></span>
                            </span>
                        </label>
                    </div>
                    <textarea class="ct-textarea ct-textarea--fill" name="address" maxlength="255" placeholder="آدرس محل برگزاری" aria-label="آدرس محل برگزاری">{{ old('address', $competition->address) }}</textarea>
                </div>
            </div>
            <div class="ct-location__map" data-ct-toggle-target="presence">
                <div id="map"></div>
                <input type="hidden" name="latitude" value="{{ old('latitude', @$location['latitude']) ?? '32.63988080748667' }}">
                <input type="hidden" name="longitude" value="{{ old('longitude', @$location['longitude']) ?? '53.29493522644044' }}">
                <div class="ct-notice ct-notice--full">
                    برای انتخاب لوکیشن دقیق محل برگزاری میتوانید در دسکتاپ از دکمه های ترکیبی Ctrl+اسکرول موس و در موبایل و تبلت از زوم دو انگشتی استفاده کنید. و در انتها روی محل مورد نظر کلیک کنید.
                </div>
            </div>
        </div>
    </div>

    <div class="ct-divider"></div>

    @unless($competition->is_fake)
    {{-- ── محدودیت ثبت نام ── --}}
    <div class="ct-group">
        <span class="ct-heading">محدودیت ثبت نام برای کاربران</span>
        <div class="ct-chips">
            <label class="ct-chip ct-chip--sel-thin"><input type="radio" name="have_restrictions" value="1" {{ $restricted === '1' ? 'checked' : '' }} data-ct-toggle="restrict">بله</label>
            <label class="ct-chip ct-chip--sel-thin"><input type="radio" name="have_restrictions" value="0" {{ $restricted !== '1' ? 'checked' : '' }} data-ct-toggle="restrict">خیر</label>
        </div>
        <div class="ct-restrict" data-ct-toggle-target="restrict">
            <div class="ct-restrict__row">
                <label class="ct-field ct-field--287">
                    <span class="ct-field__label">استان شرکت کننده</span>
                    <span class="ct-select">
                        <select id="mgt-r-province" name="restric_province" data-mgt-province="#mgt-r-city">
                            <option value="" {{ old('restric_province', $r->province ?? '') ? '' : 'selected' }}>بدون محدودیت</option>
                            @foreach($provinces as $province)
                                <option value="{{ $province->id }}" {{ old('restric_province', $r->province ?? 0) == $province->id ? 'selected' : '' }}>{{ $province->name }}</option>
                            @endforeach
                        </select>
                        <span class="dl-ico" style="--s:24px;--ico:url('{{ $arrow }}')"></span>
                    </span>
                </label>
                <label class="ct-field ct-field--287">
                    <span class="ct-field__label">شهر شرکت کننده</span>
                    <span class="ct-select">
                        <select id="mgt-r-city" name="restric_city" data-selected="{{ old('restric_city', $r->city ?? '') }}">
                            <option value="" selected>بدون محدودیت</option>
                        </select>
                        <span class="dl-ico" style="--s:24px;--ico:url('{{ $arrow }}')"></span>
                    </span>
                </label>
            </div>
            <div class="ct-restrict__row">
                @php $gender = (string) old('gender', $r->gender ?? 0); @endphp
                <label class="ct-field ct-field--287">
                    <span class="ct-field__label">جنسیت</span>
                    <span class="ct-select">
                        <select name="gender">
                            <option value="0" {{ $gender === '0' ? 'selected' : '' }}>بدون محدودیت</option>
                            <option value="1" {{ $gender === '1' ? 'selected' : '' }}>مرد</option>
                            <option value="2" {{ $gender === '2' ? 'selected' : '' }}>زن</option>
                        </select>
                        <span class="dl-ico" style="--s:24px;--ico:url('{{ $arrow }}')"></span>
                    </span>
                </label>
                @foreach(['min_age' => 'سن شرکت کننده از', 'max_age' => 'سن شرکت کننده تا', 'ranking_from' => 'رتبه شرکت کننده از', 'ranking_to' => 'رتبه شرکت کننده تا'] as $field => $label)
                    <label class="ct-field ct-field--287">
                        <span class="ct-field__label">{{ $label }}</span>
                        <input class="ct-input" type="number" min="1" name="{{ $field }}" value="{{ old($field, $r->{$field} ?? '') }}" placeholder="وارد کنید">
                    </label>
                @endforeach
            </div>
        </div>
    </div>

    <div class="ct-divider"></div>
    @endunless

    {{-- ── مسابقه خصوصی ── --}}
    <div class="ct-group">
        <span class="ct-heading">مسابقه خصوصی است</span>
        <div class="ct-chips">
            <label class="ct-chip ct-chip--sel-thin"><input type="radio" name="is_private" value="1" {{ $private === '1' ? 'checked' : '' }}>بله</label>
            <label class="ct-chip ct-chip--sel-thin"><input type="radio" name="is_private" value="0" {{ $private !== '1' ? 'checked' : '' }}>خیر</label>
        </div>
    </div>

    <div class="mgt-form__footer">
        @if($allowSentSMSToParticipants && !$competition->is_fake)
            <label class="ct-check">
                <input type="checkbox" name="want_send_sms" value="1" {{ old('want_send_sms', $competition->want_send_sms) ? 'checked' : '' }}>
                <span>مایل به ارسال پیامک به شرکت کننده و کسر آن از حسابم هستم</span>
            </label>
        @elseif(!$competition->is_fake)
            <div class="pro-locked-field" aria-disabled="true">
                <label class="ct-check">
                    <input type="checkbox" disabled>
                    <span>مایل به ارسال پیامک به شرکت کننده و کسر آن از حسابم هستم</span>
                </label>
            </div>
            @include('frontend.dashboard.partials.pro-lock', ['text' => 'ارسال پیامک ویژه کاربران پرو', 'note' => 'ارسال پیامک به شرکت‌کنندگان فقط برای کاربران پرو فعال است.'])
        @endif
        <button class="mgt-btn mgt-btn--primary mgt-form__submit" type="submit">
            ذخیره تنظیمات
            <span class="dl-ico" style="--s:20px;--ico:url('{{ $ico('mgt-save-disk.svg') }}')"></span>
        </button>
    </div>

    <div class="mgt-alert mgt-alert--inline">
        <img class="mgt-alert__icon" src="{{ $ico('mgt-info-square.svg') }}" alt="" width="24" height="24">
        <p>در صورت ویرایش زمان شروع مسابقه , تغییرات پس از دو دقیقه اعمال خواهد شد</p>
    </div>
</form>

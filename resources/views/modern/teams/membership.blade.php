<x-modern.layout title="دعوت‌ها و عضویت">
    <x-modern.layouts.page size="default">
        <x-modern.layouts.page-header title="دعوت‌ها و عضویت" description="درخواست‌ها، دعوت‌ها و مدیریت اعضای تیم">
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.index', $team ? ['team' => $team->public_id] : [])">بازگشت به تیم‌های من</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :messages="$errors->all()" />
        <x-modern.feedback.form-notices :notice="session('team_notice')" />
        <x-modern.navigation.section-links :items="array_merge($manageableTeams->isNotEmpty() ? [['id'=>'incoming-requests','label'=>'درخواست‌های دریافتی']] : [], [['id'=>'join','label'=>'عضویت'], ['id'=>'my-requests','label'=>'درخواست‌های من'], ['id'=>'offers','label'=>'پیشنهادها'], ['id'=>'invitations','label'=>'دعوت‌ها']], $team ? [['id'=>'manage','label'=>'مدیریت تیم']] : [])" />
        @if ($manageableTeams->isNotEmpty())
            <x-modern.ui.card id="incoming-requests" class="tw:mb-4">
                <x-modern.ui.section-heading title="درخواست‌های عضویت دریافتی">
                    <x-modern.ui.badge>{{ $incomingCount }} در انتظار بررسی</x-modern.ui.badge>
                </x-modern.ui.section-heading>
                <form method="GET" action="{{ route('dashboard.teams.membership.index') }}" class="tw:my-3 tw:flex tw:flex-wrap tw:items-end tw:gap-2">
                    <label class="tw:flex-1">فیلتر بر اساس تیم
                        <select name="team" class="ui-control">
                            <option value="">همه تیم‌ها</option>
                            @foreach ($manageableTeams as $candidate)
                                <option value="{{ $candidate->public_id }}" @selected($team?->id === $candidate->id)>{{ $candidate->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <x-modern.ui.button type="submit" variant="secondary">نمایش</x-modern.ui.button>
                </form>
                @forelse ($requests as $item)
                    <div class="tw:my-3 tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-2">
                        <div>
                            <bdi>{{ $item->username }}</bdi>
                            <p class="ui-muted">{{ $item->team_name }}</p>
                        </div>
                        <form method="POST" action="{{ route('dashboard.teams.membership.resolve') }}" class="tw:flex tw:gap-2">
                            @csrf
                            <input type="hidden" name="request_id" value="{{ $item->id }}">
                            @if ($team)
                                <input type="hidden" name="selected_team" value="{{ $team->public_id }}">
                            @endif
                            <x-modern.ui.button type="submit" variant="primary" name="accept" value="1">پذیرش</x-modern.ui.button>
                            <x-modern.ui.button type="submit" variant="secondary" name="accept" value="0">رد</x-modern.ui.button>
                        </form>
                    </div>
                @empty
                    <x-modern.feedback.empty-state title="درخواست عضویت فعالی وجود ندارد." />
                @endforelse
                {{ $requests->links('modern.teams.pagination') }}
            </x-modern.ui.card>
        @endif
        <x-modern.ui.card id="join" class="tw:mb-4">
            <x-modern.ui.section-heading title="پیوستن به تیم" />
            @if (config('teams.public_enabled'))
                <p class="ui-muted tw:mb-3">برای عضویت، ابتدا تیم موردنظرتان را پیدا کنید و از صفحه آن درخواست عضویت بفرستید.</p>
                <x-modern.ui.button :href="route('teams.public.index')">جستجو و انتخاب تیم</x-modern.ui.button>
            @else
                <p class="ui-muted tw:mb-3">فهرست عمومی تیم‌ها در حال حاضر در دسترس نیست. اگر شناسه تیم را دارید، از روش جایگزین استفاده کنید.</p>
            @endif
            @if (!config('teams.public_enabled') || $errors->has('team'))
                <details class="ui-details tw:my-3" @if ($errors->has('team')) open @endif>
                    <summary>ورود شناسه تیم (روش جایگزین)</summary>
                    <form method="POST" action="{{ route('dashboard.teams.membership.join') }}" class="tw:my-3 tw:grid tw:gap-2">
                        @csrf
                        <x-modern.forms.input name="team" id="join-team" label="شناسه تیم" required minlength="26" maxlength="26" dir="ltr" hint="شناسه تیم را از مالک تیم دریافت کنید." />
                        <x-modern.ui.button type="submit" variant="secondary">عضویت با شناسه</x-modern.ui.button>
                    </form>
                </details>
            @endif
        </x-modern.ui.card>
        <x-modern.ui.card id="my-requests" class="tw:mb-4">
            <x-modern.ui.section-heading title="درخواست‌های من" description="وضعیت درخواست‌های عضویت ارسالی شما" />
            @forelse ($outgoing as $item)
                @php($status = in_array($item->status, ['pending', 'transfer_ready'], true) && \Illuminate\Support\Carbon::parse($item->expires_at)->lte(now()) ? 'expired' : $item->status)
                <div class="tw:my-3 tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-2">
                    <div>
                        <strong dir="auto">{{ $item->name }}</strong>
                        <p class="ui-muted"><x-modern.ui.date-time :value="$item->created_at" /></p>
                    </div>
                    <x-modern.ui.status :value="$status" :labels="['pending'=>'در انتظار بررسی','accepted'=>'پذیرفته شده','rejected'=>'رد شده','expired'=>'منقضی شده','transfer_ready'=>'آماده تغییر تیم','cancelled'=>'لغو شده']" :tones="['pending'=>'warning','accepted'=>'success','transfer_ready'=>'info']" />
                    @if ($status === 'transfer_ready')
                        <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.transfer.index', ['consent' => $item->id])">ادامه تغییر تیم</x-modern.ui.button>
                    @endif
                </div>
            @empty
                <x-modern.feedback.empty-state title="هنوز درخواست عضویتی ارسال نکرده‌اید." />
            @endforelse
            {{ $outgoing->links('modern.teams.pagination') }}
            @if ($hasPendingTransfer)
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.transfer.index')">پیگیری تغییر تیم در انتظار تأیید پیامکی</x-modern.ui.button>
            @endif
        </x-modern.ui.card>
        <x-modern.ui.card id="offers" class="tw:mb-4">
            <x-modern.ui.section-heading title="پیشنهادهای ایجاد تیم" />
            @forelse ($creationOffers as $offer)
                @php($payload = json_decode($offer->attributes, true, 512, JSON_THROW_ON_ERROR))
                <div class="tw:my-3 tw:border-b tw:border-slate-200 tw:pb-3">
                    <p>{{ $payload['name'] }} — {{ $offer->game_name }} — {{ $offer->username }}</p>
                    <p class="tw:text-sm">{{ $payload['description'] ?? '' }}</p>
                    <form method="POST" action="{{ route('dashboard.teams.membership.resolveCreation') }}" class="tw:mt-2 tw:flex tw:gap-2">
                        @csrf
                        <input type="hidden" name="offer_id" value="{{ $offer->id }}">
                        <x-modern.ui.button type="submit" variant="primary" name="accept" value="1">پذیرش عضویت</x-modern.ui.button>
                        <x-modern.ui.button type="submit" variant="secondary" name="accept" value="0">رد</x-modern.ui.button>
                    </form>
                </div>
            @empty
                <x-modern.feedback.empty-state title="پیشنهاد فعالی ندارید." />
            @endforelse
            {{ $creationOffers->links('modern.teams.pagination') }}
        </x-modern.ui.card>
        <x-modern.ui.card id="invitations" class="tw:mb-4">
            <x-modern.ui.section-heading title="دعوت‌های دریافتی" />
            @forelse ($invitations as $invitation)
                <div class="tw:my-3 tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-2">
                    <span>{{ $invitation->name }}</span>
                    @include('modern.teams.resolve-form', ['requestId' => $invitation->id])
                </div>
            @empty
                <x-modern.feedback.empty-state title="دعوت فعالی ندارید." />
            @endforelse
            {{ $invitations->links('modern.teams.pagination') }}
            @foreach ($consents as $consent)
                <p class="tw:mt-3 tw:text-sm">{{ $consent->name }} — دعوت پذیرفته شده؛ تغییر تیم لازم است.
                    <a href="{{ route('dashboard.teams.transfer.index', ['consent' => $consent->id]) }}" class="tw:text-indigo-700">ادامه انتقال عضویت</a>
                </p>
            @endforeach
            {{ $consents->links('modern.teams.pagination') }}
        </x-modern.ui.card>
        @if ($team)
            <x-modern.ui.card id="manage">
                <x-modern.ui.section-heading :title="$team->name" />
                <p class="tw:text-sm tw:text-slate-600">شناسه عمومی: <span dir="ltr">{{ $team->public_id }}</span></p>
                @can('update', $team)
                    <details class="ui-details" @if ($errors->any()) open @endif>
                    <summary>تنظیم شیوه و شرایط عضویت</summary>
                    <form method="POST" action="{{ route('dashboard.teams.membership.configure') }}" class="tw:my-4 tw:grid tw:gap-3">
                        @csrf
                        <input type="hidden" name="team" value="{{ $team->public_id }}">
                        <label>شیوه عضویت
                            <select name="mode" class="ui-control">
                                @foreach (['open' => 'آزاد', 'approval' => 'با تأیید', 'invite' => 'فقط دعوت'] as $mode => $label)
                                    <option value="{{ $mode }}" @selected(old('mode', $team->membership_mode) === $mode)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <p class="tw:text-sm">شرایط اختیاری؛ فیلد خالی یعنی بدون محدودیت اضافی تیم.</p>
                        <div class="tw:grid tw:grid-cols-1 tw:gap-3 tw:sm:grid-cols-2">
                            @foreach (['min_age' => 'حداقل سن', 'max_age' => 'حداکثر سن', 'min_rank' => 'حداقل رتبه', 'max_rank' => 'حداکثر رتبه'] as $field => $label)
                                <label class="tw:text-sm">{{ $label }}
                                    <input type="number" min="0" @if (str_ends_with($field, '_age')) max="120" @endif step="1" name="conditions[{{ $field }}]" value="{{ is_scalar(old('conditions.'.$field, $conditions[$field] ?? '')) ? old('conditions.'.$field, $conditions[$field] ?? '') : '' }}" class="ui-control">
                                </label>
                            @endforeach
                            @foreach (['min_level' => 'حداقل سطح', 'max_level' => 'حداکثر سطح'] as $field => $label)
                                <label class="tw:text-sm">{{ $label }}
                                    <select name="conditions[{{ $field }}]" class="ui-control">
                                        <option value="">بدون محدودیت</option>
                                        @php($currentLevel = is_scalar(old('conditions.'.$field, $conditions[$field] ?? '')) ? old('conditions.'.$field, $conditions[$field] ?? '') : '')
                                        @if ($currentLevel !== '' && $currentLevel !== null && !in_array((int) $currentLevel, array_column($levels, 'ordinal'), true))
                                            <option value="{{ $currentLevel }}" selected>سطح نامعتبر فعلی — نیازمند اصلاح</option>
                                        @endif
                                        @foreach ($levels as $level)
                                            <option value="{{ $level['ordinal'] }}" @selected((string) $currentLevel === (string) $level['ordinal'])>{{ $level['name'] }} (رتبه {{ $level['threshold'] }})</option>
                                        @endforeach
                                    </select>
                                </label>
                            @endforeach
                            @if ($levelsUnavailable)
                                <p role="alert" class="tw:col-span-full tw:text-sm tw:text-red-700">تنظیمات سطح در دسترس نیست؛ فقط حذف محدودیت سطح یا اصلاح تنظیمات سیستم امکان‌پذیر است.</p>
                            @endif
                            <label class="tw:text-sm">کشور
                                <select name="conditions[country_id]" class="ui-control">
                                    <option value="">بدون محدودیت</option>
                                    @foreach ($countries as $country)
                                        <option value="{{ $country->id }}" @selected((string) (is_scalar(old('conditions.country_id', $conditions['country_id'] ?? '')) ? old('conditions.country_id', $conditions['country_id'] ?? '') : '') === (string) $country->id)>{{ $country->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="tw:text-sm">استان
                                <select name="conditions[province_id]" class="ui-control">
                                    <option value="">بدون محدودیت</option>
                                    @foreach ($countries as $country)
                                        <optgroup label="{{ $country->name }}">
                                            @foreach ($provinces->where('country_id', $country->id) as $province)
                                                <option value="{{ $province->id }}" @selected((string) (is_scalar(old('conditions.province_id', $conditions['province_id'] ?? '')) ? old('conditions.province_id', $conditions['province_id'] ?? '') : '') === (string) $province->id)>{{ $province->name }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                            </label>
                            <label class="tw:text-sm">جنسیت
                                <select name="conditions[gender]" class="ui-control">
                                    <option value="">بدون محدودیت</option>
                                    @foreach (config('app.genders') as $id => $gender)
                                        @if (in_array((int) $id, [1, 2], true))
                                            <option value="{{ $id }}" @selected((string) (is_scalar(old('conditions.gender', $conditions['gender'] ?? '')) ? old('conditions.gender', $conditions['gender'] ?? '') : '') === (string) $id)>{{ $gender['name'] }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </label>
                        </div>
                        <x-modern.ui.button type="submit" variant="primary">ذخیره شرایط عضویت</x-modern.ui.button>
                    </form>
                    </details>
                @endcan
                @if ($canManage)
                    <form method="POST" action="{{ route('dashboard.teams.membership.invite') }}" class="tw:my-4 tw:grid tw:gap-2">
                        @csrf
                        <input type="hidden" name="team" value="{{ $team->public_id }}">
                        <x-modern.forms.input name="username" id="invite-username" label="نام کاربری عضو پیشنهادی" required maxlength="255" dir="ltr" hint="نام کاربری دقیق گیرنده را وارد کنید. دعوت در پنل او نمایش داده می‌شود." />
                        <x-modern.ui.button type="submit" variant="primary">ارسال دعوت</x-modern.ui.button>
                    </form>
                    <h3 class="tw:mt-4 tw:font-semibold">اعضا</h3>
                    @foreach ($members as $member)
                        <div class="tw:my-2 tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-2">
                            <span>{{ $member->username }}</span>
                            @if ((int) $member->id !== (int) $team->owner_id && (int) $member->id !== (int) $actor->id)
                                <form method="POST" action="{{ route('dashboard.teams.membership.kick') }}">
                                    @csrf
                                    <input type="hidden" name="team" value="{{ $team->public_id }}">
                                    <input type="hidden" name="member_id" value="{{ $member->id }}">
                                    <x-modern.forms.checkbox label="تأیید حذف عضو" required />
                                    <x-modern.ui.button type="submit" variant="danger">حذف</x-modern.ui.button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                    {{ $members->links('modern.teams.pagination') }}
                @endif
                @if ($isMember)
                    <form method="POST" action="{{ route('dashboard.teams.membership.leave') }}" class="tw:mt-4 tw:grid tw:gap-2">
                        @csrf
                        <input type="hidden" name="team" value="{{ $team->public_id }}">
                        <x-modern.forms.checkbox label="خروج از عضویت را تأیید می‌کنم." required />
                        <x-modern.ui.button type="submit" variant="danger">خروج از تیم</x-modern.ui.button>
                    </form>
                @endif
            </x-modern.ui.card>
        @endif
    </x-modern.layouts.page>
</x-modern.layout>

<x-modern.ui.card id="manage">
        <x-modern.ui.section-heading :title="$team->name" />
        <p class="ui-muted"><bdi dir="ltr">{{ $team->username }}</bdi></p>
        @can('update', $team)
            <details class="ui-details" @if ($errors->any()) open @endif>
            <summary>تنظیمات عضویت</summary>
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
                <x-modern.ui.button type="submit" variant="primary">ارسال دعوت‌نامه</x-modern.ui.button>
            </form>
            <h3 class="tw:mt-4 tw:font-semibold">مدیریت اعضا</h3>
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

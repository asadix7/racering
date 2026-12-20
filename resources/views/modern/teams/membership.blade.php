<x-modern.layout title="دعوت‌ها و عضویت">
    <main class="tw:mx-auto tw:max-w-3xl tw:p-4 tw:sm:p-8">
        <a href="{{ route('dashboard.teams.index', $team ? ['team' => $team->public_id] : []) }}" class="tw:text-indigo-700">بازگشت به تیم‌های من</a>
        <h1 class="tw:my-4 tw:text-2xl tw:font-bold">دعوت‌ها و عضویت</h1>
        @if ($errors->any())
            <div role="alert" class="tw:rounded-lg tw:bg-red-50 tw:p-3">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        @if (session('team_notice'))
            <p role="status" class="tw:mb-4 tw:rounded-lg tw:bg-emerald-50 tw:p-3">{{ session('team_notice') }}</p>
        @endif
        <section class="tw:mb-4 tw:rounded-xl tw:bg-white tw:p-4">
            <h2 class="tw:font-bold">عضویت با شناسه تیم</h2>
            <a href="{{ route('dashboard.teams.transfer.index') }}" class="tw:text-indigo-700">پیگیری انتقال عضویت پیامکی</a>
            <form method="POST" action="{{ route('dashboard.teams.membership.join') }}" class="tw:my-3 tw:grid tw:gap-2">
                @csrf
                <label>شناسه عمومی تیم
                    <input name="team" required minlength="26" maxlength="26" dir="ltr" class="tw:block tw:w-full tw:rounded-lg tw:border tw:border-slate-300 tw:p-2">
                </label>
                <button class="tw:rounded-lg tw:bg-indigo-700 tw:p-2 tw:text-white">عضویت یا ارسال درخواست</button>
            </form>
            @foreach ($outgoing as $item)
                <p>{{ $item->name }} — در انتظار تصمیم مدیر</p>
            @endforeach
            {{ $outgoing->links('modern.teams.pagination') }}
        </section>
        <section class="tw:mb-4 tw:rounded-xl tw:bg-white tw:p-4">
            <h2 class="tw:font-bold">پیشنهادهای ایجاد تیم</h2>
            @forelse ($creationOffers as $offer)
                @php($payload = json_decode($offer->attributes, true, 512, JSON_THROW_ON_ERROR))
                <div class="tw:my-3 tw:border-b tw:border-slate-200 tw:pb-3">
                    <p>{{ $payload['name'] }} — {{ $offer->game_name }} — {{ $offer->username }}</p>
                    <p class="tw:text-sm">{{ $payload['description'] ?? '' }}</p>
                    <form method="POST" action="{{ route('dashboard.teams.membership.resolveCreation') }}" class="tw:mt-2 tw:flex tw:gap-2">
                        @csrf
                        <input type="hidden" name="offer_id" value="{{ $offer->id }}">
                        <button name="accept" value="1" class="tw:rounded-lg tw:bg-indigo-700 tw:px-3 tw:py-2 tw:text-white">پذیرش عضویت</button>
                        <button name="accept" value="0" class="tw:rounded-lg tw:border tw:px-3 tw:py-2">رد</button>
                    </form>
                </div>
            @empty
                <p>پیشنهاد فعالی ندارید.</p>
            @endforelse
            {{ $creationOffers->links('modern.teams.pagination') }}
        </section>
        <section class="tw:mb-4 tw:rounded-xl tw:bg-white tw:p-4">
            <h2 class="tw:font-bold">دعوت‌های دریافتی</h2>
            @forelse ($invitations as $invitation)
                <div class="tw:my-3 tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-2">
                    <span>{{ $invitation->name }}</span>
                    @include('modern.teams.resolve-form', ['requestId' => $invitation->id])
                </div>
            @empty
                <p>دعوت فعالی ندارید.</p>
            @endforelse
            {{ $invitations->links('modern.teams.pagination') }}
            @foreach ($consents as $consent)
                <p class="tw:mt-3 tw:text-sm">{{ $consent->name }} — رضایت ثبت شده.
                    <a href="{{ route('dashboard.teams.transfer.index', ['consent' => $consent->id]) }}" class="tw:text-indigo-700">ادامه انتقال عضویت</a>
                </p>
            @endforeach
            {{ $consents->links('modern.teams.pagination') }}
        </section>
        @if ($team)
            <section class="tw:rounded-xl tw:bg-white tw:p-4">
                <h2 class="tw:font-bold">{{ $team->name }}</h2>
                <p class="tw:text-sm tw:text-slate-600">شناسه عمومی: <span dir="ltr">{{ $team->public_id }}</span></p>
                @can('update', $team)
                    <form method="POST" action="{{ route('dashboard.teams.membership.configure') }}" class="tw:my-4 tw:grid tw:gap-3">
                        @csrf
                        <input type="hidden" name="team" value="{{ $team->public_id }}">
                        <label>شیوه عضویت
                            <select name="mode" class="tw:block tw:w-full tw:rounded-lg tw:border tw:p-2">
                                @foreach (['open' => 'آزاد', 'approval' => 'با تأیید', 'invite' => 'فقط دعوت'] as $mode => $label)
                                    <option value="{{ $mode }}" @selected(old('mode', $team->membership_mode) === $mode)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <p class="tw:text-sm">شرایط اختیاری؛ فیلد خالی یعنی بدون محدودیت اضافی تیم.</p>
                        <div class="tw:grid tw:grid-cols-1 tw:gap-3 tw:sm:grid-cols-2">
                            @foreach (['min_age' => 'حداقل سن', 'max_age' => 'حداکثر سن', 'min_rank' => 'حداقل رتبه', 'max_rank' => 'حداکثر رتبه'] as $field => $label)
                                <label class="tw:text-sm">{{ $label }}
                                    <input type="number" min="0" @if (str_ends_with($field, '_age')) max="120" @endif step="1" name="conditions[{{ $field }}]" value="{{ old('conditions.'.$field, $conditions[$field] ?? '') }}" class="tw:block tw:w-full tw:rounded-lg tw:border tw:p-2">
                                </label>
                            @endforeach
                            @foreach (['min_level' => 'حداقل سطح', 'max_level' => 'حداکثر سطح'] as $field => $label)
                                <label class="tw:text-sm">{{ $label }}
                                    <select name="conditions[{{ $field }}]" class="tw:block tw:w-full tw:rounded-lg tw:border tw:p-2">
                                        <option value="">بدون محدودیت</option>
                                        @php($currentLevel = old('conditions.'.$field, $conditions[$field] ?? ''))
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
                                <select name="conditions[country_id]" class="tw:block tw:w-full tw:rounded-lg tw:border tw:p-2">
                                    <option value="">بدون محدودیت</option>
                                    @foreach ($countries as $country)
                                        <option value="{{ $country->id }}" @selected((string) old('conditions.country_id', $conditions['country_id'] ?? '') === (string) $country->id)>{{ $country->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="tw:text-sm">استان
                                <select name="conditions[province_id]" class="tw:block tw:w-full tw:rounded-lg tw:border tw:p-2">
                                    <option value="">بدون محدودیت</option>
                                    @foreach ($countries as $country)
                                        <optgroup label="{{ $country->name }}">
                                            @foreach ($provinces->where('country_id', $country->id) as $province)
                                                <option value="{{ $province->id }}" @selected((string) old('conditions.province_id', $conditions['province_id'] ?? '') === (string) $province->id)>{{ $province->name }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                            </label>
                            <label class="tw:text-sm">جنسیت
                                <select name="conditions[gender]" class="tw:block tw:w-full tw:rounded-lg tw:border tw:p-2">
                                    <option value="">بدون محدودیت</option>
                                    @foreach (config('app.genders') as $id => $gender)
                                        @if (in_array((int) $id, [1, 2], true))
                                            <option value="{{ $id }}" @selected((string) old('conditions.gender', $conditions['gender'] ?? '') === (string) $id)>{{ $gender['name'] }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </label>
                        </div>
                        <button class="tw:rounded-lg tw:bg-indigo-700 tw:p-2 tw:text-white">ذخیره شرایط عضویت</button>
                    </form>
                @endcan
                @if ($canManage)
                    <form method="POST" action="{{ route('dashboard.teams.membership.invite') }}" class="tw:my-4 tw:grid tw:gap-2">
                        @csrf
                        <input type="hidden" name="team" value="{{ $team->public_id }}">
                        <label>نام کاربری عضو پیشنهادی
                            <input name="username" required maxlength="255" class="tw:block tw:w-full tw:rounded-lg tw:border tw:border-slate-300 tw:p-2">
                        </label>
                        <button class="tw:rounded-lg tw:bg-indigo-700 tw:p-2 tw:text-white">ارسال دعوت</button>
                    </form>
                    <h3 class="tw:font-semibold">درخواست‌های عضویت</h3>
                    @forelse ($requests as $item)
                        <div class="tw:my-2 tw:flex tw:flex-wrap tw:justify-between tw:gap-2">
                            <span>{{ $item->username }}</span>
                            @include('modern.teams.resolve-form', ['requestId' => $item->id])
                        </div>
                    @empty
                        <p>درخواستی وجود ندارد.</p>
                    @endforelse
                    {{ $requests->links('modern.teams.pagination') }}
                    <h3 class="tw:mt-4 tw:font-semibold">اعضا</h3>
                    @foreach ($members as $member)
                        <div class="tw:my-2 tw:flex tw:items-center tw:justify-between">
                            <span>{{ $member->username }}</span>
                            @if ((int) $member->id !== (int) $team->owner_id && (int) $member->id !== (int) $actor->id)
                                <form method="POST" action="{{ route('dashboard.teams.membership.kick') }}">
                                    @csrf
                                    <input type="hidden" name="team" value="{{ $team->public_id }}">
                                    <input type="hidden" name="member_id" value="{{ $member->id }}">
                                    <label class="tw:text-sm"><input type="checkbox" required> تأیید حذف عضو</label>
                                    <button class="tw:text-red-700">حذف</button>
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
                        <label><input type="checkbox" required> خروج از عضویت را تأیید می‌کنم.</label>
                        <button class="tw:rounded-lg tw:border tw:border-red-300 tw:p-2 tw:text-red-700">خروج از تیم</button>
                    </form>
                @endif
            </section>
        @endif
    </main>
</x-modern.layout>

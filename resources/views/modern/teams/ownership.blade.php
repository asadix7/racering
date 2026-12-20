<x-modern.layout title="انتقال مالکیت">
    <main class="tw:mx-auto tw:max-w-2xl tw:p-4 tw:sm:p-8">
        <a href="{{ route('dashboard.teams.index', $team ? ['team' => $team->public_id] : []) }}" class="tw:text-indigo-700">بازگشت به تیم‌های من</a>
        <h1 class="tw:my-4 tw:text-2xl tw:font-bold">انتقال مالکیت تیم</h1>
        @if (session('team_notice'))
            <p role="status" class="tw:mb-4 tw:rounded-lg tw:bg-emerald-50 tw:p-3">{{ session('team_notice') }}</p>
        @endif
        @if ($errors->any())
            <div role="alert" class="tw:mb-4 tw:rounded-lg tw:bg-red-50 tw:p-3">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        @if ($team)
            <section class="tw:mb-4 tw:rounded-xl tw:bg-white tw:p-4">
                <h2 class="tw:font-bold">{{ $team->name }}</h2>
                <p class="tw:my-3 tw:text-sm">مالک جدید باید عضو فعلی تیم باشد. هر دو طرف باید کد مستقل پیامکی خود را در مدت پنج دقیقه تأیید کنند. پس از انتقال، اختیارات مالک قبلی پایان می‌یابد، عضویت موجود او حفظ می‌شود و نقش کاپیتانی مالک جدید لغو خواهد شد. هویت و سوابق تیم تغییر نمی‌کند.</p>
                @if (!$verified)
                    <p role="alert" class="tw:text-red-700">شماره تلفن تأییدشده برای انتقال الزامی است.</p>
                @elseif ($members->isEmpty())
                    <p>عضو واجد شرایط اولیه وجود ندارد.</p>
                @else
                    <form method="POST" action="{{ route('dashboard.teams.ownership.issue') }}" class="tw:grid tw:gap-3">
                        @csrf
                        <input type="hidden" name="team" value="{{ $team->public_id }}">
                        <label>مالک پیشنهادی
                            <select name="recipient_id" required class="tw:block tw:w-full tw:rounded-lg tw:border tw:p-2">
                                <option value="">انتخاب عضو</option>
                                @foreach ($members as $member)
                                    <option value="{{ $member->id }}" @selected((string) old('recipient_id') === (string) $member->id)>{{ $member->username }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label><input type="checkbox" name="acknowledge" value="1" required> پیامدهای انتقال مالکیت را خوانده و تأیید می‌کنم.</label>
                        <button class="tw:rounded-lg tw:bg-indigo-700 tw:p-3 tw:text-white">ارسال کد به هر دو طرف</button>
                    </form>
                @endif
            </section>
        @endif
        <section class="tw:rounded-xl tw:bg-white tw:p-4">
            <h2 class="tw:font-bold">درخواست‌های فعال من</h2>
            <a href="{{ request()->fullUrl() }}" class="tw:text-sm tw:text-indigo-700">بازخوانی وضعیت</a>
            @forelse ($pending as $item)
                @php($mine = (int) $item->owner_id === (int) $actor->id ? $item->owner_confirmed_at : $item->recipient_confirmed_at)
                <article class="tw:my-4 tw:border-t tw:border-slate-200 tw:pt-3">
                    <h3 class="tw:font-semibold">{{ $item->name }}</h3>
                    <p>مالک فعلی: {{ $item->owner_name }} — {{ $item->owner_confirmed_at ? 'تأیید شده' : 'در انتظار' }}</p>
                    <p>مالک پیشنهادی: {{ $item->recipient_name }} — {{ $item->recipient_confirmed_at ? 'تأیید شده' : 'در انتظار' }}</p>
                    @if (!$mine && $verified)
                        <form method="POST" action="{{ route('dashboard.teams.ownership.confirm') }}" class="tw:my-3 tw:grid tw:gap-2">
                            @csrf
                            <input type="hidden" name="transfer_id" value="{{ $item->id }}">
                            <label>کد اختصاصی شما
                                <input name="code" dir="ltr" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required class="tw:block tw:w-full tw:rounded-lg tw:border tw:p-2">
                            </label>
                            <p class="tw:text-sm">تلاش باقی‌مانده: {{ max(0, 5 - (int) $item->my_attempts) }}</p>
                            <button class="tw:rounded-lg tw:bg-indigo-700 tw:p-2 tw:text-white">تأیید سهم من</button>
                        </form>
                    @elseif ($mine)
                        <p class="tw:my-2 tw:text-sm">تأیید شما ثبت شده است؛ منتظر طرف دیگر بمانید.</p>
                    @endif
                    <form method="POST" action="{{ route('dashboard.teams.ownership.reject') }}" class="tw:mt-3">
                        @csrf
                        <input type="hidden" name="transfer_id" value="{{ $item->id }}">
                        <button class="tw:rounded-lg tw:border tw:border-red-300 tw:px-3 tw:py-2 tw:text-red-700">رد یا لغو انتقال</button>
                    </form>
                </article>
            @empty
                <p class="tw:mt-3">درخواست فعال ندارید.</p>
            @endforelse
            {{ $pending->links('modern.teams.pagination') }}
        </section>
    </main>
</x-modern.layout>

<x-modern.team-panel.layout title="انتقال مالکیت">
    <x-modern.layouts.page size="compact">
        <x-modern.layouts.page-header title="انتقال مالکیت تیم" description="تأیید مستقل مالک فعلی و پیشنهادی">
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.index', $team ? ['team' => $team->public_id] : [])">بازگشت به تیم‌های من</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :notice="session('team_notice')" />
        <x-modern.feedback.form-notices :messages="$errors->all()" />
        @if ($team)
            <x-modern.ui.card class="tw:mb-4">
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
                            <select name="recipient_id" required class="ui-control" aria-describedby="ownership-recipient-hint">
                                <option value="">انتخاب عضو</option>
                                @foreach ($members as $member)
                                    <option value="{{ $member->id }}" @selected((string) (is_scalar(old('recipient_id')) ? old('recipient_id') : '') === (string) $member->id)>{{ $member->username }}</option>
                                @endforeach
                            </select>
                        </label>
                        <x-modern.forms.checkbox name="acknowledge" label="پیامدهای انتقال مالکیت را خوانده و تأیید می‌کنم." required />
                        <x-modern.ui.button type="submit" variant="primary">ارسال کد به هر دو طرف</x-modern.ui.button>
                    </form>
                @endif
                <p id="ownership-recipient-hint" class="ui-muted tw:mt-3">فقط اعضای فعلی تیم که حساب کاربری فعال و شماره تلفن تأییدشده دارند، واجد شرایط اولیه دریافت مالکیت هستند.</p>
            </x-modern.ui.card>
        @endif
        <x-modern.ui.card>
            <h2 class="tw:font-bold">درخواست‌های فعال من</h2>
            <a href="{{ request()->fullUrl() }}" class="tw:text-sm tw:text-indigo-700">بازخوانی وضعیت</a>
            @forelse ($pending as $item)
                @php($mine = (int) $item->owner_id === (int) $actor->id ? $item->owner_confirmed_at : $item->recipient_confirmed_at)
                <article class="tw:my-4 tw:border-t tw:border-slate-200 tw:pt-3">
                    <h3 class="tw:font-semibold">{{ $item->name }}</h3>
                    <div class="ui-transition-summary">
                        <div><span class="ui-muted">مالک فعلی</span><bdi>{{ $item->owner_name }}</bdi><x-modern.ui.badge :tone="$item->owner_confirmed_at ? 'success' : 'warning'">{{ $item->owner_confirmed_at ? 'تأیید شده' : 'در انتظار' }}</x-modern.ui.badge></div>
                        <span aria-hidden="true">←</span>
                        <div><span class="ui-muted">مالک پیشنهادی</span><bdi>{{ $item->recipient_name }}</bdi><x-modern.ui.badge :tone="$item->recipient_confirmed_at ? 'success' : 'warning'">{{ $item->recipient_confirmed_at ? 'تأیید شده' : 'در انتظار' }}</x-modern.ui.badge></div>
                    </div>
                    <x-modern.feedback.countdown :expires-at="\Illuminate\Support\Carbon::parse($item->expires_at)->toIso8601String()" />
                    @if (!$mine && $verified)
                        <form method="POST" action="{{ route('dashboard.teams.ownership.confirm') }}" class="tw:my-3 tw:grid tw:gap-2">
                            @csrf
                            <input type="hidden" name="transfer_id" value="{{ $item->id }}">
                            <x-modern.forms.otp :id="'ownership-otp-'.$item->id" label="کد اختصاصی شما" />
                            <p class="tw:text-sm">تلاش باقی‌مانده: {{ max(0, 5 - (int) $item->my_attempts) }}</p>
                            <x-modern.ui.button type="submit" variant="primary">تأیید سهم من</x-modern.ui.button>
                        </form>
                    @elseif ($mine)
                        <p class="tw:my-2 tw:text-sm">تأیید شما ثبت شده است؛ منتظر طرف دیگر بمانید.</p>
                    @endif
                    <form method="POST" action="{{ route('dashboard.teams.ownership.reject') }}" class="tw:mt-3">
                        @csrf
                        <input type="hidden" name="transfer_id" value="{{ $item->id }}">
                        <x-modern.ui.button type="submit" variant="danger">رد یا لغو انتقال</x-modern.ui.button>
                    </form>
                </article>
            @empty
                <x-modern.feedback.empty-state title="درخواست فعال ندارید." />
            @endforelse
            {{ $pending->links('modern.teams.pagination') }}
        </x-modern.ui.card>
    </x-modern.layouts.page>
</x-modern.team-panel.layout>

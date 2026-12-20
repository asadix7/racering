<x-modern.layout title="انتقال عضویت">
    <main class="tw:mx-auto tw:max-w-xl tw:p-4 tw:sm:p-8">
        <a href="{{ route('dashboard.teams.membership.index') }}" class="tw:text-indigo-700">بازگشت به عضویت</a>
        <h1 class="tw:my-4 tw:text-2xl tw:font-bold">انتقال عضویت تیم</h1>
        @if (session('team_notice'))
            <p role="status" class="tw:mb-4 tw:rounded-lg tw:bg-emerald-50 tw:p-3">{{ session('team_notice') }}</p>
        @endif
        @if ($errors->any())
            <div role="alert" class="tw:mb-4 tw:rounded-lg tw:bg-red-50 tw:p-3">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        @if (!$verified)
            <p role="alert" class="tw:rounded-lg tw:bg-red-50 tw:p-3">برای انتقال، شماره تلفن تأییدشده الزامی است.</p>
        @endif
        @if ($target && $source)
            <section class="tw:mb-4 tw:rounded-xl tw:bg-white tw:p-4">
                <p>تیم مبدأ: {{ $source->name }}</p>
                <p>تیم مقصد: {{ $target->name }}</p>
                <p class="tw:my-3 tw:text-sm tw:text-slate-700">پس از تأیید کد، عضویت و نقش کاپیتانی شما در تیم مبدأ خاتمه می‌یابد. مالکیت تیم منتقل نمی‌شود و سوابق و قفل‌های مسابقه حفظ می‌شوند. تا زمان تأیید موفق، عضویت فعلی تغییر نمی‌کند.</p>
                @if ($verified)
                    <form method="POST" action="{{ route('dashboard.teams.transfer.issue') }}" class="tw:grid tw:gap-3">
                        @csrf
                        <input type="hidden" name="target" value="{{ $target->public_id }}">
                        @if ($consent !== null)<input type="hidden" name="consent" value="{{ $consent }}">@endif
                        <label><input type="checkbox" name="acknowledge" value="1" required> شرایط انتقال را خوانده و تأیید می‌کنم.</label>
                        <button class="tw:rounded-lg tw:bg-indigo-700 tw:p-3 tw:text-white">ارسال کد پیامکی</button>
                    </form>
                @endif
            </section>
        @endif
        @if ($pending)
            <section class="tw:rounded-xl tw:bg-white tw:p-4">
                <h2 class="tw:font-bold">تأیید انتقال در انتظار</h2>
                <p>{{ $pending->source_name }} ← {{ $pending->target_name }}</p>
                <p class="tw:text-sm">کد تا پنج دقیقه پس از صدور معتبر است. تلاش باقی‌مانده: {{ max(0, 5 - (int) $pending->attempts) }}</p>
                <form method="POST" action="{{ route('dashboard.teams.transfer.confirm') }}" class="tw:mt-3 tw:grid tw:gap-3">
                    @csrf
                    <input type="hidden" name="transfer_id" value="{{ $pending->id }}">
                    <label>کد شش‌رقمی
                        <input name="code" dir="ltr" inputmode="numeric" autocomplete="one-time-code" required pattern="[0-9]{6}" maxlength="6" class="tw:block tw:w-full tw:rounded-lg tw:border tw:p-2">
                    </label>
                    <button class="tw:rounded-lg tw:bg-indigo-700 tw:p-3 tw:text-white">تأیید نهایی انتقال</button>
                </form>
            </section>
        @elseif (!$target)
            <p class="tw:rounded-xl tw:bg-white tw:p-4">انتقال فعالی ندارید. برای شروع دوباره از دعوت یا شناسه تیم مقصد استفاده کنید.</p>
        @endif
    </main>
</x-modern.layout>

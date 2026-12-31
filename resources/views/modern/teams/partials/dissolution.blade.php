@if ($dissolution !== null)
    @php($blocked = collect($dissolution)->contains(fn ($value) => $value !== 0))
    <x-modern.ui.card class="ui-team-action-panel" id="team-dissolution" data-glass="dense" data-team-dissolution>
        <x-modern.ui.section-heading title="انحلال تیم" description="انحلال دائمی است؛ سوابق رسمی و مالی حذف نمی‌شوند." />
        <x-modern.ui.stat-grid :items="[
            ['label'=>'موجودی آزاد','value'=>number_format($dissolution['available']).' تومان'],
            ['label'=>'موجودی رزرو','value'=>number_format($dissolution['reserved']).' تومان'],
            ['label'=>'رزرو مالی فعال','value'=>$dissolution['reservations']],
            ['label'=>'قفل رسمی ترکیب','value'=>$dissolution['rosters']],
            ['label'=>'دوره عضویت پولی فعال','value'=>$dissolution['periods']],
            ['label'=>'مسابقات تعیین‌تکلیف‌نشده','value'=>$dissolution['competitions']],
        ]" />
        @if ($blocked)
            <x-modern.feedback.notice tone="warning">ابتدا موجودی، تعهدات و عضویت‌های فعال بالا را تعیین تکلیف کنید.</x-modern.feedback.notice>
            <nav class="ui-team-action-grid" aria-label="رفع موانع انحلال">
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.finance.wallet.dashboard',['publicId'=>$team->public_id,'theme'=>$theme])">کیف پول تیم</x-modern.ui.button>
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.competitions.index',['theme'=>$theme])">مسابقات تیمی</x-modern.ui.button>
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.membership.index',['team'=>$team->public_id,'theme'=>$theme])">عضویت‌ها</x-modern.ui.button>
            </nav>
        @else
            <p class="ui-muted">در بررسی اولیه مانعی مشاهده نشد. تسویه مسابقات و صحت سوابق در زمان ثبت درخواست دوباره بررسی می‌شود.</p>
            <form method="post" action="{{ route('dashboard.teams.dissolve',$team->public_id) }}" data-async-form class="ui-team-dissolution-form">
                @csrf
                <input type="hidden" name="theme" value="{{ $theme }}">
                <input type="hidden" name="confirm_team" value="{{ $team->public_id }}">
                <x-modern.forms.textarea name="reason" label="دلیل انحلال" required maxlength="500" />
                <div class="ui-team-dissolution-actions">
                <x-modern.feedback.confirm-submit :id="'dissolve-'.$team->public_id" title="انحلال تیم" variant="danger">
                    <p>تیم {{ $team->name }} از فهرست فعال خارج می‌شود. عضویت‌های جاری خاتمه یافته و سوابق حفظ می‌شوند. این عملیات قابل بازگشت نیست.</p>
                </x-modern.feedback.confirm-submit>
                </div>
            </form>
        @endif
    </x-modern.ui.card>
@endif

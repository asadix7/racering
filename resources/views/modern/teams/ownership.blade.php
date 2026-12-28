<x-modern.team-panel.layout title="انتقال مالکیت">
    <x-modern.layouts.page size="wide" class="ui-team-polish-page ui-team-operations">
        @php($theme = request()->query('theme') === 'dark' ? 'dark' : 'light')
        <x-modern.navigation.breadcrumb :items="[['label'=>'تیم‌های من','href'=>route('dashboard.teams.index',['theme'=>$theme])],['label'=>'انتقال مالکیت']]" />
        <x-modern.layouts.page-header title="انتقال مالکیت تیم" description="تأیید مستقل مالک فعلی و پیشنهادی">
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.index', $team ? ['team' => $team->public_id,'theme'=>$theme] : ['theme'=>$theme])">بازگشت به تیم‌های من</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :notice="session('team_notice')" />
        <x-modern.feedback.form-notices :messages="$errors->all()" />
        @if ($team)
            <x-modern.ui.profile-hero variant="compact" :title="$team->name" subtitle="انتقال مالکیت تیم" :avatar="$team->avatar_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($team->avatar_path) : null" class="tw:mb-4" />
        @endif
        <div class="ui-team-operational-grid {{ $team ? '' : 'ui-team-operational-grid--single' }}">
        @if ($team)
            <x-modern.ui.card data-glass="dense">
                <x-modern.ui.section-heading title="درخواست جدید" />
                <x-modern.navigation.steps :items="['انتخاب عضو','تأیید پیامکی دو طرف','انتقال مالکیت']" :current="1" />
                <p class="ui-muted tw:my-3 tw:text-sm">مالک جدید باید عضو فعلی تیم باشد. هر دو طرف باید کد مستقل پیامکی خود را در مدت پنج دقیقه تأیید کنند. پس از انتقال، اختیارات مالک قبلی پایان می‌یابد، عضویت موجود او حفظ می‌شود و نقش کاپیتانی مالک جدید لغو خواهد شد. هویت و سوابق تیم تغییر نمی‌کند.</p>
                @if (!$verified)
                    <x-modern.feedback.notice tone="warning">شماره تلفن تأییدشده برای انتقال الزامی است.</x-modern.feedback.notice>
                @elseif ($members->isEmpty())
                    <x-modern.feedback.empty-state title="عضو واجد شرایط اولیه وجود ندارد." />
                @else
                    <form method="POST" action="{{ route('dashboard.teams.ownership.issue') }}" class="tw:grid tw:gap-3">
                        @csrf
                        <input type="hidden" name="team" value="{{ $team->public_id }}">
                        <x-modern.forms.select name="recipient_id" label="مالک پیشنهادی" required hint="فقط اعضای فعال با شماره تلفن تأییدشده." :error="$errors->first('recipient_id')">
                                <option value="">انتخاب عضو</option>
                                @foreach ($members as $member)
                                    <option value="{{ $member->id }}" @selected((string) (is_scalar(old('recipient_id')) ? old('recipient_id') : '') === (string) $member->id)>{{ $member->username }}</option>
                                @endforeach
                        </x-modern.forms.select>
                        <x-modern.feedback.confirm-panel title="انتقال اختیارات مالک" description="پس از تأیید هر دو طرف، اختیارات مالک فعلی پایان می‌یابد." />
                        <x-modern.forms.checkbox name="acknowledge" label="پیامدهای انتقال مالکیت را خوانده و تأیید می‌کنم." required />
                        <x-modern.ui.button type="submit" variant="primary">ارسال کد به هر دو طرف</x-modern.ui.button>
                    </form>
                @endif
            </x-modern.ui.card>
        @endif
        <x-modern.ui.card data-glass="dense">
            <x-modern.ui.section-heading title="درخواست‌های فعال من">
                <x-modern.ui.badge>{{ $pending->total() }}</x-modern.ui.badge>
                <x-modern.ui.button variant="secondary" :href="request()->fullUrl()">بازخوانی وضعیت</x-modern.ui.button>
            </x-modern.ui.section-heading>
            @forelse ($pending as $item)
                @php($mine = (int) $item->owner_id === (int) $actor->id ? $item->owner_confirmed_at : $item->recipient_confirmed_at)
                <x-modern.ui.card class="tw:my-3 ui-team-operation-card">
                    <x-modern.ui.section-heading :title="$item->name"><x-modern.ui.badge tone="warning">در انتظار تأیید</x-modern.ui.badge></x-modern.ui.section-heading>
                    <x-modern.navigation.steps :items="['ثبت درخواست','تأیید دو طرف','انتقال نهایی']" :current="2" />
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
                        <x-modern.feedback.notice tone="success">تأیید شما ثبت شده است؛ منتظر طرف دیگر بمانید.</x-modern.feedback.notice>
                    @endif
                    <x-modern.ui.button variant="danger" :data-ui-kit-open="'ownership-cancel-'.$item->id" :aria-controls="'ownership-cancel-'.$item->id" aria-haspopup="dialog" class="tw:mt-3">رد یا لغو انتقال</x-modern.ui.button>
                    <x-modern.feedback.dialog :id="'ownership-cancel-'.$item->id" title="لغو انتقال مالکیت" size="sm">
                    <x-modern.feedback.confirm-panel :title="$item->name" description="درخواست فعال لغو می‌شود و انتقال مالکیت انجام نخواهد شد." />
                    <form method="POST" action="{{ route('dashboard.teams.ownership.reject') }}" class="tw:mt-3">
                        @csrf
                        <input type="hidden" name="transfer_id" value="{{ $item->id }}">
                        <x-modern.ui.button type="submit" variant="danger">رد یا لغو انتقال</x-modern.ui.button>
                    </form>
                    </x-modern.feedback.dialog>
                </x-modern.ui.card>
            @empty
                <x-modern.feedback.empty-state title="درخواست فعال ندارید." />
            @endforelse
            {{ $pending->links('modern.teams.pagination') }}
        </x-modern.ui.card>
        </div>
    </x-modern.layouts.page>
</x-modern.team-panel.layout>

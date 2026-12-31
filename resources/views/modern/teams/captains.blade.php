<x-modern.team-panel.layout title="مدیریت کاپیتان‌ها">
    <x-modern.layouts.page size="wide" class="ui-team-polish-page ui-team-operations">
        @php
            $theme = request()->query('theme') === 'dark' ? 'dark' : 'light';
        @endphp
        <x-modern.navigation.breadcrumb :items="[['label'=>'تیم‌های من','href'=>route('dashboard.teams.index',['theme'=>$theme])],['label'=>$team->name,'href'=>route('dashboard.teams.index',['team'=>$team->public_id,'theme'=>$theme])],['label'=>'کاپیتان‌ها']]" />
        <x-modern.layouts.page-header title="مدیریت کاپیتان‌ها" description="ترکیب و اختیارات نمایندگان تیم">
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.index', ['team' => $team->public_id,'theme'=>$theme])">بازگشت به تیم</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :notice="session('team_notice')" />
        <x-modern.feedback.form-notices :messages="$errors->all()" />
        <x-modern.ui.profile-hero variant="compact" :title="$team->name" subtitle="ترکیب و اختیارات نمایندگان تیم" :avatar="$team->avatar_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($team->avatar_path) : null" class="tw:mb-4">
            <x-modern.ui.badge tone="neutral">{{ $slots->count() }} از ۳ جایگاه</x-modern.ui.badge>
        </x-modern.ui.profile-hero>
        <x-modern.feedback.disclosure title="راهنمای اختیارات کاپیتان‌ها" class="tw:mb-3"><x-modern.feedback.notice tone="info">حداکثر سه کاپیتان با اولویت مشخص؛ هر عضو فقط یک جایگاه دارد. خالی کردن جایگاه، نقش و اختیارات آن را لغو می‌کند. انتقال مالکیت قابل تفویض نیست. مجوزهای ثبت‌نام، مدیریت نتایج، پرداخت ورودی و برداشت مستقل هستند.</x-modern.feedback.notice></x-modern.feedback.disclosure>
        <x-modern.ui.button variant="ghost" :href="route('dashboard.teams.captains.index', ['team' => $team->public_id,'theme'=>$theme])">بازخوانی ترکیب فعلی</x-modern.ui.button>
        <form id="captains-form" data-async-form method="POST" action="{{ route('dashboard.teams.captains.update') }}" class="tw:grid tw:gap-4">
            @csrf
            <input type="hidden" name="team" value="{{ $team->public_id }}">
            <input type="hidden" name="revision" value="{{ is_scalar(old('revision', $revision)) ? old('revision', $revision) : '' }}">
            <div class="ui-team-operational-grid ui-team-operational-grid--three">
            @foreach ([1, 2, 3] as $priority)
                @php
                    $slot = $slots->get($priority);
                    $chosen = old('slots.'.$priority.'.user_id', $slot?->user_id);
                    $chosen = is_scalar($chosen) ? $chosen : null;
                    $selectedPermissions = old('slots') !== null
                        ? old('slots.'.$priority.'.permissions', [])
                        : ($slot ? json_decode($slot->captain_permissions ?? '[]', true, 512, JSON_THROW_ON_ERROR) : \App\Enums\TeamCaptainPermission::defaults());
                    $selectedPermissions = is_array($selectedPermissions) ? $selectedPermissions : [];
                    $labels = ['manage_membership' => 'مدیریت عضویت', 'publish_content' => 'انتشار محتوا', 'manage_content' => 'مدیریت محتوا', 'register_competition' => 'ثبت‌نام مسابقه', 'manage_match_results' => 'مدیریت نتایج مسابقات', 'spend_competition_wallet' => 'پرداخت ورودی از کیف پول تیم', 'request_withdrawal' => 'درخواست برداشت کیف پول تیم'];
                @endphp
                <fieldset class="ui-card ui-team-captain-slot tw:min-w-0" data-glass="dense">
                    <legend class="tw:px-2 tw:font-bold">کاپیتان {{ $priority }}</legend>
                    <x-modern.ui.section-heading :title="'جایگاه '.$priority">
                        <x-modern.ui.badge :tone="$slot ? 'success' : 'neutral'">{{ $slot ? 'تخصیص‌یافته' : 'خالی' }}</x-modern.ui.badge>
                    </x-modern.ui.section-heading>
                    <x-modern.forms.select :name="'slots['.$priority.'][user_id]'" :id="'captain-'.$priority" label="عضو تیم" :error="$errors->first('slots.'.$priority.'.user_id')">
                            <option value="">بدون کاپیتان</option>
                            @if ($chosen && !$members->contains('id', $chosen))
                                <option value="{{ $chosen }}" selected>عضو دیگر در تیم نیست — نیازمند اصلاح</option>
                            @endif
                            @foreach ($members as $member)
                                <option value="{{ $member->id }}" @selected((string) $chosen === (string) $member->id)>{{ $member->username }}{{ $member->inactive ? ' (غیرفعال)' : '' }}</option>
                            @endforeach
                    </x-modern.forms.select>
                    <div class="ui-captain-permission-summary" data-captain-permissions>
                        <p class="ui-muted">برای انتخاب یا بازبینی اختیارات این جایگاه، تنظیمات را باز کنید. تغییرات پس از ذخیره نهایی اعمال می‌شوند.</p>
                        <x-modern.feedback.disclosure title="تنظیم اختیارات" :open="$errors->any()" class="tw:mt-3">
                        <x-modern.ui.section-heading title="اختیارات عملیاتی" />
                    <div class="tw:grid tw:gap-2">
                        @foreach ($permissions as $permission)
                            @continue(in_array($permission->value, ['spend_competition_wallet','request_withdrawal'], true))
                            <x-modern.forms.checkbox :name="'slots['.$priority.'][permissions][]'" :value="$permission->value" :label="$labels[$permission->value]" :checked="in_array($permission->value, $selectedPermissions, true)" />
                        @endforeach
                    </div>
                    <x-modern.ui.section-heading title="اختیارات مالی" class="tw:mt-3" />
                        <x-modern.feedback.notice tone="warning">اختیارات مالی به‌صورت پیش‌فرض به کاپیتان داده نمی‌شوند. برای واگذاری، مالک تیم باید گزینه موردنظر را انتخاب و ذخیره کند. انجام عملیات همچنان تابع شرایط و تنظیمات مالی سیستم است.</x-modern.feedback.notice>
                        <div class="tw:grid tw:gap-2 tw:mt-2">
                        @foreach ($permissions as $permission)
                            @continue(!in_array($permission->value, ['spend_competition_wallet','request_withdrawal'], true))
                            <x-modern.forms.checkbox :name="'slots['.$priority.'][permissions][]'" :value="$permission->value" :label="$labels[$permission->value]" :checked="in_array($permission->value, $selectedPermissions, true)" />
                        @endforeach
                        </div>
                        </x-modern.feedback.disclosure>
                    </div>
                </fieldset>
            @endforeach
            </div>
            <x-modern.ui.card data-glass="dense">
                <x-modern.feedback.confirm-panel title="بازبینی تغییرات" description="ذخیره، ترکیب سه جایگاه و اختیارات آن‌ها را یکجا به‌روزرسانی می‌کند." />
                <x-modern.ui.button variant="primary" type="button" data-ui-kit-open="captains-confirm" aria-haspopup="dialog" aria-controls="captains-confirm" class="tw:mt-3"><x-modern.ui.icon name="check" />ذخیره ترکیب کاپیتان‌ها</x-modern.ui.button>
                <noscript><x-modern.ui.button type="submit">ذخیره ترکیب کاپیتان‌ها</x-modern.ui.button></noscript>
            </x-modern.ui.card>
        </form>
        <x-modern.feedback.dialog id="captains-confirm" title="تأیید ترکیب کاپیتان‌ها" presentation="responsive" size="sm">
            <x-modern.feedback.confirm-panel title="تغییر اختیارات نمایندگان تیم" description="قبل از تأیید نهایی، به‌ویژه اختیارات برداشت و پرداخت ورودی را بررسی کنید." />
            <x-slot:actions>
                <x-modern.ui.button variant="secondary" data-ui-kit-close>بازگشت</x-modern.ui.button>
                <x-modern.ui.button type="submit" form="captains-form">تأیید و ذخیره</x-modern.ui.button>
            </x-slot:actions>
        </x-modern.feedback.dialog>
    </x-modern.layouts.page>
</x-modern.team-panel.layout>

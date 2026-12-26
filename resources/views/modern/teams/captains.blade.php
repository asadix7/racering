<x-modern.team-panel.layout title="مدیریت کاپیتان‌ها">
    <x-modern.layouts.page size="default">
        <x-modern.layouts.page-header :title="'مدیریت کاپیتان‌ها — '.$team->name" description="ترکیب و اختیارات نمایندگان تیم">
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.index', ['team' => $team->public_id])">بازگشت به تیم</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :notice="session('team_notice')" />
        <x-modern.feedback.form-notices :messages="$errors->all()" />
        <p class="tw:mb-4 tw:text-sm tw:text-slate-600">حداکثر سه کاپیتان با اولویت مشخص. هر عضو فقط یک جایگاه دارد. خالی کردن جایگاه، نقش و اختیارات آن را لغو می‌کند. اختیارات مالی و انتقال مالکیت قابل تفویض نیست. مجوز ثبت‌نام و مدیریت نتایج مسابقات مستقل هستند و عملیات مسابقات تیمی هنوز فعال نشده است.</p>
        <x-modern.ui.button variant="ghost" :href="route('dashboard.teams.captains.index', ['team' => $team->public_id])">بازخوانی ترکیب فعلی</x-modern.ui.button>
        <form method="POST" action="{{ route('dashboard.teams.captains.update') }}" class="tw:grid tw:gap-4">
            @csrf
            <input type="hidden" name="team" value="{{ $team->public_id }}">
            <input type="hidden" name="revision" value="{{ is_scalar(old('revision', $revision)) ? old('revision', $revision) : '' }}">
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
                <fieldset class="ui-card">
                    <legend class="tw:px-2 tw:font-bold">کاپیتان {{ $priority }}</legend>
                    <label class="tw:block tw:text-sm">عضو تیم
                        <select name="slots[{{ $priority }}][user_id]" class="ui-control">
                            <option value="">بدون کاپیتان</option>
                            @if ($chosen && !$members->contains('id', $chosen))
                                <option value="{{ $chosen }}" selected>عضو دیگر در تیم نیست — نیازمند اصلاح</option>
                            @endif
                            @foreach ($members as $member)
                                <option value="{{ $member->id }}" @selected((string) $chosen === (string) $member->id)>{{ $member->username }}{{ $member->inactive ? ' (غیرفعال)' : '' }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="tw:mt-3 tw:grid tw:gap-2 tw:sm:grid-cols-2">
                        @foreach ($permissions as $permission)
                            <x-modern.forms.checkbox :name="'slots['.$priority.'][permissions][]'" :value="$permission->value" :label="$labels[$permission->value]" :checked="in_array($permission->value, $selectedPermissions, true)" />
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
            <x-modern.ui.button variant="primary" type="submit">ذخیره ترکیب کاپیتان‌ها</x-modern.ui.button>
        </form>
    </x-modern.layouts.page>
</x-modern.team-panel.layout>

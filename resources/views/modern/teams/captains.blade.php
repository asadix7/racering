<x-modern.layout title="مدیریت کاپیتان‌ها">
    <main class="tw:mx-auto tw:max-w-3xl tw:p-4 tw:sm:p-8">
        <a href="{{ route('dashboard.teams.index', ['team' => $team->public_id]) }}" class="tw:text-indigo-700">بازگشت به تیم</a>
        <h1 class="tw:my-4 tw:text-2xl tw:font-bold">مدیریت کاپیتان‌ها — {{ $team->name }}</h1>
        @if (session('team_notice'))
            <p role="status" class="tw:mb-4 tw:rounded-lg tw:bg-emerald-50 tw:p-3">{{ session('team_notice') }}</p>
        @endif
        @if ($errors->any())
            <div role="alert" class="tw:mb-4 tw:rounded-lg tw:bg-red-50 tw:p-3">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                <a class="tw:text-indigo-700" href="{{ route('dashboard.teams.captains.index', ['team' => $team->public_id]) }}">بازخوانی ترکیب فعلی</a>
            </div>
        @endif
        <p class="tw:mb-4 tw:text-sm tw:text-slate-600">حداکثر سه کاپیتان با اولویت مشخص. هر عضو فقط یک جایگاه دارد. خالی کردن جایگاه، نقش و اختیارات آن را لغو می‌کند. اختیارات مالی و انتقال مالکیت قابل تفویض نیست.</p>
        <form method="POST" action="{{ route('dashboard.teams.captains.update') }}" class="tw:grid tw:gap-4">
            @csrf
            <input type="hidden" name="team" value="{{ $team->public_id }}">
            <input type="hidden" name="revision" value="{{ old('revision', $revision) }}">
            @foreach ([1, 2, 3] as $priority)
                @php
                    $slot = $slots->get($priority);
                    $chosen = old('slots.'.$priority.'.user_id', $slot?->user_id);
                    $selectedPermissions = old('slots') !== null
                        ? old('slots.'.$priority.'.permissions', [])
                        : ($slot ? json_decode($slot->captain_permissions ?? '[]', true, 512, JSON_THROW_ON_ERROR) : \App\Enums\TeamCaptainPermission::defaults());
                    $labels = ['manage_membership' => 'مدیریت عضویت', 'publish_content' => 'انتشار محتوا', 'manage_content' => 'مدیریت محتوا', 'register_competition' => 'ثبت‌نام مسابقه'];
                @endphp
                <fieldset class="tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4">
                    <legend class="tw:px-2 tw:font-bold">کاپیتان {{ $priority }}</legend>
                    <label class="tw:block tw:text-sm">عضو تیم
                        <select name="slots[{{ $priority }}][user_id]" class="tw:mt-2 tw:block tw:w-full tw:rounded-lg tw:border tw:p-2">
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
                            <label class="tw:flex tw:items-center tw:gap-2 tw:text-sm">
                                <input type="checkbox" name="slots[{{ $priority }}][permissions][]" value="{{ $permission->value }}" @checked(in_array($permission->value, $selectedPermissions, true))>
                                {{ $labels[$permission->value] }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
            <button type="submit" class="tw:rounded-lg tw:bg-indigo-700 tw:p-3 tw:text-white">ذخیره ترکیب کاپیتان‌ها</button>
        </form>
    </main>
</x-modern.layout>

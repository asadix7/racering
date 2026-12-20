<x-modern.layout title="دعوت‌ها و عضویت">
    <main class="tw:mx-auto tw:max-w-3xl tw:p-4 tw:sm:p-8">
        <a href="{{ route('dashboard.teams.index', $team ? ['team' => $team->public_id] : []) }}" class="tw:text-indigo-700">بازگشت به تیم‌های من</a>
        <h1 class="tw:my-4 tw:text-2xl tw:font-bold">دعوت‌ها و عضویت</h1>
        @if ($errors->any())
            <div role="alert" class="tw:rounded-lg tw:bg-red-50 tw:p-3">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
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
                <p class="tw:mt-3 tw:text-sm">{{ $consent->name }} — رضایت ثبت شده؛ انتقال پیامکی هنوز انجام نشده است.</p>
            @endforeach
            {{ $consents->links('modern.teams.pagination') }}
        </section>
        @if ($team)
            <section class="tw:rounded-xl tw:bg-white tw:p-4">
                <h2 class="tw:font-bold">{{ $team->name }}</h2>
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

<x-modern.layout :title="$team->name">
    <main class="tw:mx-auto tw:max-w-5xl tw:p-4 tw:sm:p-8">
        <a href="{{ route('admin.teams.index') }}" class="tw:text-indigo-700">همه تیم‌ها</a>
        <h1 class="tw:my-4 tw:text-2xl tw:font-bold">{{ $team->name }}</h1>
        @if (session('team_notice'))<p role="status">{{ session('team_notice') }}</p>@endif
        @foreach ($errors->all() as $error)<p role="alert" class="tw:text-red-700">{{ $error }}</p>@endforeach
        <section class="tw:rounded-xl tw:bg-white tw:p-4">
            <p>شناسه: <bdi>{{ $team->public_id }}</bdi></p>
            <p>بازی: {{ $team->game?->faName ?: $team->game?->name }}</p>
            <p>مالک: {{ $team->owner?->username }} | سازنده: {{ $team->creator?->username }}</p>
            <p>وضعیت: {{ ['active'=>'فعال','suspended'=>'معلق','dissolved'=>'منحل'][$team->lifecycle_status] ?? $team->lifecycle_status }}</p>
            <p class="tw:whitespace-pre-wrap">{{ $team->description }}</p>
            @if (in_array($team->lifecycle_status, ['active','suspended'], true))
                <form method="POST" action="{{ route('admin.teams.lifecycle', $team->public_id) }}" class="tw:mt-4 tw:grid tw:gap-2">
                    @csrf
                    <input type="hidden" name="action" value="{{ $team->isActive() ? 'suspend' : 'restore' }}">
                    <label>دلیل تغییر وضعیت <textarea name="reason" required maxlength="2000" class="tw:block tw:w-full tw:rounded-lg tw:border tw:p-2">{{ is_string(old('reason')) ? old('reason') : '' }}</textarea></label>
                    <label><input type="checkbox" name="acknowledge" value="1" required> تغییر وضعیت را تأیید می‌کنم.</label>
                    <button class="tw:rounded-lg tw:bg-indigo-700 tw:p-2 tw:text-white">{{ $team->isActive() ? 'تعلیق تیم' : 'رفع تعلیق' }}</button>
                </form>
            @endif
            <p class="tw:mt-3 tw:text-sm tw:text-slate-600">انحلال تا تکمیل کنترل تعهدات مسابقه و مالی غیرفعال است.</p>
        </section>
        <section class="tw:mt-4 tw:rounded-xl tw:bg-white tw:p-4">
            <h2 class="tw:font-bold">اعضا</h2>
            @forelse ($members as $member)<p class="tw:border-t tw:py-2">{{ $member->username }} — {{ (int)$member->user_id === (int)$team->owner_id ? 'مالک' : ($member->captain_priority ? 'کاپیتان '.$member->captain_priority : 'عضو') }}</p>@empty<p>عضوی وجود ندارد.</p>@endforelse
            {{ $members->links('modern.teams.pagination') }}
        </section>
        <section class="tw:mt-4 tw:rounded-xl tw:bg-white tw:p-4">
            <h2 class="tw:font-bold">تاریخچه وضعیت</h2>
            @forelse ($history as $row)<div class="tw:border-t tw:py-2"><p>{{ $row->username }} — <bdi>{{ $row->previous_status }} → {{ $row->new_status }}</bdi></p><p>{{ $row->reason }}</p><small>{{ $row->created_at }}</small></div>@empty<p>سابقه‌ای وجود ندارد.</p>@endforelse
            {{ $history->links('modern.teams.pagination') }}
        </section>
        <section class="tw:mt-4 tw:rounded-xl tw:bg-white tw:p-4">
            <h2 class="tw:font-bold">تاریخچه عضویت</h2>
            @forelse ($membership as $row)<p class="tw:border-t tw:py-2">{{ $row->username }} — {{ $row->event }} — {{ $row->actor }} — {{ $row->created_at }}</p>@empty<p>سابقه‌ای وجود ندارد.</p>@endforelse
            {{ $membership->links('modern.teams.pagination') }}
        </section>
        <section class="tw:mt-4 tw:rounded-xl tw:bg-white tw:p-4">
            <h2 class="tw:font-bold">تاریخچه کاپیتان‌ها</h2>
            @forelse ($captains as $row)
                <details class="tw:border-t tw:py-2">
                    <summary class="tw:cursor-pointer">{{ $row->username }} — {{ $row->created_at }}</summary>
                    <p>پیش از تغییر</p><pre dir="ltr" class="tw:whitespace-pre-wrap tw:break-words">{{ $row->old_values }}</pre>
                    <p>پس از تغییر</p><pre dir="ltr" class="tw:whitespace-pre-wrap tw:break-words">{{ $row->new_values }}</pre>
                </details>
            @empty<p>سابقه‌ای وجود ندارد.</p>@endforelse
            {{ $captains->links('modern.teams.pagination') }}
        </section>
        <section class="tw:mt-4 tw:rounded-xl tw:bg-white tw:p-4">
            <h2 class="tw:font-bold">تاریخچه انتقال مالکیت</h2>
            @forelse ($ownership as $row)
                <div class="tw:border-t tw:py-2">
                    <p>از {{ $row->former_owner }} به {{ $row->recipient }}</p>
                    <p>وضعیت: <bdi>{{ $row->status }}</bdi></p>
                    <small>{{ $row->created_at }} — {{ $row->updated_at }}</small>
                </div>
            @empty<p>سابقه‌ای وجود ندارد.</p>@endforelse
            {{ $ownership->links('modern.teams.pagination') }}
        </section>
    </main>
</x-modern.layout>

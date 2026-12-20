<x-modern.layout title="مدیریت محتوای تیم">
    <main class="tw:mx-auto tw:max-w-3xl tw:p-4 tw:sm:p-8">
        <a href="{{ route('dashboard.teams.index', ['team' => $team->public_id]) }}" class="tw:text-indigo-700">بازگشت به تیم</a>
        <h1 class="tw:my-4 tw:text-2xl tw:font-bold">محتوای {{ $team->name }}</h1>
        @if (session('team_notice'))<p role="status">{{ session('team_notice') }}</p>@endif
        @foreach ($errors->all() as $error)<p role="alert" class="tw:text-red-700">{{ $error }}</p>@endforeach
        @if ($canPublish)
            <form method="POST" action="{{ route('dashboard.teams.content.publish') }}" class="tw:my-4 tw:grid tw:gap-3 tw:rounded-xl tw:bg-white tw:p-4">
                @csrf
                <input type="hidden" name="team" value="{{ $team->public_id }}">
                <label>متن قابل نمایش عمومی
                    <textarea name="body" required maxlength="5000" rows="5" class="tw:block tw:w-full tw:rounded-lg tw:border tw:p-2">{{ is_string(old('body')) ? old('body') : '' }}</textarea>
                </label>
                <button class="tw:rounded-lg tw:bg-indigo-700 tw:p-2 tw:text-white">انتشار</button>
            </form>
        @endif
        @if ($canGrant)
            <section class="tw:my-4 tw:rounded-xl tw:bg-white tw:p-4">
                <h2 class="tw:font-bold">مجوز انتشار اعضای عادی</h2>
                @foreach ($members as $member)
                    <form method="POST" action="{{ route('dashboard.teams.content.grant') }}" class="tw:flex tw:items-center tw:justify-between tw:gap-3 tw:border-t tw:py-2">
                        @csrf
                        <input type="hidden" name="team" value="{{ $team->public_id }}">
                        <input type="hidden" name="member_id" value="{{ $member->user_id }}">
                        <input type="hidden" name="allow" value="{{ $member->may_publish ? 0 : 1 }}">
                        <span>{{ $member->username }}</span>
                        <button class="tw:rounded-lg tw:border tw:p-2">{{ $member->may_publish ? 'لغو مجوز' : 'اعطای مجوز' }}</button>
                    </form>
                @endforeach
                {{ $members->links('modern.teams.pagination') }}
            </section>
        @endif
        <section class="tw:rounded-xl tw:bg-white tw:p-4">
            <h2 class="tw:font-bold">محتوای منتشرشده</h2>
            @forelse ($posts as $post)
                <article class="tw:border-t tw:py-3">
                    <p class="tw:whitespace-pre-wrap tw:break-words">{{ $post->body }}</p>
                    @if ($canManage)
                        <form method="POST" action="{{ route('dashboard.teams.content.remove') }}" class="tw:mt-2">
                            @csrf
                            <input type="hidden" name="team" value="{{ $team->public_id }}">
                            <input type="hidden" name="post_id" value="{{ $post->id }}">
                            <label><input type="checkbox" name="acknowledge" value="1" required> حذف از صفحه عمومی</label>
                            <button class="tw:rounded-lg tw:border tw:p-2 tw:text-red-700">حذف</button>
                        </form>
                    @endif
                </article>
            @empty
                <p>محتوایی وجود ندارد.</p>
            @endforelse
            {{ $posts->links('modern.teams.pagination') }}
        </section>
    </main>
</x-modern.layout>

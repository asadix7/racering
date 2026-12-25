<x-modern.team-panel.layout title="مدیریت محتوای تیم">
    <x-modern.layouts.page size="default">
        <x-modern.layouts.page-header :title="'محتوای '.$team->name" description="انتشار عمومی و مدیریت مجوز اعضا">
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.index', ['team' => $team->public_id])">بازگشت به تیم</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :notice="session('team_notice')" />
        <x-modern.feedback.form-notices :messages="$errors->all()" />
        @if ($canPublish)
            <form method="POST" action="{{ route('dashboard.teams.content.publish') }}" class="tw:my-4 tw:grid tw:gap-3 tw:rounded-xl tw:bg-white tw:p-4">
                @csrf
                <input type="hidden" name="team" value="{{ $team->public_id }}">
                <x-modern.forms.textarea name="body" label="متن قابل نمایش عمومی" :value="old('body')" :error="$errors->first('body')" required maxlength="5000" rows="5" dir="auto" hint="این متن در صفحه عمومی تیم قابل مشاهده خواهد بود." />
                <x-modern.ui.button type="submit" variant="primary">انتشار</x-modern.ui.button>
            </form>
        @endif
        @if ($canGrant)
            <x-modern.ui.card class="tw:my-4">
                <h2 class="tw:font-bold">مجوز انتشار اعضای عادی</h2>
                @foreach ($members as $member)
                    <form method="POST" action="{{ route('dashboard.teams.content.grant') }}" class="tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-3 tw:border-t tw:py-2">
                        @csrf
                        <input type="hidden" name="team" value="{{ $team->public_id }}">
                        <input type="hidden" name="member_id" value="{{ $member->user_id }}">
                        <input type="hidden" name="allow" value="{{ $member->may_publish ? 0 : 1 }}">
                        <div class="tw:min-w-0"><bdi class="tw:break-all">{{ $member->username }}</bdi> <x-modern.ui.badge :tone="$member->may_publish ? 'success' : 'neutral'">{{ $member->may_publish ? 'مجاز' : 'بدون مجوز' }}</x-modern.ui.badge></div>
                        <x-modern.ui.button type="submit" variant="secondary">{{ $member->may_publish ? 'لغو مجوز' : 'اعطای مجوز' }}</x-modern.ui.button>
                    </form>
                @endforeach
                {{ $members->links('modern.teams.pagination') }}
            </x-modern.ui.card>
        @endif
        <x-modern.ui.card>
            <h2 class="tw:font-bold">محتوای منتشرشده</h2>
            @forelse ($posts as $post)
                <article class="tw:border-t tw:py-3">
                    <p dir="auto" class="tw:whitespace-pre-wrap tw:break-words">{{ $post->body }}</p>
                    <time class="ui-muted" dir="ltr">{{ $post->created_at }}</time>
                    @if ($canManage)
                        <form method="POST" action="{{ route('dashboard.teams.content.remove') }}" class="tw:mt-2">
                            @csrf
                            <input type="hidden" name="team" value="{{ $team->public_id }}">
                            <input type="hidden" name="post_id" value="{{ $post->id }}">
                            <x-modern.forms.checkbox name="acknowledge" label="حذف از صفحه عمومی را تأیید می‌کنم." required />
                            <x-modern.ui.button type="submit" variant="danger">حذف</x-modern.ui.button>
                        </form>
                    @endif
                </article>
            @empty
                <x-modern.feedback.empty-state title="محتوایی وجود ندارد." />
            @endforelse
            {{ $posts->links('modern.teams.pagination') }}
        </x-modern.ui.card>
    </x-modern.layouts.page>
</x-modern.team-panel.layout>

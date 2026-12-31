<x-modern.team-panel.layout title="مدیریت محتوای تیم">
    <x-modern.layouts.page size="wide" class="ui-team-polish-page ui-team-operations">
        @php
            $theme = request()->query('theme') === 'dark' ? 'dark' : 'light';
        @endphp
        @if (isset($teams))
            <x-modern.layouts.page-header title="مدیریت محتوای تیم" description="تیمی را برای مشاهده و مدیریت محتوای آن انتخاب کنید.">
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.index', ['theme'=>$theme])">تیم‌های من</x-modern.ui.button>
            </x-modern.layouts.page-header>
            <x-modern.ui.card data-glass="dense">
                <x-modern.ui.section-heading title="انتخاب تیم" />
                @forelse ($teams as $candidate)
                    <a class="ui-choice-card" href="{{ route('dashboard.teams.content.index', ['team'=>$candidate->public_id,'theme'=>$theme]) }}">
                        <strong><bdi>{{ $candidate->name }}</bdi></strong>
                        <span class="ui-muted">مشاهده محتوا <x-modern.ui.icon name="chevron-left" /></span>
                    </a>
                @empty
                    <x-modern.feedback.empty-state title="تیم فعالی برای مشاهده محتوا ندارید." description="پس از ایجاد تیم یا عضویت در یک تیم فعال، از این بخش به محتوای آن دسترسی خواهید داشت." />
                @endforelse
                <x-modern.navigation.pagination :paginator="$teams" label="تیم‌ها" />
            </x-modern.ui.card>
        @else
        <x-modern.navigation.breadcrumb :items="[['label'=>'تیم‌های من','href'=>route('dashboard.teams.index',['team'=>$team->public_id,'theme'=>$theme])],['label'=>'محتوای تیم']]" />
        <x-modern.layouts.page-header title="مدیریت محتوای تیم" description="انتشار عمومی و مدیریت مجوز اعضا">
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.index', ['team' => $team->public_id,'theme'=>$theme])">بازگشت به تیم</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :notice="session('team_notice')" />
        <x-modern.feedback.form-notices :messages="$errors->all()" />
        <x-modern.ui.profile-hero variant="compact" :title="$team->name" subtitle="انتشار و مدیریت محتوای عمومی" :avatar="$team->avatar_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($team->avatar_path) : null" class="tw:mb-4" />
        @php
            $tabs = [['label'=>'محتوای منتشرشده','href'=>'#published-posts','icon'=>'check','count'=>$posts->total()]];
            if ($canPublish) $tabs[] = ['label'=>'انتشار محتوا','href'=>'#publish-post','icon'=>'arrow-left'];
            if ($canGrant) $tabs[] = ['label'=>'مجوز اعضا','href'=>'#publish-permissions','icon'=>'shield'];
        @endphp
        <x-modern.navigation.tabs :items="$tabs" variant="pill" label="بخش‌های مدیریت محتوا" class="tw:mb-4" />
        <div class="ui-team-operational-grid {{ $canPublish || $canGrant ? '' : 'ui-team-operational-grid--single' }}">
        @if ($canPublish || $canGrant)
        <div class="tw:grid tw:gap-4 tw:content-start">
        @endif
        @if ($canPublish)
            <x-modern.ui.card id="publish-post" data-glass="dense">
            <x-modern.ui.section-heading title="انتشار محتوای جدید" />
            <form data-async-form method="POST" action="{{ route('dashboard.teams.content.publish') }}" class="tw:grid tw:gap-3">
                @csrf
                <input type="hidden" name="team" value="{{ $team->public_id }}">
                <x-modern.forms.textarea name="body" label="متن قابل نمایش عمومی" :value="old('body')" :error="$errors->first('body')" required maxlength="5000" rows="5" dir="auto" hint="این متن در صفحه عمومی تیم قابل مشاهده خواهد بود." />
                <x-modern.feedback.notice tone="info">متن منتشرشده در صفحه عمومی تیم نمایش داده می‌شود.</x-modern.feedback.notice>
                <x-modern.ui.button type="submit" variant="primary">انتشار</x-modern.ui.button>
            </form>
            </x-modern.ui.card>
        @endif
        @if ($canGrant)
            <x-modern.ui.card id="publish-permissions" data-glass="dense">
                <x-modern.ui.section-heading title="مجوز انتشار اعضای عادی" />
                @foreach ($members as $member)
                    <form data-async-form method="POST" action="{{ route('dashboard.teams.content.grant') }}" class="tw:my-2">
                        @csrf
                        <input type="hidden" name="team" value="{{ $team->public_id }}">
                        <input type="hidden" name="member_id" value="{{ $member->user_id }}">
                        <input type="hidden" name="allow" value="{{ $member->may_publish ? 0 : 1 }}">
                        <x-modern.ui.member-card :name="$member->username">
                            <x-modern.ui.badge :tone="$member->may_publish ? 'success' : 'neutral'">{{ $member->may_publish ? 'مجاز' : 'بدون مجوز' }}</x-modern.ui.badge>
                            <x-modern.ui.button type="submit" variant="secondary">{{ $member->may_publish ? 'لغو مجوز' : 'اعطای مجوز' }}</x-modern.ui.button>
                        </x-modern.ui.member-card>
                    </form>
                @endforeach
                {{ $members->links('modern.teams.pagination') }}
            </x-modern.ui.card>
        @endif
        @if ($canPublish || $canGrant)
        </div>
        @endif
        <x-modern.ui.card id="published-posts" data-glass="dense">
            <x-modern.ui.section-heading title="محتوای منتشرشده"><x-modern.ui.badge data-async-key="post-count">{{ $posts->total() }}</x-modern.ui.badge></x-modern.ui.section-heading>
            @forelse ($posts as $post)
                <x-modern.ui.card class="tw:my-3 ui-team-operation-card">
                    <p dir="auto" class="ui-team-post-body tw:whitespace-pre-wrap tw:break-words">{{ $post->body }}</p>
                    <x-modern.ui.date-time :value="$post->created_at" />
                    @if ($canManage)
                        <x-modern.ui.button variant="danger" :data-ui-kit-open="'remove-post-'.$post->id" :aria-controls="'remove-post-'.$post->id" aria-haspopup="dialog">حذف محتوا</x-modern.ui.button>
                        <x-modern.feedback.dialog :id="'remove-post-'.$post->id" title="تأیید حذف محتوا" size="sm">
                        <x-modern.feedback.confirm-panel title="حذف از صفحه عمومی" description="این مطلب دیگر در صفحه عمومی تیم نمایش داده نمی‌شود." />
                        <form data-async-form method="POST" action="{{ route('dashboard.teams.content.remove') }}" class="tw:mt-2">
                            @csrf
                            <input type="hidden" name="team" value="{{ $team->public_id }}">
                            <input type="hidden" name="post_id" value="{{ $post->id }}">
                            <x-modern.forms.checkbox name="acknowledge" label="حذف از صفحه عمومی را تأیید می‌کنم." required />
                            <x-modern.ui.button type="submit" variant="danger">حذف</x-modern.ui.button>
                        </form>
                        </x-modern.feedback.dialog>
                    @endif
                </x-modern.ui.card>
            @empty
                <x-modern.feedback.empty-state title="محتوایی وجود ندارد." />
            @endforelse
            {{ $posts->links('modern.teams.pagination') }}
        </x-modern.ui.card>
        </div>
        @endif
    </x-modern.layouts.page>
</x-modern.team-panel.layout>

<x-modern.admin.team-workspace :title="$team->name" :breadcrumbs="[['label' => 'مدیریت تیم‌ها', 'url' => route('admin.teams.index')]]">
    <x-modern.layouts.page size="wide">
        <x-modern.layouts.page-header :title="$team->name" description="جزئیات و سوابق مدیریتی تیم">
            <x-modern.ui.button :href="route('admin.teams.finance',['team'=>$team->public_id,'status'=>'all'])">کیف پول و برداشت‌ها</x-modern.ui.button>
            <x-modern.ui.button variant="secondary" :href="route('admin.teams.index')">همه تیم‌ها</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :notice="session('team_notice')" :messages="$errors->all()" />
        @php
            $statusLabels = ['active'=>'فعال','suspended'=>'معلق','dissolved'=>'منحل‌شده'];
            $statusTones = ['active'=>'success','suspended'=>'warning','dissolved'=>'error'];
            $eventLabels = ['joined'=>'عضویت','invite'=>'دعوت','request'=>'درخواست عضویت','accepted'=>'پذیرش','rejected'=>'رد','expired'=>'منقضی','transfer_ready'=>'آماده انتقال','left'=>'خروج','kicked'=>'اخراج','transferred_out'=>'انتقال از تیم','transferred_in'=>'انتقال به تیم','settings_changed'=>'تغییر شرایط عضویت','publication_permission_changed'=>'تغییر مجوز انتشار','ownership_transferred'=>'انتقال مالکیت','dissolved'=>'انحلال'];
            $transferLabels = ['sending'=>'در حال ارسال','pending'=>'در انتظار تأیید','completed'=>'تکمیل‌شده','expired'=>'منقضی','rejected'=>'ردشده','superseded'=>'جایگزین‌شده','locked'=>'مسدود','send_failed'=>'ارسال ناموفق'];
        @endphp
        <x-modern.navigation.section-links :items="[['id'=>'overview','label'=>'مشخصات'],['id'=>'clearance','label'=>'تسویه و انحلال'],['id'=>'members','label'=>'اعضا'],['id'=>'lifecycle','label'=>'وضعیت'],['id'=>'membership','label'=>'عضویت'],['id'=>'captains','label'=>'کاپیتان‌ها'],['id'=>'ownership','label'=>'مالکیت']]" />
        <x-modern.ui.profile-hero :title="$team->name" :subtitle="$team->game?->faName ?: $team->game?->name" :image="$team->coverUrl()" :avatar="$team->avatar_path ? $team->avatar() : null" cover-ratio="profile" class="tw:mb-4">
            <x-modern.ui.status :value="$team->lifecycle_status" :labels="$statusLabels" :tones="$statusTones" />
            <x-slot:summary>
                <x-modern.ui.stat-grid :items="[['label'=>'اعضا','value'=>$members->total(),'icon'=>'users'],['label'=>'سقف اعضای بازی','value'=>$limits['max_members']],['label'=>'سقف ایجاد تیم','value'=>$limits['max_teams_created']],['label'=>'مهلت تمدید (روز)','value'=>$limits['renewal_grace_days']]]" />
            </x-slot:summary>
        </x-modern.ui.profile-hero>
        <x-modern.ui.card id="overview" class="tw:mb-4">
            <x-modern.ui.section-heading title="مشخصات تیم">
                <x-modern.ui.status :value="$team->lifecycle_status" :labels="$statusLabels" :tones="$statusTones" />
            </x-modern.ui.section-heading>
            <dl class="ui-key-grid">
                <x-modern.ui.key-value label="شناسه عمومی"><bdi class="tw:break-all">{{ $team->public_id }}</bdi></x-modern.ui.key-value>
                <x-modern.ui.key-value label="نام کاربری عمومی"><bdi dir="ltr">{{ $team->username }}</bdi></x-modern.ui.key-value>
                <x-modern.ui.key-value label="بازی">{{ $team->game?->faName ?: $team->game?->name }}</x-modern.ui.key-value>
                <x-modern.ui.key-value label="مالک"><bdi>{{ $team->owner?->username }}</bdi></x-modern.ui.key-value>
                <x-modern.ui.key-value label="سازنده"><bdi>{{ $team->creator?->username }}</bdi></x-modern.ui.key-value>
            </dl>
            @if ($team->description)<p dir="auto" class="tw:whitespace-pre-wrap tw:break-words">{{ $team->description }}</p>@endif
            @if (in_array($team->lifecycle_status, ['active','suspended'], true))
                <x-modern.feedback.confirm-panel :title="$team->isActive() ? 'تعلیق تیم' : 'رفع تعلیق تیم'" :description="$team->isActive() ? 'تعلیق، نمایش عمومی و عملیات جدید تیم را متوقف می‌کند و سوابق را حفظ می‌کند.' : 'با رفع تعلیق، تیم طبق محدودیت‌های فعلی بازی و عضویت فعال می‌شود.'">
                    <form method="POST" action="{{ route('admin.teams.lifecycle', $team->public_id) }}" class="tw:grid tw:gap-3" data-async-form>
                        @csrf
                        <input type="hidden" name="action" value="{{ $team->isActive() ? 'suspend' : 'restore' }}">
                        <x-modern.forms.textarea id="lifecycle-reason" name="reason" label="دلیل تغییر وضعیت" :value="old('reason')" :error="$errors->first('reason')" required maxlength="2000" rows="3" dir="auto" />
                        <x-modern.feedback.confirm-submit id="admin-team-lifecycle" consent-name="acknowledge" :title="$team->isActive() ? 'تعلیق تیم' : 'رفع تعلیق'" :variant="$team->isActive() ? 'danger' : 'primary'">
                            <p>تیم: <bdi>{{ $team->name }}</bdi></p>
                            <p>تغییر وضعیت و دلیل آن در سوابق مدیریتی ثبت می‌شود.</p>
                        </x-modern.feedback.confirm-submit>
                    </form>
                </x-modern.feedback.confirm-panel>
            @endif
        </x-modern.ui.card>
        <x-modern.ui.card id="clearance" class="tw:mb-4">
            <x-modern.ui.section-heading title="تسویه نهایی و انحلال" />
            <x-modern.ui.stat-grid :items="[
                ['label'=>'موجودی آزاد (تومان)','value'=>number_format($clearance['available'])],
                ['label'=>'موجودی رزرو (تومان)','value'=>number_format($clearance['reserved'])],
                ['label'=>'رزرو فعال','value'=>$clearance['reservations']],
                ['label'=>'تعهد ترکیب رسمی','value'=>$clearance['rosters']],
                ['label'=>'عضویت پولی فعال','value'=>$clearance['periods']]
            ]" />
            <x-modern.feedback.alert tone="info">این اعداد بررسی اولیه‌اند. در زمان انحلال، تمام تعهدات مسابقات، جوایز و سوابق مالی دوباره زیر قفل تراکنش کنترل می‌شوند. انحلال وجهی را منتقل یا تعهدی را حذف نمی‌کند.</x-modern.feedback.alert>
            <div class="tw:flex tw:flex-wrap tw:gap-2">
                <x-modern.ui.button variant="secondary" :href="route('admin.teams.finance',['team'=>$team->public_id,'status'=>'all'])">تعهدات کیف پول</x-modern.ui.button>
                <x-modern.ui.button variant="secondary" :href="route('admin.teams.competitions',['team'=>$team->public_id])">تعهدات مسابقات</x-modern.ui.button>
            </div>
            @if(in_array($team->lifecycle_status,['active','suspended'],true))
                @if(array_sum($clearance) > 0)
                    <x-modern.feedback.alert tone="warning">ابتدا موجودی، رزروها و تعهدات فعال را تعیین تکلیف کنید.</x-modern.feedback.alert>
                @else
                    <x-modern.feedback.confirm-panel title="انحلال غیرقابل بازگشت" description="عضویت‌های جاری پایان می‌یابند؛ شناسه تیم و سوابق مالی و مدیریتی حفظ می‌شوند.">
                        <form method="POST" action="{{ route('admin.teams.lifecycle',$team->public_id) }}" data-async-form class="tw:grid tw:gap-3">
                            @csrf
                            <input type="hidden" name="action" value="dissolve">
                            <x-modern.forms.textarea id="dissolve-reason" name="reason" label="دلیل انحلال" required maxlength="2000" />
                            <x-modern.forms.input name="confirm_team" label="شناسه عمومی تیم را وارد کنید" :hint="$team->public_id" required maxlength="26" dir="ltr" />
                            <x-modern.feedback.confirm-submit id="admin-dissolve" consent-name="acknowledge" title="انحلال نهایی تیم" variant="danger">
                                <p>انحلال {{ $team->name }} قابل بازگشت نیست.</p>
                            </x-modern.feedback.confirm-submit>
                        </form>
                    </x-modern.feedback.confirm-panel>
                @endif
            @endif
        </x-modern.ui.card>
        <x-modern.ui.card id="members" class="tw:mb-4">
            <x-modern.ui.section-heading title="اعضا"><x-modern.ui.badge>{{ $members->total() }}</x-modern.ui.badge></x-modern.ui.section-heading>
            <ul class="ui-list">
                @forelse ($members as $member)
                    <li class="tw:flex-wrap">
                        <x-modern.ui.identity :name="$member->username" size="sm" />
                        <div class="tw:flex tw:flex-wrap tw:gap-2">
                            <x-modern.ui.badge>{{ (int)$member->user_id === (int)$team->owner_id ? 'مالک' : ($member->captain_priority ? 'کاپیتان '.$member->captain_priority : 'عضو') }}</x-modern.ui.badge>
                            @if ((int)$member->user_id !== (int)$team->owner_id && !$member->captain_priority)
                                <x-modern.ui.badge :tone="$member->may_publish ? 'success' : 'neutral'">{{ $member->may_publish ? 'مجاز به انتشار' : 'بدون مجوز انتشار' }}</x-modern.ui.badge>
                            @endif
                        </div>
                    </li>
                @empty<li>عضوی وجود ندارد.</li>@endforelse
            </ul>
            <x-modern.navigation.pagination :paginator="$members" label="صفحه‌بندی اعضا" />
        </x-modern.ui.card>
        <div class="ui-admin-team-audit-grid">
            <x-modern.ui.card id="lifecycle">
                <x-modern.ui.section-heading title="تاریخچه وضعیت" />
                @forelse ($history as $row)
                    <x-modern.ui.audit-entry :actor="$row->username" :date="$row->created_at">
                        <div class="tw:flex tw:flex-wrap tw:items-center tw:gap-2">
                            <x-modern.ui.status :value="$row->previous_status" :labels="$statusLabels" :tones="$statusTones" />
                            <span aria-hidden="true">←</span>
                            <x-modern.ui.status :value="$row->new_status" :labels="$statusLabels" :tones="$statusTones" />
                        </div>
                        <p dir="auto" class="tw:break-words">{{ $row->reason }}</p>
                    </x-modern.ui.audit-entry>
                @empty<x-modern.feedback.empty-state title="سابقه‌ای وجود ندارد." />@endforelse
                <x-modern.navigation.pagination :paginator="$history" label="صفحه‌بندی وضعیت" />
            </x-modern.ui.card>
            <x-modern.ui.card id="membership">
                <x-modern.ui.section-heading title="تاریخچه عضویت" />
                @forelse ($membership as $row)
                    <x-modern.ui.audit-entry :actor="$row->actor" :date="$row->created_at" :title="$eventLabels[$row->event] ?? $row->event">
                        <p>کاربر: <bdi>{{ $row->username }}</bdi></p>
                    </x-modern.ui.audit-entry>
                @empty<x-modern.feedback.empty-state title="سابقه‌ای وجود ندارد." />@endforelse
                <x-modern.navigation.pagination :paginator="$membership" label="صفحه‌بندی تاریخچه عضویت" />
            </x-modern.ui.card>
            <x-modern.ui.card id="captains">
                <x-modern.ui.section-heading title="تاریخچه کاپیتان‌ها" />
                @forelse ($captains as $row)
                    <x-modern.ui.audit-entry :actor="$row->username" :date="$row->created_at" title="تغییر ترکیب کاپیتان‌ها">
                        <details class="ui-details">
                            <summary>مشاهده ترکیب قبل و بعد</summary>
                            @foreach (['قبل'=>$row->old_values,'بعد'=>$row->new_values] as $phase=>$raw)
                                <h3>{{ $phase }}</h3>
                                @forelse ((array) json_decode($raw, true) as $assignment)
                                    @if (is_array($assignment))
                                        <div class="ui-captain-audit">
                                            <strong>کاپیتان {{ (int) ($assignment['priority'] ?? 0) }}</strong>
                                            <span class="ui-muted">شناسه کاربر: <bdi>{{ (int) ($assignment['user_id'] ?? 0) }}</bdi></span>
                                            <div class="tw:flex tw:flex-wrap tw:gap-2">
                                                @foreach ((array) ($assignment['permissions'] ?? []) as $permission)
                                                    @if (is_string($permission) && isset(['manage_membership'=>1,'publish_content'=>1,'manage_content'=>1,'register_competition'=>1][$permission]))
                                                        <x-modern.ui.badge :data-permission="$permission">{{ ['manage_membership'=>'مدیریت عضویت','publish_content'=>'انتشار محتوا','manage_content'=>'مدیریت محتوا','register_competition'=>'ثبت‌نام مسابقه'][$permission] }}</x-modern.ui.badge>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                @empty<p class="ui-muted">بدون کاپیتان</p>@endforelse
                            @endforeach
                        </details>
                    </x-modern.ui.audit-entry>
                @empty<x-modern.feedback.empty-state title="سابقه‌ای وجود ندارد." />@endforelse
                <x-modern.navigation.pagination :paginator="$captains" label="صفحه‌بندی کاپیتان‌ها" />
            </x-modern.ui.card>
            <x-modern.ui.card id="ownership">
                <x-modern.ui.section-heading title="تاریخچه انتقال مالکیت" />
                @forelse ($ownership as $row)
                    <article class="ui-audit-entry">
                        <div class="tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-2">
                            <x-modern.ui.status :value="$row->status" :labels="$transferLabels" :tones="['completed'=>'success','pending'=>'warning','locked'=>'error','send_failed'=>'error']" :data-status="$row->status" />
                            <x-modern.ui.date-time :value="$row->created_at" />
                        </div>
                        <div class="ui-transition-summary tw:my-3">
                            <div><span class="ui-muted">مالک قبلی</span><bdi>{{ $row->former_owner }}</bdi></div><span aria-hidden="true">←</span>
                            <div><span class="ui-muted">مالک پیشنهادی</span><bdi>{{ $row->recipient }}</bdi></div>
                        </div>
                        <p class="ui-muted">آخرین تغییر: <x-modern.ui.date-time :value="$row->updated_at" /></p>
                    </article>
                @empty<x-modern.feedback.empty-state title="سابقه‌ای وجود ندارد." />@endforelse
                <x-modern.navigation.pagination :paginator="$ownership" label="صفحه‌بندی انتقال مالکیت" />
            </x-modern.ui.card>
        </div>
    </x-modern.layouts.page>
</x-modern.admin.team-workspace>

<x-modern.admin.team-workspace title="مدیریت تیم‌ها">
    <x-modern.layouts.page size="wide">
        <x-modern.layouts.page-header title="مدیریت تیم‌ها" description="بررسی تیم‌ها، وضعیت عضویت و تنظیمات">
            <x-modern.ui.button :href="route('admin.teams.finance')">نظارت مالی و برداشت‌ها</x-modern.ui.button>
            <x-modern.ui.button variant="secondary" :href="route('admin.teams.settings')">تنظیمات تیم‌ها</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.ui.stat-grid label="آمار کلی تیم‌ها" :items="[
            ['label'=>'تیم‌های فعال','value'=>$counts['active'] ?? 0,'icon'=>'shield'],
            ['label'=>'تیم‌های معلق','value'=>$counts['suspended'] ?? 0],
            ['label'=>'تیم‌های منحل‌شده','value'=>$counts['dissolved'] ?? 0],
            ['label'=>'عضویت‌های ثبت‌شده','value'=>$memberCount,'icon'=>'users']
        ]" class="tw:mb-4" />
        <x-modern.ui.card class="tw:mb-4">
            <form method="GET" action="{{ route('admin.teams.index') }}" class="ui-admin-filters" role="search" aria-label="فیلتر تیم‌ها">
                <x-modern.forms.input name="q" label="نام، نام کاربری یا شناسه عمومی" :value="$search" maxlength="100" type="search" dir="auto" />
                <x-modern.forms.select name="game" label="بازی">
                    <option value="">همه بازی‌ها</option>
                    @foreach ($games as $item)
                        <option value="{{ $item->id }}" @selected($game === (string) $item->id)>{{ $item->faName ?: $item->name }}</option>
                    @endforeach
                </x-modern.forms.select>
                <x-modern.forms.select name="status" label="وضعیت">
                    <option value="">همه وضعیت‌ها</option>
                    @foreach (['active'=>'فعال','suspended'=>'معلق','dissolved'=>'منحل‌شده'] as $value=>$label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </x-modern.forms.select>
                <div class="tw:flex tw:flex-wrap tw:gap-2">
                    <x-modern.ui.button type="submit">جستجو</x-modern.ui.button>
                    @if ($search !== '' || $game !== '' || $status !== '')
                        <x-modern.ui.button variant="secondary" :href="route('admin.teams.index')">پاک‌کردن فیلترها</x-modern.ui.button>
                    @endif
                </div>
            </form>
        </x-modern.ui.card>
        <x-modern.ui.section-heading title="فهرست تیم‌ها">
            <x-modern.ui.badge>{{ $teams->total() }} نتیجه</x-modern.ui.badge>
        </x-modern.ui.section-heading>
        <x-modern.ui.card>
            @if ($teams->isEmpty())
                <x-modern.feedback.empty-state title="تیمی یافت نشد." description="فیلترهای جستجو را بررسی کنید.">
                    <x-modern.ui.button variant="secondary" :href="route('admin.teams.index')">مشاهده همه تیم‌ها</x-modern.ui.button>
                </x-modern.feedback.empty-state>
            @else
                <x-modern.ui.table label="فهرست مدیریتی تیم‌ها">
                    <x-slot:head><tr><th scope="col">تیم</th><th scope="col">بازی</th><th scope="col">مالک</th><th scope="col">اعضا</th><th scope="col">وضعیت</th><th scope="col">عملیات</th></tr></x-slot:head>
                    @foreach ($teams as $team)
                        <tr>
                            <th scope="row"><x-modern.ui.identity :name="$team->name" :description="'@'.$team->username" size="sm" /></th>
                            <td>{{ $team->game?->faName ?: $team->game?->name }}</td>
                            <td><bdi>{{ $team->owner?->username }}</bdi></td>
                            <td>{{ $team->members_count }}</td>
                            <td><x-modern.ui.status :value="$team->lifecycle_status" :labels="['active'=>'فعال','suspended'=>'معلق','dissolved'=>'منحل‌شده']" :tones="['active'=>'success','suspended'=>'warning','dissolved'=>'error']" /></td>
                            <td><x-modern.ui.button variant="secondary" :href="route('admin.teams.show', $team->public_id)" :aria-label="'بررسی تیم '.$team->name">بررسی</x-modern.ui.button></td>
                        </tr>
                    @endforeach
                </x-modern.ui.table>
                <x-modern.navigation.pagination :paginator="$teams" label="صفحه‌بندی تیم‌های مدیریتی" />
            @endif
        </x-modern.ui.card>
    </x-modern.layouts.page>
</x-modern.admin.team-workspace>

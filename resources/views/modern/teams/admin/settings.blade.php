<x-modern.admin.team-workspace title="تنظیمات تیم‌ها" :breadcrumbs="[['label' => 'مدیریت تیم‌ها', 'url' => route('admin.teams.index')]]">
    <x-modern.layouts.page>
        <x-modern.layouts.page-header title="تنظیمات تیم‌ها" description="مدیریت پیش‌فرض‌ها و محدودیت‌های اختصاصی بازی">
            <x-modern.ui.button variant="secondary" :href="route('admin.teams.index')">مدیریت تیم‌ها</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :notice="session('team_notice')" :messages="$errors->all()" />
        @php($labels = ['max_teams_created'=>'سقف ایجاد تیم','max_members'=>'حداکثر اعضا','renewal_grace_days'=>'مهلت تمدید (روز)','annual_fee_min'=>'حداقل حق عضویت (تومان)','annual_fee_max'=>'حداکثر حق عضویت (تومان)','competition_refund_percentage'=>'درصد بازپرداخت انصراف از مسابقه تیمی'])
        <x-modern.ui.card class="tw:mb-4">
            <form method="GET" action="{{ route('admin.teams.settings') }}" class="ui-filter-grid">
                <x-modern.forms.select name="game" label="دامنه تنظیمات">
                    <option value="">پیش‌فرض سراسری</option>
                    @foreach ($games as $item)
                        <option value="{{ $item->id }}" @selected($game && $game->id === $item->id)>{{ $item->faName ?: $item->name }}</option>
                    @endforeach
                </x-modern.forms.select>
                <x-modern.ui.button type="submit" variant="secondary">نمایش تنظیمات</x-modern.ui.button>
            </form>
        </x-modern.ui.card>
        <x-modern.ui.card class="tw:mb-4">
            <x-modern.ui.section-heading :title="$game ? ($game->faName ?: $game->name) : 'پیش‌فرض سراسری'">
                <x-modern.ui.badge>{{ $game ? 'تنظیمات اختصاصی' : 'تنظیمات پایه' }}</x-modern.ui.badge>
            </x-modern.ui.section-heading>
            @if ($game)
                <x-modern.feedback.alert tone="info" class="tw:mb-4">فیلد خالی یعنی استفاده از پیش‌فرض سراسری. مقدار مؤثر کنار هر فیلد نمایش داده شده است.</x-modern.feedback.alert>
            @endif
            <form method="POST" action="{{ route('admin.teams.settings.save') }}" class="tw:grid tw:gap-4" data-async-form>
                @csrf
                <input type="hidden" name="revision" value="{{ is_scalar(old('revision', $revision)) ? old('revision', $revision) : $revision }}">
                @if ($game)<input type="hidden" name="game_id" value="{{ $game->id }}">@endif
                <div class="tw:grid tw:gap-4 tw:sm:grid-cols-2">
                    @foreach ($labels as $key=>$label)
                        @if (!$game || in_array($key, ['max_teams_created','max_members'], true))
                            <div>
                                <x-modern.forms.input :name="'settings['.$key.']'" :label="$label" type="number" :min="$key === 'competition_refund_percentage' ? 0 : 1" :max="$key === 'competition_refund_percentage' ? 100 : null" step="1"
                                    :required="!$game" :value="old('settings.'.$key, $game ? ($overrides[$key] ?? '') : $defaults[$key])"
                                    :error="$errors->first('settings.'.$key) ?: $errors->first($key)"
                                    :hint="'مقدار مؤثر: '.number_format($effective[$key])" />
                                @if ($key === 'competition_refund_percentage')
                                    <p class="ui-muted">فقط برای انتشار مسابقات جدید؛ لغو مسابقه توسط برگزارکننده همچنان بازپرداخت کامل دارد.</p>
                                @endif
                                @if ($game)
                                    <x-modern.ui.badge :tone="array_key_exists($key, $overrides) ? 'success' : 'neutral'">{{ array_key_exists($key, $overrides) ? 'اختصاصی' : 'ارث‌بری از سراسری' }}</x-modern.ui.badge>
                                @endif
                            </div>
                        @endif
                    @endforeach
                </div>
                <x-modern.feedback.alert tone="warning">تغییر محدودیت‌ها در عملیات جدید اعمال می‌شود؛ سوابق و تعهدات مالی پیشین بازنویسی نمی‌شوند.</x-modern.feedback.alert>
                <div class="tw:flex tw:flex-wrap tw:gap-2">
                    <x-modern.ui.button type="submit">ذخیره تنظیمات</x-modern.ui.button>
                    <x-modern.ui.button variant="secondary" :href="route('admin.teams.settings', $game ? ['game'=>$game->id] : [])">بازخوانی تنظیمات فعلی</x-modern.ui.button>
                </div>
            </form>
        </x-modern.ui.card>
        <x-modern.ui.card>
            <x-modern.ui.section-heading title="تاریخچه تغییرات" />
            @forelse ($history as $row)
                <x-modern.ui.audit-entry :actor="$row->username" :date="$row->created_at">
                    <x-modern.ui.change-list :before="json_decode($row->old_values, true)" :after="json_decode($row->new_values, true)" :labels="$labels" :missing="$game ? 'ارث‌بری' : '—'" />
                </x-modern.ui.audit-entry>
            @empty<x-modern.feedback.empty-state title="سابقه‌ای وجود ندارد." />@endforelse
            <x-modern.navigation.pagination :paginator="$history" label="صفحه‌بندی تغییرات تنظیمات" />
        </x-modern.ui.card>
    </x-modern.layouts.page>
</x-modern.admin.team-workspace>

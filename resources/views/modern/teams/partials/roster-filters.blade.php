<form method="GET" action="{{ $filterAction }}" data-dashboard-filter class="tw:my-3">
    <input type="hidden" name="theme" value="{{ $theme }}">
    <input type="hidden" name="team" value="{{ $team->public_id }}">
    <input type="hidden" name="section" value="{{ $filterSection }}">
    <x-modern.ui.glass-filter-bar>
        <x-slot:search><x-modern.ui.glass-filter-search name="member_q" label="جستجوی اعضا" placeholder="نام کاربری عضو..." :value="$dashboardFilters['member_q']" maxlength="100" /></x-slot:search>
        <x-modern.ui.glass-filter-select name="member_role" label="نقش عضو" :enhanced="true" :searchable="false">
            @foreach ([''=>'همه نقش‌ها','owner'=>'مالک','captain'=>'کاپیتان','member'=>'عضو'] as $value=>$label)
                <option value="{{ $value }}" @selected($dashboardFilters['member_role']===$value)>{{ $label }}</option>
            @endforeach
        </x-modern.ui.glass-filter-select>
        <x-modern.ui.glass-filter-select name="member_sort" label="مرتب‌سازی" :enhanced="true" :searchable="false">
            @foreach (['oldest'=>'قدیمی‌ترین','newest'=>'جدیدترین','name'=>'نام کاربری'] as $value=>$label)
                <option value="{{ $value }}" @selected($dashboardFilters['member_sort']===$value)>{{ $label }}</option>
            @endforeach
        </x-modern.ui.glass-filter-select>
    </x-modern.ui.glass-filter-bar>
    <x-modern.ui.button type="submit" variant="secondary" size="sm" class="tw:mt-2">اعمال فیلترها</x-modern.ui.button>
</form>

<x-modern.admin.team-workspace title="نظارت مالی مسابقات تیمی" :breadcrumbs="[['label'=>'مدیریت تیم‌ها','url'=>route('admin.teams.index')]]">
    <x-modern.layouts.page size="wide">
        <x-modern.layouts.page-header title="نظارت مالی مسابقات تیمی" description="پیگیری ورودیه، استرداد، جوایز و تسویه">
            <x-modern.ui.button variant="secondary" :href="route('admin.teams.finance')">کیف پول و برداشت‌ها</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.ui.card>
            <form method="GET" action="{{ route('admin.teams.competitions') }}" class="ui-admin-filters">
                <x-modern.forms.input name="team" label="شناسه عمومی تیم (اختیاری)" :value="$teamId" maxlength="26" dir="ltr" />
                <x-modern.forms.select name="status" label="وضعیت">
                    @foreach(['all'=>'همه','open'=>'باز یا در حال اجرا','finished'=>'پایان‌یافته','settled'=>'ورودیه تسویه‌شده','canceled'=>'لغوشده'] as $key=>$label)
                        <option value="{{ $key }}" @selected($status===$key)>{{ $label }}</option>
                    @endforeach
                </x-modern.forms.select>
                <x-modern.ui.button type="submit">اعمال فیلتر</x-modern.ui.button>
            </form>
        </x-modern.ui.card>
        <x-modern.ui.card class="tw:mt-4">
            <x-modern.ui.section-heading :title="$team ? 'مسابقات '.$team->name : 'فهرست مسابقات'"><x-modern.ui.badge>{{ $competitions->total() }}</x-modern.ui.badge></x-modern.ui.section-heading>
            <x-modern.ui.table label="وضعیت مالی مسابقات">
                <x-slot:head><tr>@foreach(['مسابقه','وضعیت ورزشی','ورودیه ثبت‌شده (تومان)','پرداخت تعیین تکلیف نشده','جایزه','تسویه ورودیه','عملیات'] as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></x-slot:head>
                @forelse($competitions as $competition)
                    @php
                        $payment = $payments->get($competition->id);
                        $fund = $funds->get($competition->id);
                        $settlement = $settlements->get($competition->id);
                    @endphp
                    <tr>
                        <th scope="row"><bdi>{{ $competition->title }}</bdi></th>
                        <td>{{ \App\Enums\CompetitionStatus::getStatusName((int) $competition->status) }}</td>
                        <td>{{ number_format($payment->amount ?? 0) }}</td>
                        <td>{{ $payment->unresolved ?? 0 }}</td>
                        <td><x-modern.ui.badge>{{ $fund ? (['held'=>'رزرو','distributed'=>'توزیع‌شده','refunded'=>'مستردشده'][$fund->status] ?? 'نامشخص') : 'ثبت نشده' }}</x-modern.ui.badge></td>
                        <td><x-modern.ui.badge :tone="$settlement?->completed_at ? 'success' : 'neutral'">{{ $settlement?->completed_at ? 'تکمیل‌شده' : 'ثبت نشده' }}</x-modern.ui.badge></td>
                        <td><x-modern.ui.button variant="secondary" :href="route('admin.teams.competitions.show',$competition->id)">جزئیات مالی</x-modern.ui.button></td>
                    </tr>
                @empty<tr><td colspan="7">مسابقه‌ای مطابق فیلتر وجود ندارد.</td></tr>@endforelse
            </x-modern.ui.table>
            <x-modern.navigation.pagination :paginator="$competitions" />
        </x-modern.ui.card>
    </x-modern.layouts.page>
</x-modern.admin.team-workspace>

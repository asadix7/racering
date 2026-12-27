@props(['periods','showMember'=>false])
@if ($periods->isEmpty())
    <x-modern.feedback.empty-state title="هنوز پرداخت عضویتی ثبت نشده است." />
@else
    <x-modern.ui.data-table label="سوابق پرداخت عضویت">
        <x-slot:head><tr><th scope="col">{{ $showMember ? 'پرداخت‌کننده' : 'تیم' }}</th><th scope="col">نوع پرداخت</th><th scope="col">مبلغ (تومان)</th><th scope="col">شروع و پایان دوره</th><th scope="col">استرداد (تومان)</th><th scope="col">تاریخ پرداخت</th></tr></x-slot:head>
        @foreach ($periods as $period)
            <tr data-async-key="membership-period-{{ $period->id }}">
                <th scope="row"><bdi>{{ $showMember ? ($period->member_name ?? 'کاربر سابق') : $period->team_name }}</bdi></th>
                <td>{{ $period->previous_period_id ? 'تمدید' : 'دوره نخست' }}</td>
                <td><bdi>{{ number_format($period->amount) }}</bdi></td>
                <td><x-modern.ui.date-time :value="$period->starts_at" /> — <x-modern.ui.date-time :value="$period->ends_at" /></td>
                <td>@if ($period->refunded_at)<bdi>{{ number_format($period->refunded_amount) }}</bdi><x-modern.ui.date-time :value="$period->refunded_at" />@else — @endif</td>
                <td><x-modern.ui.date-time :value="$period->created_at" /></td>
            </tr>
        @endforeach
    </x-modern.ui.data-table>
@endif
<x-modern.navigation.pagination :paginator="$periods" label="صفحه‌بندی پرداخت‌ها" />

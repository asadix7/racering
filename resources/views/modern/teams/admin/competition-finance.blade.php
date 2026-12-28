<x-modern.admin.team-workspace :title="$competition->title" :breadcrumbs="[['label'=>'مسابقات تیمی','url'=>route('admin.teams.competitions')]]">
    <x-modern.layouts.page size="wide">
        <x-modern.layouts.page-header :title="$competition->title" description="جزئیات تعهدات و تسویه مالی">
            <x-modern.ui.button variant="secondary" :href="route('admin.teams.competitions')">همه مسابقات</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :notice="session('team_notice')" :messages="$errors->all()" />
        <x-modern.ui.stat-grid :items="[
            ['label'=>'وضعیت ورزشی','value'=>\App\Enums\CompetitionStatus::getStatusName((int) $competition->status)],
            ['label'=>'ورودیه (تومان)','value'=>number_format($competition->entry_price)],
            ['label'=>'پرداخت ثبت‌شده','value'=>$payments->total()],
            ['label'=>'جایزه تأمین‌شده (تومان)','value'=>number_format($fund->amount ?? 0)]
        ]" />
        <div class="ui-admin-team-audit-grid tw:my-4">
            <x-modern.ui.card>
                <x-modern.ui.section-heading title="جوایز و لغو" />
                <p>وضعیت تأمین: {{ $fund ? (['held'=>'رزرو','distributed'=>'توزیع‌شده','refunded'=>'مستردشده'][$fund->status] ?? 'نامشخص') : 'ثبت نشده' }}</p>
                @if($distribution)
                    <x-modern.ui.audit-entry :actor="$distribution->username" :date="$distribution->created_at" title="توزیع جایزه"><p>{{ number_format($distribution->amount) }} تومان</p></x-modern.ui.audit-entry>
                @endif
                @if($cancellation)
                    <x-modern.ui.audit-entry :actor="$cancellation->username" :date="$cancellation->created_at" title="لغو مسابقه"><p class="tw:break-words">{{ $cancellation->reason }}</p></x-modern.ui.audit-entry>
                @endif
                <p class="ui-muted">تأمین، توزیع جایزه و لغو در اختیار برگزارکننده مجاز باقی می‌ماند.</p>
            </x-modern.ui.card>
            <x-modern.ui.card>
                <x-modern.ui.section-heading title="تسویه ورودیه" />
                @if($settlement)
                    <x-modern.ui.audit-entry :actor="$settlement->username" :date="$settlement->completed_at" :title="$settlement->policy === 'return_to_origin' ? 'بازگشت به منبع اصلی' : 'توزیع درآمد'">
                        <p>مبلغ: {{ number_format($settlement->amount) }} تومان</p>
                        @if($settlement->policy === 'organizer_revenue')<p>برگزارکننده: {{ number_format($settlement->organizer_amount) }} · سهم پلتفرم: {{ number_format($settlement->platform_amount) }} تومان</p>@endif
                        <p class="tw:break-words">{{ $settlement->reason }}</p>
                    </x-modern.ui.audit-entry>
                @elseif($ready)
                    @foreach(['return'=>'بازگشت به منبع اصلی','revenue'=>'توزیع درآمد'] as $operation=>$label)
                        @if($policies[$operation])
                            <form method="POST" action="{{ route('admin.teams.competitions.settle',$competition->id) }}" class="tw:grid tw:gap-3 tw:my-3" data-async-form>
                                @csrf
                                <input type="hidden" name="operation" value="{{ $operation }}">
                                <x-modern.forms.textarea :id="'settlement-reason-'.$operation" name="reason" label="دلیل تسویه" required maxlength="2000" />
                                <x-modern.feedback.confirm-submit :id="'settlement-'.$operation" :title="$label" variant="danger">
                                    <p>سیاست تسویه پس از ثبت قابل تغییر نیست.</p>
                                    @if($operation === 'revenue')<p>سهم مصوب پلتفرم: {{ $policies['bps']/100 }}٪</p>@else<p>وجوه باقی‌مانده به منبع اصلی هر پرداخت بازمی‌گردد.</p>@endif
                                </x-modern.feedback.confirm-submit>
                            </form>
                        @endif
                    @endforeach
                    @unless($policies['return'] || $policies['revenue'])<x-modern.feedback.alert tone="warning">هیچ سیاست تسویه‌ای پیکربندی نشده است.</x-modern.feedback.alert>@endunless
                @else
                    <x-modern.feedback.alert tone="info">شرایط اولیه تسویه فراهم نیست. سرویس مالی تمام تعهدات را در زمان عملیات دوباره کنترل می‌کند.</x-modern.feedback.alert>
                @endif
            </x-modern.ui.card>
        </div>
        <x-modern.ui.card>
            <x-modern.ui.section-heading title="پرداخت‌ها و استردادها" />
            <x-modern.ui.table label="پرداخت‌های مسابقه">
                <x-slot:head><tr>@foreach(['تیم','منبع','مبلغ','استرداد انصراف','استرداد لغو','تسویه','وضعیت'] as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></x-slot:head>
                @forelse($payments as $payment)
                    <tr>
                        <th scope="row">@if($payment->public_id)<a href="{{ route('admin.teams.show',$payment->public_id) }}"><bdi>{{ $payment->team_name }}</bdi></a>@else—@endif</th>
                        <td>{{ ['personal'=>'کیف پول شخصی','team'=>'کیف پول تیم'][$payment->source_kind] ?? 'نامشخص' }}</td>
                        <td>{{ number_format($payment->amount) }}</td><td>{{ number_format($payment->refunded_amount) }}</td><td>{{ number_format($payment->cancellation_refunded_amount) }}</td><td>{{ number_format($payment->settlement_amount) }}</td>
                        <td><x-modern.ui.badge>{{ ['held'=>'رزرو','withdrawn'=>'انصراف','canceled'=>'لغو و استرداد','settled'=>'تسویه','revenue_settled'=>'تسویه درآمد'][$payment->status] ?? 'نامشخص' }}</x-modern.ui.badge></td>
                    </tr>
                @empty<tr><td colspan="7">پرداختی ثبت نشده است.</td></tr>@endforelse
            </x-modern.ui.table>
            <x-modern.navigation.pagination :paginator="$payments" />
        </x-modern.ui.card>
    </x-modern.layouts.page>
</x-modern.admin.team-workspace>

<x-modern.admin.team-workspace title="نظارت مالی تیم‌ها" :breadcrumbs="[['label'=>'مدیریت تیم‌ها','url'=>route('admin.teams.index')]]">
    <x-modern.layouts.page size="wide">
        <x-modern.layouts.page-header title="نظارت مالی تیم‌ها" description="موجودی واقعی، دفتر گردش حساب و درخواست‌های برداشت">
            <x-modern.ui.button :href="route('admin.teams.competitions')">نظارت مالی مسابقات</x-modern.ui.button>
            <x-modern.ui.button variant="secondary" :href="route('admin.teams.index')">مدیریت تیم‌ها</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :notice="session('team_notice')" :messages="$errors->all()" />
        @if($team)
            <x-modern.ui.profile-hero variant="compact" :title="$team->name" :subtitle="'@'.$team->username">
                <x-slot:actions><x-modern.ui.button variant="secondary" :href="route('admin.teams.show',$team->public_id)">جزئیات تیم</x-modern.ui.button><x-modern.ui.button variant="ghost" :href="route('admin.teams.finance')">همه تیم‌ها</x-modern.ui.button></x-slot:actions>
            </x-modern.ui.profile-hero>
        @endif
        <x-modern.feedback.alert tone="info">مبالغ به تومان هستند. موجودی آزاد و رزرو از دفتر حساب خوانده می‌شوند و مجموع درآمد تاریخی نیستند.</x-modern.feedback.alert>
        <x-modern.ui.stat-grid class="tw:my-4" label="خلاصه مالی" :items="[
            ['label'=>'موجودی آزاد (تومان)','value'=>number_format($balances->available),'icon'=>'wallet'],
            ['label'=>'موجودی رزرو (تومان)','value'=>number_format($balances->reserved),'icon'=>'shield'],
            ['label'=>'برداشت در انتظار','value'=>$counts['pending'] ?? 0,'icon'=>'clock'],
            ['label'=>'تأییدشده، تسویه نشده','value'=>$counts['approved'] ?? 0]
        ]" />
        <x-modern.navigation.section-links :items="[['id'=>'withdrawals','label'=>'درخواست‌های برداشت'],['id'=>'ledger','label'=>'گردش حساب']]" />
        <x-modern.ui.card id="withdrawals" class="tw:mt-4">
            <x-modern.ui.section-heading title="صف درخواست‌های برداشت" />
            <form method="GET" action="{{ route('admin.teams.finance') }}" class="ui-admin-filters">
                <x-modern.forms.input name="team" label="شناسه عمومی تیم (اختیاری)" :value="$teamId" maxlength="26" dir="ltr" />
                <x-modern.forms.select name="status" label="وضعیت برداشت">
                    @foreach(['pending'=>'در انتظار','approved'=>'تأییدشده','settled'=>'تسویه‌شده','rejected'=>'ردشده','all'=>'همه'] as $key=>$label)
                        <option value="{{ $key }}" @selected($status===$key)>{{ $label }}</option>
                    @endforeach
                </x-modern.forms.select>
                <x-modern.ui.button type="submit">اعمال فیلتر</x-modern.ui.button>
            </form>
            <x-modern.feedback.alert tone="warning">تأیید درخواست به معنی واریز بانکی نیست. فقط پس از انتقال واقعی و بررسی مقصد تأییدشده، تسویه را با شناسه بانکی ثبت کنید. این پنل هیچ وجهی به بانک ارسال نمی‌کند.</x-modern.feedback.alert>
            @foreach($withdrawals as $row)
                @php
                    $state = str_replace('wallet_withdraw_','',$row->resolution ?? 'pending');
                @endphp
                <x-modern.ui.card data-glass="dense" class="tw:mt-3">
                    <x-modern.ui.section-heading :title="$row->team_name" :description="'درخواست شماره '.$row->id">
                        <x-modern.ui.status :value="$state" :labels="['pending'=>'در انتظار','approved'=>'تأییدشده','rejected'=>'ردشده','settled'=>'تسویه‌شده']" :tones="['pending'=>'warning','approved'=>'neutral','rejected'=>'error','settled'=>'success']" />
                    </x-modern.ui.section-heading>
                    <dl class="ui-key-grid">
                        <x-modern.ui.key-value label="مبلغ">{{ number_format((int) $row->amount) }} تومان</x-modern.ui.key-value>
                        <x-modern.ui.key-value label="مالک هنگام درخواست"><bdi>{{ $row->owner }}</bdi></x-modern.ui.key-value>
                        <x-modern.ui.key-value label="درخواست‌کننده"><bdi>{{ $row->requester }}</bdi></x-modern.ui.key-value>
                        <x-modern.ui.key-value label="زمان ثبت"><x-modern.ui.date-time :value="$row->created_at" /></x-modern.ui.key-value>
                    </dl>
                    <x-modern.ui.button variant="ghost" :href="route('admin.teams.finance',['team'=>$row->public_id,'status'=>'all'])">گردش حساب این تیم</x-modern.ui.button>
                    <x-modern.ui.button variant="ghost" :href="route('admin.teams.show',$row->public_id)">مشخصات تیم</x-modern.ui.button>
                    <x-modern.feedback.disclosure title="سوابق تعیین تکلیف">
                        @forelse($events->get($row->id,collect()) as $event)
                            <x-modern.ui.audit-entry :actor="$event->username" :date="$event->created_at" :title="['wallet_withdraw_approved'=>'تأیید','wallet_withdraw_rejected'=>'رد','wallet_withdraw_settled'=>'ثبت تسویه'][$event->event]" />
                        @empty<p class="ui-muted">هنوز اقدامی ثبت نشده است.</p>@endforelse
                    </x-modern.feedback.disclosure>
                    @if(in_array($state,['pending','approved'],true))
                        @if($row->lifecycle_status !== 'active')
                            <x-modern.feedback.alert tone="warning">تیم فعال نیست. در حالت تعلیق فقط رد درخواست و بازگشت رزرو مجاز است؛ تأیید یا پرداخت جدید مجاز نیست.</x-modern.feedback.alert>
                        @endif
                        <div class="tw:grid tw:gap-2 tw:sm:grid-cols-2">
                            @foreach($state === 'pending' ? ['approve'=>'تأیید درخواست','reject'=>'رد درخواست'] : ['settle'=>'ثبت تسویه بانکی','reject'=>'رد درخواست'] as $operation=>$label)
                                <form method="POST" action="{{ route('admin.teams.finance.resolve',$row->id) }}" data-async-form class="tw:grid tw:gap-2">
                                    @csrf
                                    <input type="hidden" name="operation" value="{{ $operation }}">
                                    @if($operation === 'settle')
                                        <x-modern.forms.input :id="'bank-ref-'.$row->id" name="bank_reference" label="شناسه انتقال بانکی انجام‌شده" required minlength="6" maxlength="80" dir="ltr" />
                                    @endif
                                    <x-modern.feedback.confirm-submit :id="'withdraw-'.$row->id.'-'.$operation" :title="$label" :variant="$operation === 'reject' ? 'danger' : 'primary'" :disabled="$row->lifecycle_status !== 'active' && !($row->lifecycle_status === 'suspended' && $operation === 'reject')">
                                        <p>مبلغ: {{ number_format((int) $row->amount) }} تومان</p>
                                        <p>{{ ['approve'=>'وجه همچنان رزرو می‌ماند.','reject'=>'وجه رزروشده به موجودی آزاد بازمی‌گردد.','settle'=>'فقط انتقال بانکی انجام‌شده را ثبت کنید. این عملیات وجه رزرو را قطعی می‌کند.'][$operation] }}</p>
                                    </x-modern.feedback.confirm-submit>
                                </form>
                            @endforeach
                        </div>
                    @endif
                </x-modern.ui.card>
            @endforeach
            @if($withdrawals->isEmpty())<x-modern.feedback.empty-state title="درخواستی مطابق فیلتر وجود ندارد." />@endif
            <x-modern.navigation.pagination :paginator="$withdrawals" label="صفحه‌بندی برداشت‌ها" />
        </x-modern.ui.card>
        <x-modern.ui.card id="ledger" class="tw:mt-4">
            <x-modern.ui.section-heading title="دفتر گردش حساب" description="سوابق ثبت‌شده؛ تغییر مستقیم موجودی مجاز نیست." />
            <x-modern.ui.table label="گردش حساب تیم‌ها">
                <x-slot:head><tr>@foreach(['تیم','عملیات','مبلغ (تومان)','آزاد پس از عملیات','رزرو پس از عملیات','عامل','تاریخ'] as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></x-slot:head>
                @forelse($entries as $entry)
                    <tr>
                        <th scope="row"><a href="{{ route('admin.teams.finance',['team'=>$entry->public_id]) }}"><bdi>{{ $entry->team_name }}</bdi></a></th>
                        <td><x-modern.ui.badge>{{ ['credit'=>'افزایش','debit'=>'کسر','reserve'=>'رزرو','release'=>'آزادسازی','capture'=>'تسویه'][$entry->kind] ?? 'نامشخص' }}</x-modern.ui.badge></td>
                        <td>{{ number_format($entry->amount) }}</td><td>{{ number_format($entry->available_after) }}</td><td>{{ number_format($entry->reserved_after) }}</td>
                        <td><bdi>{{ $entry->username }}</bdi></td><td><x-modern.ui.date-time :value="$entry->created_at" /></td>
                    </tr>
                @empty<tr><td colspan="7">گردش حسابی ثبت نشده است.</td></tr>@endforelse
            </x-modern.ui.table>
            <x-modern.navigation.pagination :paginator="$entries" label="صفحه‌بندی گردش حساب" />
        </x-modern.ui.card>
    </x-modern.layouts.page>
</x-modern.admin.team-workspace>

@props(['history'])
<x-modern.ui.card id="membership-history" class="tw:my-4" data-glass="dense">
    <x-modern.ui.section-heading title="سوابق عضویت و پرداخت‌های من" description="سوابق شما حتی پس از خروج از تیم محفوظ می‌ماند." />
    <x-modern.team-panel.membership-payment-table :periods="$history['periods']" />
    <h3 class="tw:font-semibold tw:mt-4">تاریخچه عضویت</h3>
    @php($labels = ['joined'=>'عضویت','left'=>'خروج','kicked'=>'حذف عضویت','transferred_out'=>'انتقال از تیم','transferred_in'=>'انتقال به تیم','expired_out'=>'خروج به علت انقضا','membership_grace'=>'مهلت تمدید','membership_expired'=>'انقضای عضویت','membership_expiry_held'=>'نیازمند تعیین تکلیف','membership_became_free'=>'تبدیل به عضویت رایگان'])
    @forelse ($history['events'] as $event)
        <div class="tw:flex tw:flex-wrap tw:justify-between tw:gap-2 tw:py-2">
            <span><bdi>{{ $event->team_name }}</bdi> — {{ $labels[$event->event] }}</span>
            <x-modern.ui.date-time :value="$event->created_at" />
        </div>
    @empty
        <x-modern.feedback.empty-state title="سابقه عضویتی ثبت نشده است." />
    @endforelse
    <x-modern.navigation.pagination :paginator="$history['events']" label="صفحه‌بندی تاریخچه عضویت" />
</x-modern.ui.card>

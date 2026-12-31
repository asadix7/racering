@props(['items','theme'=>'light','preview'=>false])
@php
    $labels = ['favorite_game'=>'بازی مورد علاقه شما','competition_history'=>'سابقه شما در این بازی','followed_team'=>'تیم دنبال‌شده','recent_activity'=>'فعالیت رقابتی اخیر','available_capacity'=>'ظرفیت خالی','public_team'=>'تیم فعال عمومی'];
@endphp
@if (count($items))
<section {{ $attributes->class('ui-team-recommendations') }} data-team-recommendations>
    <x-modern.ui.section-heading title="تیم‌های پیشنهادی برای شما" description="تیم‌های مرتبط برای آشنایی، دنبال‌کردن و بررسی عضویت">
        <x-modern.ui.button variant="quiet" size="sm" :href="$preview ? '#team-recommendations' : route('teams.public.index')">کشف تیم‌ها <x-modern.ui.icon name="chevron-left" /></x-modern.ui.button>
    </x-modern.ui.section-heading>
    <div class="ui-recommendation-grid">
        @foreach ($items as $item)
            @php
                $candidate = $item['team'];
                $href = $preview ? '#team-recommendations' : route('teams.public.show', ['publicId'=>$candidate->username ?: $candidate->public_id,'theme'=>$theme]);
                $joinable = $item['joinable'] ?? false;
                $reasons = array_values(array_intersect($item['reasons'], array_keys($labels)));
            @endphp
            <x-modern.ui.card data-glass="dense" class="ui-recommendation-card" :data-recommended-team="$candidate->public_id">
                <div class="ui-recommendation-identity">
                    <img src="{{ $candidate->avatar() }}" alt="" loading="lazy" decoding="async">
                    <div class="ui-recommendation-name">
                        <h3 dir="auto"><a href="{{ $href }}">{{ $candidate->name }}</a></h3>
                        <p class="ui-muted" dir="auto">{{ $candidate->game?->faName ?: $candidate->game?->name }}</p>
                    </div>
                </div>
                <div class="ui-recommendation-reasons">
                    <x-modern.ui.badge>{{ $joinable ? 'پیشنهاد عضویت' : 'پیشنهاد کشف تیم' }}</x-modern.ui.badge>
                    @foreach (array_slice($reasons,0,3) as $reason)
                        <span class="ui-recommendation-reason"><x-modern.ui.icon name="check" />{{ $labels[$reason] }}</span>
                    @endforeach
                </div>
                <div class="ui-recommendation-footer">
                    <span class="ui-muted">{{ ['open'=>'عضویت آزاد','approval'=>'عضویت با تأیید','invite'=>'فقط دعوت'][$candidate->membership_mode] ?? 'شرایط پذیرش در پروفایل' }} · {{ (int)$candidate->roster_count }} عضو</span>
                    <x-modern.ui.button variant="secondary" size="sm" :href="$href">مشاهده تیم</x-modern.ui.button>
                </div>
            </x-modern.ui.card>
        @endforeach
    </div>
    <p class="ui-recommendation-note ui-muted">پیشنهاد کشف صرفاً برای آشنایی با تیم است. پذیرش و هزینه عضویت مطابق شرایط فعلی تیم بررسی می‌شود.</p>
</section>
@endif

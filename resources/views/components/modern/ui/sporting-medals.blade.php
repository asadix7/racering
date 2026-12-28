@props(['counts'=>[]])
<div class="ui-sporting-medals" role="group" aria-label="تعداد مدال‌ها">
    @foreach(['gold'=>'طلا','silver'=>'نقره','bronze'=>'برنز'] as $medal=>$label)
        <x-modern.ui.medal-card :medal="$medal" :value="(int) ($counts[$medal] ?? 0)" :label="$label" />
    @endforeach
</div>

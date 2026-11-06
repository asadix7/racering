{{-- Create-tournament title + stepper (Figma 3733:204543). $current = active step number, $fake = unofficial (no awards step) --}}
@php
    $ctSteps = ['نوع مسابقه', 'اطلاعات', 'تنظیمات'];
    if (empty($fake)) {
        $ctSteps[] = 'جوایز';
    }
    $ctSteps[] = 'محدودیت‌ها';
    $ctSteps[] = 'بازبینی';
@endphp
<div class="ct-head">
    <div class="ct-head__title">
        <a href="{{ $backUrl ?? route('dashboard.competitions') }}" class="ct-head__back" data-ct-back aria-label="بازگشت">
            <span class="dl-ico" style="--s:24px;--ico:url('{{ asset('assets/img/icons/ct-arrow-right-24.svg') }}')"></span>
        </a>
        <span class="dl-ico ct-head__cup ct-head__cup--lg" style="--s:32px;--ico:url('{{ asset('assets/img/icons/ct-cup.svg') }}')"></span>
        <span class="dl-ico ct-head__cup ct-head__cup--sm" style="--s:20px;--ico:url('{{ asset('assets/img/icons/ct-cup-20.svg') }}')"></span>
        <h1 class="ct-head__text">ایجاد مسابقه</h1>
    </div>
    <ol class="ct-steps" data-ct-steps>
        @foreach($ctSteps as $i => $label)
            @php $n = $i + 1; @endphp
            @if($i > 0)
                <li class="ct-steps__line {{ $n <= $current ? 'is-done' : '' }}" data-ct-line="{{ $n }}" aria-hidden="true"></li>
            @endif
            <li class="ct-steps__item {{ $n < $current ? 'is-done' : '' }} {{ $n == $current ? 'is-current' : '' }}" data-ct-step-item="{{ $n }}">
                <span class="ct-steps__num">{{ $n }}</span>
                <span class="ct-steps__label">{{ $label }}</span>
            </li>
        @endforeach
    </ol>
</div>

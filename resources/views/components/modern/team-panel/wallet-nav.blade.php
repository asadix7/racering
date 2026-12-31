@props(['team','theme'=>'light','active'=>'overview'])
@php
    $context = ['publicId'=>$team->public_id,'theme'=>$theme];
@endphp
<x-modern.navigation.tabs :async="true" variant="segmented" label="بخش‌های کیف پول" :items="[
    ['label'=>'نمای کلی','href'=>route('dashboard.teams.finance.wallet.dashboard',$context),'active'=>$active==='overview','icon'=>'wallet'],
    ['label'=>'تراکنش‌ها','href'=>route('dashboard.teams.finance.wallet.transactions',$context),'active'=>$active==='transactions','icon'=>'credit-card'],
    ['label'=>'برداشت و تسویه','href'=>route('dashboard.teams.finance.wallet.withdrawals',$context),'active'=>$active==='withdrawals','icon'=>'wallet'],
]" />

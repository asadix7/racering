@props(['mode'])
<x-modern.ui.status :value="$mode" :labels="['open' => 'عضویت آزاد', 'approval' => 'با تأیید مدیر', 'invite' => 'فقط دعوت']" :tones="['open' => 'success', 'approval' => 'warning']" />

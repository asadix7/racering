@props(['team','state','canFollow'=>false,'guest'=>false,'size'=>null,'idleVariant'=>'primary','presentation'=>'default'])
<x-modern.ui.follow-control
    :endpoint="$canFollow ? route('teams.public.follow', $team->public_id, false) : null"
    :following="$state['following']"
    :count="$state['count']"
    :login-href="$guest ? route('login', ['redirect'=>route('teams.public.show', $team->username)]) : null"
    :disabled="!$canFollow && !$guest"
    :subject="$team->name"
    :size="$size"
    :idle-variant="$idleVariant"
    :presentation="$presentation"
/>

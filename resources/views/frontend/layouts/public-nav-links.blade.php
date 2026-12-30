<a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>صفحه اصلی</a>
<a href="{{ route('competitions') }}" @if(request()->routeIs('competitions')) aria-current="page" @endif>مسابقات</a>
@if(config('teams.public_enabled'))
    <a href="{{ route('teams.public.index') }}" @if(request()->routeIs('teams.public.*')) aria-current="page" @endif>تیم‌ها</a>
@endif
<a href="{{ route('faq') }}" @if(request()->routeIs('faq')) aria-current="page" @endif>راهنمای مسابقات</a>

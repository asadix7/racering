@props(['active'=>false])
<section class="ui-sidebar-pro" data-pro-active="{{ $active ? 'true' : 'false' }}">
    <span class="ui-sidebar-pro-mark"><img src="{{ asset('assets/img/dashboard/pro.svg') }}" alt="" width="52" height="31"></span>
    <h2>ارتقا حساب کاربری به آتوریت پرو</h2>
    <p>دسترسی کامل به امکانات ویژه و رقابت در سطح بالاتر.</p>
    <x-modern.ui.button :href="route('dashboard.pro')" variant="primary" size="md" class="ui-sidebar-pro-cta" data-public-native>
        <x-modern.ui.icon name="rocket" /> ارتقا به پرو
    </x-modern.ui.button>
</section>

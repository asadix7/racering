@props(['active'=>false])
<section class="ui-sidebar-pro" data-pro-active="{{ $active ? 'true' : 'false' }}">
    <span class="ui-sidebar-pro-mark"><x-modern.ui.icon name="crown" /></span>
    <h2>{{ $active ? 'آتوریت پرو' : 'ارتقای حساب به آتوریت پرو' }}</h2>
    <p>{{ $active ? 'وضعیت و جزئیات اشتراک خود را مشاهده کنید.' : 'دسترسی به امکانات ویژه و رقابت در سطح بالاتر.' }}</p>
    <x-modern.ui.button :href="route('dashboard.pro')" :variant="$active ? 'secondary' : 'primary'" size="sm">{{ $active ? 'مدیریت اشتراک' : 'مشاهده طرح‌های ارتقا' }}</x-modern.ui.button>
</section>

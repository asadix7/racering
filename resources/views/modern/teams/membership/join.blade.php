<x-modern.ui.card id="join" data-glass="dense" class="tw:mb-4">
    <x-modern.ui.section-heading title="یافتن تیم" />
    @if (config('teams.public_enabled'))
        <p class="ui-muted tw:mb-3">برای عضویت، ابتدا تیم موردنظرتان را پیدا کنید و از صفحه آن درخواست عضویت بفرستید.</p>
        <x-modern.ui.button :href="route('teams.public.index')"><x-modern.ui.icon name="search" />جستجو و انتخاب تیم</x-modern.ui.button>
    @else
        <p class="ui-muted tw:mb-3">فهرست عمومی تیم‌ها در حال حاضر در دسترس نیست. اگر شناسه تیم را دارید، از روش جایگزین استفاده کنید.</p>
    @endif
    @if (!config('teams.public_enabled') || $errors->has('team'))
        <x-modern.feedback.disclosure class="tw:my-3" title="ورود شناسه تیم (روش جایگزین)" :open="$errors->has('team')">
            <form data-async-form method="POST" action="{{ route('dashboard.teams.membership.join') }}" class="tw:my-3 tw:grid tw:gap-2">
                @csrf
                <x-modern.forms.input name="team" id="join-team" label="شناسه تیم" required minlength="26" maxlength="26" dir="ltr" hint="شناسه تیم را از مالک تیم دریافت کنید." />
                <x-modern.ui.button type="submit" variant="secondary">عضویت با شناسه</x-modern.ui.button>
            </form>
        </x-modern.feedback.disclosure>
    @endif
</x-modern.ui.card>

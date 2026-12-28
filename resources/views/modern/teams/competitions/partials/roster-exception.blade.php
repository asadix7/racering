@if ($exceptionTeams !== null)
    <x-modern.ui.card class="ui-team-operation-card" data-roster-exception-panel>
        <x-modern.ui.section-heading title="تغییر استثنایی ترکیب" />
        <p class="ui-muted">این عملیات فقط برای برگزارکننده اصلی و پس از پایان مهلت ثبت‌نام مجاز است. سوابق بازی‌های انجام‌شده تغییر نمی‌کنند.</p>
        @forelse ($exceptionTeams as $candidate)
            <x-modern.ui.button variant="secondary" size="sm" :href="route('dashboard.teams.competitions.operations',['competitionId'=>$competition->id,'roster'=>$candidate->id,'theme'=>$theme])">{{ $candidate->team->name }}</x-modern.ui.button>
        @empty
            <x-modern.feedback.empty-state title="تیم فعال ثبت‌نام‌شده‌ای وجود ندارد." />
        @endforelse
        <x-modern.navigation.pagination :paginator="$exceptionTeams" />
        @if ($exceptionRoster)
            @php($rosterTeam = $exceptionRoster['team'])
            <x-modern.ui.section-heading :title="$rosterTeam->name" />
            <p class="ui-muted">نسخه رسمی فعلی: {{ $exceptionRoster['revision']->revision }} · {{ count($exceptionRoster['starters']) }} اصلی · {{ count($exceptionRoster['reserves']) }} ذخیره</p>
            <x-modern.feedback.notice tone="warning">اگر بازی در جریان یا اعتراض تعیین‌تکلیف‌نشده وجود داشته باشد، ثبت تغییر مجاز نیست.</x-modern.feedback.notice>
            @if ($exceptionRoster['members']->count() < (int) $competition->team_starter_count)
                <x-modern.feedback.notice tone="warning">تعداد اعضای واجد شرایط کافی نیست.</x-modern.feedback.notice>
            @else
                <form method="post" action="{{ route('dashboard.teams.competitions.operations.update',$competition->id) }}" data-async-form data-roster-selection data-starter-limit="{{ (int) $competition->team_starter_count }}" data-reserve-limit="{{ (int) $competition->team_reserve_count }}">
                    @csrf
                    <input type="hidden" name="operation" value="roster_exception">
                    <input type="hidden" name="participant" value="{{ $exceptionRoster['participant']->id }}">
                    <input type="hidden" name="revision" value="{{ $exceptionRoster['revision']->revision }}">
                    <input type="hidden" name="theme" value="{{ $theme }}">
                    <p class="ui-muted">دقیقاً {{ $competition->team_starter_count }} بازیکن اصلی و حداکثر {{ $competition->team_reserve_count }} ذخیره انتخاب کنید.</p>
                    @include('modern.teams.competitions.partials.roster-fields',['rosterMembers'=>$exceptionRoster['members'],'rosterStarters'=>$exceptionRoster['starters'],'rosterReserves'=>$exceptionRoster['reserves']])
                    <x-modern.forms.textarea name="reason" label="دلیل تغییر استثنایی" required maxlength="2000" />
                    <x-modern.feedback.confirm-submit id="organizer-roster-exception" title="ثبت تغییر استثنایی" variant="danger">
                        <p data-confirm-roster-summary></p>
                        <p>تغییر به عنوان نسخه جدید ترکیب و با دلیل ثبت خواهد شد.</p>
                    </x-modern.feedback.confirm-submit>
                </form>
            @endif
        @endif
    </x-modern.ui.card>
@endif

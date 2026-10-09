@forelse($competitions as $competition)
    <x-tournament-card :competition="$competition" />
@empty
    <div class="trn-empty">مسابقه ای یافت نشد</div>
@endforelse

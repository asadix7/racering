            <p class="ui-muted" role="status" aria-live="polite" data-roster-count></p>
            <div class="ui-roster-grid">
            <fieldset>
                <legend>بازیکنان اصلی</legend>
                @foreach ($rosterMembers as $member)
                    <x-modern.forms.checkbox name="starters[]" :value="$member->id" :checked="in_array((int) $member->id,array_map('intval',(array) old('starters',$rosterStarters)),true)" :label="$member->username" />
                @endforeach
            </fieldset>
            @if ((int) $competition->team_reserve_count > 0)
                <fieldset>
                    <legend>بازیکنان ذخیره</legend>
                    @foreach ($rosterMembers as $member)
                        <x-modern.forms.checkbox name="reserves[]" :value="$member->id" :checked="in_array((int) $member->id,array_map('intval',(array) old('reserves',$rosterReserves)),true)" :label="$member->username" />
                    @endforeach
                </fieldset>
            @endif
            </div>

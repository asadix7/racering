<div data-tabc="apps-b2" data-parent="popular">
    @php
        $dateFormat = 'l d %B Y H:i';
    @endphp

    @if(count($matches) > 0)

        @if($isInEliminationStep)

            @foreach($matches->when($competition->HasStepAble(), function ($query) {
                             return $query->groupBy('step');
                         }) as $season)
                <div class="competition-stages">
                    <div class="competition-stages__header">
                        <span>مرحله <ins class="competition-stages__lavel">{{$season->first()->isFinal()?'فینال':$season->first()->step}}</ins></span>
                        <em class="competition-stages__date">{{verta($season->first()->created_at)->format('l d %B Y')}}</em>
                        <em class="competition-stages__watch">{{verta($season->first()->created_at)->format('H:i')}}</em>
                    </div>

                    <x-tournament.resualt-tab.show-matches-of-season  :season="$season" />


                </div>
            @endforeach

        @endif




             @foreach($groupMatchesDetails as  $groupData)
                @php
                    $GroupName     = $groupData["group_name"] ?? "";
                    $GroupDeadLine = $groupData["end_time"] ?? "";
                    $GroupMatches  = $groupData["matches"] ?? "";
                    $participants  = $groupData["participants"] ?? "";
                    $DeadLineDate  = is_null($GroupDeadLine)? "-" : verta($GroupDeadLine)->format($dateFormat);

                    /** @var \App\Models\Participant $participant */
                @endphp

                    <div class="competition-stages">
                    <div class="competition-stages__header">
                        <span>بازی های گروه <ins class="competition-stages__lavel">{{ $GroupName }}</ins></span>
                        <em class="competition-stages__date">{{$DeadLineDate}}</em>
                    </div>
                    <x-tournament.resualt-tab.show-matches-of-season  :season="$GroupMatches" />
                </div>
            @endforeach



             @if(false)
                @foreach($matches as $groupId => $season)
                    @php
                        $GroupName = $groupMatchesDetails[$groupId]["name"] ?? "";
                        $DeadLineDate = $groupMatchesDetails[$groupId]["time"] ?? "";


                    @endphp

                    <div class="competition-stages">

                        <x-tournament.resualt-tab.show-matches-of-season  :season="$season" />
                    </div>
                @endforeach

            @endif






    @else
        <div class="alert-top-beraket">
            <span><i class="icon-alert-tiangle"></i>هنوز مسابقه ای قرار نگرفته</span>
        </div>
    @endif
</div>
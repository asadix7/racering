<div data-tabc="apps-b2" data-parent="popular">
    @php
        if($competition->is_fake){
            $matches = App\Models\FakeMatch::where('competition_id',$competition->id)->get();
        }
    @endphp
    @if(!$competition->is_fake)
    @if($matches->count() > 0)

        @foreach($matches->when($competition->HasStepAble(), function ($query) {
                         return $query->groupBy('step');
                     }) as $season)

            <div class="competition-stages">
                <div class="competition-stages__header">
                    <span>مرحله <ins class="competition-stages__lavel">{{$season->first()->isFinal()?'فینال':($season->first()->is_third_place ? 'رده‌بندی' :$season->first()->step)}}</ins></span>
                    <em class="competition-stages__date">{{verta($season->first()->created_at)->format('l n %B Y')}}</em>
                    <em class="competition-stages__watch">{{verta($season->first()->created_at)->format('H:i')}}</em>
                </div>

                <x-tournament.resualt-tab.show-matches-of-season  :season="$season" />

            </div>
        @endforeach
    @else
        <div class="alert-top-beraket">
            <span><i class="icon-alert-tiangle"></i>هنوز مسابقه ای قرار نگرفته</span>
        </div>
    @endif
        @else
        @if($matches->count() > 0)

            @foreach($matches->when($competition->HasStepAble(), function ($query) {
                             return $query->groupBy('step');
                         }) as $season)

                <div class="competition-stages">
                    <div class="competition-stages__header">
                        <span>مرحله <ins class="competition-stages__lavel">{{$season->first()->is_final?'فینال':($season->first()->is_third_place ? 'رده‌بندی' :$season->first()->step)}}</ins></span>
                        <em class="competition-stages__date">{{verta($season->first()->created_at)->format('l n %B Y')}}</em>
                        <em class="competition-stages__watch">{{verta($season->first()->created_at)->format('H:i')}}</em>
                    </div>

                    <x-tournament.resualt-tab.show-matches-of-season  :season="$season" :competition="$competition" />

                </div>
            @endforeach
        @else
            <div class="alert-top-beraket">
                <span><i class="icon-alert-tiangle"></i>هنوز مسابقه ای قرار نگرفته</span>
            </div>
        @endif
    @endif
</div>
<div class="form-section-two">
    <div class="form-section-two__header">
        <span class="form-section-two__header-number">1</span>
        <span class="form-section-two__header-text">اطلاعات مسابقه</span>
        <hr>
    </div>
    <div class="form-section-two__body">

        <label for="form-capacity-input">تعداد گروه ها
            <input id="form-capacity-input" type="number" step="1" class="input-text" name="count_of_group"
                    value="{{old('count_of_group',$groupCompetitionData->count_of_group ?? '')}}"
                   placeholder="تعداد گروه ها">
        </label>

        <label for="form-game__entry-input">تعداد شرکت کننده در هر گروه
            <input id="form-game__entry-input" type="number" step="1" class="input-text" name="count_of_each_group_members"
                   value="{{old('count_of_each_group_members',$groupCompetitionData->count_of_each_group_members ?? '')}}" placeholder="تعداد شرکت کننده در هر گروه">
        </label>
        <label for="form-game__entry-input">تعداد صعود کننده به مرحله حذفی در هر گروه
            <input id="form-game__entry-input" type="number" step="1" class="input-text" name="count_of_each_group_goNext"
                   value="{{old('count_of_each_group_goNext',$groupCompetitionData->count_of_each_group_goNext ?? '')}}" placeholder="تعداد صعود کننده در هر گروه">
        </label>

        @include('frontend.dashboard.CompetitionsTypes.allow_to_next_tournament')

    </div>
</div>
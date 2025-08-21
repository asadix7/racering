<div class="form-section-two">

    <div class="form-section-two__body">

        <label for="form-capacity-input">تعداد گروه ها                                 <span style="color:red">*</span>

            <input id="form-capacity-input" type="number" step="1" class="input-text" name="count_of_group" required
                    value="{{old('count_of_group',$groupCompetitionData->count_of_group ?? '')}}"
                   placeholder="تعداد گروه ها">
        </label>

        <label for="form-game__entry-input">تعداد شرکت کننده در هر گروه                                 <span style="color:red">*</span>

            <input id="form-game__entry-input" type="number" step="1" class="input-text" name="count_of_each_group_members" required
                   value="{{old('count_of_each_group_members',$groupCompetitionData->count_of_each_group_members ?? '')}}" placeholder="تعداد شرکت کننده در هر گروه">
        </label>
        <label for="form-game__entry-input">تعداد صعود کننده به مرحله حذفی در هر گروه                                 <span style="color:red">*</span>

            <input id="form-game__entry-input" type="number" step="1" class="input-text" name="count_of_each_group_goNext" required
                   value="{{old('count_of_each_group_goNext',$groupCompetitionData->count_of_each_group_goNext ?? '')}}" placeholder="تعداد صعود کننده در هر گروه">
        </label>

        @include('frontend.dashboard.CompetitionsTypes.allow_to_next_tournament')

    </div>
</div>
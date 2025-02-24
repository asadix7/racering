<div class="form-section-two" style="width: 100%">
    <div class="form-section-two__header">

        <span class="form-section-two__header-text" style="color:#DD293F "> اولویت بندی تیم ها در شرایط امتیاز برابر (عدد ۱ بیشترین اولویت )</span>
        <hr>
    </div>
    <div class="form-section-two__body">

        <label  for="form-capacity-input">تفاضل گل
            <input id="form-capacity-input" type="number" class="input-text" name="goal_difference"
                   value="{{old('goal_difference',$winnerRuleValues->goal_difference ??  1)}}"
                   placeholder="تفاضل گل ها">
        </label>
        <label for="form-game__entry-input">بازی رو در رو
            <input id="form-game__entry-input" type="number" class="input-text" name="face_to_face_game"
                   value="{{old('face_to_face_game',$winnerRuleValues->face_to_face_game ?? 2)}}" placeholder="بازی رو در رو">
        </label>


    </div>
</div>
<div class="form-section-two" style="width: 100%">
    <div class="form-section-two__header">

        <span class="form-section-two__header-text" style="color:#DD293F "> اولویت بندی تیم ها در شرایط امتیاز برابر

            {{--(عدد ۱ بیشترین اولویت )--}}

        </span>
        <hr>
    </div>
    <div class="form-section-two__body mt-4">
        <div class="d-flex">
            @isset($competition)
                @php(
                $priority = json_decode($competition->meta()->firstWhere(['key' => 'winnerRules'])->value)
                )
            <div class="d-flex">
                <input style="width: 30px;" name="priority" value="goal_difference"
                       id="priority"
                       type="radio" {{old('priority', $priority->goal_difference==1)?'checked':''}}>
                <label class="mt-0" for="priority">تفاضل گل</label>
            </div>
            <div class="d-flex mr-5">

                <input style="width: 30px;" name="priority" value="face_to_face_game" id="priority"
                type="radio" {{old('priority', $priority->face_to_face_game==1)?'checked':''}}>
                <label class="mt-0" for="c3">بازی رو در رو</label>
            </div>
                @else
                <div class="d-flex">
                    <input style="width: 30px;" name="priority" value="goal_difference"
                           id="priority"
                           type="radio" checked>
                    <label class="mt-0" for="priority">تفاضل گل</label>
                </div>
                <div class="d-flex mr-5">

                    <input style="width: 30px;" name="priority" value="face_to_face_game" id="priority"
                           type="radio">
                    <label class="mt-0" for="c3">بازی رو در رو</label>
                </div>
            @endisset

            <input type="number" hidden id="goal_difference" name="goal_difference">
            <input type="number" hidden id="face_to_face_game" name="face_to_face_game">
        </div>
        {{--<label  for="form-capacity-input">--}}
            {{--<input id="form-capacity-input" type="number" class="input-text" name="goal_difference"--}}
                   {{--value="{{old('goal_difference',$winnerRuleValues->goal_difference ??  1)}}"--}}
                   {{--placeholder="تفاضل گل ها">--}}
        {{--</label>--}}
        {{--<label for="form-game__entry-input">--}}
            {{--<input id="form-game__entry-input" type="number" class="input-text" name="face_to_face_game"--}}
                   {{--value="{{old('face_to_face_game',$winnerRuleValues->face_to_face_game ?? 2)}}" placeholder="بازی رو در رو">--}}
        {{--</label>--}}


    </div>
</div>
<script>
    // Get the radio buttons and hidden inputs
    const goalDifferenceRadio = document.querySelector('input[value="goal_difference"]');
    const faceToFaceRadio = document.querySelector('input[value="face_to_face_game"]');
    const goalDifferenceInput = document.getElementById('goal_difference');
    const faceToFaceInput = document.getElementById('face_to_face_game');

    // Function to update hidden input values
    function updateHiddenInputs() {
        if (goalDifferenceRadio.checked) {
            goalDifferenceInput.value = 1;
            faceToFaceInput.value = 2;
        } else if (faceToFaceRadio.checked) {
            goalDifferenceInput.value = 2;
            faceToFaceInput.value = 1;
        }
    }

    // Set initial values based on the checked radio button
    updateHiddenInputs();

    // Add event listeners to update values when radio buttons change
    goalDifferenceRadio.addEventListener('change', updateHiddenInputs);
    faceToFaceRadio.addEventListener('change', updateHiddenInputs);
</script>
<div class="form-section-two">
    <div class="form-section-two__header">
        <span class="form-section-two__header-number">1</span>
        <span class="form-section-two__header-text">اطلاعات مسابقه</span>
        <hr>
    </div>
    <div class="form-section-two__body">




        <label for="form-capacity-input">ظرفیت شرکت کننده (حداکثر {{$maxCapacity}} نفر)
            <input id="form-capacity-input" type="number" step="2" class="input-text" name="capacity" data-max="{{$maxCapacity}}" value="{{old('capacity',$competition->capacity ?? '')}}" placeholder="ظرفیت مسابقه را وارد کنید">
        </label>



        @include('frontend.dashboard.CompetitionsTypes.allow_to_next_tournament')

    </div>
</div>
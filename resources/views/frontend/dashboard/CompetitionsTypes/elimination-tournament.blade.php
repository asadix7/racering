<div class="form-section-two">

    <div class="form-section-two__body">



        <label for="form-capacity-input">ظرفیت شرکت کننده (حداکثر {{$maxCapacity}} نفر) <span style="color:red">*</span>
            <input id="form-capacity-input" type="number" step="2" required
                   class="input-text" name="capacity" data-max="{{$maxCapacity}}"
                   value="{{old('capacity',$competition->capacity ?? '' )}}"
                   placeholder="ظرفیت مسابقه را وارد کنید">
        </label>



    </div>
</div>
<div class="form-section-two" style="width: 100%">
    <div class="form-section-two__header">

        <span class="form-section-two__header-text" style="color:#DD293F ">

            برگزاری مسابقه رده بندی بین بازندگان مرحله نیمه نهایی

            {{--(عدد ۱ بیشترین اولویت )--}}

        </span>
        <hr>
    </div>
    <div class="form-section-two__body mt-4">


        <div class="d-flex">

            <div class="d-flex">
                <input style="width: 40px;" name="third_place" type="radio" value="0" {{isset($competition) ? (!$competition->third_place ? "checked" : "") : 'checked'}} >

                <label class="mt-0" for="third_place">خیر</label>
            </div>
            <div class="d-flex mr-5">

                <input style="width: 40px;" name="third_place" type="radio" value="1" {{isset($competition) ? ($competition->third_place ? "checked" : "") : ''}}>

                <label class="mt-0" for="third_place">بله</label>
            </div>
        </div>
    </div>
</div>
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
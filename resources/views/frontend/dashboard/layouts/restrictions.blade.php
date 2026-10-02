<div class="custom-checkbox" style="">


    @php
        $totalRestrictions = 0;
            if(isset($restrictions)){
             $totalRestrictions = ($restrictions->min_age ?? 0) +
              ( $restrictions->max_age ?? 0) +
              ( $restrictions->gender ?? 0) +
              ( $restrictions->province ?? 0) +
              ( $restrictions->city ?? 0) +
              ( $restrictions->ranking_from ?? 0) +
              ( $restrictions->ranking_to ?? 0);
            }



    @endphp
    <div class="form-control mt-3">
        <input name="have_restrictions" value="1"
               id="restri33"  {{old('have_restrictions',($totalRestrictions > 0) )?'checked':''}}
               type="checkbox">
        <label for="restri33">محدودیت ثبت نام برای کاربران</label>

    </div>

</div>


<div class="have_restrictions" style="display: none">
    <div class="have_restis_presencerictions">

        <div class="form-section-two__body" style="display: grid;
                grid-template-columns: auto auto auto; column-gap: 8px;">

            <label for="input-province3">جنسیت شرکت کننده
                <select id="input-province3" name="gender" >
                    <option value="0" {{old('gender',$restrictions->gender ?? 0) == 0 ?'selected':''}} selected>همه</option>
                    <option value="2" {{old('gender',$restrictions->gender ?? 0) == 2 ?'selected':''}} >زن</option>
                    <option value="1" {{old('gender',$restrictions->gender ?? 0) == 1 ?'selected':''}} >مرد</option>
                </select>
            </label>
            <label for="input-province2">استان شرکت کننده
                <select id="input-province2" name="restric_province" onchange="getCities2()">
                    <option value="" disabled selected>استان را انتخاب کنید</option>
                    @foreach($provinces as $province)
                        <option value="{{$province->id}}" {{old('restric_province',$restrictions->province ?? 0) == $province->id?'selected':''}}>{{$province->name}}</option>
                    @endforeach
                </select>
            </label>
            <label for="input-city2">شهر شرکت کننده
                <select id="input-city2" class="show_city" data-selected="{{old('restric_city',$restrictions->city ?? 0 )}}"
                        name="restric_city">
                    <option value="" disabled selected>شهر را انتخاب کنید</option>
                </select>
            </label>

            <label for="form-capacity-input">سن شرکت کننده از
                <input  type="number" class="input-text" name="min_age"
                       data-max="128" value="{{old('min_age',$restrictions->min_age ?? '')}}" placeholder="سن شرکت کننده از را وارد کنید">
            </label>
            <label for="form-capacity-input">سن شرکت کننده تا
                <input  type="number"  class="input-text" name="max_age"
                       data-max="128" value="{{old('max_age',$restrictions->max_age ?? '')}}" placeholder="سن شرکت کننده تا را وارد کنید">
            </label>
            <label for="form-capacity-input">رنک  شرکت کننده از
                <input  type="number" class="input-text" name="ranking_from"
                       data-max="128" value="{{old('ranking_from',$restrictions->ranking_from ?? '')}}" placeholder="رنک  شرکت کننده از را وارد کنید">
            </label>
            <label for="form-capacity-input">رنک  شرکت کننده تا
                <input id="" type="number"  class="input-text" name="ranking_to"
                       data-max="128" value="{{old('ranking_to',$restrictions->ranking_to ?? '')}}" placeholder="رنک  شرکت کننده تا را وارد کنید">
            </label>


        </div>




    </div>
</div>




<script>
    $(document).ready(function(){



        $('input[name=have_restrictions]').on('change',function(){
            $('.have_restrictions').toggle(200);
        });


        if($('input[name=have_restrictions]').is(':checked')){
            if($("input[name='have_restrictions']:checked").val()==1){
                $('.have_restrictions').show(200);
            }else{
                $('.have_restrictions').hide(200);

            }
        }
        if($("#input-province2").val() >0){
            getCities2(true);
        }



    });
    let provinceElement2 = $('#input-province2');
    let cityElement2 = $('#input-city2');

    function getCities2(init = false){
        $.ajax({
            url: `{{route('api.cities')}}`,
            type: "GET",
            data: {
                'province_id': provinceElement2.val()
            },
            success: function(response){
                cityElement2[0].selectize.setValue("");
                cityElement2[0].selectize.clearOptions();
                if(response.ok) {
                    response.cities.forEach(function(city){
                        cityElement2[0].selectize.addOption({value:city.id,text:city.name});
                    });
                }
                if(init){
                    cityElement2[0].selectize.setValue(cityElement2.attr('data-selected'));
                }
            },
            error: function (xhr){
                showError(xhr.status);
            }
        });
    }

</script>

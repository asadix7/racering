@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','ثبت کد تخیف ')
@section('content')
    <style>
        .flex-container-game  >form {
            lign-items: center;
            display: flex;
            flex-wrap: wrap;
            flex-direction: row;
            justify-content: space-between;
            margin-top: 32px;
        }

        .flex-container > label {
            background-color: #fdf5e6;
            margin: 10px;
            padding: 20px;
            font-size: 30px;
        }

    </style>

    <div class="account-setting-body">
        <div class="account-setting-body__header"><span class="account-setting-body__header-title">ثبت کد تخیف
    </span>
        </div>
        <div class="account-setting-body__form">

            <form method="POST" action="{{route('dashboard.competitionCoupon.add')}}" class="basic-information-form" enctype="multipart/form-data">
                @CSRF

                <label for="input-gender">انتخاب مسابقه
                    <select id="input-gender" name="competition_id"  >
                        @foreach ($competitions as $competition_id => $name)
                            <option value="{{$competition_id}}" {{$user->gender === $competition_id ?'selected':''}}>{{@ $name}}</option>
                        @endforeach
                    </select>
                </label>

                <label for="input-phone">مقدارتخفیف به تومان
                <input id="input-phone"  name="offValue"
                       type="text" placeholder="مقدارتخفیف  را وارد نمائید"
                       value="">

                </label>

                <button class="btn__submit" type="submit">ذخیره تغییرات</button>

            </form>








        </div>
    </div>
@endsection

@section('script')

    <script>
        let provinceElement = $('select[name=province]');
        let cityElement = $('select[name=city]');


        $(document).ready(function(){
            if($('#input-province').val() !== ""){
                getCities(true);
            }


            $("#cloneButton").click(function(e) {
                e.preventDefault();
                $.ajax({
                    url: `{{route('dashboard.usergames')}}`,
                    type: "GET",
                    data: {
                        'province_id': 0
                    },
                    success: function(response){
                        $("#add_game_ids").append(response.success);
                        $("select").selectize();
                    },
                    error: function (xhr){
                        showError(xhr.status);
                    }
                });

            });

            $(".form-game__time #form-game__time-input").pDatepicker({
                "format": "YYYY/MM/DD",
                formatter: function(unix){
                    $('.form-game__time input.startAtAlt').val(parseInt(parseInt(unix) / 1000));
                    let self = this;
                    let pdate = new persianDate(unix);
                    pdate.formatPersian = this.persianDigit;
                    return pdate.format(self.format);
                },
                calendarType: 'persian',
                toolbox: {
                    calendarSwitch: {
                        enabled: true
                    }
                },
                navigator:{
                    scroll:{
                        enabled: false
                    }
                },
                maxDate: new persianDate().add('month', 3).valueOf(),

            });



        });

        function getCities(init = false){
            $.ajax({
                url: `{{route('api.cities')}}`,
                type: "GET",
                data: {
                    'province_id': provinceElement.val()
                },
                success: function(response){
                    cityElement[0].selectize.setValue("");
                    cityElement[0].selectize.clearOptions();
                    if(response.ok) {
                        response.cities.forEach(function(city){
                            cityElement[0].selectize.addOption({value:city.id,text:city.name});
                        });
                    }
                    if(init){
                        cityElement[0].selectize.setValue(cityElement.data('id'));
                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                }
            });
        }

    </script>
    @include('frontend.layouts.alerts')

@endsection

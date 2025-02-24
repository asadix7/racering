@extends('frontend.dashboard.layouts.master')
@section('title','ایجاد مسابقه جدید')
@section('head')
    <link rel="stylesheet" href="https://cdn.map.ir/web-sdk/1.4.2/css/mapp.min.css">
    <link rel="stylesheet" href="https://cdn.map.ir/web-sdk/1.4.2/css/fa/style.css">

@endsection
@section('content')


    <div class="create-match-body">
        <div class="create-match-body__header">
            <h4 class="create-match-body__header-text">ساخت مسابقه</h4>
            <hr>
        </div>
        <div class="create-match-body__form">
            <form  id="com_form" class="form-game" method="post" action="{{route('dashboard.competitions.store')}}">
                @CSRF
                <div class="form-section-one">
                    <div class="form-section-one__top">
                        <label id="form-match__name-label" for="form-match__name">نام مسابقه
                            <input id="form-match__name" value="{{old('title',$competition->title)}}" name="title" type="text">
                        </label>
                        <label id="form-match__address-label" for="form-match__address">آدرس
                            <div  style="height: 52px;" class="form-match__address-container">
                                <div class="slug-available"></div>
                                <input id="form-match__address" value="{{old('slug',$competition->slug)}}" name="slug" type="text">
                                <div class="form-match__address-domain">
                                    <span>{{route('competitions.single','')}}/</span>
                                </div>
                                <div class="form-match__address-domain"
                                     style="background-color: white;">
                                    <button style="background-color: white;" id="copy-address-button">کپی</button>
                                </div>


                            </div>
                        </label>
                    </div>
                    <div class="form-section-one__bottom">
                        <label id="create-match__textarea-label" for="create-match-tinymce">توضیحات مسابقه</label>
                        <textarea name="description" id="create-match-tinymce">{{old('description',$competition->content)}}</textarea>
                    </div>
                </div>
                <div class="form-section-two">
                    <div class="form-section-two__header">
                        <span class="form-section-two__header-number">2</span>
                        <span class="form-section-two__header-text">اطلاعات بازی</span>
                        <hr>
                    </div>
                    <div class="form-section-two__body">
                        <label for="form-game__name-input">بازی مورد نظر
                            <select name="game_id" id="form-game__name-input">
                                <option value="" disabled selected>بازی را انتخاب کنید</option>
                                @foreach($games as $game)
                                    <option value="{{$game->id}}" {{old('game_id',$competition->game_id) == $game->id?'selected':''}}>{{$game->name('en')}}</option>
                                @endforeach
                            </select>
                        </label>
                        <label for="form-game__type-input">نوع بازی
                            <select name="game_type" id="form-game__type-input">
                                <option value="" disabled selected>نوع بازی را انتخاب کنید</option>
                                @foreach(config('app.competitionTypes') as $type)
                                    <option value="{{@$type['type_id']}}" {{old('game_type',$competition->type) == @$type['type_id']?'selected':''}}>{{@$type['name']}}</option>
                                @endforeach
                            </select>
                        </label>
                        <label for="form-capacity-input">ظرفیت شرکت کننده (حداکثر {{$maxCapacity}} نفر)
                            <input id="form-capacity-input" type="number" step="2" class="input-text" name="capacity" data-max="{{$maxCapacity}}" value="{{old('capacity',$competition->capacity)}}" placeholder="ظرفیت مسابقه را وارد کنید">
                        </label>
                        <label for="form-game__entry-input">هزینه شرکت در مسابقه (بر حسب تومان)
                            <input id="form-game__entry-input" type="number" step="1000" class="input-text" name="entry_price" value="{{old('entry_price',$competition->entry_price)}}" placeholder="ورودی رایگان در صورت خالی گذاشتن">
                        </label>
                        <label for="form-game__time-input">زمان شروع
                            <div class="form-game__time">
                                <input id="form-game__time-input" value="{{ Carbon\Carbon::parse($competition->start_at)->format('H:i Y/n/j') }}" type="text" placeholder="یک زمان برای شروع مسابقه انتخاب کنید.">
                                <input type="hidden" class="startAtAlt" name="start_at">
                                <span id="span1"></span>
                                <span id="form-game__time-icon" class="icon-calendar"></span>
                            </div>
                        </label>
                        <label for="form-game__platform-input">پلتفرم ها
                            <select name="platforms[]" id="form-game__platform-input" multiple>
                                @foreach($competition->game()->consoles()->get() as $console)
                                    <option value="{{$console->id}}"
                                            selected>{{$console->name('en')}}</option>
                                @endforeach

                            </select>
                        </label>
                    </div>
                </div>

                {!! $ExtraData !!}


                <div class="form-section-two">
                    <div class="form-section-two__header">
                        <span class="form-section-two__header-number">3</span>
                        <span class="form-section-two__header-text">تعیین جوایز</span>
                        <hr>
                    </div>
                    <div class="form-section-two__body">
                        <div class="awards-notice">
                            <span class="alert-icon icon-alert-circle"></span>
                            <div>
                                            <span>
                                                در صورتی که قصد تعیین جایزه دارید روی
                                                <button class="addAward" data-max="{{$maxAwards}}" onclick="addAward()" type="button">
                                                    <span class="icon-plus"></span>
                                                </button>
                                                کلیک کنید (بر حسب تومان)
                                                <div class="awards-description">
                                                    <em>مبالغ جایزه از موجودی حساب شما کم میشود</em>
                                                    <em>در صورت خالی گذاشتن فیلد جایزه ای برای فرد درنظر گرفته نمیشود</em>
                                                </div>
                                            </span>
                            </div>
                        </div>
                        <div class="awards">
                            @if(!is_null($competition->prizes()))
                                @foreach(collect(json_decode($competition->prizes()->value)) as $index => $award)
                                    <label>جایزه نفر {{number2string($index+1)}}
                                        <input class="input-text awards-input" name="awards[{{$index}}]" value="{{$award->amount}}" type="number" step="1000">
                                    </label>
                                @endforeach
                            @endif

                        </div>
                        <div class="tournament-checkboxes">
                            <div class="custom-checkbox">
                                <input name="hasRetryChances" value="1" id="c4" data-max="{{$maxChances}}"
                                       {{old('hasRetryChances',) == 'on'? 'checked':''}}
                                       @if(!empty($retryChances))
                                       checked
                                       @endif
                                       type="checkbox">
                                <label for="c4">شرکت کنندگان امکان خرید سهمیه داشته باشند</label>
                            </div>
                            <div class="chances_container">
                                <div class="chances-notice">
                                    <span class="alert-icon icon-alert-circle"></span>
                                    <div>
                                        <span>
                                            در صورتی که قصد قرار گرفتن سهمیه دارید روی
                                            <button class="addChance" onclick="addChance()" type="button">
                                                <span class="icon-plus"></span>
                                            </button>
                                            کلیک کنید (بر حسب تومان)
                                            <div class="chances-description">
                                                <em>مبلغ تعیین شده با مبلغ ورودی جمع خواهد شد</em>
                                                <em>در صورت خالی گذاشتن فیلد در نظر گرفته نمیشود</em>
                                            </div>
                                        </span>
                                    </div>
                                </div>
                                <div class="chances">
                                    @foreach($retryChances as $index => $chance)
                                        <label>هزینه {{$index+1}} تلاش مجدد
                                            <input class="input-text chances-input" name="retryChances[{{$index}}]" value="{{$chance}}" type="number" step="1000">
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            @include('frontend.dashboard.layouts.restrictions')

                            
                            <div class="custom-checkbox">
                                <input name="is_presence" value="0"
                                       id="c33"  {{old('is_presence',$competition->is_online==1)?'checked':''}}
                                       type="radio">
                                <label for="c33">مسابقه آنلاین است</label>

                                <input name="is_presence" value="1" id="c3"
                                       {{(bool)old('is_presence',!(bool)$competition->is_online)?'checked':''}} type="radio">
                                <label for="c3">مسابقه حضوری است</label>
                            </div>


                            <div class="address_containerss">
                                <div class="is_presence">
                                    <div class="address_field">
                                        <label for="input-address">آدرس
                                            <textarea id="input-address" maxlength="255" name="address" placeholder="آدرس محل برگزاری">{{old('address',$competition->address)}}</textarea>
                                        </label>
                                        <div class="search-results"></div>
                                    </div>
                                    <div class="map_field">
                                        <div class="city_fields">
                                            <label for="input-province">استان
                                                <select id="input-province" name="province" onchange="getCities()">
                                                    <option value="" disabled selected>استان را انتخاب کنید</option>
                                                    @foreach($provinces as $province)
                                                        <option value="{{$province->id}}" {{old('province',$competition->province_id) == $province->id?'selected':''}}>{{$province->name}}</option>
                                                    @endforeach
                                                </select>
                                            </label>
                                            <label for="input-city">شهر
                                                <select id="input-city" data-selected="{{old('city',$competition->city_id)}}" name="city">
                                                    <option value="" disabled selected>شهر را انتخاب کنید</option>
                                                </select>
                                            </label>
                                        </div>
                                        <div id="map"></div>
                                        <input type="hidden" name="latitude" value="{{old('latitude',$latitude ?? '')}}">
                                        <input type="hidden" name="longitude" value="{{old('longitude',$latitude ?? '')}}">
                                    </div>
                                </div>
                            </div>


                            @include('frontend.dashboard.layouts.checkBoxSections')



                            <div class="custom-checkbox">
                                <input name="Acceptrules" value="1" id="c1" checked
                                       {{old('Acceptrules') == 'on'?'checked':''}} type="checkbox">
                                <label for="c1"><a href="{{route('rules')}}">قوانین</a> را مطالعه کردم و میپذیرم</label>
                            </div>

                            <input name="draft" value="{{$competition->id }}"   type="hidden">


                        </div>

                    </div>
                    <div class="form-section-two__footer">
                        <input id="set_draft_type"   type="hidden" class="startAtAlt" name="publish" value="1">

                        <button style="min-width: 250px;" class="submit-button" type="submit">انتشار</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
@section('script')
    <script type="text/javascript" src="https://cdn.map.ir/web-sdk/1.4.2/js/mapp.env.js"></script>
    <script type="text/javascript" src="https://cdn.map.ir/web-sdk/1.4.2/js/mapp.min.js"></script>
    <script>
        const maxCapacity = $("#form-capacity-input").data('max');
        const maxChances = $("input[name=hasRetryChances]").data('max');
        const maxAwards = $(".addAward").data('max');

        $(document).ready(function(){
            //datepicker for create match
            $(".form-game__time #form-game__time-input").pDatepicker({
                "format": "HH:MM YYYY/MM/DD",
                formatter: function(unix){
                    $('.form-game__time input.startAtAlt').val(parseInt(parseInt(unix) / 1000));
                    let self = this;
                    let pdate = new persianDate(unix);
                    pdate.formatPersian = this.persianDigit;
                    return pdate.format(self.format);
                },
                calendarType: 'gregorian',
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
                minDate: new persianDate().add('hour', 1).valueOf(),
                timePicker: {
                    enabled: true,
                    meridian: {
                        enabled: false
                    },
                    second: {
                        enabled: false
                    }
                }
            });

            if($(`select[name=game_id]`).val() !== ''){
                getConsoles();
            }

            $("#input-province").selectize();
            $("#input-city").selectize();

            if($('#input-province').val() !== ""){
                getCities(true);
            }
            if($('input[name=is_presence]').is(':checked')){
                if($("input[name='is_presence']:checked").val()==1){
                    $('.address_containerss').show(200);
                }else{
                    $('.address_containerss').hide(200);

                }
            }
            if($('input[name=hasRetryChances]').is(':checked')){
                if($("input[name='hasRetryChances']:checked").val()==1){
                    $('.chances_container').show(200);
                }else{
                    $('.chances_container').hide(200);

                }
            }



            if($('select[name=game_id]').val() !== ""){
                getConsoles();
            }

            //initialize map
            const latitude = $('input[name=latitude]').val();
            const longitude = $('input[name=longitude]').val();
            var map = new Mapp({
                element: '#map',
                presets: {
                    latlng: {
                        lat: (latitude?latitude:32),
                        lng: (longitude?longitude:52)
                    },
                    zoom: (latitude && longitude?16:5)
                },
                apiKey: '{{config('app.map_api_key')}}'
            });

            //set old marker
            if(latitude && longitude){
                map.addMarker({
                    name: 'advanced-marker',
                    latlng: {
                        lat: latitude,
                        lng: longitude
                    },
                    icon: map.icons.red,
                    popup: false
                });
            }

            map.addVectorLayers();
            //add marker to map
            map.map.on('click', function(e){
                map.addMarker({
                    name: 'advanced-marker',
                    latlng: {
                        lat: e.latlng.lat,
                        lng: e.latlng.lng
                    },
                    icon: map.icons.red,
                    popup: false
                });
                $('input[name=latitude]').val(e.latlng.lat);
                $('input[name=longitude]').val(e.latlng.lng);
            });
            //search object
            const search = {
                params: {
                    text: null
                },
                search: function(options, calback) {
                    if (options.text === null || options.text === '') {
                        return null;
                    }
                    //prepare data
                    const data = {};
                    for (let key in options) {
                        if (options[key] !== null && options[key] !== '') {
                            data[key] = options[key];
                        }
                    }
                    calback(null); ///show results
                    $.ajax({
                        url: `https://map.ir/search/v2/`,
                        data: JSON.stringify(data),
                        method: 'POST',
                        beforeSend: function(request) {
                            request.setRequestHeader('x-api-key', '{{config('app.map_api_key')}}');
                            request.setRequestHeader('content-type', 'application/json');
                        },
                        success: function(data, status) {
                            calback(data); ///show results
                        },
                        error: function(error) {
                            calback({ 'odata.count': 0, value: [] }); /// show results
                        }
                    });
                },
                setParams: function(key, value, onUpdate, calback) {
                    this.params[key] = value;
                    if (onUpdate) {
                        this.search(this.params, calback);
                    }
                }
            };
            function showResults(results) {
                if (results === null) {
                    $('.search-results').text('در حال جستجو...');
                    $('.search-results').show();
                } else {
                    let count = results['odata.count'];
                    if (count > 0) {
                        let html = '';
                        results['value'].forEach(function(item, index) {
                            html += `<div data-title="${item.title}" data-address="${
                                item.address
                            }" data-lat="${item.geom.coordinates[1]}" data-lon="${
                                item.geom.coordinates[0]
                            }" class="search-result-item">`;
                            html += `<p class="search-result-item-title"><img src="https://map.ir/css/images/marker-default-white.svg"/>${
                                item.title
                            }</p>`;
                            html += `<p class="search-result-item-address">${item.address}</p>`;
                            html += `</div>`;
                        });

                        //show results
                        $('.search-results').html(html);
                        $('.search-result-item').on('click', function(e) {
                            let lat = e.currentTarget.getAttribute('data-lat');
                            let lng = e.currentTarget.getAttribute('data-lon');
                            map.addMarker({
                                name: 'basic-marker',
                                latlng: {
                                    lat,
                                    lng
                                },
                                icon: map.icons.blue,
                                popup: false
                            });
                            map.map.setView({lat,lng},16);
                        });
                        $('.search-results').show();
                    } else {
                        $('.clear-seach').show();
                        $('.search-results').html('<p>نتیجه ای یافت نشد</p>');
                    }
                }
            }
            //text change event handling
            $('#input-address').on('keyup paste', function(e) {
                let text = $('#input-address').val();
                if($('#input-province').val() !== ''){
                    text = $('#input-province').text() + ' ' + text;
                }
                if (text.length > 1) {
                    search.setParams('text', text, true, showResults);
                }
            });



            $("#copy-address-button").click(function(e) {
                e.preventDefault();

                // با استفاده از jQuery مقدار متن در المان #form-match__address را گرفته و در متغیر address_text قرار می‌دهیم
                var address_text = $("#form-match__address").val();
                // با استفاده از jQuery مقدار متن در المان span داخل المان .form-match__address-domain را گرفته و به address_domain اضافه می‌کنیم
                var address_domain = $(".form-match__address-domain span").text();
                // ادغام متن دامنه و متن آدرس
                var full_address = address_domain + address_text;

                // ایجاد یک المان textarea برای کپی کردن متن به کلیپ‌بورد
                var temp_textarea = $("<textarea>");
                $("body").append(temp_textarea);
                temp_textarea.val(full_address).select(); // تنظیم متن در textarea و انتخاب متن
                document.execCommand("copy"); // کپی کردن متن انتخابی به کلیپ‌بورد
                temp_textarea.remove(); // حذف المان textarea

                // نمایش پیام کپی موفق
                alert("متن با موفقیت کپی شد: " + full_address);
            });




        });





        let typingTimer;
        let doneTypingInterval = 1000;
        const slugInput = `#form-match__address`;
        const availableMessage = `.slug-available`;

        $(document).on('keyup', slugInput, function(){
            $(availableMessage).html('<span class="form-match__address-icon icon-reload2"></span><span class="form-match__address-message">در حال بررسی ...</span>');
            clearTimeout(typingTimer);
            typingTimer = setTimeout(function(){
                if($(slugInput).val() !== ''){
                    $.ajax({
                        url: `{{route('dashboard.competitions.ajaxForm')}}`,
                        type: "GET",
                        data: {
                            action: 'check_slug',
                            slug: $(slugInput).val(),
                        },
                        success: function(response){
                            $(slugInput).val(response.slug);
                            if (response.ok){
                                $(availableMessage).html('<span class="form-match__address-icon icon-check"></span><span class="form-match__address-message">تبریک ، آدرس باز است.</span>');
                            }else{
                                $(availableMessage).html('<span class="form-match__address-icon  icon-alert-tiangle"></span><span class="form-match__address-message">آدرس تکراری است.</span>');
                            }
                        }
                    });
                }else {
                    $(availableMessage).html('');
                }
            }, doneTypingInterval);
        }).on('keydown', slugInput,function(){
            clearTimeout(typingTimer);
        });

        setInputFilter(document.getElementById("form-game__entry-input"), function(value) {
            return /^\d*\.?\d*$/.test(value); // Allow digits and '.' only, using a RegExp
        });

        setInputFilter(document.getElementById("form-capacity-input"), function(value) {
            if(maxCapacity < value){
                Toast.fire({
                    title: `حداکثر ظرفیت مسابقه ${maxCapacity} میباشد`,
                    icon: `info`,
                });
                return false;
            }
            return /^\d*\.?\d*$/.test(value); // Allow digits and '.' only, using a RegExp
        });

        function setInputFilter(textbox, inputFilter){
            ["input", "keydown", "keyup", "mousedown", "mouseup", "select", "contextmenu", "drop"].forEach(function(event){
                textbox.addEventListener(event, function() {
                    if (inputFilter(this.value)) {
                        this.oldValue = this.value;
                        this.oldSelectionStart = this.selectionStart;
                        this.oldSelectionEnd = this.selectionEnd;
                    } else if (this.hasOwnProperty("oldValue")) {
                        this.value = this.oldValue;
                        this.setSelectionRange(this.oldSelectionStart, this.oldSelectionEnd);
                    } else {
                        this.value = "";
                    }
                });
            });
        }

        $(document).on('keydown','.awards-input, .chances-input',function(e){
            let char = String.fromCharCode(e.which);
            if (! /^\d*\.?\d*$/.test(char) && ![8,46,37,39].includes(e.which)){
                return false;
            }
        });

        $(document).on('change','select[name=game_id]',function(){
            getConsoles();
        });

        function getConsoles(){
            $.ajax({
                url: `{{route('dashboard.competitions.ajaxForm')}}`,
                type: "GET",
                data: {
                    action: 'consoles',
                    game_id: $(`select[name=game_id]`).val()
                },
                success: function(response){
                    let consolesElem = $(`#form-game__platform-input`);
                    consolesElem[0].selectize.setValue("");
                    consolesElem[0].selectize.clearOptions();
                    if(response.ok) {
                        response.consoles.forEach(function(console){
                            consolesElem[0].selectize.addOption({value:console.id,text:console.name});
                            consolesElem[0].selectize.addItem(console.id);
                        });
                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                }
            });
        }
        function addAward(){
            let awards = $(`.awards`);
            let awardsCounter = awards.children().length;
            if(awardsCounter + 1 <= maxAwards){
                awards.append(`<label>جایزه نفر ${num2str(awardsCounter+1)}
                   <input class="input-text awards-input" name="awards[${awardsCounter}]" type="number" step="1000">
               </label>`);
            }else {
                Swal.fire({
                    icon: 'info',
                    text: `امکان افزودن بیشتر از ${maxAwards} آیتم وجود ندارد`
                });
            }
        }
        function addChance(){
            let chances = $(`.chances`);
            let chanceCounter = chances.children().length;
            if(chanceCounter + 1 <= maxChances){
                chances.append(`<label>هزینه ${chanceCounter+1} تلاش مجدد
                   <input class="input-text chances-input" name="retryChances[${chanceCounter}]" type="number" step="1000">
               </label>`);
            }else {
                Swal.fire({
                    icon: 'info',
                    text: `امکان افزودن بیشتر از ${maxChances} آیتم وجود ندارد`
                });
            }
        }
        function num2str(num){
            const strings = ['صفرم','اول','دوم','سوم','چهارم','پنجم','ششم','هفتم','هشتم','نهم','دهم','یازدهم','دوازدهم','سیزدهم','چهاردهم','پانزدهم','شانزدهم','هفدهم','هجدهم','نوزدهم','بیستم'];
            return strings[num];
        }

        let provinceElement = $('select[name=province]') ;

        let cityElement = $('select[name=city]');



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
                        cityElement[0].selectize.setValue(cityElement.attr('data-selected'));
                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                }
            });
        }

        $('input[name=is_presence]').on('change',function(){
            $('.address_containerss').toggle(200);
        });
        $('input[name=hasRetryChances]').on('change',function(){
            $('.chances_container').toggle(200);
        });
    </script>
@endsection

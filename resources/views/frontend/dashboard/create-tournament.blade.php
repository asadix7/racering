@extends('frontend.dashboard.layouts.master')
@section('title','ایجاد مسابقه جدید')
@section('head')
    <link rel="stylesheet" href="https://cdn.map.ir/web-sdk/1.4.2/css/mapp.min.css">
    <link rel="stylesheet" href="https://cdn.map.ir/web-sdk/1.4.2/css/fa/style.css">

@endsection
@section('content')

    <div class="create-match-body">
        <div class="create-match-body__header">
            <h4 class="create-match-body__header-text"> ساخت مسابقه {{$type_of_tournament_name}}</h4>
            <hr>
        </div>
        <div class="create-match-body__form">
            <form id="com_form" class="form-game" method="post" action="{{route('dashboard.competitions.store')}}">
                @CSRF
                <div class="form-section-one">
                    <div class="form-section-one__top">
                        <label id="form-match__name-label" for="form-match__name">نام مسابقه
                            <input id="form-match__name" value="{{old('title')}}" name="title" type="text">
                        </label>


                        <label id="form-match__address-label" for="form-match__address">آدرس
                            <div style="height: 52px;" class="form-match__address-container">
                                <div class="slug-available"></div>
                                <input id="form-match__address" value="{{old('slug')}}" name="slug" type="text">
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
                        <textarea name="description" id="create-match-tinymce">{{old('description')}}</textarea>
                    </div>

                    <div class="form-section-one__bottom">
                        <label id="create-match__textarea-label" for="create-rules-tinymce">قوانین مسابقه</label>
                        <textarea name="rules" id="create-rules-tinymce">{{old('rules')}}</textarea>
                    </div>


                </div>


                {!! $ExtraData !!}


                <input type="hidden" name="game_type" value="{{$type_id}}">


                <div class="form-section-two">
                    <div class="form-section-two__header">
                        <span class="form-section-two__header-number">2</span>
                        <span class="form-section-two__header-text">اطلاعات بازی</span>
                        <hr>
                    </div>

                    <div class="form-section-two__body">
                        <label for="form-game__name-input" class="form-game__name-input">بازی مورد نظر
                            <select name="game_id" id="form-game__name-input">
                                <option value="" disabled selected>بازی را انتخاب کنید</option>
                                @foreach($games as $game)
                                    <option value="{{$game->id}}" {{old('game_id') == $game->id?'selected':''}}>{{$game->name('en')}}</option>
                                @endforeach
                            </select>
                        </label>
                        <label for="form-game__platform-input" class="platforms1">پلتفرم ها
                            <select name="platforms[]" id="form-game__platform-input" multiple>
                                <option value="" disabled>پلتفرم را انتخاب کنید</option>
                            </select>
                        </label>


                        <label for="form-game__entry-input">هزینه شرکت در مسابقه (بر حسب تومان)
                            <input id="form-game__entry-input" type="number"
                                   data-max="{{$maxEntryPrice}}"
                                   step="1000" class="input-text"
                                   name="entry_price" value="{{old('entry_price')}}"
                                   placeholder="ورودی رایگان در صورت خالی گذاشتن">
                            <div class="custom-checkbox">
                                <div class="alert alert-primary" role="alert">
                                    در صورت نیاز به تغییر هزینه شرکت در مسابقه پس از ثبت بازی ، نیاز است از طریق تیکت اطلاع دهید
                                </div>
                            </div>
                        </label>





                        <label for="form-game__time-input">زمان شروع
                            <div class="form-game__time">
                                <input id="form-game__time-input"
                                       value="{{is_null(old('start_at'))?convert2persian(verta()->format('H:i Y/n/j')):convert2persian(old('start_at'))}}"
                                       type="text" placeholder="یک زمان برای شروع مسابقه انتخاب کنید.">
                                <input type="hidden" class="startAtAlt" name="start_at">
                                <span id="span1"></span>
                                <span id="form-game__time-icon" class="icon-calendar"></span>
                            </div>
                        </label>
                        <label for="form-game__platform-input" class="platforms2">پلتفرم ها
                            <select name="platforms[]" id="form-game__platform-input" multiple>
                                <option value="" disabled>پلتفرم را انتخاب کنید</option>
                            </select>
                        </label>
                    </div>
                </div>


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
                                                <button class="addAward"
                                                        data-max="{{$maxAwards}}"
                                                        data-maxtotal="{{$MaxTotalAwards}}"
                                                        onclick="addAward()"
                                                        type="button">
                                                    <span class="icon-plus"></span>
                                                </button>
                                                کلیک کنید (بر حسب تومان)
                                                <div class="awards-description">
                                                    <em>مبالغ جایزه از موجودی حساب شما کم میشود</em>
                                                    @if(!$user->is_VIP)
                                                        <em>حداکثر مجموع جوایز برابراست با  {{number_format($MaxTotalAwards)}}</em>
                                                    @endif
                                                    <em>در صورت خالی گذاشتن فیلد جایزه ای برای فرد درنظر گرفته نمیشود</em>
                                                </div>

                                            </span>
                            </div>
                        </div>
                        <div class="custom-checkbox">
                            <div class="alert alert-primary" role="alert">
                                در صورت نیاز به تغییر جایزه پس از ثبت بازی ، نیاز است از طریق تیکت اطلاع دهید
                            </div>
                        </div>

                        <div class="awards">
                            @foreach((array)old('awards') as $index => $award)
                                <label>جایزه نفر {{number2string($index+1)}}
                                    <input class="input-text awards-input" name="awards[{{$index}}]" value="{{$award}}"
                                           type="number" step="1000">
                                </label>
                            @endforeach
                        </div>
                        <div class="tournament-checkboxes">
                            <div class="custom-checkbox">
                                <input name="hasRetryChances" value="1" id="c4" data-max="{{$maxChances}}"
                                       {{(bool)old('hasRetryChances')?'checked' :''}} type="checkbox">
                                <label for="c4">شرکت کنندگان امکان خرید سهمیه داشته باشند</label>
                            </div>
                            <div class="chances_container">
                                <div class="chances-notice">
                                    <span class="alert-icon icon-alert-circle"></span>
                                    <div>
                                                        <span>
                                                            در صورتی که قصد قرار گرفتن سهمیه دارید روی
                                                            <button class="addChance" onclick="addChance()"
                                                                    type="button">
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
                                    @foreach((array)old('retryChances') as $index => $chance)
                                        <label>هزینه {{$index+1}} تلاش مجدد
                                            <input class="input-text chances-input" name="retryChances[{{$index}}]"
                                                   value="{{$chance}}" type="number" step="1000">
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            @include('frontend.dashboard.layouts.restrictions')

                            @include('frontend.dashboard.layouts.location')



                            @include('frontend.dashboard.layouts.checkBoxSections')



                            <div class="custom-checkbox">
                                <input name="Acceptrules" value="1" id="c1"
                                       {{old('Acceptrules') == 'on'?'checked':''}} type="checkbox">
                                <label for="c1"><a href="{{route('rules')}}">قوانین</a> را مطالعه کردم و میپذیرم</label>
                            </div>


                        </div>
                    </div>

                    <div class="form-section-two__footer">
                        <input id="set_draft_type" type="hidden" class="startAtAlt" name="publish" value="1">

                        <button style="min-width: 250px;" class="submit-button" type="submit">ذخیره و ادامه تنظیمات
                        </button>
                        <button id="set_draft" class="info submit-button">پیش نویس</button>
                    </div>
                </div>

            </form>
        </div>
    </div>
@endsection


@section('script')

    @include('frontend.dashboard.Js.tournament_validations')

    @include('frontend.dashboard.Js.tournament_CheckAwards')


    <script>



        function addChance() {
            const maxChances = $("input[name=hasRetryChances]").data('max');

            let chances = $(`.chances`);
            let chanceCounter = chances.children().length;
            if (chanceCounter + 1 <= maxChances) {
                chances.append(`<label>هزینه ${chanceCounter + 1} تلاش مجدد
                   <input class="input-text chances-input" name="retryChances[${chanceCounter}]" type="number" step="1000">
               </label>`);
            } else {
                Swal.fire({
                    icon: 'info',
                    text: `امکان افزودن بیشتر از ${maxChances} آیتم وجود ندارد`
                });
            }
        }

        function num2str(num) {
            const strings = ['صفرم', 'اول', 'دوم', 'سوم', 'چهارم', 'پنجم', 'ششم', 'هفتم', 'هشتم', 'نهم', 'دهم', 'یازدهم', 'دوازدهم', 'سیزدهم', 'چهاردهم', 'پانزدهم', 'شانزدهم', 'هفدهم', 'هجدهم', 'نوزدهم', 'بیستم'];
            return strings[num];
        }


        $(document).ready(function () {
            //datepicker for create match
            $(".form-game__time #form-game__time-input").pDatepicker({
                "format": "HH:MM YYYY/MM/DD",
                formatter: function (unix) {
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
                navigator: {
                    scroll: {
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

            if ($(`select[name=game_id]`).val() !== '') {
                getConsoles();
            }
            if ($('input[name=hasRetryChances]').is(':checked')) {
                $('.chances_container').show(200);
            }
            if ($('select[name=game_id]').val() !== "") {
                getConsoles();
            }


            $(document).on("click", '#set_draft', function (e) {
                e.preventDefault();
                $('#set_draft_type').val("0");
                $("form#com_form").submit();

            });


        });


        $("#copy-address-button").click(function (e) {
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


        let typingTimer;
        let doneTypingInterval = 1000;
        const slugInput = `#form-match__address`;
        const availableMessage = `.slug-available`;

        $(document).on('keyup', slugInput, function () {
            $(availableMessage).html('<span class="form-match__address-icon icon-reload2"></span><span class="form-match__address-message">در حال بررسی ...</span>');
            clearTimeout(typingTimer);
            typingTimer = setTimeout(function () {
                if ($(slugInput).val() !== '') {
                    $.ajax({
                        url: `{{route('dashboard.competitions.ajaxForm')}}`,
                        type: "GET",
                        data: {
                            action: 'check_slug',
                            slug: $(slugInput).val(),
                        },
                        success: function (response) {
                            $(slugInput).val(response.slug);
                            if (response.ok) {
                                $(availableMessage).html('<span class="form-match__address-icon icon-check"></span><span class="form-match__address-message">تبریک ، آدرس باز است.</span>');
                            } else {
                                $(availableMessage).html('<span class="form-match__address-icon  icon-alert-tiangle"></span><span class="form-match__address-message">آدرس تکراری است.</span>');
                            }
                        }
                    });
                } else {
                    $(availableMessage).html('');
                }
            }, doneTypingInterval);
        }).on('keydown', slugInput, function () {
            clearTimeout(typingTimer);
        });



        $(document).on('change', 'select[name=game_id]', function () {
            getConsoles();
        });

        function getConsoles() {
            $.ajax({
                url: `{{route('dashboard.competitions.ajaxForm')}}`,
                type: "GET",
                data: {
                    action: 'consoles',
                    game_id: $(`select[name=game_id]`).val()
                },
                success: function (response) {
                    let consolesElem = $(`#form-game__platform-input`);
                    consolesElem[0].selectize.setValue("");
                    consolesElem[0].selectize.clearOptions();
                    if (response.ok) {
                        response.consoles.forEach(function (console) {
                            consolesElem[0].selectize.addOption({value: console.id, text: console.name});
                            // consolesElem[0].selectize.addItem(console.id);
                        });
                    }
                },
                error: function (xhr) {
                    showError(xhr.status);
                }
            });
        }




        $('input[name=hasRetryChances]').on('change', function () {
            $('.chances_container').toggle(200);
        });
    </script>


@endsection

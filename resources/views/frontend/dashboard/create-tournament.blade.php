@extends('frontend.dashboard.layouts.master')
@section('title','ایجاد مسابقه جدید')
@section('head')
    <link rel="stylesheet" href="https://cdn.map.ir/web-sdk/1.4.2/css/mapp.min.css">
    <link rel="stylesheet" href="https://cdn.map.ir/web-sdk/1.4.2/css/fa/style.css">

    <style>
        .swal2-popup {
            width: 40em;
        }
        .swal2-preview-container {
            max-height: 400px;
            overflow-y: auto;
            direction: rtl;
        }
        .swal2-confirm{
            background-color: #28a745 !important;
        }
        .swal2-preview-grid {
            display: grid;
            grid-template-columns: 150px 1fr;
            gap: 10px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: #f9f9f9;
        }
        .swal2-content{
            margin-top: 1rem;
        }
        .swal2-preview-label {
            font-weight: bold;
            text-align: right;
            padding: 5px;
            border-bottom: 1px solid #eee;
        }
        .swal2-preview-value {
            text-align: left;
            padding: 5px;
            border-bottom: 1px solid #eee;
        }
        .swal2-preview-value ul {
            margin: 0;
            padding-right: 20px;
            list-style: disc;
        }
        .swal2-preview-value ul li {
            margin: 5px 0;
        }
    </style>
@endsection
@section('content')

    <div class="create-match-body">
        <div class="create-match-body__header">
            <h4 class="create-match-body__header-text"> ساخت مسابقه {{$type_of_tournament_name}}</h4>
            <hr>
        </div>
        <!-- Progress Bar -->
        <div class="progress-container">
            <div class="progress-bar">
                <div class="progress" style="width: 25%;"></div>
            </div>
        </div>

        <div class="create-match-body__form">
            @if($errors->any())
                <div class="create-match-errors">
                    <h6>ایجاد مسابقه انجام نشد:</h6>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <form id="com_form" class="form-game" method="post" action="{{route('dashboard.competitions.store')}}" novalidate>
                @CSRF
                <div class="step active mb-3" data-step="1">
                    <div class="step-title">
                        <h5>مرحله ۱: اطلاعات مسابقه</h5>
                        <hr style="flex-grow: 1;">
                    </div>
                    <div class="form-section-one">

                        <div class="form-section-one__top">
                            <label id="form-match__name-label" for="form-match__name">
                            <span>
                                                            نام مسابقه

                                <span style="color:red">*</span>
                            </span>


                                <input required id="form-match__name" value="{{old('title')}}" name="title" type="text">
                            </label>

                            @if(request('fake') != 'yes')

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
                            @endif
                        </div>

                        <div class="form-section-one__bottom">
                            <label id="create-match__textarea-label" for="create-match-tinymce">

                                توضیحات مسابقه
                                <span style="color:red">*</span>


                            </label>
                            <textarea required name="description" id="create-match-tinymce">{{old('description')}}</textarea>
                        </div>

                        <div class="form-section-one__bottom mt-5">
                            <label id="create-match__textarea-label" for="create-rules-tinymce">

                                قوانین مسابقه
                                <span class="text-warning"> (در صورت خالی گذاشتن، از قوانین پیش فرض سایت استفاده می‌شود.) </span>
                            </label>
                            <textarea name="rules" id="create-rules-tinymce">{{old('rules')}}</textarea>
                        </div>
                        {!! $ExtraData !!}


                    </div>
                    <div class="step-navigation">
                        <button type="button" class="next-step">بعدی</button>
                    </div>
                </div>




                <input type="hidden" name="game_type" value="{{$type_id}}">

                <div class="step" data-step="2">
                    <div class="step-title">

                        <h5>مرحله ۲: اطلاعات بازی</h5>
                    </div>
                    <div class="form-section-two">

                        {{--{!! $ExtraData !!}--}}
                        {{--<div class="form-section-two__header">--}}
                        {{--<span class="form-section-two__header-number">2</span>--}}
                        {{--<span class="form-section-two__header-text">اطلاعات بازی</span>--}}
                        {{--<hr>--}}
                        {{--</div>--}}

                        <div class="form-section-two__body">
                            <label style="order:1" for="form-game__name-input" class="form-game__name-input">بازی مورد نظر <span style="color:red">*</span>
                                <select name="game_id" id="form-game__name-input" required>
                                    <option value="" disabled selected>بازی را انتخاب کنید</option>
                                    @foreach($games as $game)
                                        <option value="{{$game->id}}" {{old('game_id') == $game->id?'selected':''}}>{{$game->name('en')}}</option>
                                    @endforeach
                                </select>
                            </label>

                            @if(request('fake') != 'yes')

                                <label  style="order:2" for="form-game__entry-input">هزینه شرکت در مسابقه (بر حسب تومان)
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
                            @endif




                            <label  style="order:3" for="form-game__time-input">زمان شروع <span style="color:red">*</span>
                                <div class="form-game__time">
                                    <input id="form-game__time-input" required
                                           value="{{is_null(old('start_at'))?convert2persian(verta()->format('H:i Y/n/j')):convert2persian(old('start_at'))}}"
                                           type="text" placeholder="یک زمان برای شروع مسابقه انتخاب کنید.">
                                    <input type="hidden" class="startAtAlt" name="start_at">
                                    <span id="span1"></span>
                                    <span id="form-game__time-icon" class="icon-calendar"></span>
                                </div>
                            </label>
                            @if(request('fake') != 'yes')

                                <label  style="order:3" for="form-game__time-deadline">مهلت ثبت نام
                                    <div class="form-game__time">
                                        <input id="form-game__time-deadline"
                                               value="{{is_null(old('registration_deadline'))?convert2persian(verta()->format('H:i Y/n/j')):convert2persian(old('registration_deadline'))}}"
                                               type="text" placeholder="یک زمان برای مهلت ثبت نام انتخاب کنید.">
                                        <input type="hidden" class="registrationDeadlineAlt" name="registration_deadline">
                                        <span id="span1"></span>
                                        <span id="form-game__time-icon" class="icon-calendar"></span>
                                    </div>
                                </label>
                            @endif
                            <label  style="order:4" for="form-game__platform-input" class="platforms">پلتفرم ها
                                <select name="platforms[]" id="form-game__platform-input" multiple>
                                    <option value="" disabled>پلتفرم را انتخاب کنید</option>
                                </select>
                            </label>
                        </div>
                    </div>
                    <div class="step-navigation">
                        <button type="button" class="next-step">بعدی</button>
                        <button type="button" class="prev-step">قبلی</button>
                    </div>
                </div>
                <input id="set_draft_type" type="hidden" class="startAtAlt" name="publish" value="1">
                @if(request('fake') != 'yes')

                    <div class="step" data-step="3">
                        <div class="step-title">

                            <h5>مرحله ۳: تعیین جوایز</h5>
                        </div>
                        <div class="form-section-two">
                            {{--<div class="form-section-two__header">--}}
                            {{--<span class="form-section-two__header-number">3</span>--}}
                            {{--<span class="form-section-two__header-text">تعیین جوایز</span>--}}
                            {{--<hr>--}}
                            {{--</div>--}}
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




                                </div>
                            </div>

                            <div class="step-navigation">
                                <button type="button" class="next-step">بعدی</button>
                                <button id="set_draft" class="info submit-button">پیش‌نویس</button>
                                <button type="button" class="prev-step">قبلی</button>
                            </div>
                        </div>
                    </div>
                @endif
                <div class="step" data-step="{{request('fake') != 'yes' ? 4 : 3}}">
                    <div class="form-section-two__body">

                        <div class="tournament-checkboxes">
                            <div class="step-title">

                                <h5>مرحله{{request('fake') != 'yes' ? '۴' : '۳'}}: محدودیت‌ها، مکان و قوانین</h5>
                            </div>
                            @include('frontend.dashboard.layouts.restrictions')

                            @include('frontend.dashboard.layouts.location')


                            @include('frontend.dashboard.layouts.checkBoxSections')
                            <input name="is_fake" value="{{request('fake') == 'yes' ? 1 : 0}}" id="is_fake"
                                   type="hidden">

                            <div class="custom-checkbox">
                                <input name="Acceptrules" value="1" id="c1"
                                       {{old('Acceptrules') == 'on'?'checked':''}} type="checkbox">
                                <label for="c1"><a href="{{route('rules')}}">قوانین</a> را مطالعه کردم و میپذیرم</label>
                            </div>
                            @if(request('fake') != 'yes')

                                <div class="my-3 text-danger d-flex">
                                    <h6 style="margin: 0 0.25rem;">میزان کارمزد ایجاد مسابقه برای جایزه و ...:</h6>
                                    <h6 style="margin: 0 0.25rem;" id="commission">

                                    </h6>
                                    <h6 style="margin: 0 0.25rem;">

                                        تومان

                                    </h6>
                                </div>
                            @endif
                            <div class="step-navigation">
                                <button id="submit-button" class="submit-button bg-success" type="submit">ذخیره و انتشار مسابقه</button>
                                <button id="set_draft" class="info submit-button">پیش‌نویس</button>
                                <button type="button" class="prev-step">قبلی</button>
                            </div>
                        </div>
                    </div>
                </div>

            </form>
        </div>
    </div>
@endsection


@section('script')

    @include('frontend.dashboard.Js.tournament_validations')

    @include('frontend.dashboard.Js.tournament_CheckAwards')
    <script src="https://momentjs.com/downloads/moment-with-locales.js"></script>

    <script>
        // Helper function to strip HTML tags
        function stripHtml(html) {
            const tmp = document.createElement('div');
            tmp.innerHTML = html;
            return tmp.textContent || tmp.innerText || '';
        }

        // Helper function to get human-readable field name
        function getFieldLabel(name) {
            const labels = {
                title: 'نام مسابقه',
                slug: 'آدرس',
                capacity: 'ظرفیت',
                game_id: 'بازی مورد نظر',
                entry_price: 'هزینه شرکت (تومان)',
                start_at: 'زمان شروع',
                platforms: 'پلتفرم‌ها',
                awards: 'جوایز',
                have_restrictions: 'محدودیت دارد؟',
                hasRetryChances: 'امکان تلاش مجدد',
                retryChances: 'هزینه‌های تلاش مجدد',
                restric_province: 'استان شرکت کننده',
                restric_city: 'شهر شرکت کننده',
                min_age: 'سن شرکت کننده از',
                max_age: 'سن شرکت کننده تا',
                ranking_from: 'رنک شرکت کننده از',
                ranking_to: 'رنک شرکت کننده تا',
                is_presence: 'حضوری است؟',
                address: 'آدرس',
                province: 'استان',
                city: 'شهر',
                Acceptrules: 'پذیرش قوانین',
                want_send_sms: ' مایل به ارسال پیامک',
                is_private: 'خصوصی است؟',
                gender: 'جنسیت شرکت کننده',
                priority: 'اولویت',
                count_of_group: 'تعداد گروه ها',
                count_of_each_group_members: 'تعداد شرکت کننده هر گروه',
                count_of_each_group_goNext: 'تعداد صعود کننده به مرحله حذفی هر گروه'

            };
            return labels[name] || name;
        }
        // Helper function to format numbers (e.g., add commas)
        function number_format(number) {
            return Number(number).toLocaleString('fa-IR');
        }

        // Collect and format form data for preview
        function getFormPreview() {

            const formData = $('#com_form').serializeArray();
            let previewHtml = '<div class="swal2-preview-container"><div class="swal2-preview-grid">';
            hasRestrictions = false;
            // let previewHtml = '<ul style="text-align: right; direction: rtl;">';
            const processedFields = {};

            // Get Selectize instances for game_id and platforms
            const gameSelectize = $('#form-game__name-input')[0]?.selectize;
            const platformsSelectize = $('#form-game__platform-input')[0]?.selectize;
            // Collect platforms from Selectize
            if (platformsSelectize) {
                const selectedValues = platformsSelectize.getValue() || [];
                processedFields['platforms'] = selectedValues.map(value => {
                    return platformsSelectize.options[value]?.text || value;
                }).filter(text => text && text !== '');
            } else {
                processedFields['platforms'] = [];
            }
            formData.forEach(field => {
                let value = field.value;
                let displayValue = value;
                if (field.name === 'is_presence') {
                    is_presence = value === '1';
                    displayValue = is_presence ? 'بله' : 'خیر';
                } else if (field.name === 'want_send_sms' || field.name === 'is_private') {
                    displayValue = value=== '1' ? 'بله' : 'خیر';

                }
                else if (field.name === 'have_restrictions') {
                    hasRestrictions = value === '1';
                    displayValue = hasRestrictions ? 'بله' : 'خیر';
                } else if (field.name === 'game_id' && gameSelectize) {
                    displayValue = gameSelectize.getOption(value)?.text() || 'انتخاب نشده';
                }
                // else if (field.name === 'platforms' && platformsSelectize) {
                //     if (!processedFields['platforms']) {
                //         processedFields['platforms'] = [];
                //     }
                //     const platformText = platformsSelectize.getOption(value)?.text();
                //     if (platformText) {
                //         processedFields['platforms'].push(platformText);
                //     }
                //     return;
                // }
                else if (field.name.startsWith('awards[')) {
                    if (!processedFields['awards']) {
                        processedFields['awards'] = [];
                    }
                    const index = parseInt(field.name.match(/\d+/)[0]) + 1;
                    processedFields['awards'].push(`نفر ${num2str(index)}: ${value ? number_format(value) + ' تومان' : 'ندارد'}`);
                    return;
                } else if (field.name.startsWith('retryChances[')) {
                    if (!processedFields['retryChances']) {
                        processedFields['retryChances'] = [];
                    }
                    const index = parseInt(field.name.match(/\d+/)[0]) + 1;
                    processedFields['retryChances'].push(`تلاش ${index}: ${value ? number_format(value) + ' تومان' : 'ندارد'}`);
                    return;
                } else if (field.name === 'priority') {
                    displayValue = value === 'goal_difference' ? 'تفاضل گل' : 'بازی رو در رو'
                }
                else if (field.name === 'hasRetryChances') {
                    displayValue = value === '1' ? 'فعال' : 'غیرفعال';
                } else if (field.name === 'Acceptrules') {
                    displayValue = value === '1' ? 'پذیرفته شده' : 'پذیرفته نشده';
                } else if (field.name === 'entry_price') {
                    displayValue = value ? number_format(value) + ' تومان' : 'رایگان';
                }             else if (field.name === 'gender') {
                    switch(value){
                        case '0':
                            displayValue = 'همه';
                        case '1':
                            displayValue = 'مرد';
                        case '2':
                            displayValue = 'زن'
                    }
                }
                else if (field.name === 'start_at') {
                    displayValue = $('.form-game__time #form-game__time-input').val() || 'ندارد';
                } else if (['restric_province', 'restric_city', 'min_age', 'max_age', 'ranking_from', 'ranking_to'].includes(field.name)) {
                    displayValue = value || 'ندارد';
                }

                if (!processedFields[field.name]) {
                    processedFields[field.name] = displayValue || 'ندارد';
                }
            });


            // Add fields to preview, only include restriction fields if have_restrictions is active
            const fieldsToShow = [
                'title', 'slug', 'game_id', 'entry_price', 'start_at', 'platforms', 'awards',
                'have_restrictions','is_presence','want_send_sms','is_private'
            ];
            game_type = $(`input[name=game_type]`).val();
            if (game_type == '2'){
                fieldsToShow.push('priority')
            }
            else if (game_type == '3'){
                fieldsToShow.push('priority','count_of_group','count_of_each_group_members','count_of_each_group_goNext')
            }
            if (hasRestrictions) {
                fieldsToShow.push('restric_province', 'restric_city', 'min_age', 'max_age', 'ranking_from', 'ranking_to','gender');
            }
            if(is_presence){
                fieldsToShow.push('province', 'city', 'address');

            }
            fieldsToShow.push('hasRetryChances', 'retryChances', 'Acceptrules');

            fieldsToShow.forEach(name => {
                if (processedFields[name]) {
                    previewHtml += `<div class="swal2-preview-label">${getFieldLabel(name)}</div>`;
                    if (name === 'platforms') {
                        previewHtml += `<div class="swal2-preview-value">${processedFields[name].length > 0 ? processedFields[name].join(', ') : 'ندارد'}</div>`;
                    } else if (name === 'awards' || name === 'retryChances') {
                        previewHtml += `<div class="swal2-preview-value"><ul>${processedFields[name].length > 0 ? '<li>' + processedFields[name].join('</li><li>') + '</li>' : 'ندارد'}</ul></div>`;
                    } else {
                        previewHtml += `<div class="swal2-preview-value">${processedFields[name]}</div>`;
                    }
                }
            });

            previewHtml += '</div></div><p style="margin-top: 2rem;font-weight: bold;">در صورت تایید، برخی از موارد قابل ویرایش نیستند.  لطفا تمامی ورودی ها را با دقت بررسی کنید.</p>';
            return previewHtml;
        }


        function addChance() {
            const maxChances = $("input[name=hasRetryChances]").data('max');

            let chances = $(`.chances`);
            let chanceCounter = chances.children().length;
            if (chanceCounter + 1 <= maxChances) {
                chances.append(`<label>هزینه ${chanceCounter + 1} تلاش مجدد
                   <input class="input-text chances-input" name="retryChances[${chanceCounter}]" type="number" step="1000">
               </label>`);
            } else {
                showDashToast('info', `امکان افزودن بیشتر از ${maxChances} آیتم وجود ندارد`);
            }
        }

        function num2str(num) {
            const strings = ['صفرم', 'اول', 'دوم', 'سوم', 'چهارم', 'پنجم', 'ششم', 'هفتم', 'هشتم', 'نهم', 'دهم', 'یازدهم', 'دوازدهم', 'سیزدهم', 'چهاردهم', 'پانزدهم', 'شانزدهم', 'هفدهم', 'هجدهم', 'نوزدهم', 'بیستم'];
            return strings[num];
        }

        $(document).ready(function () {
            // Multiply the input value by the Blade variable
            let total = $('input[name=capacity]').val() * {{ $commission }};
            count = 0;
            // Update the element with id="commission"
            $('#commission').text(total);
            //datepicker for create match
                    @if(request('fake') != 'yes')

            let datepicker = $(".form-game__time #form-game__time-deadline").pDatepicker({
                    format: "HH:mm YYYY/MM/DD",
                    calendarType: 'gregorian',

                    formatter: function (unix) {
                        $('.form-game__time input.registrationDeadlineAlt').val(parseInt(unix / 1000));
                        let self = this;
                        let pdate = new persianDate(unix);
                        pdate.formatPersian = true;
                        let formatted = pdate.format(self.format);
                        return formatted;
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
                    autoClose: true,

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
            $('.pwt-btn-calendar')[count].click();
            count+=1;
            @endif
            //datepicker for create match
            let datepicker2 = $(".form-game__time #form-game__time-input").pDatepicker({
                format: "HH:mm YYYY/MM/DD",
                calendarType: 'gregorian',

                formatter: function (unix) {
                    $('.form-game__time input.startAtAlt').val(parseInt(unix / 1000));
                    let self = this;
                    let pdate = new persianDate(unix);
                    pdate.formatPersian = true;
                    let formatted = pdate.format(self.format);
                    return formatted;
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
                autoClose: true,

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
            $('.pwt-btn-calendar')[count].click();



            if ($(`select[name=game_id]`).val() !== '') {
                getConsoles();
            }
            if ($('input[name=hasRetryChances]').is(':checked')) {
                $('.chances_container').show(200);
            }
            if ($('select[name=game_id]').val() !== "") {
                getConsoles();
            }

            $(document).on("click", '#submit-button', function (e) {
                e.preventDefault();
                $('#set_draft_type').val("1");

                showDashConfirm({
                    title: 'در صورت تایید بعضی از موارد قابل ویرایش نیستند. لطفا تمامی ورودی‌ها را با دقت بررسی کنید.',
                    confirmText: 'تأیید',
                    cancelText: 'ویرایش',
                    danger: false,
                }).then((confirmed) => {
                    if (confirmed) {
                        $("form#com_form").submit();
                    }
                });
            });
            $(document).on("click", '#set_draft', function (e) {
                e.preventDefault();
                $('#set_draft_type').val("0");
                showDashConfirm({
                    title: 'در صورت تایید بعضی از موارد قابل ویرایش نیستند. لطفا تمامی ورودی‌ها را با دقت بررسی کنید.',
                    confirmText: 'تأیید',
                    cancelText: 'ویرایش',
                    danger: false,
                }).then((confirmed) => {
                    if (confirmed) {
                        $("form#com_form").submit();

                    }
                });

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

        $(document).on('change', 'input[name=capacity]', function () {
            // Multiply the input value by the Blade variable
            let total = $(this).val() * {{ $commission }};

            // Update the element with id="commission"
            $('#commission').text(total);
        });
        if($('input[name=count_of_group]')){
            $(document).on('change','input[name=count_of_group], input[name=count_of_each_group_members]', function () {
                // Get values from the inputs
                let countOfGroup = $('input[name=count_of_group]').val() || 0;
                let countOfEachGroupMembers = $('input[name=count_of_each_group_members]').val() || 0;

                // Example: multiply capacity by commission
                let total = countOfGroup * countOfEachGroupMembers * {{ $commission }};

                // Or if you want to use the group counts:
                // let total = countOfGroup * countOfEachGroupMembers * {{ $commission }};

                // Update the result
                $('#commission').text(total);
            });
        }
        else{
            $(document).on('change', 'input[name=capacity]', function () {
                // Multiply the input value by the Blade variable
                let total = $(this).val() * {{ $commission }};

                // Update the element with id="commission"
                $('#commission').text(total);
            });

        }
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

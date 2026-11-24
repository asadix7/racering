@extends('frontend.dashboard.layouts.master')
@section('title','ایجاد مسابقه جدید')
@section('head')
    <link rel="stylesheet" href="{{ asset('assets/vendor/mapir') }}/css/mapp.min.css">
    <link rel="stylesheet" href="{{ asset('assets/vendor/mapir') }}/css/fa/style.css">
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
            <h4 class="create-match-body__header-text">ساخت مسابقه</h4>
            <hr>
        </div>
        <!-- Progress Bar -->
        <div class="progress-container">
            <div class="progress-bar">
                <div class="progress" style="width: 25%;"></div>
            </div>
        </div>
        <div class="create-match-body__form">
            <form  id="com_form" class="form-game" method="post" action="{{route('dashboard.competitions.store')}}">
                @CSRF
                <div class="step active mb-3" data-step="1">
                    <div class="step-title">
                        <h5>مرحله ۱: اطلاعات مسابقه</h5>
                        <hr style="flex-grow: 1;">
                    </div>
                <div class="form-section-one">
                    <div class="form-section-one__top">
                        <label id="form-match__name-label" for="form-match__name">                            <span>
                                                            نام مسابقه

                                <span style="color:red">*</span>
                            </span>
                            <input required id="form-match__name" value="{{old('title',$competition->title)}}" name="title" type="text">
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
                        <label id="create-match__textarea-label" for="create-match-tinymce">
                            توضیحات مسابقه
                            <span style="color:red">*</span>

                        </label>
                        <textarea required name="description" id="create-match-tinymce">{{old('description',$competition->content)}}</textarea>
                    </div>
                    <div class="form-section-one__bottom mt-5">
                        <label id="create-match__textarea-label" for="create-rules-tinymce">

                            قوانین مسابقه
                            <span class="text-warning"> (در صورت خالی گذاشتن، از قوانین پیش فرض سایت استفاده می‌شود.) </span>
                        </label>
                        <textarea name="rules" id="create-rules-tinymce">{{old('rules',$competition->rules())}}</textarea>
                    </div>
                    {!! $ExtraData !!}

                </div>

                <div class="step-navigation">

                    <button type="button" class="next-step">بعدی</button>
                    @if($competition->canCancelAction())
                        <button type="button" data-action="cancel" style=" "
                                onclick="actions(this)"
                                class="bg-danger" {{$competition->isCanceled() ?'disabled':''}}>لغو مسابقه
                        </button>
                    @endif
                </div>
        </div>
                {{--<input type="hidden" name="game_type" value="{{$type_id}}">--}}
                <!-- Step 2: Game Details -->

                <div class="step" data-step="2">
                    <div class="step-title">

                        <h5>مرحله ۲: اطلاعات بازی</h5>
                    </div>
                <div class="form-section-two">
                    {{--<div class="form-section-two__header">--}}
                        {{--<span class="form-section-two__header-number">2</span>--}}
                        {{--<span class="form-section-two__header-text">اطلاعات بازی</span>--}}
                        {{--<hr>--}}
                    {{--</div>--}}
                    <div class="form-section-two__body">
                        <label for="form-game__name-input">بازی مورد نظر <span style="color:red">*</span>
                            <select name="game_id" id="form-game__name-input" required>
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
                        <label for="form-game__entry-input">هزینه شرکت در مسابقه (بر حسب تومان)
                            <input id="form-game__entry-input" type="number" step="1000" class="input-text" name="entry_price" value="{{old('entry_price',$competition->entry_price)}}" placeholder="ورودی رایگان در صورت خالی گذاشتن">
                        </label>
                        <label for="form-game__time-input">زمان شروع <span style="color:red">*</span>
                            <div class="form-game__time">
                                <input id="form-game__time-input" type="text" placeholder="یک زمان برای شروع مسابقه انتخاب کنید.">
                                <input type="hidden" class="startAtAlt" name="start_at" value="{{old('start_at',$competition->timestamp())}}">
                                <span id="span1"></span>
                                <span id="form-game__time-icon" class="icon-calendar"></span>
                            </div>
                        </label>
                        <label  style="order:3" for="form-game__time-deadline">مهلت ثبت نام
                            <div class="form-game__time">
                                <input id="form-game__time-deadline"
                                       value="{{is_null(old('registration_deadline'))?convert2persian(verta()->format('H:i Y/n/j')):convert2persian(old('registration_deadline'))}}"
                                       type="text" placeholder="یک زمان برای مهلت ثبت نام انتخاب کنید.">
                                <input type="hidden" class="registrationDeadlineAlt" name="registration_deadline" value="{{old('start_at',verta($competition->registration_deadline)->timestamp)}}">
                                <span id="span1"></span>
                                <span id="form-game__time-icon" class="icon-calendar"></span>
                            </div>
                        </label>
                        <label>
                            پلتفرم ها
                            <select id="form-game__platform-input" name="platforms[]" multiple>
                                <option value="" disabled selected>پلتفرم را انتخاب کنید</option>
                                @foreach($competition->game()->consoles()->get() as $console)



                                    <option  value="{{$console->id}}"
                                             @if( in_array($console->id, $competition->consoles()->get()->pluck('id')->toArray()))
                                             selected
                                            @endif
                                    >{{$console->name('en')}}</option>
                                @endforeach

                            </select>
                        </label>
                    </div>
                </div>
                    <div class="step-navigation">
                        <button type="button" class="next-step">بعدی</button>
                        @if($competition->canCancelAction())
                            <button type="button" data-action="cancel" style=" "
                                    onclick="actions(this)"
                                    class="bg-danger" {{$competition->isCanceled() ?'disabled':''}}>لغو مسابقه
                            </button>
                        @endif
                        <button type="button" class="prev-step">قبلی</button>
                    </div>
                </div>

                <input id="set_draft_type" type="hidden" class="startAtAlt" name="publish" value="1">
                <!-- Step 3: Awards and Retry Chances -->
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
                        </div>
                    </div>
                    <div class="step-navigation">
                        <button type="button" class="next-step">بعدی</button>
                        @if($competition->canCancelAction())
                            <button type="button" data-action="cancel" style=" "
                                    onclick="actions(this)"
                                    class="bg-danger" {{$competition->isCanceled() ?'disabled':''}}>لغو مسابقه
                            </button>
                        @endif
                        <button type="button" class="prev-step">قبلی</button>
                    </div>
                </div>
                </div>
                <!-- Step 4: Restrictions, Location, and Rules -->
                <div class="step" data-step="4">
                    <div class="form-section-two__body">

                        <div class="tournament-checkboxes">
                            <div class="step-title">

                                <h5>مرحله ۴: محدودیت‌ها، مکان و قوانین</h5>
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
                                        <input type="hidden" name="longitude" value="{{old('longitude',$longitude ?? '')}}">
                                        <p style="font-weight: bold;
  font-size: 14px;" class="text-secondary">برای انتخاب لوکیشن دقیق محل برگزاری میتوانید در دسکتاپ از دکمه های ترکیبی Ctrl+اسکرول موس و در موبایل و تبلت از زوم دو انگشتی استفاده کنید. و در انتها
                                            روی محل مورد نظر کلیک کنید.</p>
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

                            <div class="step-navigation">
                                <button id="submit-button" style="min-width: 250px;" class="submit-button bg-success" type="submit">انتشار</button>
                                @if($competition->canCancelAction())
                                    <button type="button" data-action="cancel" style=" "
                                            onclick="actions(this)"
                                            class="bg-danger" {{$competition->isCanceled() ?'disabled':''}}>لغو مسابقه
                                    </button>
                                @endif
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
    <script type="text/javascript" src="{{ asset('assets/vendor/mapir') }}/js/mapp.env.js"></script>
    <script type="text/javascript" src="{{ asset('assets/vendor/mapir') }}/js/mapp.min.js"></script>
    <script>
        var map;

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
                // else if (field.name === 'platforms[]' && platformsSelectize) {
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
        const token = $('meta[name=csrf-token]').attr('content');

        function validateStep(step) {
            let valid = true;
            $(`.step[data-step="${step}"] input:required, .step[data-step="${step}"] select:required, .step[data-step="${step}"] textarea:required`).each(function () {
                const fieldName = $(this).attr('name') || $(this).attr('id');

                if (fieldName === 'description') {
                    value = tinymce.get('create-match-tinymce').getContent();
                    valid = value !== '';

                }
                else if (!$(this).val() || $(this).val().trim() === '') {
                    valid = false;

                }
            });
            if(!valid){
                showDashToast('error', 'لطفاً تمام فیلدهای الزامی را پر کنید.');
            }
            return valid;
        }
          currentStep = 1;

        function updateProgressBar() {
            const progress = (currentStep / totalSteps) * 100;
            $('.progress').css('width', `${progress}%`);
        }
        function showStep(step) {
            $('.step').removeClass('active');

            $(`.step[data-step="${step}"]`).addClass('active');
            currentStep = step;
            updateProgressBar();
            $('.prev-step').prop('disabled', currentStep === 1);
            $('.next-step').prop('disabled', currentStep === totalSteps);
            window.scrollTo({
                top: 0,
                behavior: 'smooth' // Smooth scrolling for better UX
            });
            if(currentStep === 4 ){
                setTimeout(function () {
                    console.log('test')
                    map.map.invalidateSize(true);
                }, 200);
            }
        }
        const maxCapacity = $("#form-capacity-input").data('max');
        const maxChances = $("input[name=hasRetryChances]").data('max');
        const maxAwards = $(".addAward").data('max');

        $(document).ready(function(){
            function moveMapToLocation(locationName,type,province = null) {
                var data = type ==='city' ? JSON.stringify({ text: locationName, $select:type, $filter: `province eq ${province}`}) : JSON.stringify({ text: locationName, $select:type});
                $.ajax({
                    url: 'https://map.ir/search/v2/',
                    method: 'POST',
                    data: data,
                    beforeSend: function (request) {
                        request.setRequestHeader('x-api-key', '{{config("app.map_api_key")}}');
                        request.setRequestHeader('content-type', 'application/json');
                    },
                    success: function (data) {
                        if (data.value && data.value.length > 0) {
                            let lat = data.value[0].geom.coordinates[1];
                            let lng = data.value[0].geom.coordinates[0];
                            map.map.flyTo([lat, lng], 12); // حرکت نرم به سمت مکان
                        }
                    },
                    error: function (err) {
                        console.error('خطا در جستجو:', err);
                    }
                });
            }

// وقتی استان انتخاب شد
            $('#input-province').on('change', function () {
                let provinceName = $("#input-province option:selected").text();
                moveMapToLocation(provinceName,'province');
            });

// وقتی شهر انتخاب شد
            $('#input-city').on('change', function () {
                let cityName = $("#input-city option:selected").text();
                moveMapToLocation(cityName,'city',$("#input-province option:selected").text());
            });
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
            updateProgressBar();
            // $('.next-step').click(function () {
            //     if (currentStep < totalSteps) {
            //         // Basic validation for the current step
            //         let valid = validateStep(currentStep);
            //         if (valid) {
            //             showStep(currentStep + 1);
            //         }
            //     }
            // });
            //
            // $('.prev-step').click(function () {
            //     if (currentStep > 1) {
            //         showStep(currentStep - 1);
            //     }
            // });
            //datepicker for create match
            const picker = $(".form-game__time #form-game__time-input").pDatepicker({
                "format": "HH:mm YYYY/MM/DD",
                formatter: function(unix){
                    // $('.form-game__time input.startAtAlt').val(parseInt(parseInt(unix) / 1000));
                    let self = this;
                    let pdate = new persianDate(unix);
                    pdate.formatPersian = this.persianDigit;
                    return pdate.format(self.format);
                },
                onSelect: function (unix) {
                    // Update the hidden input with the selected Unix timestamp (in seconds)
                    $(".form-game__time .startAtAlt").val(Math.floor(unix / 1000));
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
            $('.pwt-btn-calendar')[0].click();
            picker.setDate(parseInt($('.form-game__time .startAtAlt').val()) *1000 );
            const picker2 = $(".form-game__time #form-game__time-deadline").pDatepicker({
                "format": "HH:mm YYYY/MM/DD",
                formatter: function(unix){
                    // $('.form-game__time input.startAtAlt').val(parseInt(parseInt(unix) / 1000));
                    let self = this;
                    let pdate = new persianDate(unix);
                    pdate.formatPersian = this.persianDigit;
                    return pdate.format(self.format);
                },
                onSelect: function (unix) {
                    // Update the hidden input with the selected Unix timestamp (in seconds)
                    $(".form-game__time .registrationDeadlineAlt").val(Math.floor(unix / 1000));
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
            $('.pwt-btn-calendar')[1].click();
            picker2.setDate(parseInt($('.form-game__time .registrationDeadlineAlt').val()) *1000 );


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
            const latitude = $('input[name=latitude]').val() || 35.6897;
            const longitude = $('input[name=longitude]').val() || 51.3281;
            map = new Mapp({
                element: '#map',
                presets: {
                    latlng: {
                        lat: latitude,
                        lng: longitude
                    },
                    zoom: 12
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

            map.addLayers();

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
            {{--const search = {--}}
                {{--params: {--}}
                    {{--text: null--}}
                {{--},--}}
                {{--search: function(options, calback) {--}}
                    {{--if (options.text === null || options.text === '') {--}}
                        {{--return null;--}}
                    {{--}--}}
                    {{--//prepare data--}}
                    {{--const data = {};--}}
                    {{--for (let key in options) {--}}
                        {{--if (options[key] !== null && options[key] !== '') {--}}
                            {{--data[key] = options[key];--}}
                        {{--}--}}
                    {{--}--}}
                    {{--calback(null); ///show results--}}
                    {{--$.ajax({--}}
                        {{--url: `https://map.ir/search/v2/`,--}}
                        {{--data: JSON.stringify(data),--}}
                        {{--method: 'POST',--}}
                        {{--beforeSend: function(request) {--}}
                            {{--request.setRequestHeader('x-api-key', '{{config('app.map_api_key')}}');--}}
                            {{--request.setRequestHeader('content-type', 'application/json');--}}
                        {{--},--}}
                        {{--success: function(data, status) {--}}
                            {{--calback(data); ///show results--}}
                        {{--},--}}
                        {{--error: function(error) {--}}
                            {{--calback({ 'odata.count': 0, value: [] }); /// show results--}}
                        {{--}--}}
                    {{--});--}}
                {{--},--}}
                {{--setParams: function(key, value, onUpdate, calback) {--}}
                    {{--this.params[key] = value;--}}
                    {{--if (onUpdate) {--}}
                        {{--this.search(this.params, calback);--}}
                    {{--}--}}
                {{--}--}}
            {{--};--}}
            // function showResults(results) {
            //     if (results === null) {
            //         $('.search-results').text('در حال جستجو...');
            //         $('.search-results').show();
            //     } else {
            //         let count = results['odata.count'];
            //         if (count > 0) {
            //             let html = '';
            //             results['value'].forEach(function(item, index) {
            //                 html += `<div data-title="${item.title}" data-address="${
            //                     item.address
            //                 }" data-lat="${item.geom.coordinates[1]}" data-lon="${
            //                     item.geom.coordinates[0]
            //                 }" class="search-result-item">`;
            //                 html += `<p class="search-result-item-title"><img src="https://map.ir/css/images/marker-default-white.svg"/>${
            //                     item.title
            //                 }</p>`;
            //                 html += `<p class="search-result-item-address">${item.address}</p>`;
            //                 html += `</div>`;
            //             });
            //
            //             //show results
            //             $('.search-results').html(html);
            //             $('.search-result-item').on('click', function(e) {
            //                 let lat = e.currentTarget.getAttribute('data-lat');
            //                 let lng = e.currentTarget.getAttribute('data-lon');
            //                 map.addMarker({
            //                     name: 'basic-marker',
            //                     latlng: {
            //                         lat,
            //                         lng
            //                     },
            //                     icon: map.icons.blue,
            //                     popup: false
            //                 });
            //                 map.map.setView({lat,lng},16);
            //             });
            //             $('.search-results').show();
            //         } else {
            //             $('.clear-seach').show();
            //             $('.search-results').html('<p>نتیجه ای یافت نشد</p>');
            //         }
            //     }
            // }
            //text change event handling
            // $('#input-address').on('keyup paste', function(e) {
            //     let text = $('#input-address').val();
            //     if($('#input-province').val() !== ''){
            //         text = $('#input-province').text() + ' ' + text;
            //     }
            //     if (text.length > 1) {
            //         search.setParams('text', text, true, showResults);
            //     }
            // });

            $('input[name=is_presence]').on('change',function(){
                $('.address_containerss').toggle(200, function () {
                    map.map.invalidateSize();
                });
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
                showDashToast('error', `حداکثر ظرفیت مسابقه ${maxCapacity} میباشد`);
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
                showDashToast('error', `امکان افزودن بیشتر از ${maxAwards} آیتم وجود ندارد`);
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
                showDashToast('error', `امکان افزودن بیشتر از ${maxChances} آیتم وجود ندارد`);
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


        $('input[name=hasRetryChances]').on('change',function(){
            $('.chances_container').toggle(200);
        });
        function getDataAttributes(elem, dataAttributes = ['action', 'player','info', 'id', 'start', 'status']) {
            let results = {};
            dataAttributes.forEach(function (attribute) {
                let dataValue = $(elem).attr(`data-${attribute}`);
                if (typeof dataValue !== 'undefined')
                    results[attribute] = $(elem).attr(`data-${attribute}`);
            });
            return results;
        }
        // Action Buttons
        function actions(elem) {
            let action = $(elem).attr('data-action');
            showDashConfirm({
                title: 'آیا از لغو مسابقه اطمینان دارید ؟',
                confirmText: 'بله',
                cancelText: 'خیر',
                danger: true,
            }).then((confirmed) => {
                if (confirmed) {
                    actionRequest(elem);
                }
            });
        }
        function actionRequest(elem) {
            let data = {
                ...getDataAttributes(elem),
                _token: token
            };



            $.ajax({
                url: `{{route('dashboard.competitions.action',$competition->id)}}`,
                type: "POST",
                data: data,
                beforeSend: function () {
                    showLoader();
                },
                success: function (response) {
                    showDashToast(response.ok ? 'success' : 'error', response.msg);
                    if (data.action in callbacks) {
                        callbacks[data.action](elem, data, response);
                    }
                },
                error: function (xhr) {
                    showError(xhr.status);
                },
                complete: function () {
                    closeLoader();
                }
            });
        }
        const callbacks = {
            start: (elem,data,response) => {
                if (response.ok) {
                    setTimeout(() => {
                        location = "#manage";
                        location.reload(true);
                    }, 1000);
                }
            },
            cancel: (elem,data,response) => {
                if (response.ok) {
                    setTimeout(() => {
                        location = "#settings";
                        location.reload(true);
                    }, 1000);
                }
            },
            "new-step": (elem, data, response) => {
                if (response.ok) {
                    setTimeout(() => {
                        location = "#matches";
                        location.reload(true);
                    }, 1000);
                }
            },
            "set-match-time": (elem,data,response) => {
                if (response.ok) {
                    setTimeout(() => {
                        location = "#matches";
                        if(response.isLeague){
                            location = "#matches?id="+response.isLeague;
                        }
                        location.reload(true);
                    }, 1000);
                }
            },
            "shuffle": (elem, data, response) => {
                if (response.ok) {
                    setTimeout(() => {
                        location = "#matches";
                        location.reload(true);
                    }, 1000);
                }
            },
            "drawLeague": (elem, data, response) => {
                if (response.ok) {
                    setTimeout(() => {
                        location = "#matches";
                        location.reload(true);
                    }, 1000);
                }
            },
            "showMatches": (elem, data, response) => {
                if (response.ok) {

                    $("#showMatch").html(response.html)

                }
            },

            makeGroups: (elem, data, response) => {
                if (response.ok) {
                    setTimeout(() => {
                        location = "#matches";
                        location.reload(true);
                    }, 1000);
                }
            },
            restrict: (elem, data, response) => {
                if (response.ok) {
                    const player = $(elem).find('input[name=player]').val();
                    const restrictButton = $(`.restriction[data-player=${player}]`);
                    closePopup("#restrict-reason");
                    restrictButton.text("لغو محرومیت");
                    restrictButton.attr('data-action', 'unrestrict');
                }
            },
            unrestrict: (elem, data, response) => {
                if (response.ok){
                    $(elem).text("محرومیت");
                    $(elem).attr('data-action', 'restrict');
                }
            },
            "cancel-invite": (elem, data, response) => {
                if (response.ok) {
                    $(elem).parents('.invite-item').hide(200);
                }
            },
            "set-time": (elem, data, response) => {
                if (response.ok) {
                    setTimeout(() => {
                        location = "#matches";
                        if(response.isLeague){
                            location = "#matches?id="+response.isLeague;
                        }
                        location.reload(true);
                        let match = $(`.match-item[data-id=${data.get('match_id')}]`);
                        match.attr('data-start', data.get('start_at'));
                        match.find('.match-time').text(response.time);

                    }, 1000);


                }
            },
            "invite": (elem, data, response) => {
                $(elem)[0].reset();
            },
            "set-result": (elem, data, response) => {
                setTimeout(() => {
                    location = "#matches";
                    if(response.isLeague){
                        location = "#matches?id="+response.isLeague;
                    }
                    location.reload(true);
                    let match = $(`.match-item[data-id=${data.get('match_id')}]`);
                    match.attr('data-start', data.get('start_at'));
                    match.find('.match-time').text(response.time);

                }, 1000);

                if (response.ok) {
                    let match = $(`.match-item[data-id=${data.get('match_id')}]`);
                    match.attr('data-result', JSON.stringify(response.result));
                    match.find('.match-status').html(response.result.status.message);
                    if (response.result.status.code === 5) {
                        match.addClass('ended');
                    } else {
                        match.removeClass('ended');
                    }
                }
                if($(`.match-item:not(.ended):not(:first-child)`).length){
                    $(`button[data-action=new-step]`).prop('disabled',true);
                    $(`button[data-action=shuffle]`).prop('disabled',false);
                }else {
                    $(`button[data-action=new-step]`).prop('disabled',false);
                    $(`button[data-action=shuffle]`).prop('disabled',true);
                }
            },
            "media-info": (elem, data, response) => {
                let media = $(`.dz-preview[data-id=${response.result.id}]`);
                media.attr('data-alt', response.result.description);
                if (response.result.asThumbnail) {
                    $(`.dz-preview.asThumbnail`).removeClass('asThumbnail');
                    media.addClass('asThumbnail');
                } else {
                    media.removeClass('asThumbnail');
                }
                if (response.result.asBanner) {
                    $(`.dz-preview.asBanner`).removeClass('asBanner');
                    media.addClass('asBanner');
                } else {
                    media.removeClass('asBanner');
                }
            }
        }
    </script>
@endsection

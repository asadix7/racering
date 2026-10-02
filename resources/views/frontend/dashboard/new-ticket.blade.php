@extends('frontend.dashboard.layouts.master')
@section('title','ایجاد تیکت جدید')
@section('content')
                <div class="new-ticket-body">
                    <div class="new-ticket-body__header">
                        <div class="new-ticket-body__header-title">ایجاد تیکت جدید</div>
                    </div>
                    <div class="new-ticket-body__main">
                        <div class="new-form col-24 m-0">
                            <form method="POST" action="{{route('dashboard.tickets.store')}}" enctype="multipart/form-data">
                                @CSRF

                                <input type="hidden" name="mid" value="{{ request("mid") ?? 0  }}">
                                <input type="hidden" name="mty" value="{{ request("mty") ?? 0  }}">
                                <div class="top-form row">
                                    <label class="col-24 mt-4"><span class="top-form__title">موضوع</span>
                                        <input type="text" name="subject" value="{{old('subject')}}" placeholder="موضوع مورد نظرتان را وارد نمایید">
                                    </label>
                                    <label class="col-24 mt-4">
                                        <span class="top-form__title">دپارتمان</span>
                                        <select name="department_id" id="department">
                                            <option value="" disabled selected>دپارتمان مورد نظرتان را وارد نمایید</option>
                                            @foreach($parents as $parent)
                                                <optgroup label="{{ $parent->name }}">
                                                    @foreach($parent->children as $child)
                                                        <option value="{{ $child->id }}" {{ old('department_id') == $child->id ? 'selected' : '' }}>
                                                            {{ $child->name }}
                                                        </option>
                                                    @endforeach
                                                </optgroup>
                                            @endforeach
                                        </select>
                                    </label>

                                    <label class="col-24 mt-4"><span class="top-form__title">مسابقه</span>
                                        <select name="competition_id" id="search-game">
                                            <option value="" disabled selected>در صورت نیاز کد مسابقه را وارد نمایید</option>
                                            @foreach($competitions as $competition_id)
                                                @php
                                                    $selectedCompetition = request("cid") ?? old('competition_id') ?? 0;
                                                @endphp
                                                <option value="{{$competition_id}}" {{ $selectedCompetition == $competition_id?'selected':''}}>AT{{$competition_id}}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                </div>
                                <h4>پیام جدید خود را اینجا وارد کنید</h4>
                                <textarea name="message" id="new-ticket-tinymce">{{old('message')}}</textarea>
                                <div class="attach-container">
                                    <div class="attach-container__header">
                                        <span class="attach-container__header-title">فایل ضمیمه دارید ؟</span>
                                        <span class="attach-container__header-desc">اگر فایل خاصی دارید جهت راهنمایی بیشتر ضمیمه
                        کنید</span>
                                    </div>
                                    <div class="attach-container__main col-24 row">
                                        <div class="attach-container__main-right col-24 col-xl-10">
                                            <div class="attach-card">
                                                <button type="button" class="attach-card__btn"><span class="icon-folder"></span> انتخاب
                                                    فایل
                                                </button>
                                                <input name="attachments[]" type="file" class="input-file-attach">
                                                <span class="attach-card__filename">یک فایل انتخاب کنید</span>
                                            </div>
                                            <div class="attach-desc">
                                                <span>حداکثر حجم فایل 10 مگابایت</span>
                                                <span>png . jpg . pdf . doc . docx . zip . rar . 7z . mp3</span>
                                            </div>
                                        </div>
                                        <div class="attach-container__main-left col-24 col-xl-14">
                                            <button type="button" class="attach-plus-btn"><span class="icon-plus"></span></button>
                                            <button type="submit">ایجاد تیکت</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
@endsection
@section('script')
    <script>
        $(document).ready(function (){
            const params = new Proxy(new URLSearchParams(window.location.search), {
                get: (searchParams, prop) => searchParams.get(prop),
            });
            if(params.type === 'report'){
                let typeSelect = $('#department');
                typeSelect[0].selectize.addOption({value: 15, text: "گزارش تخلف"});
                typeSelect[0].selectize.setValue(15);
            }
            if(params.competition_id){
                let competitionSelect = $('#search-game');
                const competitionId = parseInt(params.competition_id.toUpperCase().replace('AT',''));
                competitionSelect[0].selectize.addOption({value: competitionId, text: params.competition_id});
                competitionSelect[0].selectize.setValue(competitionId);
            }
        });
    </script>
@endsection
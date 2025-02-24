<style>
    .form-control {
        color: black !important;
    }
</style>
@php

    $VipSetting = $settings['VIP'];
    $RegularTypes = !is_array($VipSetting["RegularTypes"]) ? [] : $VipSetting["RegularTypes"] ;
    $VipTypes = !is_array($VipSetting["VipTypes"]) ? [] : $VipSetting["VipTypes"] ;


@endphp

<div class="tab-pane fade  " id="VipSettings" role="tabpanel"
     aria-labelledby="nav-site-tab">


    <div aria-multiselectable="true" class="accordion" id="accordion" role="tablist">

        <div class="card">
            <div class="card-header" id="headingOne" role="tab">
                <a aria-controls="collapseOne" aria-expanded="false"
                   data-toggle="collapse" href="#collapseOne"
                   class="collapsed">انواع مسابقات مجاز</a>
            </div>
            <div aria-labelledby="headingOne" class="collapse" data-parent="#accordion"
                 id="collapseOne" role="tabpanel" style="">
                <div class="card-body">
                    <div class="col-lg-12 col-md-12">
                        <div class="card custom-card">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-lg-6">
                                        <label class=""> افراد معمولی</label>
                                        <div class="row row-sm">
                                            @foreach(\App\Enums\CompetitionTypes::getAllTypes() as $type)
                                                @php $checked =in_array($type->id,$RegularTypes ) ? "checked" : "" @endphp
                                                <div class="col-lg-3">
                                                    <label class="ckbox">
                                                        <input name="RegularTypes[]" {{$checked}}  value="{{$type->id}}"
                                                               type="checkbox"><span>{{$type->title}}</span>
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <label class="">افراد VIP</label>
                                        <div class="row row-sm">
                                            @foreach(\App\Enums\CompetitionTypes::getAllTypes() as $type)
                                                @php $checked =in_array($type->id,$VipTypes ) ? "checked" : "" @endphp
                                                <div class="col-lg-3">
                                                    <label class="ckbox">
                                                        <input name="VipTypes[]" {{$checked}} value="{{$type->id}}"
                                                               type="checkbox"><span>{{$type->title}}</span>
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>

                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <div class="card">
            <div class="card-header" id="headingTwo" role="tab">
                <a aria-controls="collapseTwo" aria-expanded="false" class="collapsed"
                   data-toggle="collapse" href="#collapseTwo">ظرفیت مسابقات</a>
            </div>
            <div aria-labelledby="headingTwo" class="collapse" data-parent="#accordion" id="collapseTwo" role="tabpanel"
                 style="">
                <div class="card-body">
                    <div class="col-lg-12 col-md-12">
                        <div class="card custom-card">
                            <div class="card-body">
                                <div class="row">

                                    <div class="col-lg-6">
                                        <label class=""> افراد معمولی</label>
                                        <div class="row row-sm">
                                            <div class="col-sm-3">
                                                <div class="row row-sm">
                                                    <label class=""> حداکثر ظرفیت </label>

                                                    <input type="text" name="regularCapacity" id=""
                                                           class="form-control"
                                                           value="{{ $VipSetting["regularCapacity"]?? 0 }}">
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <label class="">افراد VIP</label>

                                        <div class="row row-sm">
                                            <div class="col-sm-3">
                                                <div class="row row-sm">
                                                    <label class=""> حداکثر ظرفیت </label>

                                                    <input type="text" name="VIPCapacity" id=""
                                                           class="form-control"
                                                           value="{{ $VipSetting["VIPCapacity"]?? 0 }}">
                                                </div>
                                            </div>
                                            {{--                        <div class="col-sm-3">
                                                            <div class="row row-sm">
                                                                <label class="">  مسابقات حذفی  </label>

                                                                <input type="text" name="VIPEliminationCapacity" id=""
                                                                       class="form-control"
                                                                       value="{{ $VipSetting["VIPEliminationCapacity"]?? 0 }}">
                                                            </div>
                                                        </div>
                                                        <div class="col-sm-3 mr-2 ">
                                                            <div class="row row-sm">
                                                                <label class="">  مسابقات گروهی  </label>

                                                                <input type="text" name="VIPGroupCapacity" id=""
                                                                       class="form-control"
                                                                       value="{{ $VipSetting["VIPGroupCapacity"]?? 0 }}">
                                                            </div>
                                                        </div>
                                                        <div class="col-sm-3">
                                                            <div class="row row-sm  mr-2">
                                                                <label class="">  مسابقات لیگ  </label>
                                                                <input type="text" name="VIPLeagueCapacity" id=""
                                                                       class="form-control"
                                                                       value="{{ $VipSetting["VIPLeagueCapacity"]?? 0 }}">
                                                            </div>
                                                        </div>
                                                        --}}
                                        </div>
                                    </div>

                                </div>


                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>


        <div class="card">
            <div class="card-header" id="headingThree" role="tab">
                <a aria-controls="collapseThree" aria-expanded="false" class="collapsed"
                   data-toggle="collapse" href="#collapseThree">هزینه ورودی </a>
            </div>
            <div aria-labelledby="headingThree" class="collapse" data-parent="#accordion" id="collapseThree"
                 role="tabpanel" style="">
                <div class="card-body">
                    <div class="row">

                        <div class="col-lg-6">
                            <label class=""> افراد معمولی</label>
                            <div class="row row-sm">
                                <div class="col-sm-3">
                                    <div class="row row-sm">
                                        <label class=""> حداکثر هزینه ورودی </label>

                                        <input type="text" name="regularEntryPrice" id=""
                                               class="form-control"
                                               value="{{ $VipSetting["regularEntryPrice"]?? 0 }}">
                                    </div>
                                </div>

                            </div>
                        </div>
                        <div class="col-lg-6">
                            <label class="">افراد VIP</label>

                            <div class="row row-sm">
                                <div class="col-sm-3">
                                    <div class="row row-sm">
                                        <label class=""> حداکثر هزینه ورودی </label>
                                        <input type="text" name="VIPEntryPrice" id=""
                                               class="form-control"
                                               value="{{ $VipSetting["VIPEntryPrice"]?? 0 }}">
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>


                </div>
            </div><!-- collapse -->
        </div>


        <div class="card">
            <div class="card-header" id="headingThree" role="tab">
                <a aria-controls="collapseThree" aria-expanded="false" class="collapsed"
                   data-toggle="collapse" href="#collapse4">مجموع جوایز </a>
            </div>
            <div aria-labelledby="headingThree" class="collapse" data-parent="#accordion"
                 id="collapse4" role="tabpanel" style="">
                <div class="card-body">
                    <div class="row">

                        <div class="col-lg-6">
                            <label class=""> افراد معمولی</label>
                            <div class="row row-sm">
                                <div class="col-sm-3">
                                    <div class="row row-sm">
                                        <label class=""> حداکثر مقدار </label>

                                        <input type="text" name="regularMaxAwards" id=""
                                               class="form-control"
                                               value="{{ $VipSetting["regularMaxAwards"]?? 0 }}">
                                    </div>
                                </div>

                            </div>
                        </div>
                        <div class="col-lg-6">
                            <label class=""> افراد VIP</label>
                            <div class="row row-sm">
                                <div class="col-sm-3">
                                    <div class="row row-sm">
                                        <label class=""> حداکثر مقدار </label>

                                        <input type="text" name="VIPMaxAwards" id=""
                                               class="form-control"
                                               value="{{ $VipSetting["VIPMaxAwards"]?? 0 }}">
                                    </div>
                                </div>

                            </div>
                        </div>

                    </div>


                </div>
            </div><!-- collapse -->
        </div>


        <div class="card">
            <div class="card-header" id="headingThree" role="tab">
                <a aria-controls="collapseThree" aria-expanded="false" class="collapsed"
                   data-toggle="collapse" href="#collapseThreeMonthly">تعداد مسابقه قابل ایجاد در ماه </a>
            </div>
            <div aria-labelledby="headingThree" class="collapse" data-parent="#accordion" id="collapseThreeMonthly"
                 role="tabpanel" style="">
                <div class="card-body">
                    <div class="row">

                        <div class="col-lg-6">
                            <label class=""> افراد معمولی</label>
                            <div class="row row-sm">
                                <div class="col-sm-3">
                                    <div class="row row-sm">
                                        <label class=""> حداکثر تعداد مجاز در ماه </label>

                                        <input type="text" name="regularMaxMonthlyCompetitions" id=""
                                               class="form-control"
                                               value="{{ $VipSetting["regularMaxMonthlyCompetitions"]?? 0 }}">
                                    </div>
                                </div>

                            </div>
                        </div>
                        <div class="col-lg-6">
                            <label class="">افراد VIP</label>

                            <div class="row row-sm">
                                <div class="col-sm-3">
                                    <div class="row row-sm">
                                        <label class=""> حداکثر تعداد مجاز در ماه </label>
                                        <input type="text" name="vipMaxMonthlyCompetitions" id=""
                                               class="form-control"
                                               value="{{ $VipSetting["vipMaxMonthlyCompetitions"]?? 0 }}">
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>


                </div>
            </div><!-- collapse -->
        </div>

        <div class="card">
            <div class="card-header" id="headingThree" role="tab">
                <a aria-controls="collapseThree" aria-expanded="false" class="collapsed"
                   data-toggle="collapse" href="#collapseThreeCommition">کارمزد مسابقه به ازای هر شرکت کننده </a>
            </div>
            <div aria-labelledby="headingThree" class="collapse" data-parent="#accordion" id="collapseThreeCommition"
                 role="tabpanel" style="">
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6">
                            <label class=""> افراد معمولی</label>
                            <div class="row row-sm">
                                <div class="col-sm-3">
                                    <div class="row row-sm">
                                        <label class=""> کارمزد </label>

                                        <input type="text" name="regularCommission" id=""
                                               class="form-control"
                                               value="{{ $VipSetting['regularCommission'] ?? 0 }}">
                                    </div>
                                </div>

                            </div>
                        </div>
                        <div class="col-lg-6">
                            <label class="">افراد VIP</label>

                            <div class="row row-sm">
                                <div class="col-sm-3">
                                    <div class="row row-sm">
                                        <label class=""> کارمزد </label>
                                        <input type="text" name="vipCommission" id=""
                                               class="form-control"
                                               value="{{ $VipSetting["vipCommission"]?? 0 }}">
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>


                </div>
            </div><!-- collapse -->
        </div>


    </div>


</div>
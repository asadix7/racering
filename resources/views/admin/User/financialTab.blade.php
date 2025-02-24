

<div class="main-content-body tab-pane p-4 border-top-0
{{tabSelector(Session::get('status'),'finance')}}"  id="finance">
    <div class="card-body border">
        @if ($errors->any())
        @foreach($errors->all() as $err)
        <div class="alert alert-warning" role="alert">{{$err}}</div>
        @endforeach
        @endif
        <form class="form-horizontal" method="POST">
            @CSRF
            <input type="hidden" name="tab" value="financial">
            <div class="mb-4 main-content-label">امور مالی </div>
            <div class="form-group">
                <div class="row row-sm">
                    <div class="col-md-3">
                        <label class="form-label">موجودی کاربر (برحسب تومان)</label>
                    </div>
                    <div class="col-md-9">
                        <input type="text" name="wallet" class="form-control ltr" placeholder="موجودی کیف پول" value="{{$user->wallet}}">
                    </div>
                </div>
            </div>
            <div class="form-group">
                <div class="row row-sm">
                    <div class="col-md-3">
                        <label class="form-label">بلاک کردن موجودی توسط ادمین</label>
                    </div>
                    <div class="col-md-9">
                        <input type="text" name="adminBlock" class="form-control ltr" placeholder="  مقدار"
                               value="">
                    </div>
                </div>
            </div>

            @if(count($assets) > 0)
            <div class="form-group">
                <div class="row row-sm">
                    <div class="col-md-3">
                        <a href="{{route("admin.financial.all",["user_id"=>$user->id] ) }}" class="btn ripple btn-success"> واریزی ها</a>
                        <a href="{{route("admin.financial.all",["user_id"=>$user->id] ) }}" class="btn ripple btn-danger"> کیف پول </a>
                        <a href="{{route("admin.withdraw.all",["user_id"=>$user->id] ) }}" class="btn ripple btn-info">تسویه ها </a>
                        <a href="{{route("admin.frozenAssets.all",["user_id"=>$user->id] ) }}" class="btn ripple btn-primary"> بلاک شده ها</a>

                    </div>
                    <div class="col-md-9">
                        <div class="row">
                            @foreach($assets as $frozen)
                            <div class="col-xl-4 col-lg-6 col-md-6 col-sm-12">
                                <div class="card border custom-card">
                                    <div class="card-header custom-card-header border-bottom-0">
                                        <h5 class="main-content-label tx-dark my-auto tx-medium mb-0"><i class="fas fa-exclamation text-danger"></i> مبلغ {{number_format($frozen['amount'])}} تومان بلوکه شده</h5>
                                    </div>
                                    <div class="card-body">
                                        {{  \App\Enums\FrozenAssetTypes::getTypeName($frozen->type) }}
                                        @if($frozen->type == \App\Enums\FrozenAssetTypes::AS_AWARD && !is_null($competition = $frozen->competition()->first()))
                                        <a href="{{$competition->url()}}" title="{{$competition->title}}">{{\Illuminate\Support\Str::limit($competition->title,20)}}</a>
                                        @endif
                                    </div>
                                    <div class="card-footer">
                                        <div class="card-options">
                                            <div data-id="{{$frozen['id']}}" class="btn btn-primary btn-sm mr-2 back-to-wallet-btn">بازگشت وجه</div>
                                            <input type="checkbox" style="display: none;" class="back-to-wallet-input" value="{{$frozen['id']}}" name="backToWallet[]">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            @endisset

            <div class="form-group mb-0">
                <div class="row row-sm">
                    <div class="col-md-3"></div>
                    <div class="col-md-9">
                        <button type="submit" style="width:125px;" class="btn btn-primary mr-1">ذخیره تنظیمات</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

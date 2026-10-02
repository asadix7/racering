

<div class="main-content-body tab-pane p-4 border-top-0
{{tabSelector(Session::get('status'),'checkouts')}}"  id="checkouts">
    <div class="card-body border">
        <table class="table table-hover table-bordered mt-3">
            <thead>
            <tr>
                <th class="text-center">ردیف</th>
                {{--<th class="text-center">کاربر</th>--}}
                <th class="text-center">مبلغ (تومان)</th>
                <th class="text-center">شماره شبا</th>
                <th class="text-center">شماره حساب</th>
                <th class="text-center">زمان ثبت درخواست</th>
                <th class="text-center">زمان بررسی درخواست</th>
                <th class="text-center">وضعیت</th>
            </tr>
            </thead>
            <tbody>
            @foreach($checkouts as $checkout)
                <tr data-id="{{$checkout->id}}"
                    data-detail="{{!is_null($checkout->value)?json_decode($checkout->value)->details ?? '-':'-'}}">
                    <td class="text-center">{{(($checkouts->currentPage() - 1) * $checkouts->perPage()) + $loop->iteration}}</td>
                    {{--<td class="text-center">--}}
                        {{--<a--}}
                                {{--href="{{ route('admin.users.edit',$checkout->user_id) }}">{{ $checkout->user->displayName() }}</a>--}}
                    {{--</td>--}}
                    <td class="text-center">{{ number_format($checkout->amount) }}</td>
                    <td class="text-center">
                        @if($checkout->status == \App\Enums\FrozenAssetStatus::PENDING)
                            {{ $checkout->user->bankAccount()->iban ?? "-" }}
                        @else
                            {{!is_null($checkout->value) && ($result = json_decode($checkout->value)) ? $result->card->iban ?? "-" : "-"}}
                        @endif
                    </td>
                    <td class="text-center">
                        @if($checkout->status == \App\Enums\FrozenAssetStatus::PENDING)
                            {{ $checkout->user->bankAccount()->account_number ?? "-" }}
                        @else
                            {{$result->card->account_number ?? "-"}}
                        @endif
                    </td>

                    <td class="text-center">
                        {{  \PdateFormat($checkout->created_at) }}
                    </td>

                    @if($checkout->status != \App\Enums\FrozenAssetStatus::PENDING )
                        <td class="text-center">
                            {{  \PdateFormat($checkout->updated_at) }}
                        </td>
                    @else
                        <td class="text-center">
                            -
                        </td>
                    @endif

                    <td class="text-center"><span @class([
                        'text-success' => $checkout->status == 2,
                        'text-danger' => $checkout->status == 0,
                        'text-info' => $checkout->status == 1
                        ])>
                        {{ $checkout->status($checkout->status)['name'] ?? 'نامشخص' }}
                        &nbsp;|&nbsp;
                        @if($checkout->status == \App\Enums\FrozenAssetStatus::PENDING    )
                            <button type="button" data-target="#withdraw-result"
                                    data-toggle="modal" data-status="2"
                                    class="withdraw-action btn btn-sm btn-success">تایید</button>
                            <button type="button" data-target="#withdraw-result"
                                    data-toggle="modal" data-status="0"
                                    class="withdraw-action btn btn-sm btn-danger">رد</button>
                        @else
                            <button type="button" data-target="#withdraw-result"
                                    data-toggle="modal" data-status="3"
                                    class="withdraw-action btn btn-sm btn-info">جزئیات</button>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
        {{$checkouts->links('admin.layouts.pagination')}}

    </div>

</div>

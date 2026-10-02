

<div class="main-content-body tab-pane p-4 border-top-0
{{tabSelector(Session::get('status'),'walletReport')}}"  id="walletReport">
    <div class="card-body border">

        <table class="table table-striped table-bordered mt-3">
            <thead>
            <tr>
                <th>ردیف</th>
                {{--<th>نام کاربری</th>--}}
                <th>مبلغ (ریال)</th>
                <th>پرداخت برای</th>
                <th class="text-center">تاریخ -ساعت</th>
                <th>وضعیت</th>
            </tr>
            </thead>
            <tbody>

            @foreach($walletTransactions as $item)
                <?php
                /** @var \App\Models\WalletTransaction $item */ ?>



                <tr>
                    <td>{{ $loop->index+1 }}</td>
{{--                    <td><a href="{{route('admin.users.edit',$item->user->id)}}">{{ $item->user->username }}</a></td>--}}
                    <td>{{ number_format($item->amount) }}</td>
                    <td>
                        {{ $item->generateTitleForPaymentList() }}

                        {!!  $item->generateTitleLinkForPaymentList()  !!}

                    </td>

                    <td class="text-center">
                        {{ $item->getPayedAtTime() }}
                    </td>
                    <td>
                        <span @class([
                        'text-success' => $item->type == \App\Models\WalletTransaction::CREDIT ,
                        'text-danger' => $item->type == \App\Models\WalletTransaction::DEBIT
                        ])>

                        {{ $item->status() }}
                    </td>


                </tr>

            @endforeach
            </tbody>
        </table>

    </div>
    <div class="row orderRender">
        <div class="col-mt-3">
            {!! $walletTransactions->render() !!}
        </div>
    </div>

</div>

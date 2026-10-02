

<div class="main-content-body tab-pane p-4 border-top-0
{{tabSelector(Session::get('status'),'financialManagement')}}"  id="financialManagement">
    <div class="card-body border">
        <table class="table table-striped table-bordered mt-3">
            <thead>
            <tr>
                <th>ردیف</th>
                <th>مبلغ (ریال)</th>
                <th>پرداخت برای</th>
                <th class="text-center">تاریخ</th>
                <th class="text-center">ساعت</th>
                <th>وضعیت</th>
                <th>کد رهگیری</th>
            </tr>
            </thead>
            <tbody>
            <?php  ?>
            @foreach($orders as $order)
                <tr>
                    <td>{{ $loop->index+1 }}</td>
                    <td>{{ number_format($order->payed) }}</td>

                    <td>
                        {{ $order->type($order->payed_for) }}

                        @if($order->payed_for=="Competitions")
                            {!!  Optional($order->competitions->first())->displayNameWithLink() !!}
                        @endif

                    </td>
                    <td class="text-center">
                        {{ JustPDate($order->created_at)  }}
                    </td>
                    <td class="text-center">
                        {{ JustPTime($order->created_at)  }}
                    </td>
                    <td><span @class([
                        'text-success' => $order->status == 2,
                        'text-info' => $order->status == 1,
                        'text-danger' => $order->status == 0
                        ])>
                        {{ $order->status() }}
                        </span></td>
                    <td>{{ $order->transaction_id }}</td>
                </tr>

            @endforeach
            </tbody>
        </table>


    </div>
    <div class="row orderRender">
        <div class="col-mt-3">
            {!! $orders->render() !!}
        </div>
    </div>

</div>

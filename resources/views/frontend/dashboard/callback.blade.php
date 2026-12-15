@extends(auth()->check() ? 'frontend.dashboard.layouts.master' : 'frontend.layouts.master')
@section('title', 'نتیجه پرداخت')
@section('body-class', 'dl-layout dl-wide dl-full')
@section('content')
    @php($success = (bool) $result['ok'])
    <div class="ntf-card pay-result {{ $success ? 'pay-result--success' : 'pay-result--failed' }}">
        <img class="pay-result__image" src="{{ asset($success ? 'assets/img/payment-success.png' : 'assets/img/payment-failed.png') }}" alt="" width="323" height="323">
        <h1 class="pay-result__title">{{ $success ? 'پرداخت با موفقیت انجام شد.' : 'پرداخت ناموفق بود.' }}</h1>

        @if(!$success && !empty($result['msg']))
            <p class="pay-result__line">{{ $result['msg'] }}</p>
        @endif

        @if($success)
            <p class="pay-result__line"><span>کد پیگیری:</span><strong>{{ $result['order']->transaction_id }}</strong></p>
            <p class="pay-result__line"><span>شماره مرجع:</span><strong>{{ $result['reference_id'] }}</strong></p>
            @if(!empty($result['payedForMessage'][0]))
                <p class="pay-result__line">{{ $result['payedForMessage'][0] }}</p>
            @endif
            @if(!empty($result['competition']))
                <p class="pay-result__line">{{ $result['competition']['msg'] }}</p>
            @endif
            @if(!empty($result['competition']['ok']))
                <a class="wlt-submit pay-result__button" href="{{ $result['competition']['url'] }}">انتقال به مدیریت مسابقه</a>
                <script>setTimeout(function () { window.location.href = @json($result['competition']['url']); }, 4000);</script>
            @else
                <a class="wlt-submit pay-result__button" href="{{ route('dashboard.wallet') }}">انتقال به کیف پول</a>
            @endif
        @else
            @if(!empty($result['order']->transaction_id))
                <p class="pay-result__line"><span>کد پیگیری:</span><strong>{{ $result['order']->transaction_id }}</strong></p>
            @endif
            <a class="fin-btn fin-btn--filled pay-result__button pay-result__button--back" href="{{ route('dashboard.wallet') }}">برگشت به صفحه پرداخت</a>
        @endif
    </div>
@endsection

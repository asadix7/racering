@extends('admin.layouts.master')

@section('title')
    {{ $typeName }}
@endsection
@section('content')
    <div class="main-content side-content pt-0 mt-3">
        <div class="container-fluid">
            <div class="inner-body t-notification-inner-body">
                <div class="card">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                                <h5>آمار بازدید
                                @yield('title')
                                </h5>
                            </div>
                        </div>

                            <div class="row my-3">
                                <div class="col">
                                    <div class="alert alert-info">
                                        <span>تعداد کل بازدید کنندگان : </span>
                                        <strong>{{ $data->first()['totalVisitors'] }} نفر </strong>
                                        &nbsp;&nbsp;&nbsp;&nbsp;
                                        <span>تعداد کل بازدید ها : </span>
                                        <strong>{{$data->first()['totalPageViews'] }} بار </strong>
                                    </div>
                                </div>
                            </div>
                            <div class="row mt-3">
                                @foreach($data as $d)
                                    <div class="col-md-3 col-6 mb-3">
                                        <div class="card">
                                            <div class="card-header text-center">
                       <span style="position: relative;top: -8px;">
                          <strong>{{ \Str::of($d['pageTitle'])->remove('آتوریت -') }}</strong>
                       </span>
                                            </div>
                                            <div class="card-body text-center">
                                                <div>بازدیدکنندگان : <strong>{{ $d['visitors'] }}</strong> نفر </div>
                                                <div>تعداد بازدید : <strong>{{ $d['pageViews'] }}</strong> بار </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="row">
                                <div class="col mt-3">
                                    {{ $data->appends(['type'=>request('type')])->render() }}
                                </div>
                            </div>
                            <div class="row">
                                <div class="col mt-3">
                                    <canvas id="myChart" style="transform: scale(0.9)"></canvas>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col mt-3">
                                    <canvas id="myChart2" style="transform: scale(0.9)"></canvas>
                                </div>
                            </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        const ctx = document.getElementById('myChart').getContext('2d');
        const myChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: {!! ($visitorsAmarKey)  !!},
                datasets: [{
                    label: '# آمار بازدید کنندگان',
                    data: {{ json_encode($visitorsAmarValue) }},
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.2)',
                        'rgba(54, 162, 235, 0.2)',
                        'rgba(255, 206, 86, 0.2)',
                        'rgba(75, 192, 192, 0.2)',
                        'rgba(153, 102, 255, 0.2)',
                        'rgba(255, 159, 64, 0.2)'
                    ],
                    borderColor: [
                        'rgba(255, 99, 132, 1)',
                        'rgba(54, 162, 235, 1)',
                        'rgba(255, 206, 86, 1)',
                        'rgba(75, 192, 192, 1)',
                        'rgba(153, 102, 255, 1)',
                        'rgba(255, 159, 64, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>


    <script>
        const ctx2 = document.getElementById('myChart2').getContext('2d');
        const myChart2 = new Chart(ctx2, {
            type: 'bar',
            data: {
                labels: {!! ($pageViewsAmarKey)  !!},
                datasets: [{
                    label: '# آمار بازدید ها',
                    data: {{ json_encode($pageViewsAmarValue) }},
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.2)',
                        'rgba(54, 162, 235, 0.2)',
                        'rgba(255, 206, 86, 0.2)',
                        'rgba(75, 192, 192, 0.2)',
                        'rgba(153, 102, 255, 0.2)',
                        'rgba(255, 159, 64, 0.2)'
                    ],
                    borderColor: [
                        'rgba(255, 99, 132, 1)',
                        'rgba(54, 162, 235, 1)',
                        'rgba(255, 206, 86, 1)',
                        'rgba(75, 192, 192, 1)',
                        'rgba(153, 102, 255, 1)',
                        'rgba(255, 159, 64, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
@endsection

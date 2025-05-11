<div data-tabc="apps-b" data-parent="popular">
    {{-- bracket Alerts --}}
    @if($matches->count() === 0)
        <div class="alert-top-beraket">
            <span><i class="icon-alert-tiangle"></i>هنوز مسابقه ای وجود ندارد</span>
        </div>
    @else
        @if($competition->status === 1)
            <div class="alert-top-beraket">
                <span><i class="icon-alert-tiangle"></i>این براکت پیش نمایش است و تا زمان شروع مسابقات قابل تغییر است .</span>
                <i class="icon-close close-alert-beraket"></i>
            </div>
        @endif
    @endif
    @if($matches->count() > 0)
        <div class="container">
            <div class="brackets">
                @php($counter = 1)

                @foreach($matches->when($competition->HasStepAble(), function ($query) {
                                return $query->groupBy('step');
                            }) as $step)
                    <div>

                        <header>مرحله {{$step->count() === 1 && $step->first()->isFinal()?'فینال':number2string($loop->iteration)}}</header>
                        <ul>
                            @foreach($step as $match)


                                <li class="matchItem{{$match->isFinal()?' final':''}}{{$match->isRunning()?' playing':''}}" data-id="{{$match->id}}" data-number="{{$counter}}">
                                    <div class="match">
                                        @if($match->has_host())
                                            <div class="{{ $match->winner === $match->host_id?'winner-brackt':'loser-brackt' }}">
                                                <em>{{$match->host->score()}}</em>
                                                <img src="{{$match->host->participant->avatar('xs')}}"  class="pic-abator-braket"  onerror="this.src='/assets/img/default.jpg'">
                                                {{$match->host->displayName()}}
                                                <span class="score">{{$match->host_score}}</span>
                                                {!! !$match->isFinal() && $match->winner === $match->host_id?'<i class="icon-eleman2"></i>':'' !!}
                                            </div>
                                        @endif
                                        @if($match->has_guest())
                                            <div class="{{ $match->winner === $match->guest_id?'winner-brackt':'loser-brackt' }}">
                                                <em>{{$match->guest->score()}}</em>
                                                <img src="{{$match->guest->participant->avatar('xs')}}"  class="pic-abator-braket"  onerror="this.src='/assets/img/default.jpg'">
                                                {{$match->guest->displayName()}}
                                                <span class="score">{{$match->guest_score}}</span>
                                                {!! !$match->isFinal() && $match->winner === $match->guest_id?'<i class="icon-eleman2"></i>':'' !!}
                                            </div>
                                        @endif
                                        @if($match->isRunning())
                                            <i class="icon-eleman1 online-play"></i>
                                        @endif
                                    </div>
                                </li>
                                @php($counter++)
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>




@section('script')
    <script type="text/javascript" src="https://cdn.map.ir/web-sdk/1.4.2/js/mapp.env.js"></script>
    <script type="text/javascript" src="https://cdn.map.ir/web-sdk/1.4.2/js/mapp.min.js"></script>
    <script>
        const token = $('meta[name=csrf-token]').attr('content');

        $(document).ready(function(){
            // لیست کدهای رنگ
            var colors = ['#FF5733', '#33FF57', '#5733FF', '#FFFF33', '#33FFFF', '#FF33FF'];
            // اندازه لیست کدهای رنگ
            var colorCount = colors.length;

            // انتخاب تمام المان‌های متناظر با کدهای رنگ
            var $matches = $('.match');
            var $matchItems = $('.matchItem:nth-child(2n) > div:after, .matchItem:nth-child(2n-1) > div:after');
            let $color = colors[Math.floor(Math.random() * colors.length)];
            // تعیین پس‌زمینه المان‌ها با استفاده از کدهای رنگ
            console.log($color);
            var redAfter = jQuery('<style>.container:after{border:1px solid #F00; }</style>');
            var blueAfter = jQuery('<style>.container:after{border:1px solid #00f; }</style>');


            $matches.each(function (index) {
                $(this).append(redAfter)
                //$(this).css('background-color', $color);
            });

            $matchItems.each(function (index) {
                $(this).append(blueAfter)

            });


        });



        function printBracket(){
            showLoader();
            const size = [400,600];
            let bracketWindow = window.open('', 'PRINT', `width=${size[0]},height=${size[1]},resizable=0`);
            bracketWindow.document.write(`<html>
                                            <head>
                                                ${document.querySelector('head').innerHTML}
                                                <style type="text/css" media="print">
                                                    @media print {
                                                        body {
                                                            print-color-adjust: exact;
                                                            -webkit-print-color-adjust: exact;
                                                        }
                                                    }
                                                    @page {
                                                        size:A4 landscape;
                                                        margin-left: 0px;
                                                        margin-right: 0px;
                                                        margin-top: 0px;
                                                        margin-bottom: 0px;
                                                        margin: 0;
                                                        print-color-adjust: exact;
                                                        -webkit-print-color-adjust: exact;
                                                    }
                                                </style>
                                            </head>
                                            <body class="print-bracket">
                                                <div class="tournament">
                                                    <div class="container">
                                                        <div class="head">
                                                            <div id="qrcode"></div>
                                                            <div class="competition-title"><a href="{{$competition->url()}}" title="{{$competition->title}}">{{$competition->title}}</a></div>
                                                        </div>
                                                        ${document.querySelector('.brackets').outerHTML}
                                                    </div>
                                                </div>
                                            </body>
                                        </html>`);
            bracketWindow.focus(); // necessary for IE >= 10*/
            const domListener = setInterval(function(){
                if (document.getElementsByClassName("print-bracket")){
                    try{
                        new QRCode(bracketWindow.document.getElementById('qrcode'), {
                            text: `{{$competition->url()}}`,
                            width: 128,
                            height: 128,
                            colorDark : "#000000",
                            colorLight : "#ffffff",
                            correctLevel : QRCode.CorrectLevel.H
                        });
                        closeLoader();
                        bracketWindow.print();
                        bracketWindow.document.close(); // necessary for IE >= 10
                        bracketWindow.close();
                    }catch (e){
                        //err
                    }
                    clearTimeout(domListener);
                }
            },300);
        }
    </script>
@endsection

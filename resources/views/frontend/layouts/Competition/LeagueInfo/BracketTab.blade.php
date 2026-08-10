<style>
    @media (max-width: 991px) {
        .competition-bracket-tab .container {
            padding-left: 16px;
            padding-right: 16px;
        }

        .competition-bracket-tab__stage-switch {
            display: flex;
            align-items: center;
            gap: 4px;
            width: 100%;
            min-height: 42px;
            margin-bottom: 16px;
            padding: 4px;
            overflow-x: auto;
            border-radius: 12px;
            background: var(--post-card-bg, #f5f5f5);
            scrollbar-width: none;
        }

        .competition-bracket-tab__stage-switch::-webkit-scrollbar {
            display: none;
        }

        .competition-bracket-tab__stage-button {
            flex: 1 0 88px;
            min-width: 88px;
            min-height: 34px;
            padding: 7px 12px;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: #181d27;
            font-size: 14px;
            font-weight: 600;
            line-height: 20px;
            white-space: nowrap;
            transition: background-color .2s ease, color .2s ease;
        }

        .competition-bracket-tab__stage-button.is-active {
            background: #181d27;
            color: #fafafa;
        }

        .competition-bracket-tab .brackets {
            display: flex;
            flex-direction: column;
            gap: 16px;
            margin-bottom: 0;
        }

        .competition-bracket-tab .brackets > div {
            margin-left: 0 !important;
            margin-right: 0 !important;
            flex-basis: auto;
            width: 100%;
        }

        .competition-bracket-tab .brackets > div:not(.is-active) {
            display: none;
        }

        .competition-bracket-tab .brackets > div > header {
            display: none;
        }

        .competition-bracket-tab .brackets > div > ul {
            gap: 16px;
        }

        .competition-bracket-tab .matchItem {
            margin-bottom: 0;
            display: block;
        }

        .competition-bracket-tab .matchItem::before,
        .competition-bracket-tab .matchItem::after,
        .competition-bracket-tab .matchItem > div::before,
        .competition-bracket-tab .matchItem > div::after {
            display: none !important;
        }

        .competition-bracket-tab .match {
            background: var(--post-card-bg, #f5f5f5) !important;
            border: 0;
            border-radius: 12px;
            overflow: hidden;
            padding: 0 !important;
            box-shadow: none !important;
        }

        .competition-bracket-tab .winner-brackt,
        .competition-bracket-tab .loser-brackt,
        .competition-bracket-tab .match > .font-weight-bold.text-center {
            margin: 0 !important;
            min-height: 60px;
            padding: 16px !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            font-size: 14px;
            line-height: 20px;
        }

        .competition-bracket-tab .match > div + div {
            border-top: 1px solid rgba(204, 139, 139, 0.24);
        }

        .competition-bracket-tab .winner-brackt {
            background: radial-gradient(83.95% 83.95% at 50% 50%, rgba(0, 180, 66, 1) 0%, rgba(0, 78, 29, 1) 100%);
            color: #fff;
        }

        .competition-bracket-tab .winner-brackt .score,
        .competition-bracket-tab .winner-brackt em {
            color: #fff !important;
        }

        .competition-bracket-tab .loser-brackt,
        .competition-bracket-tab .match > .font-weight-bold.text-center {
            background: var(--post-card-bg, #f5f5f5) !important;
            color: #414651 !important;
        }

        .competition-bracket-tab .loser-brackt .score,
        .competition-bracket-tab .loser-brackt em {
            color: #414651 !important;
        }

        .competition-bracket-tab .pic-abator-braket {
            width: 28px;
            height: 28px;
            margin-left: 8px;
            box-shadow: none;
        }

        .competition-bracket-tab .score {
            font-size: 16px;
            line-height: 24px;
        }

        .competition-bracket-tab .playing .match {
            border-radius: 12px;
        }

        .competition-bracket-tab .playing .match .online-play {
            right: 8px;
            bottom: 8px;
            font-size: 18px;
        }

        .competition-bracket-tab .playing .match .online-play::after {
            left: 50%;
            font-size: 10px;
        }

        body.light-mode .competition-bracket-tab .brackets > div > header {
            display: none;
        }

        body.light-mode .competition-bracket-tab__stage-switch {
            background: #f5f5f5;
        }

        body.light-mode .competition-bracket-tab__stage-button {
            color: #181d27;
        }

        body.light-mode .competition-bracket-tab__stage-button.is-active {
            background: #181d27;
            color: #fafafa;
        }

        body.light-mode .competition-bracket-tab .match {
            background: #f5f5f5 !important;
        }

        body.light-mode .competition-bracket-tab .loser-brackt,
        body.light-mode .competition-bracket-tab .match > .font-weight-bold.text-center {
            background: #f5f5f5 !important;
            color: #414651 !important;
        }
    }
</style>
<div data-tabc="apps-b" data-parent="popular" class="competition-bracket-tab">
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
            <div class="competition-bracket-tab__stage-switch" hidden></div>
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

<script>
    (function () {
        document.querySelectorAll('.competition-bracket-tab').forEach(function (container) {
            if (container.dataset.stageSwitchInitialized === 'true') {
                return;
            }

            container.dataset.stageSwitchInitialized = 'true';

            var switcher = container.querySelector('.competition-bracket-tab__stage-switch');
            var panels = Array.from(container.querySelectorAll('.brackets > div'));

            if (!switcher || panels.length < 2) {
                return;
            }

            var syncStagePanels = function (activeIndex) {
                var isMobile = window.innerWidth <= 991;

                panels.forEach(function (panel, index) {
                    var isActive = index === activeIndex;

                    panel.classList.toggle('is-active', !isMobile || isActive);
                    panel.toggleAttribute('hidden', isMobile && !isActive);
                });

                switcher.hidden = !isMobile;

                Array.from(switcher.querySelectorAll('.competition-bracket-tab__stage-button')).forEach(function (button, index) {
                    var isActive = index === activeIndex;

                    button.classList.toggle('is-active', isActive);
                    button.setAttribute('aria-selected', isActive ? 'true' : 'false');
                });
            };

            panels.forEach(function (panel, index) {
                var header = panel.querySelector('header');
                var button = document.createElement('button');

                button.type = 'button';
                button.className = 'competition-bracket-tab__stage-button';
                button.textContent = header ? header.textContent.trim() : 'مرحله ' + (index + 1);
                button.setAttribute('role', 'tab');
                button.addEventListener('click', function () {
                    syncStagePanels(index);
                });

                switcher.appendChild(button);
            });

            syncStagePanels(0);

            window.addEventListener('resize', function () {
                var activeButtonIndex = Array.from(switcher.querySelectorAll('.competition-bracket-tab__stage-button')).findIndex(function (button) {
                    return button.classList.contains('is-active');
                });

                syncStagePanels(activeButtonIndex === -1 ? 0 : activeButtonIndex);
            });
        });
    })();
</script>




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

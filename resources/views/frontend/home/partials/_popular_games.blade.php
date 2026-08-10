    <section class="popular-games-custom dark-mode py-5 position-relative">


        <div class="container container--1500 text-center d-flex flex-column align-items-center justify-content-center">

            <h2 id="main-title" class="fw-black mb-5 display-6 tracking-tight">
                بازی‌های پرطرفدار
                </em>
            </h2>

            <!-- Swiper Slider -->
            <div class="swiper mySwiper">
                <div class="swiper-wrapper">
                    @foreach($popularGames as $game)
                        <div class="swiper-slide">
                            <a href="{{ $game['url'] ?? '#' }}" title="{{ $game['title'] ?? '' }}">
                                <img src="{{ $game['picture'] ?? '' }}" alt="{{ $game['title'] ?? '' }}">
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Dynamic Pillars Architecture -->
            <div id="pillars-container" class="pillars-wrapper mx-auto"></div>

            <!-- Call To Action Description Footer -->
            <div class="mx-auto mt-4 px-3 text-center text-white popular-games__footer" style="max-width: 640px; width: 90%; position: absolute; bottom: 18%; left: 50%; transform: translateX(-50%); z-index: 5500;">
                <p id="description-text" class="fw-bold lh-lg mb-4 text-white" style="font-size: 30px">
                    به جمع بازیکنان حرفه‌ای بپیوند، تورنومنت دلخواهت را پیدا کن و برای صدر جدول بجنگ!
                </p>

                <a href="#" class="btn btn-custom-green">
                    همین حالا شروع کنید
                </a>
            </div>

        </div>
    </section>

    <!-- Styles for Section -->
    <style>
        .popular-games-custom {
            font-family: YekanBakh, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow-x: hidden;
            transition: background-color 0.5s ease, color 0.5s ease;
        }

        .popular-games-custom {
            background-color: #0A0B0D;
            color: #FFFFFF;
        }

        body.light-mode .popular-games-custom {
            background-color: #FFFFFF;
            color: #333333;
        }

        /* Swiper Setup */
        .popular-games-custom .swiper {
            width: 100%;
            height: 481px;
            padding-top: 20px;
            position: relative;
            z-index: 50;
        }

        .popular-games-custom .swiper-slide {
            width: 375px;
            height: 481px;
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0,0,0,0.35);
            transition: transform 0.3s ease;
        }

        .popular-games-custom .swiper-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
        }

        /* Pillars Architecture */
        .popular-games-custom .pillars-wrapper {
            position: relative;
            width: 100%;
            margin-top: -120px;
            z-index: 400;
            display: flex;
            justify-content: space-between;
            padding: 0 15px;
            pointer-events: none;
        }

        .popular-games-custom .pillar {
            width: 6%;
            height: 350px;
            border-radius: 0 0 8px 8px;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            transition: background 0.3s ease, box-shadow 0.3s ease;
        }

        /* Buttons & Title Styling */
        .popular-games-custom .btn-custom-green {
            background: linear-gradient(180deg, #00B442 0%, #004E1D 100%);
            display: inline-flex;
            height: 44px;
            padding: 0 24px;
            justify-content: center;
            align-items: center;
            gap: 8px;
            color: white;
            font-weight: 700;
            border-radius: 12px;
            transition: all 0.3s ease;
            border: 2px solid rgba(255, 255, 255, 0.40);
            box-shadow: 0 0 1px 0 #B7B7B7, 0 4px 12px 0 rgba(116, 116, 116, 0.24);
            text-decoration: none;
        }

        .popular-games-custom .btn-custom-green:hover {
            background: linear-gradient(90deg, #00A859 0%, #00C266 100%);
            box-shadow: 0 6px 24px rgba(0, 168, 89, 0.5);
            transform: translateY(-1px);
            color: white;
        }

        .popular-games-custom .btn-custom-green:active {
            transform: scale(0.96);
        }

        .popular-games-custom #main-title {
            background: var(--title-dark, linear-gradient(90deg, #FFF 0%, #868686 100%));
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 64px;
            text-align: center;
            font-style: normal;
            font-weight: 725;
            line-height: normal;
        }
    </style>


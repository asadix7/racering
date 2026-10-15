{{-- Expects: optional $suggestedCompetitions --}}
@if(isset($suggestedCompetitions) && $suggestedCompetitions->count() > 0)
<div class="blog__suggested">
    <div class="container">
        <div class="blog__suggested-box">
            <h2 class="blog__suggested-title">مسابقات پیشنهادی</h2>
            <div class="blog__suggested-wrap">
                <div class="swiper-container blog-suggested-swiper">
                    <div class="swiper-wrapper">
                        @foreach($suggestedCompetitions as $competition)
                            <div class="swiper-slide blog__suggested-slide">
                                <x-competition-card :competition="$competition" />
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

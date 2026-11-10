{{-- Content of the "competition ended" post (Figma 14:77945). Props: $tweet, $competition --}}
<div class="champion-post__content">
    <img class="champion-post__confetti" src="{{ asset('assets/img/icons/champion-confetti.svg') }}" alt="">

    <p class="champion-post__title">{{ $tweet->title }}</p>

    <div class="champion-post__trophy">
        <img src="{{ asset('assets/img/champion-trophy.png') }}" alt="{{ $competition->title }}">
    </div>

    <a href="{{ $competition->url() }}" title="{{ $competition->title }}" class="champion-post__btn">مشاهده نتایج</a>
</div>

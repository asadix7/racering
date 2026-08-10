
<section class="th-top-hosts-section position-relative py-5">

        <div class="th-green-blur-bg-wrapper">
            <svg viewBox="0 0 1335 1456" fill="none" xmlns="http://www.w3.org/2000/svg">
                <g filter="url(#filter0_f_th_hosts)">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M677.823 406.965C765.454 394.866 874.691 342.458 933.099 408.906C991.885 475.784 901.815 575.203 903.956 664.226C906.215 758.153 990.774 849.707 945.682 932.13C894.985 1024.8 782.21 1093.63 677.823 1077.57C577.616 1062.15 541.187 942.584 481.379 860.704C435.801 798.305 375.29 741.5 375.905 664.226C376.516 587.376 425.987 520.686 484.478 470.847C538.189 425.081 607.927 416.616 677.823 406.965Z" fill="#00B442" fill-opacity="0.7"/>
                </g>
                <defs>
                    <filter id="filter0_f_th_hosts" x="0" y="-0.0000915527" width="1334.8" height="1455.8" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB">
                        <feFlood flood-opacity="0" result="BackgroundImageFix"/>
                        <feBlend mode="normal" in="SourceGraphic" in2="BackgroundImageFix" result="shape"/>
                        <feGaussianBlur stdDeviation="187.95" result="effect1_foregroundBlur_th_hosts"/>
                    </filter>
                </defs>
            </svg>
        </div>

    @if(isset($topHosts) && $topHosts->count() > 0)
        <div class="container container--1500 th-relative-content">
            <div class="d-flex justify-content-between align-items-center mb-5 flex-row-reverse">
                <a href="#" class="btn th-btn-view-all d-none d-md-block">مشاهده همه</a>
                <h2 class="th-hosts-section-title">برترین برگزارکنندگان</h2>
            </div>

            <div class="row g-4 row-cols-1 row-cols-sm-2 row-cols-md-4 justify-content-center">
                @foreach($topHosts as $host)
                    <div class="col">
                        <div class="th-host-card-box text-center">
                            <div class="th-host-avatar-wrapper">
                                <a href="{{ $host->url() }}">
                                    <img src="{{ $host->avatar() }}" alt="{{ $host->displayName() }}" class="th-host-avatar-img" onerror="this.src='/assets/img/default.jpg'">
                                </a>
                            </div>
                            <h3 class="th-host-name mb-1">
                                <a href="{{ $host->url() }}" class="text-white text-decoration-none">{{ $host->displayName() }}</a>
                            </h3>
                            <p class="th-host-subtitle mb-5 mt-3">{{ $host->tagline ?? 'جدول قهرمانان رو تو بچین' }}</p>
                            <a href="{{ $host->url() }}" class="th-btn-view-profile">مشاهده پروفایل</a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="text-center mt-5 d-block d-md-none">
                <a href="#" class="btn th-btn-view-all py-2 px-4 w-100" style="max-width: 200px;">مشاهده همه</a>
            </div>
        </div>
    @endif
</section>


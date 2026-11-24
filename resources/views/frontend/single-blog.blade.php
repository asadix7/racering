@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.layouts.master')

@php
    $author = $post->creator();
    $commentsCount = $post->comments()->where('publish', '1')->count();
    $readingTime = $post->readingTime();
    $visitCount = visits($post)->count();
    $rateAverage = number_format((float) $post->rateAverage(), 1);
    $rateCount = $post->rateCount();
    $categories = $post->categories()->get();
    $mentionedUsers = $post->getUserTagsData();
    $selectedRate = (int) ($rate ?? 0);
    $publishDate = verta($post->created_at)->format('j %B Y');
    $bannerHtml = trim((string) getBanner('blog.single-first'));
    $commentsEnabled = $post->active_comments == 0;
@endphp

@section('title', $post->title)

@section('content')
    <section class="post-page">
        <div class="post-page__inner">
            <nav class="post-page__breadcrumb" aria-label="breadcrumb">
                <a href="{{ config('app.url') }}" class="post-page__crumb post-page__crumb--home" title="{{ config('app.name') }}"><i class="pp-ico pp-ico--home"></i></a>
                <i class="pp-ico pp-ico--chevron"></i>
                <a href="{{ route('blog') }}" class="post-page__crumb" title="بلاگ">بلاگ</a>
                <i class="pp-ico pp-ico--chevron"></i>
                <span class="post-page__crumb post-page__crumb--current">{{ \Illuminate\Support\Str::limit($post->title, 50) }}</span>
            </nav>

            <header class="post-page__head">
                <div class="post-page__meta">
                    @if($categories->isNotEmpty())
                        <span class="pp-chips__chip">{{ $categories->first()->name }}</span>
                    @endif
                    <span class="post-page__meta-date">{{ $publishDate }}</span>
                    <span class="post-page__meta-count">{{ $commentsCount }}<i class="pp-ico pp-ico--chat"></i></span>
                </div>
                <h1 class="post-page__title">{{ $post->title }}</h1>
                <p class="post-page__excerpt">{{ $post->excerpt ?: 'بررسی تاثیر شبکه‌های اجتماعی، چت و تعامل کاربران در رشد پلتفرم‌های گیمینگ' }}</p>
            </header>

            @if(!empty($thumbnail))
                <figure class="post-page__cover">
                    <img src="{{ $thumbnail }}" alt="{{ $post->title }}" title="{{ $post->title }}">
                </figure>
            @endif

            <div class="post-page__layout">
                <main class="post-page__main">
                    <article class="post-page__article">
                        <div class="post-page__content">
                            {!! $post->content !!}
                        </div>
                        @if($commentsEnabled)
                            <a href="#comments" class="post-page__article-comments" data-open-comments>
                                <i class="pp-ico pp-ico--chat"></i>
                                <span>مشاهده نظرات ({{ $commentsCount }})</span>
                            </a>
                        @endif
                    </article>

                    @if($commentsEnabled)
                        {{-- Comment thread shared with the dashboard tweet page (cm-* markup) --}}
                        <div class="cm-sheet-wrapper" id="comments" data-comments-sheet data-vote-local>
                            <div class="cm-backdrop" id="cmBackdrop"></div>

                            <div class="cm-sheet" id="cmSheet">
                                <button type="button" class="cm-drag-handle" aria-label="تغییر ارتفاع کامنت‌ها"><span class="cm-drag-bar"></span></button>

                                <div id="cmComposerHome"></div>
                                @if($commentActivate == 1)
                                    <div class="cm-input-area">
                                        @if(auth()->check())
                                            <div class="cm-reply-banner d-none" id="replyStatusBox">
                                                <span>در حال پاسخ به <strong id="replyTargetUser"></strong></span>
                                                <button type="button" id="cancelReplyBtn" class="cm-cancel-reply">✕</button>
                                            </div>
                                            <div class="cm-input-row">
                                                <input type="hidden" id="parentIdInput" value="">
                                                @include('frontend.hashtag.suggest', ['txtName' => 'content', 'txtId' => 'content', 'txtClass' => 'cm-input'])
                                                <span class="cm-v-divider"></span>
                                                <button type="button" id="submitCommentBtn" class="cm-send-btn" aria-label="ارسال کامنت">
                                                    <svg class="cm-icon-send-desktop" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                        <path d="M6.16667 5.26667L13.2417 2.90833C16.4167 1.85 18.1417 3.58333 17.0917 6.75833L14.7333 13.8333C13.15 18.5917 10.55 18.5917 8.96667 13.8333L8.26667 11.7333L6.16667 11.0333C1.40833 9.45 1.40833 6.85833 6.16667 5.26667Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                                                        <path d="M8.26666 11.7333L10.6167 9.375" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                    <svg class="cm-icon-send-mobile" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" style="transform: rotate(180deg) scaleY(-1)">
                                                        <path d="M7.925 3.525L15.0583 7.09167C18.2583 8.69167 18.2583 11.3083 15.0583 12.9083L7.925 16.475C3.125 18.875 1.16667 16.9083 3.56667 12.1167L4.29167 10.675C4.475 10.3083 4.475 9.7 4.29167 9.33333L3.56667 7.88333C1.16667 3.09167 3.13333 1.125 7.925 3.525Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                                                        <path d="M4.46667 10H8.96667" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                    <span class="cm-send-label">ارسال</span>
                                                </button>
                                            </div>
                                            <div id="commentError" class="cm-error" style="display:none;"></div>
                                        @else
                                            <div class="cm-input-row">
                                                <p class="post-page__login"><a href="{{ route('login', ['redirect' => url()->current() . '#comments']) }}">لطفا ابتدا وارد حساب کاربری خود شوید</a></p>
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                <div class="cm-scroll">
                                    <div class="cm-list" id="commentsListWrapper"></div>

                                    <div class="dash-load-more" id="cmLoadMore" style="display:none;">
                                        <button type="button" class="dash-load-more__btn" id="cmLoadMoreBtn">
                                            <span class="dash-load-more__text">مشاهده بیشتر</span>
                                            <span class="dash-load-more__icon">↓</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </main>

                <aside class="post-page__aside pp-aside">
                    <div class="pp-card">
                        <div class="pp-card__inner">
                            <div class="pp-row">
                                <span class="pp-row__label">علاقه‌مندی‌ها</span>
                                <div class="pp-fav saveEvent {{ isset($saved) ? 'active' : '' }}" data-type="{{ $post->getMorphClass() }}" data-id="{{ $post->id }}">
                                    <i class="pp-ico pp-ico--heart"></i>
                                    <span>افزودن به علاقه‌مندی ها</span>
                                </div>
                            </div>
                            <div class="pp-sep"></div>

                            <div class="pp-row">
                                <span class="pp-row__label">زمان مطالعه</span>
                                <span class="pp-row__value">{{ $readingTime }} دقیقه</span>
                            </div>
                            <div class="pp-sep"></div>

                            <div class="pp-row">
                                <span class="pp-row__label">آپدیت</span>
                                <span class="pp-row__value">{{ $post->lastUpdate() }}</span>
                            </div>
                            <div class="pp-sep"></div>

                            <div class="pp-row pp-row--stack pp-row--stack-m">
                                <span class="pp-row__label">دسته بندی</span>
                                <div class="pp-chips">
                                    @forelse($categories as $category)
                                        <a class="pp-chips__chip" href="{{ route('blog.category', $category->slug) }}" title="{{ $category->name }}">{{ $category->name }}</a>
                                    @empty
                                        <span class="pp-chips__chip">بدون دسته‌بندی</span>
                                    @endforelse
                                </div>
                            </div>
                            <div class="pp-sep"></div>

                            <div class="pp-row">
                                <span class="pp-row__label">نویسنده</span>
                                <a class="pp-row__value" href="{{ $author->url() }}">{{ $author->displayName(true) }}</a>
                            </div>
                            <div class="pp-sep"></div>

                            <div class="pp-row">
                                <span class="pp-row__label">دیدگاه ها</span>
                                <span class="pp-row__value pp-row__value--comments">
                                    <span>{{ $commentsCount }}</span>
                                    @if($commentsEnabled)
                                        <button type="button" class="pp-view-btn" data-open-comments>
                                            <span>مشاهده</span>
                                            <i class="pp-ico pp-ico--show"></i>
                                        </button>
                                    @endif
                                </span>
                            </div>
                            <div class="pp-sep"></div>

                            <div class="pp-row">
                                <span class="pp-row__label">بازدید</span>
                                <span class="pp-row__value">{{ number_format($visitCount) }} بازدید</span>
                            </div>
                            <div class="pp-sep"></div>

                            <div class="pp-block" data-mentions-block @if(count($mentionedUsers) == 0) hidden @endif>
                                <div class="pp-row pp-row--stack">
                                    <span class="pp-row__label">کاربرانی که در این مقاله اسم برده شدند</span>
                                    <ul id="listUserTags" class="pp-mentions">
                                        @foreach($mentionedUsers as $userTagData)
                                            <li><a href="{{ $userTagData['url'] }}" title="{{ $userTagData['displayName'] }}">{{ $userTagData['displayName'] }}</a></li>
                                        @endforeach
                                    </ul>
                                </div>
                                <div class="pp-sep"></div>
                            </div>

                            @if(count($tags) > 0)
                                <div class="pp-row pp-row--stack pp-row--stack-m">
                                    <span class="pp-row__label">هشتگ ها</span>
                                    <div class="pp-chips">
                                        @foreach($tags as $tag)
                                            <a class="pp-chips__chip" href="{{ $tag->url() }}" title="{{ $tag->name }}">#{{ \Illuminate\Support\Str::limit($tag->name, 30) }}</a>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="pp-sep"></div>
                            @endif

                            <div class="pp-row">
                                <span class="pp-row__label">امتیاز کاربران</span>
                                <div class="pp-rating">
                                    <div class="pp-rating__line">
                                        <span class="pp-rating__score">{{ $rateAverage }}</span>
                                        <button type="button" class="pp-rating__stars" data-open-rate-modal aria-label="امتیاز دادن">
                                            @for($i = 1; $i <= 5; $i++)
                                                @if($i <= floor($post->rateAverage()))
                                                    <i class="pp-star-on pp-rating__star"></i>
                                                @else
                                                    <i class="pp-ico pp-ico--star pp-rating__star"></i>
                                                @endif
                                            @endfor
                                        </button>
                                    </div>
                                    <span class="pp-rating__votes">{{ number_format($rateCount) }} رای</span>
                                </div>
                            </div>
                            <div class="pp-sep"></div>

                            <div class="pp-row pp-row--stack pp-row--share">
                                <span class="pp-row__label">اشتراک گذاری</span>
                                <div class="pp-share">
                                    <a href="{{ $post->url() }}" title="کپی لینک" data-copy-link><i class="pp-ico pp-ico--link"></i></a>
                                    <a href="https://www.linkedin.com/shareArticle?mini=true&url={{ $post->url() }}" title="لینکدین" target="_blank" rel="nofollow noopener"><i class="pp-ico pp-ico--linkedin"></i></a>
                                    <a href="https://t.me/share/url?url={{ $post->url() }}" title="تلگرام" target="_blank" rel="nofollow noopener"><i class="pp-ico pp-ico--telegram"></i></a>
                                    <a href="https://wa.me/?text={{ $post->url() }}" title="واتس اپ" target="_blank" rel="nofollow noopener"><i class="pp-ico pp-ico--whatsapp"></i></a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pp-card pp-card--ad">
                        <div class="pp-card__inner">
                            @if($bannerHtml !== '')
                                {!! $bannerHtml !!}
                            @else
                                <i class="pp-ico pp-ico--ad"></i>
                                <span>تبلیغات</span>
                            @endif
                        </div>
                    </div>
                </aside>
            </div>

            @if(count($suggestions) > 0)
                <section class="post-page__related">
                    <h2 class="post-page__related-title">مطالب مرتبط</h2>
                    <div class="post-page__related-grid">
                        @foreach($suggestions->take(3) as $suggest)
                            @php
                                $suggestCategory = $suggest->categories()->first();
                                $suggestComments = $suggest->comments()->where('publish', '1')->count();
                            @endphp
                            <article class="pp-item">
                                <a class="pp-item__thumb" href="{{ $suggest->url() }}" title="{{ $suggest->title }}">
                                    <img src="{{ $suggest->getImage() }}" alt="{{ $suggest->title }}" title="{{ $suggest->title }}" loading="lazy">
                                </a>
                                <div class="pp-item__body">
                                    <div class="pp-item__content">
                                        <div class="pp-item__label">
                                            <span class="pp-item__time">
                                                <i class="pp-ico pp-ico--glass"></i>
                                                {{ $suggest->readingTime() }} دقیقه
                                            </span>
                                            @if(!is_null($suggestCategory))
                                                <a class="pp-item__chip" href="{{ route('blog.category', $suggestCategory->slug) }}" title="{{ $suggestCategory->name }}">{{ $suggestCategory->name }}</a>
                                            @endif
                                        </div>
                                        <h3 class="pp-item__title"><a href="{{ $suggest->url() }}" title="{{ $suggest->title }}">{{ $suggest->title }}</a></h3>
                                        <p class="pp-item__excerpt">{{ $suggest->excerpt() }}</p>
                                    </div>
                                    <div class="pp-item__foot">
                                        <div class="pp-item__stats">
                                            <span class="pp-item__stat"><i class="pp-ico pp-ico--eye"></i>{{ number_format(visits($suggest)->count()) }}</span>
                                            <span class="pp-item__stat"><i class="pp-ico pp-ico--chat-sm"></i>{{ $suggestComments }}</span>
                                        </div>
                                        <span class="pp-item__ago">{{ verta($suggest->created_at)->formatDifference() }}</span>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <div class="pp-modal" data-rate-modal>
            <div class="pp-modal__backdrop" data-close-rate-modal></div>
            <div class="pp-modal__card" role="dialog" aria-modal="true" aria-labelledby="post-rate-title">
                <div class="pp-modal__header">
                    <button type="button" class="pp-modal__close" data-close-rate-modal aria-label="بستن"><i class="pp-ico pp-ico--close"></i></button>
                </div>
                <div class="pp-modal__body">
                    <div class="pp-modal__text">
                        <h3 class="pp-modal__title" id="post-rate-title">در حال امتیاز دادن به پست «<b>{{ $post->title }}»</b></h3>
                        <p class="pp-modal__subtitle">امتیاز شما به بهبود کیفیت این محتوا کمک می‌کند.</p>
                    </div>
                    <div class="pp-modal__stars" data-rate-stars>
                        @for($i = 1; $i <= 5; $i++)
                            <button type="button" class="pp-modal__star {{ $i <= $selectedRate ? 'is-active' : '' }}" data-value="{{ $i }}" aria-label="{{ $i }}"></button>
                        @endfor
                    </div>
                    <div class="pp-modal__actions">
                        <button type="button" class="pp-modal__btn pp-modal__btn--confirm" data-confirm-rate>تایید</button>
                        <button type="button" class="pp-modal__btn" data-close-rate-modal>لغو</button>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('script')
    <script>
        $(document).ready(function () {
            const blogContent = $('.post-page__content');
            const rateModal = $('[data-rate-modal]');
            const sheetWrapper = $('[data-comments-sheet]');
            const sheet = document.getElementById('cmSheet');
            const commentList = $('#commentsListWrapper');
            const loadMore = $('#cmLoadMore');
            const commentInput = $('#content');
            const mobileQuery = window.matchMedia('(max-width: 768px)');
            const authed = {{ auth()->check() ? 'true' : 'false' }};
            const canComment = {{ auth()->check() && $commentActivate == 1 ? 'true' : 'false' }};
            const sortComments = 'popular';
            const defaultPlaceholder = commentInput.attr('placeholder');
            const token = $('meta[name="csrf-token"]').attr('content');
            let selectedRate = {{ $selectedRate > 0 ? $selectedRate : '0' }};
            let paginationComments = 1;
            let rendering = false;
            let linkedCommentId = urlParams.get('comment') || urlParams.get('did');
            let replyCard = null;
            let replyMention = null;
            let bodyScrollLockY = 0;

            const icons = {
                reply: '<svg class="cm-reply-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M7.33333 2L4 5.33333L7.33333 8.66667M4 5.33333H9.2C9.94674 5.33333 10.3198 5.33333 10.6051 5.47866C10.8559 5.60649 11.0603 5.81032 11.1882 6.0612C11.3333 6.34613 11.3333 6.71933 11.3333 7.46461V14.0001" stroke="currentColor" stroke-width="1.33333" stroke-linecap="round" stroke-linejoin="round"/></svg>',
                like: '<svg class="cm-action-icon cm-action-icon--like" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M6.23328 15.292L8.81661 17.292C9.14994 17.6254 9.89994 17.792 10.3999 17.792H13.5666C14.5666 17.792 15.6499 17.042 15.8999 16.042L17.8999 9.95871C18.3166 8.79205 17.5666 7.79205 16.3166 7.79205H12.9833C12.4833 7.79205 12.0666 7.37538 12.1499 6.79205L12.5666 4.12538C12.7333 3.37538 12.2333 2.54205 11.4833 2.29205C10.8166 2.04205 9.98328 2.37538 9.64994 2.87538L6.23328 7.95871" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10"/><path d="M1.98328 15.292V7.12533C1.98328 5.95866 2.48328 5.54199 3.64994 5.54199H4.48328C5.64994 5.54199 6.14994 5.95866 6.14994 7.12533V15.292C6.14994 16.4587 5.64994 16.8753 4.48328 16.8753H3.64994C2.48328 16.8753 1.98328 16.4587 1.98328 15.292Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/></svg>',
                dislike: '<svg class="cm-action-icon cm-action-icon--dislike" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M13.7666 4.70801L11.1833 2.70801C10.85 2.37467 10.1 2.20801 9.59998 2.20801H6.43331C5.43331 2.20801 4.34998 2.95801 4.09998 3.95801L2.09998 10.0413C1.68331 11.208 2.43331 12.208 3.68331 12.208H7.01665C7.51665 12.208 7.93331 12.6247 7.84998 13.208L7.43331 15.8747C7.26665 16.6247 7.76665 17.458 8.51665 17.708C9.18331 17.958 10.0166 17.6247 10.35 17.1247L13.7666 12.0413" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10"/><path d="M18.0166 4.70833V12.875C18.0166 14.0417 17.5166 14.4583 16.35 14.4583H15.5166C14.35 14.4583 13.85 14.0417 13.85 12.875V4.70833C13.85 3.54167 14.35 3.125 15.5166 3.125H16.35C17.5166 3.125 18.0166 3.54167 18.0166 4.70833Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/></svg>',
                thread: '<svg class="cm-action-icon cm-thread-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M6.25814 16.5015C7.35938 17.1366 8.63711 17.5 9.9997 17.5C14.1418 17.5 17.5 14.1421 17.5 10C17.5 5.85786 14.1421 2.5 10 2.5C5.85786 2.5 2.5 5.85786 2.5 10C2.5 11.3626 2.86337 12.6403 3.49849 13.7416L3.50095 13.7458C3.56207 13.8518 3.59288 13.9052 3.60684 13.9557C3.62001 14.0033 3.62368 14.0462 3.62031 14.0955C3.61669 14.1484 3.59884 14.2034 3.56224 14.3132L2.92155 16.2352L2.92074 16.2377C2.78557 16.6433 2.71798 16.846 2.76615 16.9811C2.80816 17.0989 2.9014 17.1919 3.01921 17.2339C3.15401 17.282 3.35587 17.2147 3.75962 17.0801L3.76465 17.0783L5.68671 16.4376C5.79614 16.4011 5.85178 16.3826 5.90466 16.379C5.95396 16.3756 5.99648 16.3801 6.04411 16.3932C6.09474 16.4072 6.1482 16.4381 6.2547 16.4995L6.25814 16.5015Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/></svg>'
            };

            function setModalState(isOpen) {
                rateModal.toggleClass('is-open', isOpen);
                $('body').toggleClass('single-blog-rate-open', isOpen);
            }

            function updateSelectedStars(value) {
                selectedRate = value;
                $('[data-rate-stars] [data-value]').each(function () {
                    $(this).toggleClass('is-active', Number($(this).data('value')) <= value);
                });
            }

            function copyText(value) {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(value);
                    return;
                }

                const temp = $('<input>');
                $('body').append(temp);
                temp.val(value).select();
                document.execCommand('copy');
                temp.remove();
            }

            function escapeHtml(value) {
                return $('<div>').text(value == null ? '' : value).html();
            }

            function escapeAttr(value) {
                return escapeHtml(value).replace(/"/g, '&quot;');
            }

            // ── Rating modal ──
            $(document).on('click', '[data-open-rate-modal]', function () {
                setModalState(true);
            });

            $(document).on('click', '[data-close-rate-modal]', function () {
                setModalState(false);
            });

            $(document).on('click', '[data-rate-stars] [data-value]', function () {
                updateSelectedStars(Number($(this).data('value')));
            });

            $(document).on('mouseenter', '[data-rate-stars] [data-value]', function () {
                const value = Number($(this).data('value'));
                $('[data-rate-stars] [data-value]').each(function () {
                    $(this).toggleClass('is-hover', Number($(this).data('value')) <= value);
                });
            });

            $(document).on('mouseleave', '[data-rate-stars]', function () {
                $('[data-rate-stars] [data-value]').removeClass('is-hover');
            });

            $(document).on('click', '[data-confirm-rate]', function () {
                if (!selectedRate) {
                    showDashToast('error', 'لطفا امتیاز خود را انتخاب کنید');
                    return;
                }

                $.ajax({
                    url: `{{ route('api.rate') }}`,
                    type: 'POST',
                    data: {
                        _token: token,
                        type: `{{ $post->getMorphClass() }}`,
                        id: `{{ $post->id }}`,
                        value: selectedRate
                    },
                    success: function (response) {
                        showDashToast(response.ok ? 'success' : 'error', response.msg);

                        if (response.ok) {
                            setModalState(false);
                        }
                    },
                    error: function (xhr) {
                        showError(xhr.status);
                    },
                    beforeSend: function () {
                        showLoader();
                    },
                    complete: function () {
                        closeLoader();
                    }
                });
            });

            $(document).on('click', '[data-copy-link]', function (event) {
                event.preventDefault();
                copyText(`{{ $post->url() }}`);
                showDashToast('success', 'لینک مقاله کپی شد');
            });

            // capture phase: a global keydown handler in app.js throws and would stop later jQuery handlers
            document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape') {
                    return;
                }

                if (rateModal.hasClass('is-open')) {
                    setModalState(false);
                }

                closeCommentSheet();
            }, true);

            // ── Comments sheet (mobile) / anchor scroll (desktop) ──
            function lockBodyScroll() {
                bodyScrollLockY = window.scrollY || window.pageYOffset || 0;
                $('body').css({position: 'fixed', top: -bodyScrollLockY + 'px', left: 0, right: 0, width: '100%'});
            }

            function unlockBodyScroll() {
                $('body').css({position: '', top: '', left: '', right: '', width: ''});
                window.scrollTo(0, bodyScrollLockY);
            }

            function resizeCommentInput() {
                if (!commentInput.length) {
                    return;
                }

                commentInput[0].style.height = 'auto';
                commentInput[0].style.height = Math.min(commentInput[0].scrollHeight, 160) + 'px';
            }

            function syncCommentSheetHeight() {
                if (!sheet || !mobileQuery.matches || !sheetWrapper.hasClass('cm-sheet-active')) {
                    return;
                }

                sheet.style.setProperty(
                    '--cm-sheet-height',
                    commentInput.val().length ? 'calc(100dvh - 149px)' : 'calc(100dvh - 350px)'
                );
            }

            function openCommentSheet() {
                if (!sheet || !mobileQuery.matches) {
                    return;
                }

                if (!sheetWrapper.hasClass('cm-sheet-active')) {
                    lockBodyScroll();
                }

                sheetWrapper.addClass('cm-sheet-active');
                resizeCommentInput();
                syncCommentSheetHeight();
            }

            function closeCommentSheet() {
                if (!sheet || !sheetWrapper.hasClass('cm-sheet-active')) {
                    return;
                }

                unlockBodyScroll();
                sheetWrapper.removeClass('cm-sheet-active');
                sheet.style.removeProperty('--cm-sheet-height');
            }

            // The same composer is used for the post and for replies at any depth.
            function positionCommentComposer($card) {
                replyCard = $card && $card.length ? $card : null;
                const composer = $('.cm-input-area');

                // On mobile the composer stays pinned above the scrolling list
                if (replyCard && !mobileQuery.matches) {
                    replyCard.children('.cm-footer').after(composer);
                } else {
                    $('#cmComposerHome').after(composer);
                }

                resizeCommentInput();
            }

            // bound directly on the elements: a global delegated handler for anchors would otherwise swallow the click
            $('[data-open-comments]').on('click', function (event) {
                event.preventDefault();

                if (mobileQuery.matches) {
                    openCommentSheet();
                } else {
                    sheetWrapper[0].scrollIntoView({behavior: 'smooth', block: 'start'});
                }
            });

            $('#cmBackdrop').on('click', closeCommentSheet);

            mobileQuery.addEventListener('change', function () {
                if (!mobileQuery.matches) {
                    closeCommentSheet();
                }

                positionCommentComposer(replyCard);
            });

            if (sheet) {
                const handle = sheet.querySelector('.cm-drag-handle');
                let sheetDrag = null;

                handle.addEventListener('pointerdown', function (event) {
                    if (event.button !== 0) {
                        return;
                    }

                    sheetDrag = {y: event.clientY, height: sheet.getBoundingClientRect().height};
                    handle.setPointerCapture(event.pointerId);
                    event.preventDefault();
                });

                handle.addEventListener('pointermove', function (event) {
                    if (!sheetDrag) {
                        return;
                    }

                    const height = Math.max(180, Math.min(window.innerHeight - 56, sheetDrag.height + sheetDrag.y - event.clientY));
                    sheet.style.setProperty('--cm-sheet-height', height + 'px');
                });

                handle.addEventListener('pointerup', function (event) {
                    if (!sheetDrag) {
                        return;
                    }

                    const distance = event.clientY - sheetDrag.y;
                    if (Math.abs(distance) < 5) {
                        const expanded = sheet.getBoundingClientRect().height > window.innerHeight * 0.8;
                        sheet.style.setProperty('--cm-sheet-height', expanded ? '62dvh' : 'calc(100dvh - 356px)');
                    } else if (sheet.getBoundingClientRect().height <= 190 && distance > 80) {
                        closeCommentSheet();
                    }

                    sheetDrag = null;
                });

                handle.addEventListener('pointercancel', function () {
                    sheetDrag = null;
                });

                handle.addEventListener('keydown', function (event) {
                    if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
                        event.preventDefault();
                        sheet.style.setProperty('--cm-sheet-height', event.key === 'ArrowUp' ? 'calc(100dvh - 56px)' : '62dvh');
                    }
                });
            }

            // ── Comment interactions ──
            $(document).on('click', '.cm-toggle-replies-btn', function (event) {
                event.stopPropagation();
                const button = $(this);
                const box = $('#replies-of-' + String(button.data('target')).replace('nested-', ''));
                const isOpen = box.is(':visible');

                if (isOpen && box.find('.cm-input-area').length) {
                    $('#cancelReplyBtn').trigger('click');
                }

                box.slideToggle(200);
                const toggles = $('.cm-toggle-replies-btn').filter(function () {
                    return $(this).data('target') === button.data('target');
                });
                toggles.toggleClass('active', !isOpen).attr('aria-expanded', String(!isOpen));
                toggles.find('.toggle-label').text(isOpen ? 'مشاهده' : 'بستن');
            });

            $(document).on('click', '.cm-menu-toggle', function (event) {
                event.stopPropagation();
                const menu = $('#cmMenu' + $(this).data('comment-id'));
                $('.cm-comment-dropdown').not(menu).hide();
                menu.toggle();
            });

            $(document).on('click', function () {
                $('.cm-comment-dropdown').hide();
            });

            $(document).on('click', '.cm-copy-link', function () {
                const url = window.location.origin + window.location.pathname + '?did=' + $(this).data('id') + '#comment-' + $(this).data('id');
                copyText(url);
                showDashToast('success', 'لینک کامنت کپی شد');
            });

            $(document).on('click', '.cm-delete-comment', async function () {
                const id = $(this).data('id');

                if (!await showDashConfirm({title: 'آیا می‌خواهید این کامنت را حذف کنید؟', confirmText: 'حذف کامنت'})) {
                    return;
                }

                $.ajax({
                    url: `{{ route('blog.single.comment.delete', '__ID__') }}`.replace('__ID__', id),
                    type: 'GET',
                    success: function (response) {
                        showDashToast(response.ok ? 'success' : 'error', response.msg);

                        if (response.ok) {
                            setTimeout(function () {
                                window.location.reload();
                            }, 700);
                        }
                    },
                    error: function (xhr) {
                        showError(xhr.status);
                    }
                });
            });

            // Like / dislike: the server answers with the authoritative state of both buttons
            const voteUrls = {
                like: `{{ route('api.toggleLike') }}`,
                dislike: `{{ route('api.toggleDislike') }}`
            };

            function sendVote(element, kind) {
                const selector = '[data-type="' + element.data('type') + '"][data-id="' + element.data('id') + '"]';
                const like = $('[data-comments-sheet] .toggleLikeEvent' + selector);
                const dislike = $('[data-comments-sheet] .toggleDislikeEvent' + selector);
                const both = like.add(dislike);

                if (both.data('voting')) {
                    return;
                }

                both.data('voting', true);

                $.ajax({
                    url: voteUrls[kind],
                    type: 'POST',
                    data: {_token: token, type: element.data('type'), id: element.data('id')},
                    success: function (response) {
                        if (!response.ok) {
                            showDashToast('error', response.msg);
                            return;
                        }

                        like.find('.like-count').text(response.likes);
                        dislike.find('.dislike-count').text(response.dislikes);
                        like.toggleClass('active', !!response.liked);
                        dislike.toggleClass('active', !!response.disliked);
                    },
                    error: function (xhr) {
                        showError(xhr.status);
                    },
                    complete: function () {
                        both.data('voting', false);
                    }
                });
            }

            $(document).on('click', '[data-comments-sheet] .toggleLikeEvent', function () {
                sendVote($(this), 'like');
            });

            $(document).on('click', '[data-comments-sheet] .toggleDislikeEvent', function () {
                sendVote($(this), 'dislike');
            });

            // Reply composer
            $(document).on('click', '.reply-trigger-btn', function () {
                const card = $(this).closest('.cm-card');
                const name = card.attr('data-username');

                replyMention = {name: name, url: card.attr('data-user-url')};
                $('#replyTargetUser').text('@' + name);
                $('#replyStatusBox').removeClass('d-none');
                positionCommentComposer(card);
                $('#parentIdInput').val(card.attr('data-id'));
                commentInput.attr('placeholder', 'پاسخ به @' + name + '...').focus();
                openCommentSheet();
            });

            $('#cancelReplyBtn').on('click', function () {
                replyMention = null;
                $('#replyStatusBox').addClass('d-none');
                positionCommentComposer();
                $('#parentIdInput').val('');
                commentInput.attr('placeholder', defaultPlaceholder);
            });

            commentInput.on('input', function () {
                $(this).closest('.cm-input-row').toggleClass('cm-input-row--active', this.value.length > 0);
                resizeCommentInput();
                syncCommentSheetHeight();
            }).on('keydown', function (event) {
                if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
                    event.preventDefault();
                    $('#submitCommentBtn').trigger('click');
                }
            });

            $('#submitCommentBtn').on('click', function () {
                const content = commentInput.val().trim();
                const error = $('#commentError').hide();

                if (!content) {
                    error.text('لطفاً متن را وارد کنید').show();
                    return;
                }

                sendComment(null, content, parseInt($('#parentIdInput').val()) || null, $(this));
            });

            const mentionElements = blogContent.find('a.mention');
            if (mentionElements.length > 0) {
                let htmlRender = '';
                mentionElements.each(function () {
                    htmlRender += `<li><a href="${$(this).attr('href')}" title="${$(this).attr('data-username')}">${escapeHtml($(this).text())}</a></li>`;
                });
                $('#listUserTags').append(htmlRender);
                $('[data-mentions-block]').prop('hidden', false);
            }

            // ── Comments loading ──
            $('#cmLoadMoreBtn').on('click', function () {
                if (!rendering) {
                    getComments();
                }
            });

            window.getComments = function () {
                rendering = true;
                $('#cmLoadMoreBtn').prop('disabled', true);
                $.ajax({
                    url: `{{ route('blog.single.comments', $post->slug) }}`,
                    type: 'GET',
                    data: {
                        _token: token,
                        page: paginationComments,
                        did: {{ $requestData->get('did') ?? 0 }},
                        comment: {{ $requestData->get('comment') ?? 0 }},
                        sort: sortComments
                    },
                    success: function (response) {
                        if (response.countAll > 0) {
                            response.items.forEach(function (item) {
                                pushComment(item);
                            });

                            loadMore.toggle(!!response.hasMore);
                        } else if (paginationComments === 1) {
                            commentList.html('<p class="cm-empty" id="noCommentsMsg">دیدگاهی یافت نشد</p>');
                            loadMore.hide();
                        }

                        rendering = false;
                        revealLinkedComment(!!response.hasMore);
                    },
                    error: function (xhr) {
                        rendering = false;
                        showError(xhr.status);
                    },
                    complete: function () {
                        $('#cmLoadMoreBtn').prop('disabled', false);
                    }
                });

                paginationComments++;
            };

            // A shared link (?did=) or a freshly posted comment (?comment=) may sit on a later page
            function revealLinkedComment(hasMore) {
                if (!linkedCommentId) {
                    return;
                }

                const target = $('#comment-' + linkedCommentId).first();
                if (!target.length) {
                    if (hasMore) {
                        getComments();
                    } else {
                        linkedCommentId = null;
                    }
                    return;
                }

                linkedCommentId = null;
                target.parents('.cm-nested').each(function () {
                    $(this).show();
                    $('.cm-toggle-replies-btn[data-target="nested-' + this.id.replace('replies-of-', '') + '"]')
                        .addClass('active').attr('aria-expanded', 'true').find('.toggle-label').text('بستن');
                });
                openCommentSheet();
                setTimeout(function () {
                    target[0].scrollIntoView({behavior: 'smooth', block: 'center'});
                    target.addClass('cm-highlight');
                    setTimeout(function () {
                        target.removeClass('cm-highlight');
                    }, 2000);
                }, 300);
            }

            function replyButton(position) {
                return canComment ? `
                    <button type="button" class="cm-reply-btn cm-reply-btn--${position} reply-trigger-btn">${icons.reply}<span>پاسخ</span></button>` : '';
            }

            function commentHtml(comment, nested, rootId, parent, flatReplies) {
                const date = `${comment.date.day} ${comment.date.month} ${comment.date.year}`;
                const user = comment.user;
                const title = !nested && comment.title != null ? `<b>${escapeHtml(comment.title)}</b> ` : '';
                const mention = parent ? `<a href="${parent.user.url}" class="cm-reply-mention">@${escapeHtml(parent.user.name)}</a> ` : '';
                const tags = (comment.user_tags || []).map(function (item) {
                    const url = `{{ route('dashboard.user.profile', '__USERNAME__') }}`.replace('__USERNAME__', encodeURIComponent(item));
                    return `<a href="${url}" class="cm-reply-mention">@${escapeHtml(item)}</a>`;
                }).join(' ');
                const repliesCount = flatReplies ? flatReplies.length : 0;
                const threadButton = repliesCount > 0 ? `
                    <button type="button" class="cm-reaction-btn cm-desktop-label cm-thread-count cm-toggle-replies-btn" data-count="${repliesCount}" data-target="nested-${comment.id}" title="مشاهده پاسخ‌ها">
                        ${icons.thread}<span><span class="replies-count">${repliesCount}</span> پاسخ</span>
                    </button>` : '';
                const threadRow = repliesCount > 0 ? `
                    <div class="cm-replies-toggle-row">
                        <button type="button" class="cm-replies-stat cm-toggle-replies-btn" data-count="${repliesCount}" data-target="nested-${comment.id}">
                            <span class="toggle-label">مشاهده</span> <span class="replies-count">${repliesCount}</span> پاسخ
                        </button>
                    </div>` : '';
                const nestedBox = nested ? '' : `
                    <div class="cm-nested" id="replies-of-${comment.id}" style="display:none;">${(flatReplies || []).map(function (reply) {
                        return commentHtml(reply.data, true, rootId, reply.parent);
                    }).join('')}</div>`;
                const reportItem = authed && !comment.canDelete ? `
                    <button type="button" class="post-dropdown-item text-danger report_comment" data-type="Comment" data-id="${comment.id}"><span class="icon-alert-tiangle"></span> گزارش تخلف</button>` : '';
                const deleteItem = comment.canDelete ? `
                    <button type="button" class="post-dropdown-item text-danger cm-delete-comment" data-id="${comment.id}"><span class="icon-trash"></span> حذف کامنت</button>` : '';

                return `
                <div class="cm-card ${nested ? 'cm-card--nested' : ''}" id="comment-${comment.id}" data-id="${comment.id}" data-root-id="${rootId}" data-username="${escapeAttr(user.name)}" data-user-url="${user.url}">
                    <div class="cm-header">
                        <div class="cm-meta">
                            <a href="${user.url}"><img src="${user.avatar}" onerror='this.src="/assets/img/default.jpg"' alt="" class="cm-avatar ${nested ? 'cm-avatar--sm' : ''}"></a>
                            <a href="${user.url}" class="cm-name">${user.blueTick} ${escapeHtml(user.name)}</a>
                            <span class="cm-date">${date}</span>
                        </div>
                        <div class="cm-header-left">${replyButton('header')}
                            <div style="position:relative;z-index:9999;">
                                <button type="button" class="cm-more cm-menu-toggle" data-comment-id="${comment.id}" aria-label="گزینه‌های کامنت">
                                    <img src="{{ asset('assets/img/icons/more-horizontal.svg') }}" alt="" class="cm-more-icon">
                                </button>
                                <div class="post-dropdown-menu cm-comment-dropdown" id="cmMenu${comment.id}" style="display:none;">
                                    <button type="button" class="post-dropdown-item cm-copy-link" data-id="${comment.id}"><span class="icon-share"></span> کپی لینک کامنت</button>${reportItem}${deleteItem}
                                </div>
                            </div>
                        </div>
                    </div>
                    <p class="cm-text">${title}${mention}${escapeHtml(comment.content)}${tags ? ' ' + tags : ''}</p>
                    <div class="cm-footer">${replyButton('footer')}
                        <div class="cm-reactions">
                            <span class="cm-reaction-btn toggleLikeEvent ${comment.liked ? 'active' : ''}" data-type="Comment" data-id="${comment.id}" title="پسندیدن">
                                ${icons.like}<span class="like-count">${comment.likes}</span><span class="cm-desktop-label">نفر پسندیدن</span>
                            </span>
                            <span class="cm-reaction-btn toggleDislikeEvent ${comment.disliked ? 'active' : ''}" data-type="Comment" data-id="${comment.id}" title="دیسلایک">
                                ${icons.dislike}<span class="dislike-count" style="display:none;">${comment.dislikes}</span><span class="cm-desktop-label">دیسلایک</span>
                            </span>${threadButton}
                        </div>
                    </div>${threadRow}${nestedBox}
                </div>`;
            }

            // Replies of replies are flattened onto the root comment's own thread, in reply order
            function flattenReplies(root) {
                const flat = [];
                const queue = (root.replies || []).map(function (reply) {
                    return {data: reply, parent: root};
                });

                while (queue.length) {
                    const item = queue.shift();
                    flat.push(item);
                    (item.data.replies || []).forEach(function (reply) {
                        queue.push({data: reply, parent: item.data});
                    });
                }

                return flat;
            }

            window.pushComment = function (comment, location = 'bottom') {
                const card = $(commentHtml(comment, false, comment.id, null, flattenReplies(comment)));
                const divider = commentList.children('.cm-card').length ? '<div class="cm-divider"></div>' : '';

                $('#noCommentsMsg').remove();

                if (location === 'top') {
                    commentList.prepend(divider).prepend(card);
                } else {
                    commentList.append(divider).append(card);
                }
            };

            window.sendComment = function (title, content, parent_id = null, button = null) {
                const data = {
                    _token: token,
                    title: title,
                    content: content
                };

                if (parent_id) {
                    data.parent_id = parent_id;
                }

                $.ajax({
                    url: `{{ route('blog.single.comments.new', $post->slug) }}`,
                    type: 'POST',
                    data: data,
                    success: function (response) {
                        if (!response.ok) {
                            $('#commentError').text(response.msg || 'خطا').show();
                            return;
                        }

                        showDashToast('success', response.msg);
                        commentInput.val('');
                        if (response.item && response.item.id) {
                            reloadWithQueryStringVars({comment: response.item.id});
                        }
                    },
                    error: function (xhr) {
                        showError(xhr.status);
                    },
                    beforeSend: function () {
                        showLoader();
                        if (button) {
                            button.prop('disabled', true);
                        }
                    },
                    complete: function () {
                        closeLoader();
                        if (button) {
                            button.prop('disabled', false);
                        }
                    }
                });

                return false;
            };

            if (sheetWrapper.length) {
                getComments();
            }
        });
    </script>
@endsection

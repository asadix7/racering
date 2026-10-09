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
                        <div class="post-page__discussion" id="comments" data-comments-sheet>
                            <div class="post-page__handle" data-close-comments><span></span></div>

                            @if($commentActivate == 1)
                                @if(auth()->check())
                                    <div class="post-page__composer">
                                        <form class="post-page__composer-form" onsubmit="return sendComment(null, $(this).find('textarea[name=content]').val(), null, this)">
                                            @include('frontend.hashtag.suggest', ['txtName' => 'content', 'txtId' => 'content'])
                                            <button type="submit" class="post-page__send">
                                                <span>ارسال</span>
                                                <i class="pp-ico pp-ico--send"></i>
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <div class="post-page__composer">
                                        <p class="post-page__login"><a href="{{ route('login') }}">لطفا ابتدا وارد حساب کاربری خود شوید</a></p>
                                    </div>
                                @endif
                            @endif

                            <section class="post-page__comments">
                                <div class="post-page__threads" data-comment-threads></div>
                                <button type="button" class="post-page__load-more" data-load-more hidden>
                                    <span>مشاهده بیشتر</span>
                                    <i class="pp-ico pp-ico--arrow-down"></i>
                                </button>
                            </section>
                        </div>
                    @endif
                </main>

                <aside class="post-page__aside pp-aside">
                    <div class="pp-card">
                        <div class="pp-card__inner">
                            <div class="pp-row">
                                <span class="pp-row__label">علاقه‌مندی‌ها</span>
                                <div class="pp-fav saveEvent {{ isset($saved) ? 'active' : '' }}" data-type="{{ $post->getMorphClass() }}" data-id="{{ $post->id }}">
                                    <span>افزودن به علاقه‌مندی ها</span>
                                    <i class="pp-ico pp-ico--heart"></i>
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
                                <a class="pp-row__value" href="{{ route('users.profile', $author->username) }}">{{ $author->displayName(true) }}</a>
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
                                        <button type="button" class="pp-rating__stars" data-open-rate-modal aria-label="امتیاز دادن">
                                            @for($i = 1; $i <= 5; $i++)
                                                @if($i <= floor($post->rateAverage()))
                                                    <i class="pp-star-on pp-rating__star"></i>
                                                @else
                                                    <i class="pp-ico pp-ico--star pp-rating__star"></i>
                                                @endif
                                            @endfor
                                        </button>
                                        <span class="pp-rating__score">{{ $rateAverage }}</span>
                                    </div>
                                    <span class="pp-rating__votes">{{ number_format($rateCount) }} رای</span>
                                </div>
                            </div>
                            <div class="pp-sep"></div>

                            <div class="pp-row pp-row--stack pp-row--share">
                                <span class="pp-row__label">اشتراک گذاری</span>
                                <div class="pp-share">
                                    <a href="https://wa.me/?text={{ $post->url() }}" title="واتس اپ" target="_blank" rel="nofollow noopener"><i class="pp-ico pp-ico--whatsapp"></i></a>
                                    <a href="https://t.me/share/url?url={{ $post->url() }}" title="تلگرام" target="_blank" rel="nofollow noopener"><i class="pp-ico pp-ico--telegram"></i></a>
                                    <a href="https://www.linkedin.com/shareArticle?mini=true&url={{ $post->url() }}" title="لینکدین" target="_blank" rel="nofollow noopener"><i class="pp-ico pp-ico--linkedin"></i></a>
                                    <a href="{{ $post->url() }}" title="کپی لینک" data-copy-link><i class="pp-ico pp-ico--link"></i></a>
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
            const sheet = $('[data-comments-sheet]');
            const threads = $('[data-comment-threads]');
            const loadMore = $('[data-load-more]');
            const mobileQuery = window.matchMedia('(max-width: 991.98px)');
            const authed = {{ auth()->check() ? 'true' : 'false' }};
            const sortComments = 'popular';
            const visibleReplies = 2;
            let selectedRate = {{ $selectedRate > 0 ? $selectedRate : '0' }};
            let paginationComments = 1;
            let rendering = false;

            function setModalState(isOpen) {
                rateModal.toggleClass('is-open', isOpen);
                $('body').toggleClass('single-blog-rate-open', isOpen);
            }

            function setSheetState(isOpen) {
                sheet.toggleClass('is-open', isOpen);
                $('body').toggleClass('pp-sheet-open', isOpen);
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
                        _token: $('meta[name="csrf-token"]').attr('content'),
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

                if (sheet.hasClass('is-open')) {
                    setSheetState(false);
                }
            }, true);

            // ── Comments sheet (mobile) / anchor scroll (desktop) ──
            // bound directly on the elements: a global delegated handler for anchors would otherwise swallow the click
            $('[data-open-comments]').on('click', function (event) {
                event.preventDefault();

                if (mobileQuery.matches) {
                    setSheetState(true);
                } else {
                    sheet[0].scrollIntoView({behavior: 'smooth', block: 'start'});
                }
            });

            $('[data-close-comments]').on('click', function () {
                setSheetState(false);
            });

            $(document).on('click', 'body.pp-sheet-open', function (event) {
                if (event.target === document.body) {
                    setSheetState(false);
                }
            });

            mobileQuery.addEventListener('change', function () {
                setSheetState(false);
            });

            // ── Comment interactions ──
            $(document).on('click', '.pp-comment__replies-toggle', function () {
                const thread = $(this).closest('.post-page__thread');
                const replies = thread.find('.pp-comment--reply');
                const more = thread.find('.pp-comment__more-replies');
                const expanded = !replies.first().is(':visible');

                replies.each(function (index) {
                    $(this).prop('hidden', !expanded || (index >= visibleReplies && !thread.data('all-replies')));
                });
                more.prop('hidden', !expanded || thread.data('all-replies') || replies.length <= visibleReplies);
            });

            $(document).on('click', '.pp-comment__more-replies', function () {
                const thread = $(this).closest('.post-page__thread');
                thread.data('all-replies', true);
                thread.find('.pp-comment--reply').prop('hidden', false);
                $(this).prop('hidden', true);
            });

            $(document).on('click', '.pp-comment__more', function (event) {
                event.stopPropagation();
                const menu = $(this).siblings('.pp-comment__menu');
                $('.pp-comment__menu').not(menu).removeClass('is-open');
                menu.toggleClass('is-open');
            });

            $(document).on('click', function () {
                $('.pp-comment__menu').removeClass('is-open');
            });

            $(document).on('click', '.pp-comment__reply', function () {
                $(this).closest('.pp-comment').find('.pp-comment__reply-form').first().toggleClass('is-open');
            });

            $(document).on('input', '.post-page__composer textarea', function () {
                this.style.height = '20px';
                this.style.height = Math.min(this.scrollHeight, 120) + 'px';
            });

            const hasComment = urlParams.get('comment');
            if (hasComment) {
                scrollToComment('[data-cmid="' + hasComment + '"]', 8);
            }

            // ── Table of contents / mentions from the article body ──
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
            loadMore.on('click', function () {
                if (!rendering) {
                    getComments();
                }
            });

            window.getComments = function () {
                rendering = true;
                $.ajax({
                    url: `{{ route('blog.single.comments', $post->slug) }}`,
                    type: 'GET',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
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

                            loadMore.prop('hidden', !response.hasMore);
                        } else if (paginationComments === 1) {
                            threads.html('<div class="post-page__empty">دیدگاهی یافت نشد</div>');
                            loadMore.prop('hidden', true);
                        }

                        rendering = false;
                    },
                    error: function (xhr) {
                        rendering = false;
                        showError(xhr.status);
                    }
                });

                paginationComments++;
            };

            function commentHtml(comment, depth, isRoot, repliesCount) {
                const date = `${comment.date.day} ${comment.date.month} ${comment.date.year}`;
                const tags = (comment.user_tags || []).map(function (item) {
                    return `<a href="/u/${encodeURIComponent(item)}">@${escapeHtml(item)}</a>`;
                }).join(' ');
                const title = isRoot && comment.title != null ? `<b>${escapeHtml(comment.title)}</b> ` : '';

                const repliesToggle = repliesCount > 0 ? `
                    <button type="button" class="pp-comment__act pp-comment__act--replies pp-comment__replies-toggle">
                        <i class="pp-ico pp-ico--chat"></i><span><em>${repliesCount}</em> پاسخ</span>
                    </button>` : '';
                const repliesLink = repliesCount > 0 ? `
                    <button type="button" class="pp-comment__replies-link pp-comment__replies-toggle">مشاهده ${repliesCount} پاسخ</button>` : '';

                return `
                <div class="pp-comment ${isRoot ? 'pp-comment--root' : 'pp-comment--reply'}" style="--pp-depth:${Math.min(depth, 3)}" data-cmid="${comment.id}" data-id="${comment.id}">
                    <div class="pp-comment__head">
                        <a class="pp-comment__avatar" href="${comment.user.url}"><img src="${comment.user.avatar}" alt="" onerror="this.src='/assets/img/default.jpg'"></a>
                        <div class="pp-comment__who">
                            <a class="pp-comment__name" href="${comment.user.url}">${comment.user.blueTick} ${escapeHtml(comment.user.name)}</a>
                            <span class="pp-comment__date">${date}</span>
                        </div>
                        <button type="button" class="pp-comment__reply"><span>پاسخ</span><i class="pp-ico pp-ico--reply"></i></button>
                        <button type="button" class="pp-comment__more" aria-label="بیشتر"><i class="pp-ico pp-ico--more"></i></button>
                        <div class="pp-comment__menu">
                            <button type="button" class="pp-comment__menu-item report_comment" data-type="Comment" data-id="${comment.id}">گزارش خطا</button>
                            <button type="button" class="pp-comment__menu-item" onclick="attachedComment(this)" data-id="${comment.id}">پیوند ثابت</button>
                        </div>
                    </div>
                    <p class="pp-comment__text">${title}${escapeHtml(comment.content)} ${tags ? `<span class="pp-comment__tags">${tags}</span>` : ''}</p>
                    <form class="pp-comment__reply-form" onsubmit="return sendComment(null, $(this).find('textarea[name=content]').val(), ${comment.id}, this)">
                        <textarea name="content" rows="1" placeholder="متن دیدگاه خود را اینجا وارد نمایید ..."></textarea>
                        <button type="submit">ارسال پاسخ</button>
                    </form>
                    <div class="pp-comment__actions">
                        <div class="pp-comment__acts">
                            <button type="button" class="pp-comment__act pp-comment__act--like toggleLikeEvent ${comment.liked ? 'active' : ''}" data-type="Comment" data-id="${comment.id}">
                                <i class="pp-ico pp-ico--like"></i><span><em class="counter">${comment.likes}</em><span class="pp-comment__act-label"> نفر پسندیدن</span></span>
                            </button>
                            <button type="button" class="pp-comment__act pp-comment__act--dislike toggleDislikeEvent ${comment.disliked ? 'active' : ''}" data-type="Comment" data-id="${comment.id}">
                                <i class="pp-ico pp-ico--dislike"></i><span class="pp-comment__act-label">دیسلایک</span>
                            </button>
                        </div>
                        ${repliesToggle}
                        ${repliesLink}
                    </div>
                </div>`;
            }

            function flattenReplies(comment, depth, list) {
                (comment.replies || []).forEach(function (reply) {
                    list.push({data: reply, depth: depth});
                    flattenReplies(reply, depth + 1, list);
                });
                return list;
            }

            window.pushComment = function (comment, location = 'bottom') {
                const replies = flattenReplies(comment, 1, []);
                const thread = $('<div class="post-page__thread"></div>');
                thread.append(commentHtml(comment, 0, true, replies.length));

                replies.forEach(function (reply, index) {
                    const node = $(commentHtml(reply.data, reply.depth, false, 0));
                    node.prop('hidden', index >= visibleReplies);
                    thread.append(node);
                });

                if (replies.length > visibleReplies) {
                    thread.append('<button type="button" class="pp-comment__more-replies"><span>مشاهده بیشتر</span><i class="pp-ico pp-ico--arrow-down"></i></button>');
                }

                if (location === 'top') {
                    threads.prepend(thread);
                } else {
                    threads.append(thread);
                }
            };

            window.attachedComment = function (element) {
                let commentID = $(element).attr('data-id');
                reloadWithQueryStringVars({ did: commentID });
            };

            window.sendComment = function (title, content, parent_id = null, resetFormElement = null) {
                $.ajax({
                    url: `{{ route('blog.single.comments.new', $post->slug) }}`,
                    type: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        title: title,
                        content: content,
                        parent_id: parent_id
                    },
                    success: function (response) {
                        showDashToast(response.ok ? 'success' : 'error', response.msg);

                        if (response.ok && resetFormElement) {
                            $(resetFormElement).trigger('reset');
                            if (response.item && response.item.id) {
                                reloadWithQueryStringVars({ comment: response.item.id });
                            }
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

                return false;
            };

            if (sheet.length) {
                getComments();
            }
        });
    </script>
@endsection

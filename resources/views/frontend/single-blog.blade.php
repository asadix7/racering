@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.layouts.master')
@section('title',$post->title)
@section('content')
    <section class="single-blog">
        <div class="container">
            <!--		breadcrumb-->
            <div class="breadcrumb @@breadcrumb_modifier">
                <i class="icon-home2"></i>
                <ul>
                    <li>
                        <a href="{{config('app.url')}}" title="{{config('app.name')}}">{{config('app.name')}}</a>
                    </li>
                    <li>
                        <a href="{{route('blog')}}" title="بلاگ">وبلاگ</a>
                    </li>
                    <li class="breadcrumb__last">{{\Illuminate\Support\Str::limit($post->title,50)}}</li>
                </ul>
            </div>

            <!--		end-breadcrumb-->
            <!--		single-thumbnail-->
            <div class="single-blog__thumbnail">
                <div class="single-blog__thumbnail-pic">
                    <a href="{{$post->url()}}" title="{{$post->title}}">
                        <img src="{{$thumbnail}}" alt="{{$post->title}}" title="{{$post->title}}">

                    </a>
                    <div class="single-blog__thumbnail-blur">
                        <img src="{{$thumbnail}}" alt="{{$post->title}}" title="{{$post->title}}">
                    </div>
                </div>
            </div>
            <!-- end-single-thumbnail-->
            <div class="row p32">
                <div class="col-xl-18">
                    <div class="single-blog__right" style="width: 95%">
                        <!-- single-blog-title-->
                        <h1>{{$post->title}}</h1>
                        <!--end-single-blog-title-->
                        <!--post-content-->

                        <div class="single-blog__content">
                            {!! $post->content !!}


                        </div>

                        <!--end-post-content-->
                        <!--rate-->
                        <div class="single-blog__rate">
                            <div class="single-blog__rate-right">
                                <div class="single-blog__rate-counts">
                                    <div class="single-blog__rate-counts-top">
                                        <span>{{$post->rateAverage()}}</span>
                                        <em>از 5</em>
                                        <b>{{$post->rateCount()}}</b>
                                    </div>
                                    <div class="single-blog__rate-counts-bottom">
                                        @for($i = 1;$i<= 5;$i++)
                                            <i class="icon-star-fill {{$i <= round($post->rateAverage())?'active':''}}"></i>
                                        @endfor
                                    </div>
                                </div>
                                <div class="single-blog__rate-part">
                                    <span> امتیاز شما در رابطه با این پست</span>
                                    <div class="single-blog__rate-part-item">
                                        <div class="single-blog__rate-part-itm rateEvent {{isset($rate) && $rate == 5?'active':''}}" data-type="{{$post->getMorphClass()}}" data-id="{{$post->id}}" data-value="5">عالی بود</div>
                                        <div class="single-blog__rate-part-itm rateEvent {{isset($rate) && $rate == 3?'active':''}}" data-type="{{$post->getMorphClass()}}" data-id="{{$post->id}}" data-value="3"> معمولی</div>
                                        <div class="single-blog__rate-part-itm rateEvent {{isset($rate) && $rate == 1?'active':''}}" data-type="{{$post->getMorphClass()}}" data-id="{{$post->id}}" data-value="1"> بد بود</div>
                                    </div>
                                </div>
                            </div>
                            <div class="single-blog__rate-left">
                                <div class="single-blog__rate-copy">
                                    <div class="single-blog__rate-copy-texts">
                                        <span>برای کپی  و اشتراک گذاری لینک این پست، روی آیکون روبرو کلیک کنید</span>
                                        {{--<em>{{$post->url()}}</em>--}}
                                    </div>
                                    <i class="icon-copy"></i>


                                </div>
                                <div class="socials">
                                    <ul>
                                        <li>
                                            <a href="https://t.me/share/url?url={{$post->url()}}" title="تلگرام" target="_blank" rel="nofollow">
                                                <i class="icon-telegram"></i>
                                                <span>تلگرام
					<i class="icon-arr-r-no-r"></i>
				</span>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="https://wa.me/?text={{$post->url()}}" title="واتس اپ" target="_blank" class="active"
                                               rel="nofollow">
                                                <i class="icon-whatsapp"></i>
                                                <span>
					واتساپ
							<i class="icon-arr-r-no-r"></i>
					</span>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="https://twitter.com/intent/tweet?url={{$post->url()}}" title="پستر" target="_blank" rel="nofollow"><i
                                                    class="icon-twitter"></i>
                                                <span>
					پستر
						<i class="icon-arr-r-no-r"></i>
				</span>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="https://www.linkedin.com/shareArticle?mini=true&url={{$post->url()}}" title="لینکدین"
                                               target="_blank" rel="nofollow">
                                                <i class="icon-linkedin"></i>
                                                <span>
					لینکدین
						<i class="icon-arr-r-no-r"></i>
					</span>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="https://www.facebook.com/sharer/sharer.php?u={{$post->url()}}" title="فیسبوک"
                                               target="_blank" rel="nofollow">
                                                <i class="icon-facebook"></i>
                                                <span>فیسبوک
						<i class="icon-arr-r-no-r"></i>
				</span>
                                            </a>
                                        </li>
                                    </ul>
                                </div>


                            </div>

                        </div>
                        <!--end-rate-->
                        <!--single-blog-side-->
                        <div class="d-block d-xl-none">
                            <div class="single-blog__side">
                                <div class="single-blog__side-title">
                                    <div class="single-blog__side-fav saveEvent {{isset($saved)?'active':''}}" data-type="{{$post->getMorphClass()}}" data-id="{{$post->id}}">
                                        <i class="icon-heart1"></i>
                                        <span>ذخیره در علاقه مندی ها</span>
                                    </div>
                                    <div class="single-blog__side-share">
                                        <i class="icon-share"></i>
                                        <span>اشتراک با دیگران</span>
                                    </div>

                                    <div class="socials socials--share">
                                        <i class="icon-close close"></i>
                                        <ul>
                                            <li>
                                                <a href="https://t.me/share/url?url={{$post->url()}}" title="تلگرام" target="_blank" rel="nofollow">
                                                    <i class="icon-telegram"></i>
                                                    <span>Telegram</span>
                                                </a>
                                            </li>
                                            <li>
                                                <a href="https://wa.me/?text={{$post->url()}}" title="واتس اپ" target="_blank"
                                                   rel="nofollow">
                                                    <i class="icon-whatsapp"></i>
                                                    <span>Whatsapp</span>
                                                </a>
                                            </li>
                                            <li>
                                                <a href="https://twitter.com/intent/tweet?url={{$post->url()}}" title="پستر" target="_blank" rel="nofollow"><i
                                                            class="icon-twitter"></i>
                                                    <span>Twitter</span>
                                                </a>
                                            </li>
                                            <li>
                                                <a href="https://www.linkedin.com/shareArticle?mini=true&url={{$post->url()}}" title="لینکدین"
                                                   target="_blank" rel="nofollow">
                                                    <i class="icon-linkedin"></i>
                                                    <span>Linkedin</span>
                                                </a>
                                            </li>
                                            <li>
                                                <a href="https://www.facebook.com/sharer/sharer.php?u={{$post->url()}}" title="فیسبوک"
                                                   class="active" target="_blank" rel="nofollow">
                                                    <i class="icon-facebook"></i>
                                                    <span>Facebook</span>
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="single-blog__side-infos">
                                    <ul>
                                        <li>
                                            <span>زمان لازم مطالعه</span>
                                            <span>
                                    <b>{{$post->readingTime()}}</b>
                                    دقیقه
                                </span>

                                        </li>
                                        <li>
                                            <span>تاریخ آپدیت</span>
                                            <span>{{$post->lastUpdate()}}</span>
                                        </li>
                                        <li>
                                            <span> دسته بندی</span>
                                            <span>
                                        @if($post->categories()->count() > 0)
                                                    @foreach($post->categories()->get() as $category)
                                                        <a title="{{$category->name}}" href="{{route('blog.category',$category->slug)}}">{{$category->name}}</a>
                                                        @if(!$loop->last)
                                                            ،
                                                        @endif
                                                    @endforeach
                                                @else
                                                    بدون دسته بندی
                                                @endif
                                    </span>
                                        </li>
                                        <li>
                                            <span>نویسنده</span>
                                            @php($author = $post->creator())
                                            <span><a href="{{route('users.profile',$author->username)}}">{{$author->displayName(true)}}</a></span>
                                        </li>
                                        <li>
                                            <span> تعداد بازدید </span>
                                            <span>{{visits($post)->count()}} بازدید</span>
                                        </li>
                                        <li>
                                            <span> تعداد دیدگاه ها </span>
                                            <span>{{$post->comments()->where('publish','1')->count()?:'بدون دیدگاه'}}</span>
                                        </li>
                                    </ul>
                                    <div class="single-blog__side-rate">
                                        <span>رضایت مطالعه</span>
                                        <div class="single-blog__side-rate-left">
                                            <em>{{$post->rateCount()}}</em>
                                            <b>رای</b>
                                            <div class="single-blog__side-stars">
                                                @for($i = 1;$i<= 5;$i++)
                                                    <i class="icon-star-fill {{$i <= round($post->rateAverage())?'active':''}}"></i>
                                                @endfor
                                            </div>
                                            <div class="single-blog__side-sum-rate">{{$post->rateAverage()}}</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="baner">
                                    {!! getBanner('blog.single-first') !!}
                                </div>
                                <div class="single-blog__review">
                                    {{-- Anchors With JS --}}
                                </div>
                                <div class="single-blog__side-users">
                                    <div class="single-blog__side-item-title"><h3>کاربرانی که در این مقاله اسم برده شدند</h3></div>
                                    <ul id="listUserTags">
                                        @foreach($post->getUserTagsData() as $userTagData)
                                            <li style="margin-right: 20px">
                                                <a href="{{$userTagData["url"]}}" title="{{$userTagData["displayName"]}}">
                                                    <img src="{{$userTagData["avatar"]}}" alt="{{$userTagData["username"]}}"
                                                         title="{{$userTagData["username"]}}">{{$userTagData["username"]}}
                                                </a>
                                            </li>
                                        @endforeach


                                    </ul>
                                    {{-- User Mentions With JS --}}
                                </div>


                                @if(count($tags) > 0)
                                    <div class="single-blog__side-hashtags">
                                        <div class="single-blog__side-item-title">
                                            <h3>هشتگ ها</h3>
                                        </div>
                                        <ul>
                                            @foreach($tags as $tag)
                                                <li>
                                                    <a href="{{$tag->url()}}" title="{{$tag->name}}">{{\Illuminate\Support\Str::limit($tag->name,30)}}</a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <!--end-single-blog-side-->
                        <div class="single-blog__baners">
                            <div class="row p44">
                                <div class="col-xl-12">
                                    <div class="single-blog__baner">
                                        {!! getBanner('blog.single-second') !!}
                                    </div>
                                </div>
                                <div class="col-xl-12">
                                    <div class="single-blog__baner">
                                        {!! getBanner('blog.single-third') !!}
                                    </div>
                                </div>
                            </div>
                        </div>
                        @if(count($suggestions) > 0)
                        <div class="single-blog__suggest">
                            <div class="single-blog__suggest-posts-title">
                                <h2>
                                    <i class="icon-lamp"></i>
                                    پیشنهاد میکنیم پست های زیر را نیز مطالعه کنید
                                </h2>
                                <div class="single-blog__suggest-pagination">
                                    <div class="swiper-pagination"></div>
                                </div>
                            </div>
                            <div class="single-blog__suggest-posts">
                                <div class="swiper-container">


                                    <div class="swiper-wrapper">
                                        @foreach($suggestions as $suggest)
                                                    <?php /* @var App\Models\BlogPost  $suggest */  ?>
                                            <div class="swiper-slide">
                                                <article class="post post--blog">
                                                    <figure>
                                                        <a href="{{ $suggest->url() }}" title="{{ $suggest->title }}">
                                                            <img src="{{ $suggest->getImage() }}" alt="{{ $suggest->title }}" title="{{ $suggest->title }}">
                                                        </a>
                                                    </figure>
                                                    <h2>
                                                        <a href="{{$suggest->url()}}" title="{{$suggest->title}}">
                                                            {{$suggest->title}}
                                                        </a>
                                                    </h2>
                                                    <p>{{$suggest->excerpt()}}</p>
                                                    <div class="post__footer">
                                                        <div class="post__footer-time">
                                                            <span>{{$suggest->readingTime()}}</span>
                                                            <em>دقیقه</em>
                                                        </div>
                                                        <div class="post__footer-date">
                                                            {{verta($suggest->created_at)->format('j . n . Y')}}
                                                        </div>
                                                        @if(!is_null($category = $suggest->categories()->first()))
                                                        <a href="{{route('blog.category',$category->slug)}}" title="{{$category->name}}">
                                                            {{$category->name}}
                                                        </a>
                                                        @else
                                                            <span class="post-category">بدون دسته بندی</span>
                                                        @endif

                                                    </div>

                                                </article>

                                            </div>
                                            @endforeach
                                        </div>


                                </div>
                            </div>
                        </div>
                        @endif
                        <div class="single-blog__baners">
                            <div class="row p44">
                                <div class="col-xl-12">
                                        <div class="single-blog__baner">
                                            {!! getBanner('blog.single-fourth') !!}
                                        </div>
                                </div>
                                <div class="col-xl-12">
                                    <div class="single-blog__baner">
                                        {!! getBanner('blog.single-fifth') !!}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!--comments-->
                        @if($post->active_comments==0)
                            <div class="comments">
                                <div data-tabindex="comments">
                                    <div class="comments__title">
                                        <div class="comments__title-right">
                                            <i class="icon-message2"></i>
                                            <div class="tab-title comments__tab-title">
                                                @if($commentActivate == 1)
                                                <div data-tab="comment-post" data-parent="comments" class=" comments__tab-ttl">
                                                    ارسال نظر
                                                </div>
                                                @endif
                                                <div data-tab="comment-view" data-parent="comments" class="active comments__tab-ttl">
                                                    مشاهده نظرات
                                                </div>
                                            </div>

                                        </div>
                                        <div class="comments__title-left">
                                            <span>فیلتر</span>
                                            <div class="comments__select">
                                                <select name="sortComments">
                                                    <option value="latest">جدید</option>
                                                    <option value="popular" selected>محبوب</option>
                                                    <option value="oldest">قدیمی</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tab-content">
                                        @if($commentActivate == 1)
                                        <div data-tabc="comment-post" data-parent="comments">
                                            @if(auth()->check())
                                                <div class="comments__form">
                                                    <div class="comments__form-title">
                                                        <div class="comments__form-title-right">
                                                            <figure>
                                                                <a href="{{auth()->user()->url()}}"><img src="{{auth()->user()->avatar()}}" onerror="this.src='/assets/img/default.jpg'"></a>
                                                            </figure>
                                                            <div class="comments__form-title-info">
                                                                <span>{{auth()->user()->displayName(true)}} بنویس</span>
                                                                <em>بر روی پست {{$post->title}}</em>
                                                            </div>

                                                        </div>
                                                        <div class="comments__form-title-left">
                                                            شما با حساب کاربری <a href="{{auth()->user()->url()}}">{{auth()->user()->displayName(true)}}</a> وارد شدید
                                                        </div>
                                                    </div>
                                                    <form onsubmit="sendComment($(this).find('input[name=title]').val(),$(this).find('textarea[name=content]').val(),null,this)">
                                                        <div class="comments__form-input">
                                                            <input name="title" type="text" placeholder="عنوان خود را اینجا وارد نمایید  ...">
                                                        </div>
                                                        @include('frontend.hashtag.suggest', ['txtName'=>'content', 'txtId'=>'content'])
                                                        <button type="submit">ارسال دیدگاه</button>
                                                    </form>
                                                </div>
                                            @else
                                                <div class="user-not-authorized"><a href="{{route('login')}}">لطفا ابتدا وارد حساب کاربری خود شوید</a></div>
                                            @endif
                                        </div>
                                        @endif
                                        <div data-tabc="comment-view" data-parent="comments">
                                            <div class="comments__lists">
                                                <ul></ul>
                                                <div class="comments__more-load">
                                                    <i class="icon-loading"></i>
                                                    <span>در حال بارگزاری دیدگاه ها بیشتر</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif


                        <!--end-comments-->
                    </div>

                </div>
                <!--single-blog-side-->
                <div class="col-xl-6 d-none d-xl-block">
                    <div class="single-blog__side">
                        <div class="single-blog__side-title">
                            <div class="single-blog__side-fav saveEvent {{isset($saved)?'active':''}}" data-type="{{$post->getMorphClass()}}" data-id="{{$post->id}}">
                                @isset($saved)
                                    <i class="icon-heart"></i>
                                    <span>ذخیره شده</span>
                                @else
                                    <i class="icon-heart1"></i>
                                    <span>ذخیره در علاقه مندی ها</span>
                                @endif
                                {{--<i class="icon-heart1"></i>--}}
                            </div>
                            <div class="single-blog__side-share">
                                <i class="icon-share"></i>
                                <span>اشتراک با دیگران</span>
                            </div>

                            <div class="socials socials--share">
                                <i class="icon-close close"></i>
                                <ul>
                                    <li>
                                        <a href="https://t.me/share/url?url={{$post->url()}}" title="تلگرام" target="_blank" rel="nofollow">
                                            <i class="icon-telegram"></i>
                                            <span>Telegram</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="https://wa.me/?text={{$post->url()}}" title="واتس اپ" target="_blank"
                                           rel="nofollow">
                                            <i class="icon-whatsapp"></i>
                                            <span>Whatsapp</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="https://twitter.com/intent/tweet?url={{$post->url()}}" title="پستر" target="_blank" rel="nofollow"><i
                                                    class="icon-twitter"></i>
                                            <span>Twitter</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="https://www.linkedin.com/shareArticle?mini=true&url={{$post->url()}}" title="لینکدین"
                                           target="_blank" rel="nofollow">
                                            <i class="icon-linkedin"></i>
                                            <span>Linkedin</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="https://www.facebook.com/sharer/sharer.php?u={{$post->url()}}" title="فیسبوک"
                                           class="active" target="_blank" rel="nofollow">
                                            <i class="icon-facebook"></i>
                                            <span>Facebook</span>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <div class="single-blog__side-infos">
                            <ul>
                                <li>
                                    <span>زمان لازم مطالعه</span>
                                    <span>
                                    <b>{{$post->readingTime()}}</b>
                                    دقیقه
                                </span>

                                </li>
                                <li>
                                    <span>تاریخ آپدیت</span>
                                    <span>{{$post->lastUpdate()}}</span>
                                </li>
                                <li>
                                    <span> دسته بندی</span>
                                    <span>
                                        @if($post->categories()->count() > 0)
                                            @foreach($post->categories()->get() as $category)
                                                <a title="{{$category->name}}" href="{{route('blog.category',$category->slug)}}">{{$category->name}}</a>
                                                @if(!$loop->last)
                                                    ،
                                                @endif
                                            @endforeach
                                        @else
                                            بدون دسته بندی
                                        @endif
                                    </span>
                                </li>
                                <li>
                                    <span>نویسنده</span>
                                    @php($author = $post->creator())
                                    <span><a href="{{route('users.profile',$author->username)}}">{{$author->displayName(true)}}</a></span>
                                </li>
                                <li>
                                    <span> تعداد بازدید </span>
                                    <span>{{visits($post)->count()}} بازدید</span>
                                </li>
                                <li>
                                    <span> تعداد دیدگاه ها </span>
                                    <span>{{$post->comments()->where('publish','1')->count()?:'بدون دیدگاه'}}</span>
                                </li>
                            </ul>
                            <div class="single-blog__side-rate">
                                <span>رضایت مطالعه</span>
                                <div class="single-blog__side-rate-left">
                                    <em>{{$post->rateCount()}}</em>
                                    <b>رای</b>
                                    <div class="single-blog__side-stars">
                                        @for($i = 1;$i<= 5;$i++)
                                            <i class="icon-star-fill {{$i <= round($post->rateAverage())?'active':''}}"></i>
                                        @endfor
                                    </div>
                                    <div class="single-blog__side-sum-rate">{{$post->rateAverage()}}</div>
                                </div>
                            </div>
                        </div>
                        <div class="baner">
                            {!! getBanner('blog.single-first') !!}
                        </div>
                        <div class="single-blog__review">
                            {{-- Anchors With JS --}}
                        </div>
                        <div class="single-blog__side-users">
                            <div class="single-blog__side-item-title"><h3>کاربرانی که در این مقاله اسم برده شدند</h3></div>
                            <ul id="listUserTags">
                                @foreach($post->getUserTagsData() as $userTagData)
                                    <li style="margin-right: 20px">
                                        <a href="{{$userTagData["url"]}}" title="{{$userTagData["displayName"]}}">
                                            <img src="{{$userTagData["avatar"]}}" alt="{{$userTagData["username"]}}"
                                                 title="{{$userTagData["username"]}}" onerror="this.src='/assets/img/default.jpg'">{{$userTagData["username"]}}
                                        </a>
                                    </li>
                                @endforeach


                            </ul>
                            {{-- User Mentions With JS --}}
                        </div>


                        @if(count($tags) > 0)
                            <div class="single-blog__side-hashtags">
                                <div class="single-blog__side-item-title">
                                    <h3>هشتگ ها</h3>
                                </div>
                                <ul>
                                    @foreach($tags as $tag)
                                        <li>
                                            <a href="{{$tag->url()}}" title="{{$tag->name}}">{{\Illuminate\Support\Str::limit($tag->name,30)}}</a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
                <!--end-single-blog-side-->
            </div>
        </div>
    </section>
@endsection
@section('script')
    <script>
        $(document).ready(function (){
            // Handle click event for Show Replies button
                $(document).on('click', '.comments__show-replies', function () {

                    var $parent = $(this).closest('.parent');
                var $replies = $parent.nextUntil('.parent', '.isReply'); // Select all .isReply until next .parent

                // Toggle visibility of replies
                $replies.toggleClass('show');

                // Update button text and icon based on state
                var isVisible = $replies.hasClass('show');
                $(this).find('span').text(isVisible ? 'مخفی کردن پاسخ‌ها' : 'نمایش پاسخ‌ها');
                $(this).find('i').toggleClass('icon-eye icon-eye-off');
            });
                $(document).on('click', '.comments__dropdown-toggle', function () {
                    $(this).next('.comments__dropdown-menu').toggleClass('active');
                });
            var hasComment = urlParams.get('comment');

            if (hasComment) {

                $('[data-tab="comment-view"]').trigger("click");
                 scrollToComment('[data-cmid="'+hasComment+'"]',8);
            }

            const blogContent = $('.single-blog__content');

            //Scrap Content Anchors
            let anchors = {};
            blogContent.find('a[id]').each(function(index,element){
                let text = $(element).parent().text();
                let anchor_id = $(element).attr('id');
                anchors[anchor_id] = text;
            });
            if(Object.keys(anchors).length > 0){
                let htmlContent = `<div class="single-blog__side-item-title"><h3> آنچه در این مقاله میخوانیم</h3></div><ul>`;
                for (const [key, value] of Object.entries(anchors)) {
                    htmlContent += `<li><a href="#${key}">${value}</a></li>`;
                }
                htmlContent += `</ul>`;
                $('.single-blog__review').html(htmlContent);
            }

            //Mentions
            let mentionElements = blogContent.find('a.mention');
            if(mentionElements.length > 0){
                let htmlRender = ``;
                mentionElements.each(function(index,element){
                    htmlRender += `<li><a href="${$(element).attr('href')}" title="${$(element).attr('data-username')}">`+
                    `<img src="${$(element).attr('data-avatar')}" onerror="this.src='/assets/img/default.jpg'" alt="${$(element).text()}" title="${$(element).text()}">`+
                    `</a></li>`;
                });
                $('#listUserTags').append(htmlRender);
            }
        });

        let paginationComments,sortComments;
        let rendering = false;

        $('select[name=sortComments]').on('change',function(){
            $('.comments__lists ul').empty();
            paginationComments = 1;
            sortComments = $(this).val();
            getComments();
        }).change();

        window.addEventListener('scroll', function() {
            let element = document.querySelector('.comments__more-load');
            let position = element.getBoundingClientRect();
            // checking whether fully visible
            if(!$(element).is(":hidden") && position.top >= 0 && position.bottom <= window.innerHeight && !rendering) {
                getComments();
            }
        });

        function getComments(){
            rendering = true;
            let data = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                page: paginationComments,
                did : {{ $requestData->get('did') ?? 0 }} ,
                comment : {{ $requestData->get('comment') ?? 0 }} ,
                sort: sortComments
            };
            $.ajax({
                url: `{{route('blog.single.comments',$post->slug)}}`,
                type: "GET",
                data: data,
                success: function (response) {
                    if(response.countAll > 0){
                        response.items.forEach(function(item){
                            pushComment(item);
                        });
                        if(response.hasMore){
                            $('.comments__lists .comments__more-load').show(200);
                        }else {
                            $('.comments__lists .comments__more-load').hide(200);
                        }
                    }else {
                        $('.comments__lists ul').html('<div class="post-not-found"><span>دیدگاهی یافت نشد</span></div>');
                        $('.comments__lists .comments__more-load').hide();
                    }
                    rendering = false;
                },
                error: function (xhr) {
                    showError(xhr.status);
                }
            });
            paginationComments++;
        }

        function pushComment(comment,location = 'bottom',currentDepth = 1,maxDepth = 50){

            let ParentClass = currentDepth === 1 ? "parent" : "isReply" ;

            let html = `<li  class="${ParentClass}" data-cmid="${comment.id}" data-id="${comment.id}">
            <div class="comments__date-avatar">
                <figure ${ParentClass==="isReply" ? 'style="background:#f4f4f4"':''}>
                    <a href="${comment.user.url}"><img src="${comment.user.avatar}" onerror="this.src='/assets/img/default.jpg'"></a>
                </figure>
                <div class="comments__date" ${ParentClass==="isReply" ? 'style="background:#f4f4f4"':''} >
                    <em>${comment.date.day}</em>
                    <span>${comment.date.month}</span>
                    <span>${comment.date.year}</span>
                </div>
            </div>
            <div class="comments__content">
                <div class="comments__user-name"><a href="${comment.user.url}">${comment.user.blueTick} ${comment.user.name}</a> نوشته</div>`;

            if(currentDepth === 1){
                if(comment.title != null) {
                    html += `<div class="comments__subject " >${comment.title.replace(/(<([^>]+)>)/gi, "")}</div>`;
                }
            }

             html += `<p>${comment.content.replace(/(<([^>]+)>)/gi, "")}</p>`;
            if(comment.user_tags != null) {
                comment.user_tags.forEach(function (item) {
                    html += `<a href="/u/${item}" style="color:orangered"><b>@${item}</b></a><br>`;
                });
            }

            if(currentDepth < maxDepth){
                html += `<form class="comments-reply-form" onsubmit="sendComment(null,$(this).find('textarea[name=content]').val(),${comment.id},this)">
                            <textarea name="content" placeholder="متن دیدگاه خود را اینجا وارد نمایید ..."></textarea>
                            <button type="submit">ارسال پاسخ</button>
                         </form>`;
            }

            html += `<div class="comments__footer row position-relative justify-content-end justify-content-lg-start">
                        <div title="میپسندم" class="comments__like ml-3  toggleLikeEvent ${comment.liked?'active':''}" data-type="Comment" data-id="${comment.id}">
                            <i class="icon-like"></i>
                            <em class="counter">${comment.likes}</em>
                        </div>
                        <div title="نمیپسندم"  class="comments__like mr-2 ml-3  toggleDislikeEvent ${comment.disliked?'active':''}" data-type="Comment" data-id="${comment.id}">
                            <i class="icon-dislike"></i>

                            <em class="counter">${comment.dislikes}</em>
                        </div>`;
                            if(comment.replies.length>0 && ParentClass === 'parent')
            {
                html += `<div class="comments__show-replies comments__like ml-0 ml-lg-2">
                    <i class="icon-eye"></i>
                    <span style="align-self: center">نمایش پاسخ‌ها</span>
                </div>`;
            }
            html +=`                    <div style="margin-left: auto;"title="پاسخ دهید" onclick="replyComment(this)" style="margin-left: 7px;" class="comments__reply  comments__like ">
<i class="icon-arr-right-down-curve"></i>
                <span>پاسخ </span>
</div>
<div class="d-none d-lg-flex align-self-center">`;
            // if(comment.report <=0){
                html += `
                        <div title="گزارش خطا" class="comments__like ml-0 ml-lg-2  report_comment"
                              data-type="Comment" data-id="${comment.id}">
                            <i class="icon-alert"></i>
                <span>گزارش خطا</span>

                        </div>`;
            // }

            if(comment.canDelete){
                html += `
                        <div title="حذف" class="comments__like ml-0 ml-lg-2 " onclick="actions(this)"
                             data-action="delete-tweet" data-id="${comment.id}">
                            <i class="icon-close-circle-border"></i>
                <span>حذف</span>

                            </div>`;

            }




            html += `



                    <div title="پیوند ثابت" class="comments__like  ml-0 ml-lg-2 "
                          onclick="attachedComment(this)" data-id="${comment.id}">
                        <i class="icon-link2"></i>
                <span>پیوند ثابت</span>

                    </div>`;

            html += `</div>
    <div class="comments__dropdown-toggle d-block d-lg-none align-self-center">
        <i class="icon-arr-l-no-d"></i>
    </div>
    <div class="comments__dropdown-menu d-none">`;
            if(comment.canDelete){
                html += `
                        <div title="حذف" class="comments__like comments__dropdown-item" onclick="actions(this)"
                             data-action="delete-tweet" data-id="${comment.id}">
                            <i class="icon-close-circle-border"></i>
                <span>حذف</span>

                            </div>`;

            }
            if(comment.report <=0){
                html += `
                        <div title="گزارش خطا" class="comments__like comments__dropdown-item report_comment"
                              data-type="Comment" data-id="${comment.id}">
                            <i class="icon-alert"></i>
                <span>گزارش خطا</span>

                        </div>`;
            }

            html += `

                    <div title="پیوند ثابت" class="comments__like  comments__dropdown-item"
                          onclick="attachedComment(this)" data-id="${comment.id}">
                        <i class="icon-link2"></i>
                <span>پیوند ثابت</span>

                    </div>`;

            html += `</div> `;



            if(comment.replies.length > 0){
                html += `<div style="margin-top:44px;margin-right:5px;">`;
                comment.replies.forEach(function(reply){
                    html += pushComment(reply,location,currentDepth+1);
                });
                html += `</div>`;
            }
            html += `</div>`;
            if(currentDepth === 1){
                $('.comments__lists ul:eq(0)').append(html);
            }else {
                return html;
            }
        }

        function replyComment(element){
            let replyForm = $(element).parents('li[data-id]:eq(0)').find('.comments-reply-form');
            replyForm.slideToggle();
        }

        function attachedComment(element){
            const parentDive = $(element).parents('li');
            let commentID = parentDive.prevAll("li.parent").attr('data-id');
            if(parentDive.hasClass("parent")){
                commentID = parentDive.attr('data-id');
            }

            if(commentID==undefined){
                commentID = element.attr('data-id');
            }
             reloadWithQueryStringVars({"did": commentID});
        }




        function sendComment(title,content,parent_id = null,resetFormElement = null){
            event.preventDefault();
            var userTags = null;
            if($(resetFormElement).find('input[name="user_tags[]"]')){
                var userTags = [];
                $('input[name="user_tags[]"]').each(function() {
                    userTags.push($(this).val());
                });
            }
            let data = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                content:content,
                userTags: userTags
            };
            if(title){
                data.title = title;
            }
            else if(parent_id){
                data.parent_id = parent_id;
            }
            $.ajax({
                url: `{{route('blog.single.comments.new',$post->slug)}}`,
                type: "POST",
                data: data,
                success: function(response){
                    Toast.fire({
                        'icon': response.ok?'success':'error',
                        'title': response.msg
                    });


                    if(resetFormElement && response.ok){
                        setTimeout(function () {

                          reloadWithQueryStringVars({"comment": response.item.id});

                        }, 1000);

                        $('.hatshtag_section').html('');
                        $(resetFormElement)[0].reset();

                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                }
            });
        }



        function reachedEndOfPage() {
            // چک کردن آیا به آخر صفحه رسیده‌ایم یا نه
            return $(window).scrollTop() + $(window).height() >= $(document).height();
        }

        //actions to need confirm
        const confirmables = {
            "delete-tweet": {
                icon : 'info',
                title:'  آیا از حذف مطمئن هستید؟ '
            }
        };
        function actions(elem) {
            let action = $(elem).attr('data-action');

            if (action in confirmables) {
                Swal.fire({
                    ...confirmables[action],
                    showCancelButton: true,
                    confirmButtonText: `تایید`,
                    cancelButtonText: `لغو`,
                }).then((result) => {
                    if (result.isConfirmed) {
                        actionRequest(elem)
                    }
                });
            } else {
                actionRequest(elem);
            }
        }
        function actionRequest(elem) {
            let commentID =parseInt($(elem).attr('data-id')) ;

            let data = {
              //  commentID : commentID
            };
            $.ajax({
                url: `{{ route('blog.single.comment.delete', ['commentId' => ':commentId']) }}`.replace(':commentId', commentID),
                type: "GET",
                data: data,
                beforeSend: function () {
                    showLoader();
                },
                success: function (response) {
                    if(typeof response.msg !== 'undefined'){
                        if (response.ok) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: response.msg
                            });
                        }
                    }
                    if(response.ok){
                        location.reload();
                    }

                },
                error: function (xhr) {
                    showError(xhr.status);
                },
                complete: function () {
                    closeLoader();
                }
            });
        }









    </script>
@endsection

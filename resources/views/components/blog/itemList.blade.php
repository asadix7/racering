@if(count($posts) <= 0)
    <div class="post-not-found">
        <span>مقاله ای یافت نشد</span>
    </div>
@else

    @php($counter = 1)
    @foreach($posts as $post)
        @if($counter > 1 && $counter % 7 == 0)
                <?php
                $blog_image = str_contains($post->thumbnail()->url('sm-thumb'), "default-thumbnail") ?
                    getImage($post['postPictures'], 0, $type = 'sm-thumb') :
                    $post->thumbnail()->url('sm-thumb');

                ?>

            <div class="col-xl-12">
                <div class="blog__big-post">
                    <a href="{{route('blog.single',$post->slug)}}" title="{{$post->title}}">
                        <img src="{{$blog_image}}"  alt="{{$post->title}}" title="{{$post->title}}">
                    </a>
                    <div class="blog__big-post-blur">
                        <img src="{{$blog_image}}" alt="{{$post->title}}" title="{{$post->title}}">
                    </div>
                    <div class="blog__big-post-over">
                        <h2>
                            <a href="{{route('blog.single',$post->slug)}}" title="{{$post->title}}">{{$post->title}}</a>
                        </h2>
                        <div class="blog__big-post-over-foot">
                            <div class="blog__big-post-over-time">
                                <em>{{$post->readingTime()}}</em>
                                <span>دقیقه</span>
                            </div>
                            <span>{{verta($post->created_at)->format('j . n . Y')}}</span>
                            @if(!is_null($category = $post->categories()->first()))
                                <a class="post-category" href="{{route('blog.category',$category->slug)}}" title="{{$category->name}}">
                                    {{$category->name}}
                                </a>
                            @else
                                <span class="post-category">بدون دسته بندی</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @else
              <?php
                $blog_image = str_contains($post->thumbnail()->url('sm-thumb'), "default-thumbnail") ?
                    getImage($post['postPictures'], 0, $type = 'sm-thumb') :
                    $post->thumbnail()->url('sm-thumb');
                ?>
            <div class="col-xl-6">
                <article class="post post--@@post-modifier">
                    <figure>
                        <a href="{{route('blog.single',$post->slug)}}" title="{{$post->title}}">
                            <img src="{{$blog_image}}" alt="{{$post->title}}" title="{{$post->title}}">
                        </a>
                    </figure>
                    <h2>
                        <a href="{{route('blog.single',$post->slug)}}" title="{{$post->title}}">
                            {{$post->title}}
                        </a>
                    </h2>
                    <p>{{$post->excerpt()}}</p>
                    <div class="post__footer">
                        <div class="post__footer-time">
                            <span>{{$post->readingTime()}}</span>
                            <em>دقیقه</em>
                        </div>
                        <div class="post__footer-date">
                            {{verta($post->created_at)->format('j . n . Y')}}
                        </div>
                        @if(!is_null($category = $post->categories()->first()))
                            <a class="post-category" href="{{route('blog.category',$category->slug)}}" title="{{$category->name}}">
                                {{$category->name}}
                            </a>
                        @else
                            <span class="post-category">بدون دسته بندی</span>
                        @endif
                    </div>
                </article>
            </div>
        @endif
        @php($counter++)
    @endforeach


    {{ $posts->links('frontend.layouts.blog_pagination') }}

@endif
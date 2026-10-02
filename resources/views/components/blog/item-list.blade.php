@if($posts->count() <= 0)
    <div class="post-not-found">
        <span>مقاله‌ای یافت نشد</span>
    </div>
@else
     @php
        $counter = 1
     @endphp

     @foreach($posts as $post)
         @if($counter > 1 && $counter % 7 == 0)
             <x-blog.big-post :post="$post" />
         @else
             <x-blog.small-post :post="$post" />
         @endif

         @php
             $counter++
         @endphp

     @endforeach

     @if(isset($posts->links))

         <!-- Pagination -->
         {{ $posts->links('frontend.layouts.blog_pagination') }}

     @endif

@endif

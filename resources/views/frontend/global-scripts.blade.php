{{-- Global Script's (Works in Frontend & Dashboard) --}}
<script>

    //Sweet alert Messages
        @if($errors->any())
        Toast.fire({
            'icon': 'error',
            'title': `{{$errors->first()}}`
        });
        @endif
        @if(session()->has('message'))
        Toast.fire({
            'icon': 'success',
            'title': `{{session()->get('message')}}`
        });
        @endif
        function showError(status){
            switch(status) {
                case 401:
                    Toast.fire({
                        'icon': 'error',
                        'title': 'لطفا ابتدا وارد حساب کاربری خود شوید'
                    });
                    break;
                default:
                    Toast.fire({
                        'icon': 'error',
                        'title': 'مشکلی رخ داد'
                    });
            }
        }


        var urlParams = new URLSearchParams(window.location.search);


    //Likeables Script
        $(document).on('click','.rateEvent',function(){
            let element = $(this);
            let data = element.data();
            $.ajax({
                url: `{{route('api.rate')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    Toast.fire({
                        'icon': response.ok?'success':'error',
                        'title': response.msg
                    });
                    if(response.ok){
                        element.parent().find('.rateEvent').removeClass('active');
                        element.addClass('active');
                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                },
                beforeSend: function (){
                    showLoader();
                },
                complete: function (){
                    closeLoader();
                }
            });
        });
        $(document).on('click','.voteEvent',function(){
            let element = $(this);
            let data = element.data();
            $.ajax({
                url: `{{route('api.vote')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    Toast.fire({
                        'icon': response.ok?'success':'error',
                        'title': response.msg
                    });
                    if(response.ok && $(data.disable).length){
                        $(data.disable).addClass('disabled');
                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                },
                beforeSend: function (){
                    showLoader();
                },
                complete: function (){
                    closeLoader();
                }
            });
        });
        $(document).on('click','.saveEvent',function(){
            let element = $(this);
            let data = element.data();
            $.ajax({
                url: `{{route('api.save')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    Toast.fire({
                        'icon': response.ok?'success':'error',
                        'title': response.msg
                    });
                    if(response.ok){
                        $(element).toggleClass('active');
                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                },
                beforeSend: function (){
                    showLoader();
                },
                complete: function (){
                    closeLoader();
                }
            });
        });

        $(document).on('click','.report_comment',function (){
            let element = $(this);
            let data = element.data();
            $.ajax({
                url: `{{route('api.report.comment')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    Toast.fire({
                        'icon': response.ok?'success':'error',
                        'title': response.msg
                    });
                    if(response.ok){
                        $(element).hide();
                    }

                },
                error: function (xhr){
                    showError(xhr.status);
                },
                beforeSend: function (){
                    showLoader();
                },
                complete: function (){
                    closeLoader();
                }
            });
        });


        $(document).on('click','.toggleLikeEvent',function (){
            let element = $(this);
            let data = element.data();
            $.ajax({
                url: `{{route('api.toggleLike')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    Toast.fire({
                        'icon': response.ok?'success':'error',
                        'title': response.msg
                    });
                    if(response.ok){
                        $(element).toggleClass('active');
                    }
                    if(element.find('.counter').length > 0) {
                        element.find('.counter').text(response.count);
                    }
                    const oppositeEvent = element.parent().find('.toggleDislikeEvent.active');
                    if (oppositeEvent.length > 0){
                        if (oppositeEvent.find('.counter').length > 0){
                            oppositeEvent.find('.counter').text(parseInt(oppositeEvent.find('.counter').text()) - 1);
                        }
                        oppositeEvent.removeClass('active');
                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                },
                beforeSend: function (){
                    showLoader();
                },
                complete: function (){
                    closeLoader();
                }
            });
        });


        $(document).on('click','.toggleDislikeEvent',function (){
            let element = $(this);
            let data = element.data();
            $.ajax({
                url: `{{route('api.toggleDislike')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    Toast.fire({
                        'icon': response.ok?'success':'error',
                        'title': response.msg
                    });
                    if(response.ok){
                        $(element).toggleClass('active');
                    }
                    if(element.find('.counter').length > 0) {
                        element.find('.counter').text(response.count);
                    }

                    const oppositeEvent = element.parent().find('.toggleLikeEvent.active');
                    if (oppositeEvent.length > 0){
                        if (oppositeEvent.find('.counter').length > 0){
                            oppositeEvent.find('.counter').text(parseInt(oppositeEvent.find('.counter').text()) - 1);
                        }
                        oppositeEvent.removeClass('active');
                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                },
                beforeSend: function (){
                    showLoader();
                },
                complete: function (){
                    closeLoader();
                }
            });
        });
        $(document).on('click','.toggleFollowEvent',function(){
            let element = $(this);
            let data = element.data();
              if (data.type !="User") {
                Swal.fire({
                    icon: 'info',
                    title: 'آیا از این درخواست مطمئن هستید  ؟',
                    showCancelButton: true,
                    confirmButtonText: `تایید`,
                    cancelButtonText: `لغو`,
                }).then((result) => {
                    if (result.isConfirmed) {
                        actiontoggleFollow(element)
                    }
                });
            } else {
                actiontoggleFollow(element);
            }




        });

       function  actiontoggleFollow(element){
            $('.favorite-matches-body').addClass('loading');
            let data = element.data();
            $.ajax({
                url: `{{route('api.toggleFollow')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    Toast.fire({
                        'icon': response.ok?'success':'error',
                        'title': response.msg
                    });
                    if(response.ok){
                        if(response.status === "followed"){
                            $(element).addClass('active');
                        }else {
                            $(element).removeClass('active');
                        }
                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                },
                beforeSend: function (){
                    showLoader();
                },
                complete: function (){
                    closeLoader();
                    if(data.type =="User"){
                        $("#follow_text").text("دنبال میکنم");
                    }else{
                        location.reload();

                    }

                }
            });
        }



        $(document).on('click','.unfollowEvent',function(){

            Swal.fire({
                icon: 'info',
                title: 'آیا از حذف این مورد مطمئن هستید  ؟',
                showCancelButton: true,
                confirmButtonText: `تایید`,
                cancelButtonText: `لغو`,
            }).then((result) => {
                if (result.isConfirmed) {
                    $('.favorite-matches-body').addClass('loading');

                    let element = $(this);
                    let data = element.data();
                    $.ajax({
                        url: `{{route('api.unfollow')}}`,
                        type: "POST",
                        data: data,
                        success: function(response){
                            Toast.fire({
                                'icon': response.ok?'success':'error',
                                'title': response.msg
                            });
                        },
                        error: function (xhr){
                            showError(xhr.status);
                        },
                        beforeSend: function (){
                            showLoader();
                        },
                        complete: function (){
                            closeLoader();
                            location.reload();

                        }
                    });

                }
            });


        });

        //Request Loader Screen
        function showLoader(){
            $('.request-loader').fadeIn(300);
        }
        function closeLoader(){
            $('.request-loader').fadeOut(300);
        }
        function reloadWithQueryStringVars(params) {
          // گرفتن URL فعلی
          let url = new URL(window.location.href);

          // افزودن پارامترها به query string
          Object.keys(params).forEach(key => {
              url.searchParams.set(key, params[key]);
          });

          // ریلود صفحه با پارامترهای جدید
          window.location.href = url.toString();
      }

         function scrollToComment(commentId, maxAttempts) {
        var $comment = $(commentId);
        if ($comment.length > 0) {
            return false

            // اگر کامنت وجود دارد، به آن منتقل شوید
            $("html, body").animate({
                scrollTop: $comment.offset().top
            }, 1000);
            return false
        }
        else if (maxAttempts > 0 && !reachedEndOfPage()) {
            // اگر کامنت وجود ندارد و تعداد تلاش‌ها باقی مانده است و به آخر صفحه نرسیده‌ایم، صفحه را اسکرول کنید و تابع را دوباره فراخوانی کنید
            $("html, body").animate({
                scrollTop: $(document).height()
            }, 1000, function() {
                scrollToComment(commentId, maxAttempts - 1);
            });
        } else {
            // اگر کامنت هنوز وجود نداشته باشد و تعداد تلاش‌ها به پایان رسیده باشد یا به آخر صفحه رسیده باشیم، می‌توانید عملی دلخواه دیگر انجام دهید یا پیغام خطا نمایش دهید.
            if (reachedEndOfPage()) {
                console.log("به آخر صفحه رسیده‌ایم.");
            } else {
                console.log("کامنت مورد نظر یافت نشد.");
            }
        }
    }


</script>

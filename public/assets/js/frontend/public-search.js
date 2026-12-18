$('input#search1').on('keyup', function(){
            $('.loding-cat-tournament').css({'opacity':'1'});
            clearTimeout(typingTimer);
            typingTimer = setTimeout(function(){
                filters['s'] = $('input#search').val();
                doFilterAction();
            }, doneTypingInterval);
        }).on('keydown', function (){
            clearTimeout(typingTimer);
        });

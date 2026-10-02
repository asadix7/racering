$(function () {

    $(document).on('change',"#upload-banner",function(){
        $(this).parents('form')[0].onsubmit();
    });

    $(document).on('change',"#avatarchooser",function(){
        $(this).parents('form')[0].onsubmit();
    });

    $(document).on('click','.profile__send-post',function(){
        $(`.profile__tab-contents-file:visible form`)[0].onsubmit();
    });



	$(document).on('click', '.profile__post-types-item', function (e){
		e.stopPropagation();
        $(`.profile__types-tab-title div[data-tab=${$(this).attr('data-tab')}]`).click();
        $('.profile__post-types-content').css('display', 'none');
		$('.profile__content-items').css('display', 'flex');
    });

});


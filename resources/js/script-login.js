$(function () {
	/* show password */
	$('.show-pass').on('click', function () {

		if ($(this).prev().attr('type') == 'password')
			$(this).prev().prop('type', 'text'),
				$(this).addClass('ative-pass');
		else
			$(this).prev().prop('type', 'password'),
				$(this).removeClass('ative-pass');

		return false;
	});
	/* .show password */


	/* next tab index login-code */
	$(".login .long-code span input").keyup(function () {
		if (this.value.length == this.maxLength) {
			$(this).parent().prev('span').children('input').focus();
		} else if (this.value.length == 0) {
			$(this).parent().next('span').children('input').focus();
		}
	});
	/* .next tab index login-code */


	/*countdown*/
	function startTimer(duration, display) {
		var timer = duration, minutes, seconds;
		var countdown = setInterval(function () {
			minutes = parseInt(timer / 60, 10);
			seconds = parseInt(timer % 60, 10);

			minutes = minutes < 10 ? "0" + minutes : minutes;
			seconds = seconds < 10 ? "0" + seconds : seconds;

			display.textContent = minutes + ":" + seconds;

			if (--timer < 0) {
				clearTimeout(countdown);
				$("#resend-code").show();
			}
		}, 1000);
		$('.login__send-btn').on('click', function () {
			clearTimeout(countdown);
			var Minutes = $('.number-login-code__left em').attr('countdown'),
				display = document.querySelector('.time');
			startTimer(Minutes, display);

		});
	};

	if ($('.time').length) {
		var Minutes = $('.number-login-code__left em').attr('countdown');
		display = document.querySelector('.time');
		startTimer(Minutes, display);
	}

	/*.countdown*/

});


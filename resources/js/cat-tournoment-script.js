$(function () {
	/* hover header */
	$('.cat-tournament__header-bottom-left ul li label').hover(function (){
				$(this).parents('li').addClass('d-before');
				$(this).parents('li').prev().addClass('d-before');
		}, function (){
			if($(this).parents('li').find('input:checked').length === 0){
				$(this).parents('li').removeClass('d-before');
				$(this).parents('li').prev().removeClass('d-before');
		}});
	/* .hover header */

	/* input search  */
	$('.tournament-search button').on('click', function (e) {
		$(this).addClass('serach-cat-tournament');
		$('.tournament-search input').css({"visibility": "visible", "opacity": "1"});
		$('.cat-tournament__header-bottom-left ul').css({"filter": "blur(4px)", "transform": "scale(.7)"});
		$('.cat-tournament__header-bottom-left ul li').css("pointer-events", "none");
		e.stopPropagation();
	});
	$('.tournament-search input').on('click', function (e) {
		e.stopPropagation();
	});
	$('body').on('click', function (e) {
		$('.tournament-search input').css({"visibility": "hidden", "opacity": "0"});
		$('.cat-tournament__header-bottom-left ul').css({"filter": "blur(0)", "transform": "scale(1)"});
		$('.cat-tournament__header-bottom-left ul li').css("pointer-events", "auto");
		$('.tournament-search button').removeClass('serach-cat-tournament');
	});
	/* .input search  */


	/* range price */
	if ($('.cat-tournament').length) {
		var dragTapSlider = document.getElementById('range_slider');
		noUiSlider.create(dragTapSlider, {
			start: [ $('#range_slider').data('min'), $('#range_slider').data('max')],
			step: 1000,
			behaviour: 'drag-tap',
			connect: true,
			range: {
				'min': $('#range_slider').data('min'),
				'max': $('#range_slider').data('max')
			}
		});
		dragTapSlider.noUiSlider.on('update', function (values) {
			$('.min_range ins').html(values[0]);
			$('.max_range ins').html(values[1]);
		});
	}

	/* .range price */


	$('.price-range-tournament').on('click', function (e) {
		$('.renge-title').addClass('price');
		e.stopPropagation();
	});
	$('body').on('click', function (e) {
		$('.renge-title').removeClass('price')
	});

//input sahm popup tournament

	$(".select-chance .btn-input").on("click", function () {
		$(this).addClass("scale");
		setTimeout(() => {
			$(this).removeClass("scale");
		}, 200);

		const input = $(".select-chance input");
		let price = parseInt($(input).data("price"));
		console.log(price)
		let currentValue = parseInt(input.val()) || 0;
		console.log(currentValue)
		const chances = $(input).data("chances");
		const retries = Object.keys(chances).map(chance => parseInt(chance) + 1);

		currentValue++;
		if (retries.includes(currentValue)) {
			input.val(currentValue);
			const currentPrice = (price + parseInt(chances[currentValue - 1]))
				.toFixed(0)
				.replace(/\d(?=(\d{3})$)/g, "$&,");
			price = $(input).data("price",parseInt(price + parseInt(chances[currentValue - 1])));
			$(input).attr("data-price", parseInt(price + parseInt(chances[currentValue - 1])))
			$(".final-amountnumber ins").text(currentPrice);
			$(".select-chance .btn-input-non").prop("disabled", false);
		} else {
			$(this).prop("disabled", true);
		}
	});

	$(".select-chance .btn-input-non").on("click", function () {
		$(this).addClass("scale");
		setTimeout(() => {
			$(this).removeClass("scale");
		}, 200);

		const input = $(".select-chance input");
		let price = parseInt($(input).data("price"));
		let currentValue = parseInt(input.val()) || 0;
		const chances = $(input).data("chances");
		const retries = Object.keys(chances).map(chance => parseInt(chance) + 1);

		if (currentValue >= 1) {
			currentValue--;
			input.val(currentValue);
			const currentPrice = (price - parseInt(chances[currentValue]))
				.toFixed(0)
				.replace(/\d(?=(\d{3})$)/g, "$&,");
			price = $(input).data("price",parseInt(price - parseInt(chances[currentValue])));
			$(input).attr("data-price", parseInt(price - parseInt(chances[currentValue])))

			$(".final-amountnumber ins").text(currentPrice);
			$(".select-chance .btn-input").prop("disabled", false);
		} else {
			$(".select-chance .btn-input").prop("disabled", false);
			input.val(0);
			$(".final-amountnumber ins").text(
				price.toFixed(0).replace(/\d(?=(\d{3})$)/g, "$&,")
			);
			$(this).prop("disabled", true);
		}
	});


	// end input sahm popup tournament
	$(".close-alert-beraket").on('click', function () {
		$('.alert-top-beraket').slideUp();
	});
})


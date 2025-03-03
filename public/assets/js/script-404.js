// JavaScript Snake example
// Author Jan Bodnar
// http://zetcode.com/javascript/snake/
var height_doc = $( document).height();
var heightcan_header = $(".width-header-snake").height();
var heightcan_footer = $(".width-footer-snake").height();

var blinkOpacity = 1, blinkStep = -0.3; // Smaller step for smoothness

function animateApple() {
	blinkOpacity += blinkStep;
	if (blinkOpacity <= 0.7 || blinkOpacity >= 1) blinkStep *= -1; // Prevent full disappearance
	setTimeout(animateApple, 5); // Faster updates for smooth effect
}
animateApple(); // Start animation loop
// Toggle apple visibility every 500ms


var heightcan_final = height_doc - (heightcan_header + heightcan_footer)  - 50;
var widthcan = $(".width-main-snake").width();
$("#myCanvas").attr("width", widthcan );
$("#myCanvas").attr("height", Math.floor(heightcan_final) );
var starter = $(".not-found-main__action").clone();

	var canvas;
	var ctx;

	var head;
	var apple;
	var ball;

	var dots;
	var apple_x;
	var apple_y;

	var leftDirection = false;
	var rightDirection = true;
	var upDirection = false;
	var downDirection = false;
	var inGame = true;

const DOT_SIZE = 25;
const ALL_DOTS = 9000;
const MAX_RAND = 15;
const DELAY = 200;
const C_HEIGHT = Math.floor(heightcan_final-30);
const C_WIDTH = widthcan-20;

const LEFT_KEY = 37;
const RIGHT_KEY = 39;
const UP_KEY = 38;
const DOWN_KEY = 40;

	var x = new Array(ALL_DOTS);
	var y = new Array(ALL_DOTS);


	function init() {

		canvas = document.getElementById('myCanvas');
		ctx = canvas.getContext('2d');

		loadImages();
		createSnake();
		locateApple();
		setTimeout("gameCycle()", DELAY);

		$(".not-found-main__action").remove();
		$("#myCanvas").css("box-shadow","rgb(238, 238, 238) 0px 0px 10px 10px");
	}

	function loadImages() {

		head = new Image();
		head.src = '/assets/img/head.png';

		ball = new Image();
		ball.src = '/assets/img/dot.png';

		apple = new Image();
		apple.src = '/assets/img/head.png';
	}

	function createSnake() {

		dots = 5;

		for (var z = 0; z < dots; z++) {
			x[z] = 50 - z * 10;
			y[z] = 50;
		}
	}

	function checkApple() {

		if ((x[0] == apple_x) && (y[0] == apple_y)) {

			dots++;
			locateApple();
		}
	}

function doDrawing() {
	ctx.clearRect(0, 0, C_WIDTH, C_HEIGHT);

	if (inGame) {
		ctx.save();
		ctx.globalAlpha = blinkOpacity; // Apply blinking effect
		ctx.drawImage(apple, apple_x, apple_y);
		ctx.restore();

		for (let z = 0; z < dots; z++) {
			ctx.drawImage(z === 0 ? head : ball, x[z], y[z]);
		}
	} else {
		$(".not-found-main").append(starter);
		$("#myCanvas").css("box-shadow", "unset");
	}
}
	function gameOver() {

		ctx.fillStyle = 'white';
		ctx.textBaseline = 'middle';
		ctx.textAlign = 'center';
		ctx.font = 'normal bold 18px serif';

		ctx.fillText('Game over', C_WIDTH / 2, C_HEIGHT / 2);
	}

	function move() {

		for (var z = dots; z > 0; z--) {
			x[z] = x[(z - 1)];
			y[z] = y[(z - 1)];
		}

		if (leftDirection) {
			x[0] -= DOT_SIZE;
		}

		if (rightDirection) {
			x[0] += DOT_SIZE;
		}

		if (upDirection) {
			y[0] -= DOT_SIZE;
		}

		if (downDirection) {
			y[0] += DOT_SIZE;
		}
	}

	function checkCollision() {

		for (var z = dots; z > 0; z--) {

			if ((z > 4) && (x[0] == x[z]) && (y[0] == y[z])) {
				inGame = false;
			}
		}

		if (y[0] >= C_HEIGHT) {
			inGame = false;
		}

		if (y[0] < 0) {
			inGame = false;
		}

		if (x[0] >= C_WIDTH) {
			inGame = false;
		}

		if (x[0] < 0) {
			inGame = false;
		}
	}

	function locateApple() {

		var r = Math.floor(Math.random() * MAX_RAND);
		apple_x = r * DOT_SIZE;

		r = Math.floor(Math.random() * MAX_RAND);
		apple_y = r * DOT_SIZE;
	}

	function gameCycle() {

		if (inGame) {

			checkApple();
			checkCollision();
			move();
			doDrawing();
			setTimeout("gameCycle()", DELAY);
		}
		else {
			location.reload();

		}

	}

	onkeydown = function (e) {

		var key = e.keyCode;

		if ((key == LEFT_KEY) && (!rightDirection)) {

			leftDirection = true;
			upDirection = false;
			downDirection = false;
		}

		if ((key == RIGHT_KEY) && (!leftDirection)) {

			rightDirection = true;
			upDirection = false;
			downDirection = false;
		}

		if ((key == UP_KEY) && (!downDirection)) {

			upDirection = true;
			rightDirection = false;
			leftDirection = false;
		}

		if ((key == DOWN_KEY) && (!upDirection)) {

			downDirection = true;
			rightDirection = false;
			leftDirection = false;
		}
	};

 $( document ).ready(function (){
		if($(".not-found-con").length){
			document.onkeypress = function() {
				init();
			};
		}
	});

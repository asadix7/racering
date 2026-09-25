(function () {
var height_doc = $(document).height();
var heightcan_header = $(".width-header-snake").height() || 0;
var blinkOpacity = 1;
var blinkStep = -0.03;
var starter = $(".not-found-main__action").first().clone();

var canvas = null;
var ctx = null;
var head = null;
var apple = null;
var ball = null;

var dots = 0;
var apple_x = 0;
var apple_y = 0;
var x = [];
var y = [];

var leftDirection = false;
var rightDirection = true;
var upDirection = false;
var downDirection = false;
var currentDirection = "right";
var pendingDirection = null;
var directionLocked = false;
var inGame = false;
var gameStarted = false;
var gameTimer = null;
var touchStartX = 0;
var touchStartY = 0;
var lastTouchTime = 0;
var canvasWidth = 0;
var canvasHeight = 0;

var DOT_SIZE = 25;
var ALL_DOTS = 9000;
var DELAY = 200;
var MIN_SWIPE_DISTANCE = 24;

var LEFT_KEY = 37;
var RIGHT_KEY = 39;
var UP_KEY = 38;
var DOWN_KEY = 40;

function animateApple() {
    blinkOpacity += blinkStep;

    if (blinkOpacity <= 0.7 || blinkOpacity >= 1) {
        blinkStep *= -1;
    }

    setTimeout(animateApple, 16);
}

function isMobileViewport() {
    return window.matchMedia("(max-width: 992px)").matches;
}

function getCanvasMetrics() {
    var container = $(".not-found-main").first();
    var containerWidth = container.length ? container.innerWidth() : 0;
    var widthcan = containerWidth || $(".width-main-snake").width() || 320;
    var containerHeight = container.length ? container.innerHeight() : 0;
    var viewportHeight = window.innerHeight || height_doc || 640;
    var fallbackHeight = isMobileViewport() ? (viewportHeight * 0.55) : (height_doc - heightcan_header - 50);
    var heightcan_final = containerHeight || fallbackHeight;
    var safeHeight = Math.max(Math.floor(heightcan_final), isMobileViewport() ? 220 : 240);
    var safeWidth = Math.max(Math.floor(widthcan), 240);
    var finalHeight = containerHeight ? Math.floor(containerHeight) : (isMobileViewport() ? Math.min(safeHeight, 360) : safeHeight);

    return {
        width: safeWidth,
        height: finalHeight,
        drawWidth: safeWidth,
        drawHeight: finalHeight
    };
}

function updateCanvasSize() {
    var metrics = getCanvasMetrics();

    canvasWidth = metrics.drawWidth;
    canvasHeight = metrics.drawHeight;

    $("#myCanvas").attr("width", metrics.width);
    $("#myCanvas").attr("height", metrics.height);
    $("#myCanvas").css({
        width: "100%",
        maxWidth: metrics.width + "px",
        touchAction: "none"
    });
}

function resetDirections() {
    leftDirection = false;
    rightDirection = true;
    upDirection = false;
    downDirection = false;
    currentDirection = "right";
    pendingDirection = null;
    directionLocked = false;
}

function loadImages() {
    head = new Image();
    head.src = "/assets/img/head.png";

    ball = new Image();
    ball.src = "/assets/img/dot.png";

    apple = new Image();
    apple.src = "/assets/img/head.png";
}

function createSnake() {
    dots = 5;
    x = new Array(ALL_DOTS);
    y = new Array(ALL_DOTS);

    for (var z = 0; z < dots; z++) {
        x[z] = 50 - z * DOT_SIZE;
        y[z] = 50;
    }
}

function locateApple() {
    var maxX = Math.max(1, Math.floor(canvasWidth / DOT_SIZE));
    var maxY = Math.max(1, Math.floor(canvasHeight / DOT_SIZE));

    apple_x = Math.floor(Math.random() * maxX) * DOT_SIZE;
    apple_y = Math.floor(Math.random() * maxY) * DOT_SIZE;
}

function checkApple() {
    if (x[0] === apple_x && y[0] === apple_y) {
        dots++;
        locateApple();
    }
}

function move() {
    applyPendingDirection();

    for (var z = dots; z > 0; z--) {
        x[z] = x[z - 1];
        y[z] = y[z - 1];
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

    directionLocked = false;
}

function isOppositeDirection(nextDirection, activeDirection) {
    return (
        (nextDirection === "left" && activeDirection === "right") ||
        (nextDirection === "right" && activeDirection === "left") ||
        (nextDirection === "up" && activeDirection === "down") ||
        (nextDirection === "down" && activeDirection === "up")
    );
}

function applyDirection(direction) {
    leftDirection = direction === "left";
    rightDirection = direction === "right";
    upDirection = direction === "up";
    downDirection = direction === "down";
    currentDirection = direction;
}

function applyPendingDirection() {
    if (!pendingDirection) {
        return;
    }

    applyDirection(pendingDirection);
    pendingDirection = null;
}

function checkCollision() {
    for (var z = dots - 1; z > 0; z--) {
        if (x[0] === x[z] && y[0] === y[z]) {
            inGame = false;
            break;
        }
    }

    if (y[0] >= canvasHeight || y[0] < 0 || x[0] >= canvasWidth || x[0] < 0) {
        inGame = false;
    }
}

function drawStartOverlay() {
    if (!$(".not-found-main__action").length) {
        $(".not-found-main").append(starter.clone());
    }
}

function doDrawing() {
    if (!ctx) {
        return;
    }

    ctx.clearRect(0, 0, canvasWidth, canvasHeight);

    if (!inGame) {
        drawStartOverlay();
        return;
    }

    ctx.save();
    ctx.globalAlpha = blinkOpacity;
    ctx.drawImage(apple, apple_x, apple_y, DOT_SIZE, DOT_SIZE);
    ctx.restore();

    for (var z = 0; z < dots; z++) {
        ctx.drawImage(z === 0 ? head : ball, x[z], y[z], DOT_SIZE, DOT_SIZE);
    }
}

function gameOver() {
    ctx.fillStyle = "#1f2937";
    ctx.textBaseline = "middle";
    ctx.textAlign = "center";
    ctx.font = "normal bold 18px sans-serif";
    ctx.fillText("Game over", canvasWidth / 2, canvasHeight / 2);

    window.setTimeout(function () {
        resetGame();
        doDrawing();
    }, 900);
}

function gameCycle() {
    if (!gameStarted) {
        return;
    }

    move();
    checkCollision();

    if (!inGame) {
        window.clearTimeout(gameTimer);
        gameTimer = null;
        gameOver();
        return;
    }

    checkApple();
    doDrawing();
    gameTimer = window.setTimeout(gameCycle, DELAY);
}

function resetGame() {
    window.clearTimeout(gameTimer);
    gameTimer = null;
    inGame = false;
    gameStarted = false;
    resetDirections();
    createSnake();
    locateApple();
}

function startGame() {
    if (!canvas) {
        canvas = document.getElementById("myCanvas");
    }

    if (!canvas || gameStarted) {
        if (canvas) {
            canvas.focus();
        }
        return;
    }

    ctx = canvas.getContext("2d");
    updateCanvasSize();
    createSnake();
    locateApple();
    inGame = true;
    gameStarted = true;

    $(".not-found-main__action").remove();
    canvas.focus();
    doDrawing();
    gameCycle();
}

function setDirection(nextDirection) {
    if (!gameStarted) {
        startGame();
    }

    if (directionLocked) {
        return;
    }

    if (isOppositeDirection(nextDirection, currentDirection)) {
        if (dots > 1) {
            inGame = false;
            doDrawing();
            window.clearTimeout(gameTimer);
            gameTimer = null;
            gameOver();
        }
        return;
    }

    pendingDirection = nextDirection;
    directionLocked = true;
}

function handleKeyboard(event) {
    if (!$(".not-found-con").length) {
        return;
    }

    var key = event.keyCode || event.which;

    if ([LEFT_KEY, RIGHT_KEY, UP_KEY, DOWN_KEY, 32, 13].indexOf(key) !== -1) {
        event.preventDefault();
    }

    if (!gameStarted && [32, 13, LEFT_KEY, RIGHT_KEY, UP_KEY, DOWN_KEY].indexOf(key) !== -1) {
        startGame();
    }

    if (key === LEFT_KEY) {
        setDirection("left");
    }

    if (key === RIGHT_KEY) {
        setDirection("right");
    }

    if (key === UP_KEY) {
        setDirection("up");
    }

    if (key === DOWN_KEY) {
        setDirection("down");
    }
}

function handleTouchStart(event) {
    if (!event.touches || !event.touches.length) {
        return;
    }

    touchStartX = event.touches[0].clientX;
    touchStartY = event.touches[0].clientY;
    lastTouchTime = Date.now();

    if (!gameStarted) {
        startGame();
    }

    event.preventDefault();
}

function handleTouchMove(event) {
    if (gameStarted) {
        event.preventDefault();
    }
}

function handleTouchEnd(event) {
    var changedTouch = event.changedTouches && event.changedTouches[0];

    if (!changedTouch) {
        return;
    }

    var diffX = changedTouch.clientX - touchStartX;
    var diffY = changedTouch.clientY - touchStartY;
    var absX = Math.abs(diffX);
    var absY = Math.abs(diffY);

    if (Date.now() - lastTouchTime < 250 && absX < MIN_SWIPE_DISTANCE && absY < MIN_SWIPE_DISTANCE) {
        if (!gameStarted) {
            startGame();
        }
        return;
    }

    if (Math.max(absX, absY) < MIN_SWIPE_DISTANCE) {
        return;
    }

    if (absX > absY) {
        setDirection(diffX > 0 ? "right" : "left");
        return;
    }

    setDirection(diffY > 0 ? "down" : "up");
}

function bindStartTriggers() {
    $(document).on("click", "#start-snake-game", function (event) {
        event.preventDefault();
        startGame();
    });

    $("#myCanvas").on("click", function () {
        if (!gameStarted) {
            startGame();
        } else {
            this.focus();
        }
    });
}

function init404Snake() {
    if (!$(".not-found-con").length) {
        return;
    }

    canvas = document.getElementById("myCanvas");

    if (!canvas) {
        return;
    }

    ctx = canvas.getContext("2d");
    loadImages();
    updateCanvasSize();
    resetGame();
    doDrawing();
    bindStartTriggers();

    document.addEventListener("keydown", handleKeyboard, { passive: false });
    canvas.addEventListener("touchstart", handleTouchStart, { passive: true });
    canvas.addEventListener("touchmove", handleTouchMove, { passive: false });
    canvas.addEventListener("touchend", handleTouchEnd, { passive: true });

    window.addEventListener("resize", function () {
        var previousWidth = canvasWidth;
        var previousHeight = canvasHeight;

        height_doc = $(document).height();
        heightcan_header = $(".width-header-snake").height() || 0;
        updateCanvasSize();

        if (gameStarted && (previousWidth !== canvasWidth || previousHeight !== canvasHeight)) {
            resetGame();
        }

        if (!gameStarted) {
            doDrawing();
        }
    });
}

function init() {
    startGame();
}

animateApple();

$(document).ready(function () {
    init404Snake();
});
window.init = init;
})();

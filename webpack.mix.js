const mix = require("laravel-mix");

/*
 |--------------------------------------------------------------------------
 | Mix Asset Management
 |--------------------------------------------------------------------------
 |
 | Mix provides a clean, fluent API for defining some Webpack build steps
 | for your Laravel application. By default, we are compiling the Sass
 | file for the application as well as bundling up all the JS files.
 |
 */

//Responsive Frontend


mix
    //All Styles
    .sass("resources/sass/styles.scss", "public/assets/css/style.css")

    //TinyMCE Content Styles
    .sass(
        "resources/sass/tiny-content.scss",
        "public/assets/css/tiny-content.css"
    )
    .sass(
        "resources/sass/panel/tinymce-styles.scss",
        "public/assets/css/panel-tinymce-styles.css"
    )

    //Header Scripts
    .scripts(
        [
            "node_modules/jquery/dist/jquery.min.js",
            "node_modules/swiper/swiper-bundle.min.js",
            "node_modules/@popperjs/core/dist/umd/popper.js",
            "node_modules/tippy.js/dist/tippy.umd.js",
        ],
        "public/assets/js/header.js"
    )

    //Footer Scripts
    .scripts(
        [
            "node_modules/aos/dist/aos.js",
            "node_modules/tilt.js/src/tilt.jquery.js",
            "resources/js/tinymce.min.js",
            "node_modules/selectize/dist/js/standalone/selectize.min.js",
            "node_modules/sweetalert2/dist/sweetalert2.all.min.js",
            "node_modules/persian-date/dist/persian-date.js",
            "node_modules/persian-datepicker/dist/js/persian-datepicker.js",
            "node_modules/nouislider/dist/nouislider.js",
            //"node_modules/fine-uploader/fine-uploader/fine-uploader.core.min.js",
            "node_modules/fine-uploader/jquery.fine-uploader/jquery.fine-uploader.min.js",
            "node_modules/plyr/dist/plyr.js",
            "node_modules/glightbox/dist/js/glightbox.js",
            "node_modules/dropzone/dist/dropzone-min.js",
            "node_modules/jscrollpane/script/jquery.mousewheel.js",
            "node_modules/jscrollpane/script/jquery.jscrollpane.js",
            "node_modules/minibarjs/dist/minibar.min.js",
            "resources/js/qrcode.min.js",
            "resources/js/vanillaEmojiPicker.js",
            "resources/js/header-and-footer-script.js",
            "resources/js/script-panel.js",
            "resources/js/single-blog.js",
            "resources/js/functions.js",
            "resources/js/script-index.js",
            "resources/js/blog.js",
            "resources/js/script-404.js",
            "resources/js/script-login.js",
            "resources/js/profile.js",
            "resources/js/about.js",
            "resources/js/cat-tournoment-script.js",
            "resources/js/script-games.js",
            "resources/js/responsive.js",
            "resources/js/chats.js",
            "resources/js/support.js",
            "resources/js/complaints.js",
            "resources/js/matches.js",
            "resources/js/tournament-live.js",
        ],
        "public/assets/js/app.js"
    )

    .sourceMaps()
    .options({
        processCssUrls: false,
    })
    .version();

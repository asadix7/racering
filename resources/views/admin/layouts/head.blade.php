<head>
    <meta http-equiv="content-type" content="text/html;charset=UTF-8" />
    <meta content="width=device-width, initial-scale=1, shrink-to-fit=no" name="viewport">
    <meta name="csrf-token" content="{{csrf_token()}}" />
    <link rel="icon" href="{{config('app.favicon')}}" type="image/x-icon"/>
    <title>{{config('app.name')}} - @yield('title','داشبورد')</title>
    {{-- Global Styles --}}
    <link href="{{asset('assets/admin/plugins/bootstrap/css/bootstrap.min.css')}}" rel="stylesheet"/>
    <link href="{{asset('assets/admin/plugins/web-fonts/icons.css')}}" rel="stylesheet"/>
    <link href="{{asset('assets/admin/plugins/web-fonts/font-awesome/font-awesome.min.css')}}" rel="stylesheet">
    <link href="{{asset('assets/admin/plugins/web-fonts/plugin.css')}}" rel="stylesheet"/>
    <link href="{{asset('assets/admin/css-rtl/style/style.css')}}" rel="stylesheet">
    <link href="{{asset('assets/admin/css-rtl/skins.css')}}" rel="stylesheet">
    <link href="{{asset('assets/admin/css-rtl/dark-style.css')}}" rel="stylesheet">
    <link href="{{asset('assets/admin/css-rtl/colors/default.css')}}" rel="stylesheet">
    <link href="{{asset('assets/admin/plugins/glightbox/glightbox.min.css')}}" rel="stylesheet">
    <link rel="stylesheet" href="{{asset('assets/admin/plugins/persian-datepicker/persian-datepicker.min.css')}}">
    <!-- Color css-->
    @php
        if (array_key_exists('view',$_COOKIE)){
            $view = json_decode($_COOKIE['view'],true);
            $colorStyle = array_key_exists('colorStyle',$view)?$view['colorStyle']:asset('assets/admin/css-rtl/colors/color.css');
        }
    @endphp
    <link id="theme" rel="stylesheet" type="text/css" media="all" href="{{isset($colorStyle)?$colorStyle:''}}">

    <!-- Select2 css -->
    <link rel="stylesheet" href="{{asset('assets/admin/plugins/selectize/selectize.bootstrap4.min.css')}}">
    <link href="{{asset('assets/admin/plugins/select2/css/select2.min.css')}}" rel="stylesheet">

    <!-- Mutipleselect css-->
    <link rel="stylesheet" href="{{asset('assets/admin/plugins/multipleselect/multiple-select.css')}}">

    <!-- Sidemenu css-->
    <link href="{{asset('assets/admin/css-rtl/sidemenu/sidemenu.css')}}" rel="stylesheet">

    <!-- Switcher css-->
    <link href="{{asset('assets/admin/switcher/css/switcher-rtl.css')}}" rel="stylesheet">
    <link href="{{asset('assets/admin/switcher/demo.css')}}" rel="stylesheet">

    <!-- Jquery js-->
    <script src="{{asset('assets/admin/plugins/jquery/jquery.min.js')}}"></script>

    <!-- Toaster-->
    <script src="{{asset('assets/admin/plugins/sweet-alert/sweetalert2.all.min.js')}}"></script>
    <script src="{{asset('assets/admin/js/chart.min.js')}}"></script>



    <link rel="stylesheet" type="text/css"
          href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">

    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/js/toastr.min.js"></script>

    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        /* Request Loader Screen */
        .request-loader {
            display: none;
            z-index: 99;
            position: fixed;
            top: 0;
            right: 0;
            left: 0;
            bottom: 0;
            background: rgba(0,0,0,0.6);
            width: 100%;
            height: 100%;
        }
        .request-loader .loader-screen {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .loader-circle::before {
            content: "";

            color: #fff;

            height: 70px;

            width: 70px;

            background: #0000;

            border-radius: 50%;

            border: 10px solid #f00;

            animation: loader-circle-57-spin 1s infinite;
            display:block;
        }
        @keyframes loader-circle-57-spin {
            50% {
                transform: rotatez(180deg);
                border-style: dashed;
                border-color: red maroon indianred orangered;
            }
            100% {
                transform: rotatez(360deg);
            }
        }

    </style>
    @yield('head','')
</head>

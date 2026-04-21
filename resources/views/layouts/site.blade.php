<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta content="telephone=no" name="format-detection">
    <title>@yield('title', 'CinePass'){{ __('site.layout_title_suffix') }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Roboto:400,100,700">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Open+Sans:800italic">

    <link rel="stylesheet" href="{{ asset('site/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('site/login-ui2/login-ui2/css/style.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="{{ asset('site/css/gozha-nav.css') }}">
    <link rel="stylesheet" href="{{ asset('site/css/external/jquery.selectbox.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('site/rs-plugin/css/settings.css') }}" media="screen" />
    <link rel="stylesheet" href="{{ asset('site/css/style3860.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('site/css/dv.css') }}">
    <link rel="stylesheet" href="{{ asset('site/css/cinepass-pages.css') }}?v=16">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <script src="{{ asset('site/js/external/modernizr.custom.js') }}"></script>
    {{-- Tránh Modernizr.load yêu cầu css/touch.css theo đường dẫn tương đối (lỗi khi chạy trong thư mục con) --}}
    <script>
        if (window.Modernizr && typeof Modernizr.load === 'function') {
            Modernizr.load = function () {};
        }
    </script>
    @stack('styles')
    <style>
        /* Trang site: nờn full width (override login-ui2 body #f7f8f9 → viờn trắng hai bên) */
        html,
        body {
            background-color: #0f172a !important;
        }
        .wrapper {
            background-color: #0f172a;
            min-height: 100vh;
        }
        .site-main {
            background-color: #0f172a;
        }
        /* Ghi đè dv.css & theme: chữ nội dung trang rõ hơn */
        .site-main p,
        .site-main li,
        .site-main dd,
        .site-main dt {
            font-size: 1.0625rem !important;
            line-height: 1.6 !important;
        }
        .footer-wrapper .footer-nav-list a {
            font-size: 1rem !important;
        }
        .footer-wrapper .footer-slogan,
        .footer-wrapper .copy,
        .footer-wrapper .login-edition {
            font-size: 0.98rem !important;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        @include('partials.site-header')

        <main class="site-main clearfix">
            @yield('content')
        </main>

        @include('partials.site-footer')
    </div>

    {{-- Hidden selects: theme custom.js expects these IDs on every page --}}
    <div class="visually-hidden-selects" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;">
        <select id="search-sort" tabindex="-1"><option value="">—</option></select>
        <select id="select-sort" tabindex="-1"><option value="">—</option></select>
    </div>

    @include('partials.site-scripts')
    @stack('scripts')
</body>
</html>


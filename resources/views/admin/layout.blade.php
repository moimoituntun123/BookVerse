<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Quản trị viên | BookVerse')</title>
    <link rel="stylesheet" href="{{ asset('admin-assets/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('shared-assets/notifications.css') }}">
</head>
<body @isset($dashboardData) data-dashboard="{{ json_encode($dashboardData, JSON_THROW_ON_ERROR) }}" @endisset>
    @include('admin.icons')
    <div id="shade" class="shade"></div>

    <div class="app">
        @include('admin.sidebar')
        <div class="main">
            @include('admin.topbar')
            <main class="content">
                @yield('content')
                <div class="footer">BookVerse · Trang quản trị</div>
            </main>
        </div>
    </div>

    <x-notifications />
    <script type="module" src="{{ asset('shared-assets/notifications.js') }}"></script>
    <script type="module" src="{{ asset('admin-assets/navigation.js') }}"></script>
    @stack('scripts')
</body>
</html>

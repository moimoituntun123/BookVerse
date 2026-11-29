<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light">
<title>Quản trị viên | BookVerse</title>

<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="stylesheet" href="{{ asset('admin-assets/dashboard.css') }}">
</head>
<body data-dashboard="{{ json_encode($dashboardData, JSON_THROW_ON_ERROR) }}">
@include('admin.icons')
<div id="shade" class="shade"></div>

<div class="app">

 @include('admin.sidebar')
 <div class="main">
  @include('admin.topbar')
  <main class="content"><div id="page-header"></div><div id="page-content"></div><div class="footer">BookVerse · Trang quản trị</div></main>
 </div>
</div>

<div id="modal-root"></div><div class="toast-host" id="toast-host" role="status" aria-live="polite"></div>

<script type="module" src="{{ asset('admin-assets/dashboard.js') }}"></script>
</body>
</html>

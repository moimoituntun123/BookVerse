<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light">
  <title>@yield('title', 'Nhân viên | BookVerse')</title>
  <link rel="stylesheet" href="{{ asset('staff-assets/dashboard.css') }}">
  <link rel="stylesheet" href="{{ asset('shared-assets/notifications.css') }}">
</head>
@php
    $canManageCatalog = \App\Support\RolePermissions::allows((int) auth()->user()->role, 'catalog');
    $canHandleOrders ??= \App\Support\RolePermissions::allows((int) auth()->user()->role, 'orders');
    $orderScope = request()->query('scope', 'all');
@endphp
<body>
<svg aria-hidden="true" style="position:absolute;width:0;height:0;overflow:hidden" xmlns="http://www.w3.org/2000/svg">
  <symbol id="i-book" viewBox="0 0 24 24"><path d="M12 7c-3-2-7-2-10-1v13c4-1 7-1 10 1 3-2 6-2 10-1V6c-4-1-7-1-10 1Z"/><path d="M12 7v13"/></symbol>
  <symbol id="i-dashboard" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></symbol>
  <symbol id="i-books" viewBox="0 0 24 24"><path d="M4 19V5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0 0 4h13"/><path d="M8 7h7M8 11h7"/></symbol>
  <symbol id="i-box" viewBox="0 0 24 24"><path d="m3 7 9-4 9 4-9 4-9-4Z"/><path d="M3 7v10l9 4 9-4V7M12 11v10"/></symbol>
  <symbol id="i-layers" viewBox="0 0 24 24"><path d="m12 3 9 5-9 5-9-5 9-5ZM3 12l9 5 9-5M3 16l9 5 9-5"/></symbol>
  <symbol id="i-warehouse" viewBox="0 0 24 24"><path d="M3 10 12 3l9 7v11H3V10Z"/><path d="M9 21v-8h6v8M3 10h18"/></symbol>
  <symbol id="i-orders" viewBox="0 0 24 24"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5V3h6v1.5M9 10h6M9 14h6M9 18h3"/></symbol>
  <symbol id="i-return" viewBox="0 0 24 24"><path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/></symbol>
  <symbol id="i-truck" viewBox="0 0 24 24"><path d="M3 6h12v12H3zM15 10h4l3 4v4h-7z"/><circle cx="7" cy="19" r="2"/><circle cx="18" cy="19" r="2"/></symbol>
  <symbol id="i-search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="7"/><path d="m16 16 5 5"/></symbol>
  <symbol id="i-scan" viewBox="0 0 24 24"><path d="M8 4H4v4m12-4h4v4M4 16v4h4m12-4v4h-4M8 9v6m4-6v6m4-6v6"/></symbol>
  <symbol id="i-bell" viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 8-3 9h18c0-1-3-2-3-9M10 21h4"/></symbol>
  <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
  <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></symbol>
  <symbol id="i-chevron" viewBox="0 0 24 24"><path d="m9 6 6 6-6 6"/></symbol>
  <symbol id="i-alert" viewBox="0 0 24 24"><path d="m12 3 10 18H2L12 3Z"/><path d="M12 9v5M12 18h.01"/></symbol>
  <symbol id="i-check" viewBox="0 0 24 24"><path d="m5 12 5 5L20 7"/></symbol>
  <symbol id="i-check-circle" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></symbol>
  <symbol id="i-close" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></symbol>
  <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
  <symbol id="i-edit" viewBox="0 0 24 24"><path d="m4 16 11-11 4 4-11 11-5 1 1-5ZM13 7l4 4"/></symbol>
  <symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></symbol>
  <symbol id="i-up" viewBox="0 0 24 24"><path d="M12 20V4m-6 6 6-6 6 6"/></symbol>
  <symbol id="i-down" viewBox="0 0 24 24"><path d="M12 4v16m-6-6 6 6 6-6"/></symbol>
  <symbol id="i-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18"/></symbol>
  <symbol id="i-printer" viewBox="0 0 24 24"><path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 15h12v7H6zM18 12h1"/></symbol>
  <symbol id="i-filter" viewBox="0 0 24 24"><path d="M4 5h16l-6.5 7.5V20l-3 1v-8.5L4 5Z"/></symbol>
  <symbol id="i-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7h.01"/></symbol>
  <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
  <symbol id="i-file" viewBox="0 0 24 24"><path d="M6 3h8l4 4v14H6zM14 3v5h4M9 13h6M9 17h6"/></symbol>
</svg>
<div class="mobile-shade" id="mobile-shade"></div>
<div class="app">
  <aside class="sidebar" id="sidebar">
    <div class="brand"><div class="brand-icon"><svg><use href="#i-book"/></svg></div><div><div class="brand-title">Book<span>Verse</span></div><div class="brand-sub">STAFF WORKSPACE</div></div></div>
    <nav class="nav" aria-label="Điều hướng nhân viên">
      <div class="nav-caption">KHÔNG GIAN LÀM VIỆC</div>
      <a class="nav-item {{ request()->routeIs('staff.dashboard') ? 'active' : '' }}" href="{{ route('staff.dashboard') }}"><svg><use href="#i-dashboard"/></svg> Tổng quan</a>
      @if ($canManageCatalog)
        <a class="nav-item {{ request()->routeIs('staff.catalog.*', 'staff.books.*') ? 'active' : '' }}" href="{{ route('staff.catalog.index') }}"><svg><use href="#i-books"/></svg> Đầu sách &amp; biến thể</a>
        <a class="nav-item {{ request()->routeIs('staff.inventory.*') ? 'active' : '' }}" href="{{ route('staff.inventory.index') }}"><svg><use href="#i-warehouse"/></svg> Tồn kho &amp; nhập/xuất</a>
      @endif
      @if ($canHandleOrders)
        <div class="nav-caption" style="margin-top:24px">VẬN HÀNH ĐƠN HÀNG</div>
        <a class="nav-item {{ request()->routeIs('staff.orders.*') && ! in_array($orderScope, ['delivery', 'returns'], true) ? 'active' : '' }}" href="{{ route('staff.orders.index') }}"><svg><use href="#i-orders"/></svg> Xử lý đơn hàng @isset($overviewData)<span class="nav-count">{{ $overviewData['pendingCount'] }}</span>@endisset</a>
        <a class="nav-item {{ request()->routeIs('staff.fulfillment.*') ? 'active' : '' }}" href="{{ route('staff.fulfillment.index') }}"><svg><use href="#i-truck"/></svg> Giao và nhận lại hàng</a>
        <a class="nav-item {{ request()->routeIs('staff.orders.index') && $orderScope === 'delivery' ? 'active' : '' }}" href="{{ route('staff.orders.index', ['scope' => 'delivery']) }}"><svg><use href="#i-truck"/></svg> Đơn giao hàng</a>
        <a class="nav-item {{ request()->routeIs('staff.orders.index') && $orderScope === 'returns' ? 'active' : '' }}" href="{{ route('staff.orders.index', ['scope' => 'returns']) }}"><svg><use href="#i-return"/></svg> Hủy / hoàn hàng</a>
      @endif
<<<<<<< HEAD
=======
      <a class="nav-item" data-view="orders" href="{{ route('staff.dashboard', ['view' => 'orders']) }}"><svg><use href="#i-orders"/></svg> Xử lý đơn hàng @isset($overviewData)<span class="nav-count" id="nav-orders">0</span>@endisset</a>
      <a class="nav-item" href="{{ route('staff.pos.create') }}"><svg><use href="#i-plus"/></svg> Tạo đơn hàng</a>
      <a class="nav-item" data-view="delivery" href="{{ route('staff.dashboard', ['view' => 'delivery']) }}"><svg><use href="#i-truck"/></svg> Phiếu giao hàng</a>
      <a class="nav-item" data-view="returns" href="{{ route('staff.dashboard', ['view' => 'returns']) }}"><svg><use href="#i-return"/></svg> Hủy / hoàn hàng</a>
>>>>>>> f66e57c19d0bddd424e38261f6c14c4fb092bfe9
    </nav>
    <div class="sidebar-bottom"><div class="sidebar-footer">BookVerse • Giao diện nhân viên</div></div>
  </aside>
  <div class="main">
    <header class="topbar">
      <div class="top-left"><button class="mini-icon hamburger" id="menu-toggle" type="button" aria-label="Menu điều hướng" aria-controls="sidebar" aria-expanded="false"><svg><use href="#i-menu"/></svg></button><div class="breadcrumb">BookVerse <span style="padding:0 7px">/</span> <b id="crumb">@yield('breadcrumb', 'Tổng quan')</b></div></div>
      <div class="top-right"><div class="staff-profile"><div class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'NV', 0, 2)) }}</div><div class="profile-text"><div class="profile-name">{{ auth()->user()->name }}</div><div class="profile-role">Nhân viên</div></div></div><form action="{{ route('logout') }}" method="POST">@csrf<button type="submit" class="btn sm danger">Đăng xuất</button></form></div>
    </header>
    <main class="workspace" id="workspace">@yield('content')<div class="footer">© BookVerse · Giao diện quản lý dành cho nhân viên</div></main>
  </div>
</div>
<x-notifications />
<script type="module" src="{{ asset('shared-assets/notifications.js') }}"></script>
<script type="module" src="{{ asset('staff-assets/navigation.js') }}"></script>
@yield('staff-scripts')
</body>
</html>

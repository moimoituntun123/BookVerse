 <aside id="sidebar" class="sidebar">
  <div class="logo"><div class="logo-icon"><svg><use href="#i-book"/></svg></div><div><div class="brand">Book<span>Verse</span></div><div class="brand-caption">ADMIN CONTROL PANEL</div></div></div>
  <nav class="sidenav" aria-label="Điều hướng quản trị">
   <div class="nav-label">KHÔNG GIAN QUẢN TRỊ</div>
   <a class="nav-btn @if(request()->routeIs('admin.dashboard') && !request()->filled('view')) active @endif" data-view="overview" href="{{ route('admin.dashboard') }}"><svg><use href="#i-dashboard"/></svg>Tổng quan</a>
   <a class="nav-btn" data-view="users" href="{{ route('admin.dashboard', ['view' => 'users']) }}"><svg><use href="#i-users"/></svg>Quản lý người dùng</a>
   <a class="nav-btn @if(request()->routeIs('admin.categories.create')) active @endif" @if(request()->routeIs('admin.categories.create')) aria-current="page" @endif href="{{ route('admin.categories.create') }}"><svg><use href="#i-book"/></svg>Thêm danh mục sách</a>
   <a class="nav-btn @if(request()->routeIs('admin.books.create')) active @endif" @if(request()->routeIs('admin.books.create')) aria-current="page" @endif href="{{ route('admin.books.create') }}"><svg><use href="#i-book"/></svg>Thêm đầu sách</a>
   <a class="nav-btn" data-view="roles" href="{{ route('admin.dashboard', ['view' => 'roles']) }}"><svg><use href="#i-shield"/></svg>Vai trò &amp; phân quyền</a>
   <div class="nav-label" style="margin-top:25px">ĐIỀU HÀNH HỆ THỐNG</div>
   <a class="nav-btn" data-view="vouchers" href="{{ route('admin.dashboard', ['view' => 'vouchers']) }}"><svg><use href="#i-ticket"/></svg>Voucher &amp; ưu đãi @isset($dashboardData)<span class="nav-n" id="nav-vouchers">0</span>@endisset</a>
   <a class="nav-btn" data-view="reports" href="{{ route('admin.dashboard', ['view' => 'reports']) }}"><svg><use href="#i-chart"/></svg>Báo cáo tổng hợp</a>
   <a class="nav-btn @if(request()->routeIs('admin.activity.index')) active @endif" @if(request()->routeIs('admin.activity.index')) aria-current="page" @endif href="{{ route('admin.activity.index') }}"><svg><use href="#i-activity"/></svg>Nhật ký hoạt động</a>
  </nav>
  <div class="sidebar-foot"><div class="foot-caption">BookVerse © 2026 · Trang quản trị</div></div>
 </aside>

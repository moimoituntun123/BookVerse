 <aside id="sidebar" class="sidebar">
  <div class="logo"><div class="logo-icon"><svg><use href="#i-book"/></svg></div><div><div class="brand">Book<span>Verse</span></div><div class="brand-caption">ADMIN CONTROL PANEL</div></div></div>
  <nav class="sidenav" aria-label="Điều hướng quản trị">
   <div class="nav-label">KHÔNG GIAN QUẢN TRỊ</div>
   <button class="nav-btn active" data-view="overview"><svg><use href="#i-dashboard"/></svg>Tổng quan</button>
   <button class="nav-btn" data-view="users"><svg><use href="#i-users"/></svg>Quản lý người dùng</button>
   <a class="nav-btn" style="text-decoration:none" href="{{ route('admin.categories.create') }}"><svg><use href="#i-book"/></svg>Thêm danh mục sách</a>
   <button class="nav-btn" data-view="roles"><svg><use href="#i-shield"/></svg>Vai trò &amp; phân quyền</button>
   <div class="nav-label" style="margin-top:25px">ĐIỀU HÀNH HỆ THỐNG</div>
   <button class="nav-btn" data-view="vouchers"><svg><use href="#i-ticket"/></svg>Voucher &amp; ưu đãi <span class="nav-n" id="nav-vouchers">0</span></button>
   <button class="nav-btn" data-view="reports"><svg><use href="#i-chart"/></svg>Báo cáo tổng hợp</button>
   <button class="nav-btn" data-view="audit"><svg><use href="#i-activity"/></svg>Nhật ký hoạt động</button>
  </nav>
  <div class="sidebar-foot"><div class="demo-hint"><svg><use href="#i-info"/></svg><div><b style="color:#bd426d">Giao diện mẫu</b><br>Ma trận phân quyền, báo cáo và nhật ký dùng dữ liệu minh họa.</div></div><div class="foot-caption">BookVerse © 2026 · Trang quản trị</div></div>
 </aside>

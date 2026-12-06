<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VoucherController as AdminVoucherController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BookVerseController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\FulfillmentController;
use App\Http\Controllers\Staff\InventoryController;
use App\Http\Controllers\Staff\PosController;
use App\Http\Controllers\VoucherController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

// TRANG KHÁCH HÀNG
Route::get('/', [BookVerseController::class, 'index'])
    ->name('home');

Route::get('/sach/{slug}', [BookVerseController::class, 'show'])
    ->name('books.show');

Route::get('/sach/{slug}/doc-thu', [BookVerseController::class, 'sample'])
    ->name('books.sample');

// GIỎ HÀNG
Route::get('/gio-hang', [BookVerseController::class, 'cart'])
    ->name('cart');

Route::post('/gio-hang/them/{slug}', [BookVerseController::class, 'addToCart'])
    ->name('cart.add');

Route::patch('/gio-hang/{slug}', [BookVerseController::class, 'updateCart'])
    ->name('cart.update');

Route::delete('/gio-hang/{slug}', [BookVerseController::class, 'removeFromCart'])
    ->name('cart.remove');

Route::post('/thanh-toan/bat-dau', [BookVerseController::class, 'beginCheckout'])
    ->name('checkout.start');

Route::get('/thanh-toan', [BookVerseController::class, 'checkout'])
    ->name('checkout');

Route::post('/thanh-toan/xac-nhan', [BookVerseController::class, 'confirmCheckout'])
    ->name('checkout.confirm');

Route::get('/thanh-toan/cho-xu-ly/{code}', [BookVerseController::class, 'checkoutQueue'])
    ->middleware('auth')->whereUlid('code')->name('checkout.queue.show');

Route::post('/thanh-toan/cho-xu-ly/{code}', [BookVerseController::class, 'processCheckoutQueue'])
    ->middleware('auth')->whereUlid('code')->name('checkout.queue.process');

Route::get('/thanh-toan/hoa-don/{code}', [BookVerseController::class, 'showInvoice'])
    ->whereUlid('code')
    ->name('checkout.invoice');

Route::post('/thanh-toan/hoa-don/{code}/bao-chuyen-khoan', [BookVerseController::class, 'reportBankTransfer'])
    ->middleware('auth')->whereUlid('code')->name('checkout.payment.report');

Route::post('/thanh-toan/ap-dung-ma', [BookVerseController::class, 'applyCoupon'])
    ->name('checkout.coupon');

// ĐĂNG NHẬP
Route::get('/dang-nhap', [BookVerseController::class, 'login'])
    ->name('login');

Route::post('/dang-nhap', [LoginController::class, 'login'])
    ->name('login.submit');

// ĐĂNG KÝ
Route::get('/dang-ky', [BookVerseController::class, 'register'])
    ->name('register');

Route::post('/dang-ky', [RegisterController::class, 'store'])
    ->name('register.submit');

// ĐĂNG XUẤT
Route::post('/dang-xuat', [LoginController::class, 'logout'])
    ->name('logout');

Route::get('/voucher', [VoucherController::class, 'index'])->name('vouchers.index');

Route::middleware('auth')->group(function () {
    Route::get('/don-hang', [OrderController::class, 'index'])->name('orders.index');
    Route::patch('/don-hang/{code}/huy', [OrderController::class, 'cancel'])->whereUlid('code')->name('orders.cancel');
    Route::patch('/don-hang/{code}/nhan-hang', [OrderController::class, 'receive'])->whereUlid('code')->name('orders.receive');
    Route::post('/don-hang/{code}/danh-gia/{book}', [OrderController::class, 'review'])->whereUlid('code')->whereNumber('book')->name('orders.review');
    Route::post('/don-hang/{code}/tra-hang', [OrderController::class, 'requestReturn'])->whereUlid('code')->name('orders.return');

    Route::post('/voucher/{code}/nhan', [VoucherController::class, 'claim'])->name('vouchers.claim');

    Route::get('/tai-khoan', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::put('/tai-khoan', [ProfileController::class, 'update'])
        ->name('profile.update');
});

// NHÂN VIÊN
Route::get('/nhan-vien', StaffDashboardController::class)
    ->middleware(EnsureRole::class.':staff')
    ->name('staff.dashboard');
Route::prefix('nhan-vien')->name('staff.')->middleware(EnsureRole::class.':staff')->group(function () {
    Route::get('/danh-muc-sach', [StaffDashboardController::class, 'catalog'])->name('catalog.index');
    Route::get('/ton-kho', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/ton-kho', [InventoryController::class, 'store'])->name('inventory.store');
    Route::post('/ton-kho/sku', [InventoryController::class, 'storeSku'])->name('inventory.skus.store');
    Route::get('/ban-hang', [PosController::class, 'create'])->name('pos.create');
    Route::get('/ban-hang/tim-sach', [PosController::class, 'search'])->name('pos.search');
    Route::post('/ban-hang', [PosController::class, 'store'])->name('pos.store');
    Route::get('/ban-hang/hoa-don/{code}', [PosController::class, 'invoice'])->whereUlid('code')->name('pos.invoice');
    Route::get('/giao-nhan', [FulfillmentController::class, 'index'])->name('fulfillment.index');
    Route::patch('/giao-nhan/{code}', [FulfillmentController::class, 'update'])->whereUlid('code')->name('fulfillment.update');
    Route::get('/don-hang', [FulfillmentController::class, 'index'])->name('orders.index');
    Route::get('/don-hang/{code}', [FulfillmentController::class, 'show'])->whereUlid('code')->name('orders.show');
    Route::get('/sach/them', [BookController::class, 'create'])->name('books.create');
    Route::post('/sach', [BookController::class, 'store'])->name('books.store');
});

// ADMIN
Route::prefix('admin')->name('admin.')->middleware(EnsureRole::class.':admin')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/bao-cao/xuat', [DashboardController::class, 'export'])->name('dashboard.export');
    Route::get('/nhat-ky', [ActivityLogController::class, 'index'])->name('activity.index');
    Route::get('/nhat-ky/xuat', [ActivityLogController::class, 'export'])->name('activity.export');
    Route::put('/permissions', RolePermissionController::class)->name('permissions.update');
    Route::get('/danh-muc', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/danh-muc/them', [CategoryController::class, 'create'])->name('categories.create');
    Route::post('/danh-muc', [CategoryController::class, 'store'])->name('categories.store');
    Route::get('/danh-muc/{category}/sua', [CategoryController::class, 'edit'])->name('categories.edit');
    Route::patch('/danh-muc/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/danh-muc/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    Route::get('/sach', [BookController::class, 'index'])->name('books.index');
    Route::get('/sach/them', [BookController::class, 'create'])->name('books.create');
    Route::post('/sach', [BookController::class, 'store'])->name('books.store');
    Route::get('/sach/{book}/sua', [BookController::class, 'edit'])->whereNumber('book')->name('books.edit');
    Route::patch('/sach/{book}', [BookController::class, 'update'])->whereNumber('book')->name('books.update');
    Route::delete('/sach/{book}', [BookController::class, 'destroy'])->whereNumber('book')->name('books.destroy');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/status', [UserController::class, 'updateStatus'])->name('users.status');
    Route::post('/vouchers', [AdminVoucherController::class, 'store'])->name('vouchers.store');
    Route::patch('/vouchers/{code}', [AdminVoucherController::class, 'update'])->name('vouchers.update');
    Route::patch('/vouchers/{code}/status', [AdminVoucherController::class, 'updateStatus'])->name('vouchers.status');
    Route::patch('/vouchers/{code}/restore', [AdminVoucherController::class, 'restore'])->name('vouchers.restore');
});

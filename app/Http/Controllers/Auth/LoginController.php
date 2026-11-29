<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\AdminActivity;
use App\Support\ShoppingCart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function login(Request $request)
    {
        // Kiểm tra dữ liệu đầu vào
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Chỉ cho phép tài khoản đang hoạt động đăng nhập
        $credentials['account_status'] = 1;

        // Xác thực bằng dữ liệu trong bảng users
        if (! Auth::attempt($credentials)) {
            return back()
                ->withErrors([
                    'email' => 'Sai tài khoản hoặc mật khẩu.',
                ])
                ->onlyInput('email');
        }

        // Tạo lại session để bảo mật
        $request->session()->regenerate();
        $request->session()->forget('bookverse_invoice_code');

        // Lấy thông tin người dùng đang đăng nhập
        $user = Auth::user();
        if ((int) $user->role === 1) {
            ShoppingCart::importSession($request);
        }
        if ((int) $user->role === 3) {
            AdminActivity::record($user->getKey(), 'Đăng nhập khu vực quản trị');
        }

        $request->session()->put('demo_user', [
            'name' => $user->name,
            'email' => $user->email,
        ]);

        // Điều hướng theo quyền
        return match ((int) $user->role) {
            1 => redirect()->route('home'),
            2 => redirect()->route('staff.dashboard'),
            3 => redirect()->route('admin.dashboard'),
            default => $this->invalidRole($request),
        };
    }

    // Xử lý tài khoản có role không hợp lệ
    private function invalidRole(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->withErrors([
                'email' => 'Tài khoản chưa được phân quyền hợp lệ.',
            ]);
    }

    // Đăng xuất
    public function logout(Request $request)
    {
        $user = $request->user();
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($user?->getKey() && (int) $user->role === 3) {
            AdminActivity::record($user->getKey(), 'Đăng xuất khỏi tài khoản quản trị');
        }

        return redirect()->route('login');
    }
}

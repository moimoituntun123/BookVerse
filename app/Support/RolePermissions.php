<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class RolePermissions
{
    public const TITLES = [
        'view-dashboard' => 'Xem bảng tổng quan',
        'catalog' => 'Quản lý sách và tồn kho',
        'orders' => 'Xử lý đơn hàng',
        'users' => 'Quản lý tài khoản người dùng',
        'permissions' => 'Cấp và thay đổi quyền',
        'vouchers' => 'Tạo và cấu hình voucher',
        'reports' => 'Xem báo cáo và xuất thống kê',
    ];

    private const ROLES = ['KHACH_HANG' => 1, 'NHAN_VIEN' => 2, 'QUAN_TRI_VIEN' => 3];

    public static function editableRoles(string $permission): array
    {
        return $permission === 'view-dashboard' ? ['KHACH_HANG', 'NHAN_VIEN'] : ['NHAN_VIEN'];
    }

    public static function allows(int $role, string $permission): bool
    {
        return DB::table('role_permissions')
            ->where(['role' => $role, 'permission' => $permission, 'allowed' => true])
            ->exists();
    }

    public static function matrix(): array
    {
        $grants = DB::table('role_permissions')->where('allowed', true)->get()->groupBy('permission');
        $matrix = [];

        foreach (self::TITLES as $permission => $title) {
            $roles = $grants->get($permission, collect())->pluck('role')->map(fn ($role) => (int) $role);

            $matrix[] = [
                'key' => $permission,
                'title' => $title,
                'editableRoles' => self::editableRoles($permission),
                'roles' => array_keys(array_filter(self::ROLES, fn (int $role) => $roles->containsStrict($role))),
            ];
        }

        return $matrix;
    }

    public static function update(array $permissions): void
    {
        $rows = [];

        foreach ($permissions as $permission => $roles) {
            foreach (self::ROLES as $name => $role) {
                $rows[] = [
                    'permission' => $permission,
                    'role' => $role,
                    'allowed' => $role === 3 || in_array($name, $roles, true),
                ];
            }
        }

        DB::table('role_permissions')->upsert($rows, ['permission', 'role'], ['allowed']);
    }
}

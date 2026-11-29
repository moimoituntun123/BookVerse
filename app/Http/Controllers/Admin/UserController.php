<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveUserRequest;
use App\Http\Resources\Admin\UserResource;
use App\Models\User;
use App\Support\AdminActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function store(SaveUserRequest $request): UserResource
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::query()->create($request->validated());
            AdminActivity::record($request->user()->getKey(), 'Thêm tài khoản #'.$user->getKey());

            return $user;
        });

        return new UserResource($user);
    }

    public function update(SaveUserRequest $request, User $user): UserResource
    {
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        DB::transaction(function () use ($request, $user): void {
            $user->save();
            if ($user->wasChanged()) {
                AdminActivity::record($request->user()->getKey(), 'Cập nhật tài khoản #'.$user->getKey());
            }
        });

        return new UserResource($user);
    }

    public function updateStatus(Request $request, User $user): UserResource
    {
        abort_if($user->is($request->user()), 403, 'Bạn không thể khóa tài khoản đang sử dụng.');

        $validated = $request->validate([
            'account_status' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $user, $validated): void {
            $user->update($validated);
            if ($user->wasChanged('account_status')) {
                $action = $user->account_status ? 'Mở khóa tài khoản #' : 'Khóa tài khoản #';
                AdminActivity::record($request->user()->getKey(), $action.$user->getKey());
            }
        });

        return new UserResource($user);
    }
}

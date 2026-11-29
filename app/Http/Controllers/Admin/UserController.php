<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveUserRequest;
use App\Http\Resources\Admin\UserResource;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function store(SaveUserRequest $request): UserResource
    {
        return new UserResource(User::query()->create($request->validated()));
    }

    public function update(SaveUserRequest $request, User $user): UserResource
    {
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return new UserResource($user);
    }

    public function updateStatus(Request $request, User $user): UserResource
    {
        abort_if($user->is($request->user()), 403, 'Bạn không thể khóa tài khoản đang sử dụng.');

        $user->update($request->validate([
            'account_status' => ['required', 'boolean'],
        ]));

        return new UserResource($user);
    }
}

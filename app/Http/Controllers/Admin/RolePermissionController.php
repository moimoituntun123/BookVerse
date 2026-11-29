<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminActivity;
use App\Support\RolePermissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RolePermissionController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $keys = array_keys(RolePermissions::TITLES);
        $rules = ['permissions' => ['required', 'array:'.implode(',', $keys), 'required_array_keys:'.implode(',', $keys)]];

        foreach ($keys as $permission) {
            $rules['permissions.'.$permission] = ['present', 'array', 'list'];
            $rules['permissions.'.$permission.'.*'] = ['string', Rule::in(RolePermissions::editableRoles($permission))];
        }

        $validated = $request->validate($rules);
        DB::transaction(function () use ($request, $validated): void {
            RolePermissions::update($validated['permissions']);
            AdminActivity::record($request->user()->getKey(), 'Lưu ma trận phân quyền');
        });

        return response()->json(['message' => 'Đã lưu ma trận phân quyền.']);
    }
}

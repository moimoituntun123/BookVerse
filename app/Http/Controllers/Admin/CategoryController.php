<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminActivity;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class CategoryController extends Controller
{
    public function create(): View
    {
        return view('admin.categories.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_code' => ['required', 'string', 'max:50', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', 'unique:categories,category_code'],
            'category_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', 'boolean'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $imageName = $request->file('image')->store('', 'category_images');
        if ($imageName === false) {
            throw ValidationException::withMessages(['image' => 'Không thể lưu ảnh danh mục. Vui lòng thử lại.']);
        }

        unset($validated['image']);
        $validated['image_name'] = $imageName;

        try {
            DB::transaction(function () use ($request, $validated): void {
                DB::table('categories')->insert($validated);
                AdminActivity::record($request->user()->getKey(), 'Thêm danh mục '.$validated['category_code']);
            });
        } catch (Throwable $exception) {
            Storage::disk('category_images')->delete($imageName);

            throw $exception;
        }

        return redirect()->route('admin.categories.create')->with('success', 'Đã thêm danh mục sách.');
    }
}

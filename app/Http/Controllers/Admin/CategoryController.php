<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminActivity;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = DB::table('categories')
            ->select('categories.*')
            ->selectSub(
                DB::table('book_category')->selectRaw('count(*)')
                    ->whereColumn('book_category.category_code', 'categories.category_code'),
                'book_count',
            )
            ->orderBy('category_name')
            ->orderBy('category_code')
            ->paginate(20);

        return view('admin.categories.index', ['categories' => $categories]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_code' => ['required', 'string', 'max:50', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', 'unique:categories,category_code'],
            ...$this->detailsRules(imageRequired: true),
        ]);

        $imageName = $this->storeImage($validated['image']);
        $attributes = Arr::except($validated, ['image']) + ['image_name' => $imageName];

        try {
            DB::transaction(function () use ($request, $attributes): void {
                DB::table('categories')->insert($attributes);
                AdminActivity::record($request->user()->getKey(), 'Thêm danh mục '.$attributes['category_code']);
            });
        } catch (Throwable $exception) {
            Storage::disk('category_images')->delete($imageName);

            throw $exception;
        }

        return redirect()->route('admin.categories.index')->with('success', 'Đã thêm danh mục sách.');
    }

    public function edit(string $category): View
    {
        return view('admin.categories.form', [
            'category' => DB::table('categories')->where('category_code', $category)->firstOrFail(),
        ]);
    }

    public function update(Request $request, string $category): RedirectResponse
    {
        $validated = $request->validate($this->detailsRules(imageRequired: false));
        $newImage = null;

        try {
            $oldImage = DB::transaction(function () use ($request, $category, $validated, &$newImage): ?string {
                $query = DB::table('categories')->where('category_code', $category);
                $current = (clone $query)->lockForUpdate()->firstOrFail();
                $attributes = Arr::except($validated, ['image']);

                if (isset($validated['image'])) {
                    $newImage = $this->storeImage($validated['image']);
                    $attributes['image_name'] = $newImage;
                }

                $query->update($attributes);
                AdminActivity::record($request->user()->getKey(), 'Sửa danh mục '.$current->category_code);

                return $current->image_name;
            });
        } catch (Throwable $exception) {
            if ($newImage !== null) {
                Storage::disk('category_images')->delete($newImage);
            }

            throw $exception;
        }

        if ($newImage !== null) {
            $this->deleteUnusedUpload($oldImage);
        }

        return redirect()->route('admin.categories.index')->with('success', 'Đã cập nhật danh mục sách.');
    }

    public function destroy(Request $request, string $category): RedirectResponse
    {
        $imageName = DB::transaction(function () use ($request, $category): ?string {
            $query = DB::table('categories')->where('category_code', $category);
            $current = (clone $query)->lockForUpdate()->firstOrFail();

            $query->delete();
            AdminActivity::record($request->user()->getKey(), 'Xóa danh mục '.$current->category_code);

            return $current->image_name;
        });

        $this->deleteUnusedUpload($imageName);

        return redirect()->route('admin.categories.index')->with('success', 'Đã xóa danh mục sách.');
    }

    private function detailsRules(bool $imageRequired): array
    {
        return [
            'category_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', 'boolean'],
            'image' => [$imageRequired ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    private function storeImage(UploadedFile $image): string
    {
        $imageName = $image->store('', 'category_images');

        if ($imageName === false) {
            throw ValidationException::withMessages(['image' => 'Không thể lưu ảnh danh mục. Vui lòng thử lại.']);
        }

        return $imageName;
    }

    private function deleteUnusedUpload(?string $imageName): void
    {
        // Uploaded images use Laravel's hashed filenames. Seeded images are bundled with the app.
        if ($imageName === null || ! preg_match('/\A[a-zA-Z0-9]{40}\.(?:jpe?g|png|webp)\z/', $imageName)) {
            return;
        }

        if (! DB::table('categories')->where('image_name', $imageName)->exists()) {
            Storage::disk('category_images')->delete($imageName);
        }
    }
}

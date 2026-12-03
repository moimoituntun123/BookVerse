<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminActivity;
use App\Support\RolePermissions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class BookController extends Controller
{
    public function create(Request $request): View
    {
        $staff = $this->isStaff($request);

        return view('admin.books.create', [
            'categories' => DB::table('categories')->where('status', 1)->orderBy('category_name')->get(),
            'layout' => $staff ? 'staff.layout' : 'admin.layout',
            'storeRoute' => $staff ? 'staff.books.store' : 'admin.books.store',
            'dashboardRoute' => $staff ? 'staff.dashboard' : 'admin.dashboard',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $staff = $this->isStaff($request);
        $imageRules = ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
        $data = $request->validate([
            'book_code' => ['required', 'string', 'max:30', 'regex:/\A[a-zA-Z0-9]+(?:-[a-zA-Z0-9]+)*\z/', 'unique:books,book_code'],
            'book_name' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'publisher' => ['required', 'string', 'max:150'],
            'language' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category_code' => ['nullable', 'string', Rule::exists('categories', 'category_code')->where('status', 1)],
            'cover_type' => ['required', 'string', 'max:50'],
            'publication_year' => ['required', 'integer', 'between:1,9999'],
            'original_price' => ['required', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            'sale_price' => ['required', 'numeric', 'decimal:0,2', 'between:0,9999999999.99', 'lte:original_price'],
            'cover_image' => $imageRules,
            'additional_images' => ['sometimes', 'array', 'list', 'max:10'],
            'additional_images.*' => $imageRules,
            'sample_pdf' => ['nullable', 'file', 'mimes:pdf', 'extensions:pdf'],
        ], [
            'sample_pdf.mimes' => 'Vui lòng chọn tệp đọc thử định dạng PDF.',
            'sample_pdf.extensions' => 'Tệp đọc thử phải có đuôi .pdf.',
            'sample_pdf.uploaded' => 'Không tải được PDF đọc thử. Vui lòng kiểm tra dung lượng tệp và thử lại.',
        ]);

        $storedPaths = [];
        $samplePath = null;

        try {
            DB::transaction(function () use ($request, $data, $staff, &$storedPaths, &$samplePath): void {
                if (isset($data['sample_pdf'])) {
                    $samplePath = $data['sample_pdf']->store('book-samples', 'local');
                    if ($samplePath === false) {
                        throw ValidationException::withMessages(['sample_pdf' => 'Không thể lưu PDF đọc thử. Vui lòng thử lại.']);
                    }
                }
                $bookId = DB::table('books')->insertGetId(Arr::only($data, [
                    'book_code', 'book_name', 'author', 'publisher', 'language', 'description',
                ]) + ['sample_pdf_path' => $samplePath], 'book_id');

                DB::table('book_variants')->insert(Arr::only($data, [
                    'cover_type', 'publication_year', 'original_price', 'sale_price',
                ]) + ['book_id' => $bookId, 'sku' => 'BV-BOOK-'.$bookId]);

                if (isset($data['category_code'])) {
                    DB::table('book_category')->insert(['book_id' => $bookId, 'category_code' => $data['category_code']]);
                }

                $images = [$data['cover_image'], ...($data['additional_images'] ?? [])];
                $rows = [];
                foreach ($images as $position => $image) {
                    $path = $image->store($data['book_code'], 'book_images');
                    if ($path === false) {
                        $field = $position === 0 ? 'cover_image' : 'additional_images';
                        throw ValidationException::withMessages([$field => 'Không thể lưu ảnh sách. Vui lòng thử lại.']);
                    }

                    $storedPaths[] = $path;
                    $rows[] = [
                        'book_id' => $bookId,
                        'image_path' => 'images/books/'.$path,
                        'is_primary' => $position === 0,
                        'sort_order' => $position,
                    ];
                }

                DB::table('book_images')->insert($rows);
                if (! $staff) {
                    AdminActivity::record($request->user()->getKey(), 'Thêm đầu sách '.$data['book_code']);
                }
            });
        } catch (Throwable $exception) {
            if ($samplePath) {
                Storage::disk('local')->delete($samplePath);
            }
            if ($storedPaths !== []) {
                Storage::disk('book_images')->delete($storedPaths);
            }

            throw $exception;
        }

        return redirect()->route($staff ? 'staff.books.create' : 'admin.books.create')
            ->with('success', 'Đã thêm đầu sách.');
    }

    private function isStaff(Request $request): bool
    {
        $staff = $request->routeIs('staff.books.*');
        abort_if($staff && ! RolePermissions::allows((int) $request->user()->role, 'catalog'), 403);

        return $staff;
    }
}

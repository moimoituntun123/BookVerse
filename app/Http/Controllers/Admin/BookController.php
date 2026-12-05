<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminActivity;
use App\Support\BookIsbn;
use App\Support\RolePermissions;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class BookController extends Controller
{
    private const BOOK_CODE_MAX_LENGTH = 30;

    private const DETAILS = ['book_name', 'author', 'publisher', 'language', 'description'];

    private const VARIANT_DETAILS = ['cover_type', 'publication_year', 'original_price', 'sale_price', 'isbn'];

    public function index(): View
    {
        $books = DB::table('books')
            ->select('books.book_id', 'books.book_code', 'books.book_name', 'books.author', 'books.status')
            ->selectSub(DB::table('book_images')->select('image_path')
                ->whereColumn('book_images.book_id', 'books.book_id')
                ->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('image_id')->limit(1), 'cover')
            ->selectSub(DB::table('order_books')->selectRaw('count(*)')
                ->whereColumn('order_books.book_id', 'books.book_id'), 'order_count')
            ->selectSub(DB::table('book_variants')->select('variant_id')
                ->whereColumn('book_variants.book_id', 'books.book_id')
                ->where('stock_on_hand', '>', 0)->limit(1), 'stocked_variant')
            ->orderByDesc('book_id')
            ->paginate(20);

        return view('admin.books.index', ['books' => $books]);
    }

    public function create(Request $request): View
    {
        $staff = $this->isStaff($request);

        return view('admin.books.create', [
            'categories' => DB::table('categories')->where('status', 1)->orderBy('category_name')->get(),
            'layout' => $staff ? 'staff.layout' : 'admin.layout',
            'autoBookCode' => $staff,
            'storeRoute' => $staff ? 'staff.books.store' : 'admin.books.store',
            'dashboardRoute' => $staff ? 'staff.dashboard' : 'admin.books.index',
        ]);
    }

    public function edit(int $book): View
    {
        $record = DB::table('books')->where('book_id', $book)->firstOrFail();

        return view('admin.books.create', [
            'book' => $record,
            'categories' => DB::table('categories')->orderBy('category_name')->get(),
            'selectedCategories' => DB::table('book_category')->where('book_id', $book)->pluck('category_code')->all(),
            'variants' => DB::table('book_variants')->where('book_id', $book)->orderBy('variant_id')->get(),
            'images' => DB::table('book_images')->where('book_id', $book)->orderByDesc('is_primary')
                ->orderBy('sort_order')->orderBy('image_id')->get(),
            'layout' => 'admin.layout',
            'dashboardRoute' => 'admin.books.index',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $staff = $this->isStaff($request);
        $data = $request->validate([
            ...($staff ? [] : [
                'book_code' => ['required', 'string', 'max:'.self::BOOK_CODE_MAX_LENGTH, 'regex:/\A[a-zA-Z0-9]+(?:-[a-zA-Z0-9]+)*\z/', 'unique:books,book_code'],
            ]),
            ...$this->detailsRules(),
            'category_code' => ['nullable', 'string', Rule::exists('categories', 'category_code')->where('status', 1)],
            ...$this->categorySelectionRules(activeOnly: true),
            ...$this->variantRules(),
            ...$this->mediaRules(coverRequired: true),
        ], $this->mediaMessages());

        $storedPaths = [];
        $samplePath = null;

        try {
            $bookCode = DB::transaction(function () use ($request, $data, $staff, &$storedPaths, &$samplePath): string {
                $categoryCodes = $data['category_codes'] ?? (isset($data['category_code']) ? [$data['category_code']] : []);
                $categories = DB::table('categories')->where('status', 1)->whereIn('category_code', $categoryCodes)
                    ->orderBy('category_code')->sharedLock()->pluck('category_code');
                if ($categories->count() !== count($categoryCodes)) {
                    throw ValidationException::withMessages(['category_codes' => 'Một số danh mục đã chọn không còn mở bán. Vui lòng chọn lại.']);
                }

                $attributes = Arr::only($data, self::DETAILS);
                if ($staff) {
                    [$bookId, $bookCode] = $this->insertBookWithGeneratedCode($attributes);
                } else {
                    $bookCode = $data['book_code'];
                    $bookId = DB::table('books')->insertGetId($attributes + ['book_code' => $bookCode], 'book_id');
                }

                if (isset($data['sample_pdf'])) {
                    $samplePath = $this->storeSample($data['sample_pdf']);
                    DB::table('books')->where('book_id', $bookId)->update(['sample_pdf_path' => $samplePath]);
                }

                DB::table('book_variants')->insert($this->variantAttributes($data)
                    + ['book_id' => $bookId, 'sku' => 'BV-BOOK-'.$bookId]);

                $this->insertCategoryLinks($bookId, $categories->all());

                $this->insertImages($bookId, $bookCode, $data, $storedPaths);
                if (! $staff) {
                    AdminActivity::record($request->user()->getKey(), 'Thêm đầu sách '.$bookCode);
                }

                return $bookCode;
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

        return redirect()->route($staff ? 'staff.books.create' : 'admin.books.index')
            ->with('success', $staff ? "Đã thêm đầu sách. Mã sách: {$bookCode}." : 'Đã thêm đầu sách.');
    }

    private function insertBookWithGeneratedCode(array $attributes): array
    {
        $base = Str::slug($attributes['book_name'], '-', 'vi');
        $base = $base === '' ? 'sach' : $base;

        for ($sequence = 1; ; $sequence++) {
            $suffix = $sequence === 1 ? '' : '-'.$sequence;
            $code = rtrim(substr($base, 0, self::BOOK_CODE_MAX_LENGTH - strlen($suffix)), '-').$suffix;

            try {
                // Use a savepoint so a conflict can be retried without restarting the upload transaction.
                $bookId = DB::transaction(fn (): int => DB::table('books')->insertGetId($attributes + ['book_code' => $code], 'book_id'));

                return [$bookId, $code];
            } catch (UniqueConstraintViolationException) {
                // A simultaneous request may have already reserved this code.
            }
        }
    }

    public function update(Request $request, int $book): RedirectResponse
    {
        $data = $request->validate([
            ...$this->detailsRules(),
            'status' => ['required', 'boolean'],
            'sync_categories' => ['sometimes', 'accepted'],
            ...$this->categorySelectionRules(),
            'variants' => ['sometimes', 'array'],
            'variants.*' => ['required', 'array:'.implode(',', self::VARIANT_DETAILS)],
            ...$this->variantRules('variants.*.'),
            ...$this->mediaRules(coverRequired: false),
        ], $this->mediaMessages());

        $storedPaths = [];
        $newSample = null;

        try {
            [$code, $oldImages, $oldSample] = DB::transaction(function () use ($request, $book, $data, &$storedPaths, &$newSample): array {
                $books = DB::table('books')->where('book_id', $book);
                $current = (clone $books)->lockForUpdate()->firstOrFail();
                $attributes = Arr::only($data, [...self::DETAILS, 'status']);

                if (isset($data['sample_pdf'])) {
                    $newSample = $this->storeSample($data['sample_pdf']);
                    $attributes['sample_pdf_path'] = $newSample;
                }

                $books->update($attributes);

                if (isset($data['sync_categories']) || isset($data['category_codes'])) {
                    DB::table('book_category')->where('book_id', $book)->delete();
                    $this->insertCategoryLinks($book, $data['category_codes'] ?? []);
                }

                $this->updateVariants($book, $data['variants'] ?? []);
                $oldImages = $this->replaceImages($book, $current->book_code, $data, $storedPaths);
                AdminActivity::record($request->user()->getKey(), 'Sửa đầu sách '.$current->book_code);

                return [$current->book_code, $oldImages, $newSample === null ? null : $current->sample_pdf_path];
            });
        } catch (Throwable $exception) {
            if ($newSample !== null) {
                Storage::disk('local')->delete($newSample);
            }
            if ($storedPaths !== []) {
                Storage::disk('book_images')->delete($storedPaths);
            }

            throw $exception;
        }

        $this->deleteUnusedUploads($code, $oldImages, $oldSample);

        return redirect()->route('admin.books.index')->with('success', 'Đã cập nhật đầu sách.');
    }

    public function destroy(Request $request, int $book): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($request, $book): array {
            $books = DB::table('books')->where('book_id', $book);
            $current = (clone $books)->lockForUpdate()->firstOrFail();

            $hasOrders = DB::table('order_books')->where('book_id', $book)->exists();
            $hasStock = ! $hasOrders && DB::table('book_variants')->where('book_id', $book)->orderBy('variant_id')
                ->lockForUpdate()->pluck('stock_on_hand')->sum() > 0;
            if ($hasOrders || $hasStock) {
                $books->update(['status' => 0]);
                AdminActivity::record($request->user()->getKey(), 'Ngừng kinh doanh đầu sách '.$current->book_code);

                return [$hasOrders
                    ? 'Đã ngừng kinh doanh đầu sách để giữ lịch sử đơn hàng và đánh giá.'
                    : 'Đã ngừng kinh doanh đầu sách. Các SKU còn tồn kho được giữ lại.'];
            }

            $images = DB::table('book_images')->where('book_id', $book)->pluck('image_path')->all();
            $books->delete();
            AdminActivity::record($request->user()->getKey(), 'Xóa đầu sách '.$current->book_code);

            return ['Đã xóa đầu sách.', [$current->book_code, $images, $current->sample_pdf_path]];
        }, 3);

        if (isset($deleted[1])) {
            $this->deleteUnusedUploads(...$deleted[1]);
        }

        return redirect()->route('admin.books.index')->with('success', $deleted[0]);
    }

    private function categorySelectionRules(bool $activeOnly = false): array
    {
        $exists = Rule::exists('categories', 'category_code');
        if ($activeOnly) {
            $exists->where('status', 1);
        }

        return [
            'category_codes' => ['sometimes', 'array', 'list'],
            'category_codes.*' => ['required', 'string', 'distinct:ignore_case', $exists],
        ];
    }

    private function insertCategoryLinks(int $bookId, array $categoryCodes): void
    {
        DB::table('book_category')->insert(array_map(
            fn (string $code): array => ['book_id' => $bookId, 'category_code' => $code],
            $categoryCodes,
        ));
    }

    private function detailsRules(): array
    {
        return [
            'book_name' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'publisher' => ['required', 'string', 'max:150'],
            'language' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function variantRules(string $prefix = ''): array
    {
        return [
            $prefix.'cover_type' => ['required', 'string', 'max:50'],
            $prefix.'publication_year' => ['required', 'integer', 'between:1,9999'],
            $prefix.'original_price' => ['required', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            $prefix.'sale_price' => ['required', 'numeric', 'decimal:0,2', 'between:0,9999999999.99', 'lte:'.$prefix.'original_price'],
            $prefix.'isbn' => ['bail', 'nullable', 'string', 'max:20', function (string $attribute, string $value, Closure $fail): void {
                if (BookIsbn::canonical($value) === null) {
                    $fail('ISBN phải là mã ISBN-10 hoặc ISBN-13 hợp lệ.');
                }
            }],
        ];
    }

    private function variantAttributes(array $data): array
    {
        $attributes = Arr::only($data, self::VARIANT_DETAILS);
        if (array_key_exists('isbn', $attributes)) {
            $attributes['isbn'] = BookIsbn::canonical($attributes['isbn']);
        }

        return $attributes;
    }

    private function mediaRules(bool $coverRequired): array
    {
        $imageRules = ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];

        return [
            'cover_image' => [$coverRequired ? 'required' : 'nullable', ...$imageRules],
            'additional_images' => ['sometimes', 'array', 'list', 'max:10'],
            'additional_images.*' => ['required', ...$imageRules],
            'sample_pdf' => ['nullable', 'file', 'mimes:pdf', 'extensions:pdf'],
        ];
    }

    private function mediaMessages(): array
    {
        return [
            'sample_pdf.mimes' => 'Vui lòng chọn tệp đọc thử định dạng PDF.',
            'sample_pdf.extensions' => 'Tệp đọc thử phải có đuôi .pdf.',
            'sample_pdf.uploaded' => 'Không tải được PDF đọc thử. Vui lòng kiểm tra dung lượng tệp và thử lại.',
        ];
    }

    private function storeSample(UploadedFile $file): string
    {
        $path = $file->store('book-samples', 'local');

        if ($path === false) {
            throw ValidationException::withMessages(['sample_pdf' => 'Không thể lưu PDF đọc thử. Vui lòng thử lại.']);
        }

        return $path;
    }

    private function updateVariants(int $book, array $variants): void
    {
        $query = DB::table('book_variants')->where('book_id', $book);
        $ids = (clone $query)->pluck('variant_id')->flip()->all();

        foreach ($variants as $id => $attributes) {
            if (! isset($ids[$id])) {
                throw ValidationException::withMessages(['variants' => 'Biến thể không thuộc đầu sách này.']);
            }

            (clone $query)->where('variant_id', $id)->update($this->variantAttributes($attributes));
        }
    }

    private function replaceImages(int $book, string $code, array $data, array &$storedPaths): array
    {
        $oldPaths = [];
        $replacements = ['cover_image' => true, 'additional_images' => false];

        foreach ($replacements as $field => $primary) {
            if (empty($data[$field])) {
                continue;
            }

            $query = DB::table('book_images')->where('book_id', $book)->where('is_primary', $primary);
            $oldPaths = [...$oldPaths, ...(clone $query)->pluck('image_path')->all()];
            $query->delete();
        }

        $this->insertImages($book, $code, $data, $storedPaths);

        return $oldPaths;
    }

    private function insertImages(int $book, string $code, array $data, array &$storedPaths): void
    {
        $images = isset($data['cover_image']) ? [0 => $data['cover_image']] : [];
        foreach ($data['additional_images'] ?? [] as $position => $image) {
            $images[$position + 1] = $image;
        }

        $rows = [];
        foreach ($images as $position => $image) {
            $path = $image->store($code, 'book_images');
            if ($path === false) {
                $field = $position === 0 ? 'cover_image' : 'additional_images';
                throw ValidationException::withMessages([$field => 'Không thể lưu ảnh sách. Vui lòng thử lại.']);
            }

            $storedPaths[] = $path;
            $rows[] = [
                'book_id' => $book,
                'image_path' => 'images/books/'.$path,
                'is_primary' => $position === 0,
                'sort_order' => $position,
            ];
        }

        DB::table('book_images')->insert($rows);
    }

    private function deleteUnusedUploads(string $code, array $images, ?string $sample): void
    {
        $imageDirectory = 'images/books/'.$code.'/';
        foreach ($images as $path) {
            if (str_starts_with($path, $imageDirectory)
                && preg_match('/\A[a-zA-Z0-9]{40}\.(?:jpe?g|png|webp)\z/', substr($path, strlen($imageDirectory)))
                && ! DB::table('book_images')->where('image_path', $path)->exists()) {
                Storage::disk('book_images')->delete(substr($path, strlen('images/books/')));
            }
        }

        if ($sample !== null && preg_match('#\Abook-samples/[a-zA-Z0-9]{40}\.pdf\z#', $sample)
            && ! DB::table('books')->where('sample_pdf_path', $sample)->exists()) {
            Storage::disk('local')->delete($sample);
        }
    }

    private function isStaff(Request $request): bool
    {
        $staff = $request->routeIs('staff.books.*');
        abort_if($staff && ! RolePermissions::allows((int) $request->user()->role, 'catalog'), 403);

        return $staff;
    }
}

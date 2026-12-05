<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Support\BookIsbn;
use App\Support\Inventory;
use App\Support\RolePermissions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(RolePermissions::allows((int) $request->user()->role, 'catalog'), 403);
        $keyword = $request->query('q');
        $keyword = is_string($keyword) ? mb_substr(trim($keyword), 0, 100) : '';
        $variants = Inventory::variants()->orderBy('sku');
        $movements = DB::table('inventory_movements as movements')
            ->leftJoin('users', 'users.user_id', '=', 'movements.staff_id')
            ->select('movements.*', 'users.name as staff_name')
            ->orderByDesc('movements.id');

        if ($keyword !== '') {
            $pattern = '%'.$keyword.'%';
            $variants->where(fn ($query) => $query->where('sku', 'like', $pattern)->orWhere('book_name', 'like', $pattern));
            $movements->where(fn ($query) => $query->where('movements.sku', 'like', $pattern)
                ->orWhere('movements.book_name', 'like', $pattern));
        }

        return view('staff.inventory', [
            'variants' => $variants->simplePaginate(15, pageName: 'stock_page')->withQueryString(),
            'movements' => $movements->simplePaginate(15, pageName: 'history_page')->withQueryString()->fragment('lich-su-kho'),
            'hasSkus' => DB::table('book_variants')->exists(),
            'books' => DB::table('books')->orderBy('book_name')->orderBy('book_id')->get(['book_id', 'book_name', 'book_code']),
            'skuCoverTypes' => array_keys(Inventory::SKU_COVER_TYPES),
            'keyword' => $keyword,
            'selectedSku' => $request->query('sku'),
            'requestToken' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(RolePermissions::allows((int) $request->user()->role, 'catalog'), 403);
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:64'],
            'direction' => ['required', 'in:in,out'],
            'quantity' => ['required', 'integer', 'between:1,100000'],
            'note' => ['required', 'string', 'max:255'],
            'request_token' => ['required', 'uuid'],
        ], [
            'sku.required' => 'Vui lòng nhập hoặc quét mã sách.',
            'quantity.between' => 'Số lượng phải từ 1 đến 100.000 cuốn.',
            'note.required' => 'Vui lòng nhập lý do nhập hoặc xuất kho.',
        ]);

        Inventory::adjust(
            $data['sku'], $data['direction'], (int) $data['quantity'], $data['note'],
            $request->user()->getKey(), $data['request_token'],
        );

        return redirect()->route('staff.inventory.index')->with('notice', 'Đã ghi phiếu kho.');
    }

    public function storeSku(Request $request): RedirectResponse
    {
        abort_unless(RolePermissions::allows((int) $request->user()->role, 'catalog'), 403);
        $data = $request->validateWithBag('skuCreation', [
            'isbn' => ['required', 'string', 'max:20'],
            'cover_type' => ['required', Rule::in(array_keys(Inventory::SKU_COVER_TYPES))],
            'volume_number' => ['nullable', 'integer', 'between:1,9999'],
            'publication_year' => ['required', 'integer', 'between:1,9999'],
            'book_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'isbn.required' => 'Vui lòng nhập hoặc quét mã ISBN.',
            'cover_type.required' => 'Vui lòng chọn loại bìa.',
            'publication_year.required' => 'Vui lòng nhập năm xuất bản.',
        ]);
        $isbn = BookIsbn::canonical($data['isbn']);
        if ($isbn === null) {
            throw ValidationException::withMessages(['isbn' => 'ISBN phải là mã ISBN-10 hoặc ISBN-13 hợp lệ.'])
                ->errorBag('skuCreation');
        }

        try {
            $sku = Inventory::createSku(
                $isbn,
                $data['cover_type'],
                isset($data['volume_number']) ? (int) $data['volume_number'] : null,
                (int) $data['publication_year'],
                isset($data['book_id']) ? (int) $data['book_id'] : null,
            );
        } catch (ValidationException $exception) {
            throw $exception->errorBag('skuCreation');
        }

        return redirect()->route('staff.inventory.index', ['sku' => $sku])
            ->with('notice', "Đã tạo mã SKU {$sku}.");
    }
}

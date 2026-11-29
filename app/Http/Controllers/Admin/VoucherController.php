<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminActivity;
use App\Support\VoucherCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class VoucherController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $this->validateVoucher($request);
        DB::transaction(function () use ($request, $data): void {
            DB::table('vouchers')->insert($data);
            AdminActivity::record($request->user()->getKey(), 'Tạo voucher '.$data['voucher_code']);
        });

        return response()->json(DB::table('vouchers')->where('voucher_code', $data['voucher_code'])->first(), 201);
    }

    public function update(Request $request, string $code): JsonResponse
    {
        $query = DB::table('vouchers')->where('voucher_code', $code);
        abort_unless($query->exists(), 404);

        $data = $this->validateVoucher($request, updating: true);
        DB::transaction(function () use ($request, $query, $data, $code): void {
            $query->update($data);
            AdminActivity::record($request->user()->getKey(), 'Cập nhật voucher '.$code);
        });

        return response()->json($query->first());
    }

    public function updateStatus(Request $request, string $code): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'boolean']]);
        $query = DB::table('vouchers')->where('voucher_code', $code);
        abort_unless($query->exists(), 404);

        DB::transaction(function () use ($request, $query, $data, $code): void {
            if ($data['status']) {
                $changed = (clone $query)->where('status', 0)
                    ->where(fn ($query) => $query->whereNull('quantity')->orWhere('quantity', '>', 0))
                    ->where(fn ($query) => $query->whereNull('end_date')->orWhere('end_date', '>=', VoucherCatalog::today()))
                    ->update(['status' => 1]);
            } else {
                $changed = (clone $query)->where('status', '<>', 0)->update(['status' => 0]);
            }

            VoucherCatalog::deactivateUnavailable();
            if ($changed) {
                $action = $data['status'] ? 'Bật voucher ' : 'Tạm dừng voucher ';
                AdminActivity::record($request->user()->getKey(), $action.$code);
            }
        });

        return response()->json($query->first());
    }

    private function validateVoucher(Request $request, bool $updating = false): array
    {
        $data = $request->validate([
            'voucher_code' => $updating
                ? ['missing']
                : ['required', 'string', 'max:30', 'regex:/\A[A-Z0-9_-]+\z/', 'unique:vouchers,voucher_code'],
            'voucher_name' => ['required', 'string', 'max:150'],
            'voucher_type' => ['required', Rule::in(['fixed', 'percent', 'shipping'])],
            'discount_value' => ['required', 'numeric', 'gt:0', 'max:'.($request->input('voucher_type') === 'fixed' ? '9999999999.99' : '100'), 'decimal:0,2'],
            'minimum_order_amount' => ['required', 'numeric', 'between:0,9999999999.99', 'decimal:0,2'],
            'maximum_discount' => ['present', 'nullable', 'numeric', 'between:0,9999999999.99', 'decimal:0,2'],
            'start_date' => ['present', 'nullable', 'date_format:Y-m-d'],
            'end_date' => ['present', 'nullable', 'date_format:Y-m-d', Rule::when($request->filled('start_date'), 'after_or_equal:start_date')],
            'quantity' => ['present', 'nullable', 'integer', 'between:0,4294967295'],
            'status' => [$updating ? 'required' : 'sometimes', 'boolean'],
        ]);

        $expired = $data['end_date'] !== null && $data['end_date'] < VoucherCatalog::today();
        $depleted = $data['quantity'] !== null && (int) $data['quantity'] === 0;
        $data['status'] = (int) (! $expired && ! $depleted && ($data['status'] ?? true));

        return $data;
    }
}

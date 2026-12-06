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
        if (! ($data['requires_claim'] ?? true) && (int) ($data['quantity'] ?? -1) === 0) {
            $data['status'] = 0;
        }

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
            $voucher = (clone $query)->lockForUpdate()->first();
            abort_unless($voucher, 404);
            $quantity = array_key_exists('quantity', $data) ? $data['quantity'] : $voucher->quantity;
            if (! ($data['requires_claim'] ?? $voucher->requires_claim) && $quantity !== null && (int) $quantity === 0) {
                $data['status'] = 0;
            }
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
                    ->where(fn ($query) => $query->where('requires_claim', true)
                        ->orWhereNull('quantity')->orWhere('quantity', '>', 0))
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

    public function restore(Request $request, string $code): JsonResponse
    {
        $voucher = DB::transaction(function () use ($request, $code): object {
            $query = DB::table('vouchers')->where('voucher_code', $code);
            $voucher = (clone $query)->lockForUpdate()->firstOrFail();
            $today = VoucherCatalog::today();
            $expired = $voucher->end_date !== null && $voucher->end_date < $today;
            $depleted = ! $voucher->requires_claim && $voucher->quantity !== null && (int) $voucher->quantity === 0;

            abort_unless($expired || $depleted, 409, 'Voucher này không cần khôi phục.');

            $rules = [];
            if ($expired) {
                $earliestEnd = max($today, $voucher->start_date ?? $today);
                $rules['end_date'] = ['required', 'date_format:Y-m-d', 'after_or_equal:'.$earliestEnd];
            }
            if ($depleted) {
                $rules['quantity'] = ['required', 'integer', 'between:1,4294967295'];
            }

            $data = $request->validate($rules, [
                'end_date.required' => 'Vui lòng nhập ngày kết thúc mới.',
                'end_date.after_or_equal' => 'Ngày kết thúc phải từ hôm nay trở đi và không trước ngày bắt đầu.',
                'quantity.required' => 'Vui lòng nhập số lượt sử dụng mới.',
                'quantity.between' => 'Số lượt sử dụng phải từ 1 đến 4.294.967.295.',
            ]);

            $query->update($data + ['status' => 1]);
            AdminActivity::record($request->user()->getKey(), 'Khôi phục voucher '.$code);

            return $query->firstOrFail();
        });

        return response()->json($voucher);
    }

    private function validateVoucher(Request $request, bool $updating = false): array
    {
        $data = $request->validate([
            'voucher_code' => $updating
                ? ['missing']
                : ['required', 'string', 'max:30', 'regex:/\A[A-Z0-9_-]+\z/', 'unique:vouchers,voucher_code'],
            'voucher_name' => ['required', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'voucher_type' => ['required', Rule::in(['fixed', 'percent', 'shipping'])],
            'discount_value' => ['required', 'numeric', 'gt:0', 'max:'.($request->input('voucher_type') === 'fixed' ? '9999999999.99' : '100'), 'decimal:0,2'],
            'minimum_order_amount' => ['required', 'numeric', 'between:0,9999999999.99', 'decimal:0,2'],
            'maximum_discount' => ['present', 'nullable', 'numeric', 'between:0,9999999999.99', 'decimal:0,2'],
            'start_date' => ['present', 'nullable', 'date_format:Y-m-d'],
            'end_date' => ['present', 'nullable', 'date_format:Y-m-d', Rule::when($request->filled('start_date'), 'after_or_equal:start_date')],
            'quantity' => [$updating ? 'sometimes' : 'present', 'nullable', 'integer', 'between:0,4294967295'],
            'requires_claim' => ['sometimes', 'boolean'],
            'status' => [$updating ? 'required' : 'sometimes', 'boolean'],
        ]);

        $expired = $data['end_date'] !== null && $data['end_date'] < VoucherCatalog::today();
        $data['status'] = (int) (! $expired && ($data['status'] ?? true));

        return $data;
    }
}

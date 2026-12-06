<?php

namespace App\Support;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

class CheckoutQueue
{
    private const BATCH_SIZE = 5;

    public static function find(string $code, int $customerId): ?stdClass
    {
        return DB::table('checkout_requests')->where('order_code', $code)->where('customer_id', $customerId)
            ->first(['id', 'order_code', 'status', 'errors']);
    }

    public static function enqueue(string $code, int $customerId, array $details, array $summary): int
    {
        $items = $summary['items']->map(fn ($item): array => [
            'title' => $item['book']['title'],
            'variant' => $item['variant']->label,
            'quantity' => $item['quantity'],
            'unit_price' => $item['book']['price'],
            'line_total' => $item['lineTotal'],
        ])->all();
        $stockItems = $summary['items']->map(fn ($item): array => [
            'cart_item_id' => $item['cartItemId'] ?? null,
            'variant' => [
                'variant_id' => $item['variant']->variant_id,
                'book_id' => $item['variant']->book_id,
            ],
            'quantity' => $item['quantity'],
        ])->all();

        try {
            return DB::table('checkout_requests')->insertGetId([
                'order_code' => $code,
                'customer_id' => $customerId,
                'payload' => json_encode([
                    'details' => $details,
                    'items' => $items,
                    'stock_items' => $stockItems,
                    'voucher_code' => $summary['coupon'],
                    'subtotal' => (int) round($summary['subtotal']),
                    'discount' => (int) round($summary['discount']),
                    'shipping' => (int) round($summary['shipping']),
                    'total' => (int) round($summary['total']),
                ], JSON_THROW_ON_ERROR),
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            if ($existing = self::find($code, $customerId)) {
                return $existing->id;
            }

            throw $exception;
        }
    }

    public static function processThrough(int $targetId): void
    {
        for ($processed = 0; $processed < self::BATCH_SIZE; $processed++) {
            $nextId = DB::transaction(function () use ($targetId): ?int {
                $next = DB::table('checkout_requests')->where('status', 'pending')->where('id', '<=', $targetId)
                    ->orderBy('id')->lockForUpdate()->first();
                if ($next === null) {
                    return null;
                }

                $status = 'accepted';
                $errors = null;
                try {
                    // Roll back partial reservations before recording a rejection.
                    DB::transaction(fn () => self::createOrder($next));
                } catch (ValidationException $exception) {
                    $status = 'rejected';
                    $errors = json_encode($exception->errors(), JSON_THROW_ON_ERROR);
                }

                DB::table('checkout_requests')->where('id', $next->id)->update([
                    'status' => $status,
                    'errors' => $errors,
                    'payload' => null,
                ]);

                return $next->id;
            }, 3);

            if ($nextId === null || $nextId === $targetId) {
                return;
            }
        }
    }

    private static function createOrder(stdClass $request): void
    {
        $payload = json_decode($request->payload, true, flags: JSON_THROW_ON_ERROR);
        $stockItems = collect($payload['stock_items'])->map(fn (array $item, int $index): array => $item + [
            'checkout_unit_price' => $payload['items'][$index]['unit_price'],
        ]);
        ShoppingCart::consume($request->customer_id, $stockItems);
        VoucherCatalog::redeem($request->customer_id, $payload);
        $details = $payload['details'];
        $code = $request->order_code;
        $orderedAt = now();
        $order = [
            'customer_id' => $request->customer_id,
            'shipping_address' => $details['address'],
            'subtotal' => $payload['subtotal'],
            'discount' => $payload['discount'],
            'shipping' => $payload['shipping'],
            'total' => $payload['total'],
        ];

        DB::table('checkout_invoices')->insert($order + [
            'invoice_code' => $code,
            'recipient_name' => $details['name'],
            'phone_number' => $details['phone_number'],
            'items' => json_encode($payload['items'], JSON_THROW_ON_ERROR),
            'voucher_code' => $payload['voucher_code'],
            'created_at' => $orderedAt,
        ]);

        DB::table('orders')->insert($order + [
            'order_code' => $code,
            'ordered_at' => $orderedAt,
            'note' => $details['note'] ?? null,
            'payment_method' => $details['payment_method'] ?? 'bank_transfer',
        ]);

        Inventory::reserve($code, $stockItems);
        DB::table('order_books')->insert($stockItems->pluck('variant.book_id')->unique()->map(fn ($bookId): array => [
            'order_code' => $code,
            'book_id' => $bookId,
        ])->values()->all());
    }
}

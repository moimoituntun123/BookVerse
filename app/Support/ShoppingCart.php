<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShoppingCart
{
    public static function lines(int $customerId): Collection
    {
        return self::activeLines($customerId)
            ->orderBy('cart_items.cart_item_id')
            ->get(['cart_items.*', 'books.book_code'])
            ->keyBy(fn ($line) => $line->book_code.'~'.$line->variant_id);
    }

    public static function count(Request $request): int
    {
        $user = $request->user();
        if (! $user) {
            return array_sum(array_map('intval', $request->session()->get('bookverse_cart', [])));
        }

        self::importSession($request);

        return (int) self::activeLines($user->getKey())->sum('cart_items.quantity');
    }

    public static function add(int $customerId, int $variantId, int $quantity, string $unitPrice): void
    {
        self::write($customerId, function (int $cartId) use ($variantId, $quantity, $unitPrice): void {
            $line = self::item($cartId, $variantId);
            $existing = $line->value('quantity');
            self::put($cartId, $variantId, min(20, (int) $existing + $quantity), $unitPrice, $existing !== null);
        }, create: true);
    }

    public static function setQuantity(int $customerId, int $variantId, ?int $quantity): void
    {
        self::write($customerId, function (int $cartId) use ($variantId, $quantity): void {
            $line = self::item($cartId, $variantId);
            if ($quantity === null) {
                $line->delete();
            } else {
                $line->update(['quantity' => $quantity]);
            }
        });
    }

    public static function consume(int $customerId, Collection $items): void
    {
        $changedCart = self::write($customerId, function (int $cartId) use ($items): void {
            foreach ($items as $item) {
                $line = self::item($cartId, $item['variant']['variant_id']);
                if (isset($item['cart_item_id'])) {
                    $line->where('cart_item_id', $item['cart_item_id']);
                }

                $quantity = $item['quantity'];
                $current = (clone $line)->lockForUpdate()->first(['quantity']);
                if (! $current || $current->quantity < $quantity) {
                    self::changedCart();
                }

                if ((int) $current->quantity === $quantity) {
                    $line->delete();
                } else {
                    $line->decrement('quantity', $quantity);
                }
            }
        });

        if (! $changedCart) {
            self::changedCart();
        }
    }

    private static function changedCart(): never
    {
        throw ValidationException::withMessages([
            'cart' => 'Giỏ hàng đã thay đổi. Vui lòng kiểm tra và chọn lại sản phẩm muốn đặt.',
        ]);
    }

    public static function importSession(Request $request): void
    {
        $user = $request->user();
        $pending = $request->session()->get('bookverse_cart', []);
        if (! $user || $pending === []) {
            return;
        }

        $entries = collect($pending)->map(fn ($quantity, $key) => [
            'parts' => array_pad(explode('~', (string) $key, 2), 2, null),
            'quantity' => max(1, min(20, (int) $quantity)),
        ]);
        $variants = DB::table('book_variants')->join('books', 'books.book_id', '=', 'book_variants.book_id')
            ->where('books.status', 1)->where('book_variants.status', 1)
            ->whereIn('books.book_code', $entries->pluck('parts.0')->unique())
            ->orderBy('book_variants.variant_id')
            ->get(['books.book_code', 'book_variants.variant_id', 'book_variants.sale_price'])
            ->groupBy('book_code');

        $lines = $entries->map(function (array $entry) use ($variants) {
            [$code, $id] = $entry['parts'];
            $options = $variants->get($code);
            $variant = $id === null
                ? $options?->first()
                : $options?->first(fn ($option) => (string) $option->variant_id === $id);

            return $variant ? ['variant' => $variant, 'quantity' => $entry['quantity']] : null;
        })->filter();

        if ($lines->isNotEmpty()) {
            self::write($user->getKey(), function (int $cartId) use ($lines): void {
                foreach ($lines as ['variant' => $variant, 'quantity' => $quantity]) {
                    $existing = self::item($cartId, $variant->variant_id)->value('quantity');
                    self::put($cartId, $variant->variant_id, max((int) $existing, $quantity), (string) $variant->sale_price, $existing !== null);
                }
            }, create: true);

            $selected = $request->session()->get('bookverse_checkout', []);
            foreach ($lines as $key => ['variant' => $variant]) {
                if (isset($selected[$key])) {
                    $quantity = $selected[$key];
                    unset($selected[$key]);
                    $selected[$variant->book_code.'~'.$variant->variant_id] = $quantity;
                }
            }
            $request->session()->put('bookverse_checkout', $selected);
        }

        $request->session()->forget('bookverse_cart');
    }

    private static function activeLines(int $customerId): Builder
    {
        return DB::table('cart_items')
            ->where('cart_items.cart_id', self::carts($customerId)->selectRaw('MIN(cart_id)'))
            ->join('book_variants', 'book_variants.variant_id', '=', 'cart_items.variant_id')
            ->join('books', 'books.book_id', '=', 'book_variants.book_id')
            ->where('book_variants.status', 1)->where('books.status', 1);
    }

    private static function carts(int $customerId): Builder
    {
        return DB::table('carts')->where('customer_id', $customerId);
    }

    private static function item(int $cartId, int $variantId): Builder
    {
        return DB::table('cart_items')->where('cart_id', $cartId)->where('variant_id', $variantId);
    }

    private static function put(int $cartId, int $variantId, int $quantity, string $unitPrice, bool $exists): void
    {
        if ($exists) {
            self::item($cartId, $variantId)->update(['quantity' => $quantity]);
        } else {
            DB::table('cart_items')->insert([
                'cart_id' => $cartId,
                'variant_id' => $variantId,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
            ]);
        }
    }

    private static function write(int $customerId, Closure $mutate, bool $create = false): bool
    {
        return DB::transaction(function () use ($customerId, $mutate, $create): bool {
            DB::table('users')->where('user_id', $customerId)->lockForUpdate()->first(['user_id']);
            $carts = self::carts($customerId);
            $cartId = $carts->orderBy('cart_id')->value('cart_id');
            $now = now();

            if ($cartId === null && $create) {
                $cartId = DB::table('carts')->insertGetId([
                    'customer_id' => $customerId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], 'cart_id');
            }

            if ($cartId !== null) {
                $mutate($cartId);
                self::carts($customerId)->where('cart_id', $cartId)->update(['updated_at' => $now]);
            }

            return $cartId !== null;
        }, 3);
    }
}

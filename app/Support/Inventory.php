<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

class Inventory
{
    public const MAX_STOCK = 4_294_967_295;

    public const SKU_COVER_TYPES = ['Bìa mềm' => 'BM', 'Bìa cứng' => 'BC', 'Bản đặc biệt' => 'DB'];

    public static function variantLabel(stdClass $variant): string
    {
        return collect([
            $variant->cover_type,
            $variant->volume_number === null ? null : 'Tập '.$variant->volume_number,
            $variant->publication_year,
        ])->filter()->implode(' · ');
    }

    public static function variants(): Builder
    {
        return DB::table('book_variants')->join('books', 'books.book_id', '=', 'book_variants.book_id')
            ->select('book_variants.*', 'books.book_name')
            ->selectRaw('stock_on_hand - stock_reserved as stock_available');
    }

    public static function createSku(string $isbn, string $cover, ?int $volume, int $year, ?int $bookId): string
    {
        $sku = 'BV-'.$isbn.'-'.self::SKU_COVER_TYPES[$cover].($volume === null ? '' : '-T'.$volume).'-'.$year;
        $duplicate = fn () => ValidationException::withMessages(['isbn' => 'Mã SKU đã tồn tại.']);

        try {
            return DB::transaction(function () use ($isbn, $cover, $volume, $year, $bookId, $sku, $duplicate): string {
                $matchingIsbn = BookIsbn::whereMatches(DB::table('book_variants'), $isbn);
                $sameCover = fn ($variant): bool => mb_strtolower(trim($variant->cover_type)) === mb_strtolower($cover);
                if ((clone $matchingIsbn)->where('volume_number', $volume)->where('publication_year', $year)
                    ->get(['cover_type'])->contains($sameCover)) {
                    throw $duplicate();
                }

                $linkedBooks = (clone $matchingIsbn)->distinct()->pluck('book_id');
                $bookId ??= $linkedBooks->count() === 1 ? (int) $linkedBooks->first() : null;
                if ($bookId === null) {
                    throw ValidationException::withMessages(['book_id' => 'Vui lòng chọn đầu sách cho mã ISBN này.']);
                }
                if ($linkedBooks->isNotEmpty() && ! $linkedBooks->contains($bookId)) {
                    throw ValidationException::withMessages(['book_id' => 'ISBN này đã gắn với đầu sách khác. Vui lòng kiểm tra lại.']);
                }

                $book = DB::table('books')->where('book_id', $bookId)->lockForUpdate()->first(['book_id']);
                if ($book === null) {
                    throw ValidationException::withMessages(['book_id' => 'Đầu sách đã chọn không còn tồn tại.']);
                }
                if ($matchingIsbn->where('book_id', $book->book_id)->where('volume_number', $volume)->where('publication_year', $year)
                    ->lockForUpdate()->get(['cover_type'])->contains($sameCover)) {
                    throw $duplicate();
                }

                $reference = DB::table('book_variants')->where('book_id', $book->book_id)
                    ->orderByDesc('status')->orderBy('variant_id')->first(['original_price', 'sale_price', 'status']);
                DB::table('book_variants')->insert([
                    'book_id' => $book->book_id,
                    'sku' => $sku,
                    'isbn' => $isbn,
                    'cover_type' => $cover,
                    'volume_number' => $volume,
                    'publication_year' => $year,
                    'original_price' => $reference->original_price ?? 0,
                    'sale_price' => $reference->sale_price ?? 0,
                    'status' => $reference->status ?? 0,
                ]);

                return $sku;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            if (DB::table('book_variants')->where('sku', $sku)->exists()) {
                throw $duplicate();
            }

            throw $exception;
        }
    }

    public static function adjust(string $identifier, string $direction, int $quantity, string $note, int $staffId, string $token): void
    {
        DB::transaction(function () use ($identifier, $direction, $quantity, $note, $staffId, $token): void {
            $variant = self::findVariantForAdjustment($identifier);

            if (DB::table('inventory_movements')->where('request_token', $token)->exists()) {
                return;
            }

            $stock = (int) $variant->stock_on_hand + ($direction === 'in' ? $quantity : -$quantity);
            if ($stock < (int) $variant->stock_reserved || $stock > self::MAX_STOCK) {
                $message = $direction === 'out'
                    ? "SKU {$variant->sku} chỉ còn {$variant->stock_available} cuốn khả dụng."
                    : 'Số lượng nhập vượt giới hạn tồn kho của SKU.';
                throw ValidationException::withMessages(['quantity' => $message]);
            }

            DB::table('book_variants')->where('variant_id', $variant->variant_id)->update(['stock_on_hand' => $stock]);
            self::recordMovement($variant, $direction, $quantity, $note, $staffId, token: $token);
        }, 3);
    }

    private static function findVariantForAdjustment(string $identifier): stdClass
    {
        $identifier = trim($identifier);
        $variant = self::variants()->whereIn('sku', [$identifier, strtoupper($identifier)])->lockForUpdate()->first();
        if ($variant !== null) {
            return $variant;
        }

        $isbn = BookIsbn::canonical($identifier);
        $matches = self::variants()->where(function (Builder $query) use ($identifier, $isbn): void {
            $query->where('books.book_code', $identifier);
            if ($isbn !== null) {
                $query->orWhere(fn (Builder $query) => BookIsbn::whereMatches($query, $isbn));
            }
        })->orderBy('book_variants.variant_id')->limit(2)->lockForUpdate()->get();

        if ($matches->count() !== 1) {
            throw ValidationException::withMessages(['sku' => $matches->isEmpty()
                ? 'Không tìm thấy sách theo mã đã nhập hoặc quét.'
                : 'Mã này khớp nhiều phiên bản sách. Vui lòng nhập hoặc quét đúng SKU.']);
        }

        return $matches->first();
    }

    /**
     * Reserve stock within the transaction that creates the order.
     */
    public static function reserve(string $orderCode, Collection $items): void
    {
        $quantities = $items->groupBy('variant.variant_id')->map(fn (Collection $lines): int => $lines->sum('quantity'));
        $bookIds = $items->pluck('variant.book_id')->unique()->sort()->values();
        $activeBookIds = DB::table('books')->whereIn('book_id', $bookIds)->where('status', 1)
            ->orderBy('book_id')->lockForUpdate()->pluck('book_id')->flip();
        $variants = self::variants()->whereIn('variant_id', $quantities->keys())
            ->orderBy('variant_id')->lockForUpdate()->get()->keyBy('variant_id');

        foreach ($items as $item) {
            if (! isset($item['checkout_unit_price'])) {
                continue;
            }

            $variant = $variants->get(data_get($item, 'variant.variant_id'));
            if ($variant && (float) $variant->sale_price !== (float) $item['checkout_unit_price']) {
                throw ValidationException::withMessages([
                    'price' => 'Giá sách đã thay đổi. Vui lòng xem lại giá mới và xác nhận lại đơn hàng.',
                ]);
            }
        }

        $reservations = [];
        foreach ($quantities->sortKeys() as $variantId => $quantity) {
            $variant = $variants->get($variantId);
            if (! $variant || ! $variant->status || ! $activeBookIds->has($variant->book_id)) {
                throw ValidationException::withMessages(['inventory' => 'Có phiên bản sách không còn mở bán. Vui lòng kiểm tra lại giỏ hàng.']);
            }
            if ($quantity > (int) $variant->stock_available) {
                throw ValidationException::withMessages([
                    'inventory' => "SKU {$variant->sku} ({$variant->book_name}) chỉ còn {$variant->stock_available} cuốn khả dụng. Vui lòng cập nhật giỏ hàng.",
                ]);
            }

            DB::table('book_variants')->where('variant_id', $variantId)->increment('stock_reserved', $quantity);
            $reservations[] = ['order_code' => $orderCode, 'variant_id' => $variantId, 'quantity' => $quantity];
        }

        DB::table('order_inventory_items')->insert($reservations);
    }

    public static function sellAtCounter(string $orderCode, Collection $items, int $staffId): void
    {
        self::reserve($orderCode, $items);
        self::applyOrderStatus($orderCode, 'sold_at_counter', $staffId);
    }

    /**
     * Apply stock changes after the order status was changed within the same transaction.
     */
    public static function applyOrderStatus(string $orderCode, string $status, ?int $staffId = null): void
    {
        $quantities = DB::table('order_inventory_items')->where('order_code', $orderCode)->pluck('quantity', 'variant_id');
        if ($quantities->isEmpty()) {
            return;
        }

        $variants = self::variants()->whereIn('variant_id', $quantities->keys())
            ->orderBy('variant_id')->lockForUpdate()->get();
        foreach ($variants as $variant) {
            $quantity = (int) $quantities[$variant->variant_id];
            $stock = (int) $variant->stock_on_hand;
            $reserved = (int) $variant->stock_reserved;
            [$stock, $reserved, $movement] = match ($status) {
                'canceled' => [$stock, $reserved - $quantity, null],
                'shipping', 'sold_at_counter' => [$stock - $quantity, $reserved - $quantity, 'out'],
                'returned' => [$stock + $quantity, $reserved, 'in'],
            };
            if ($reserved < 0 || $stock < $reserved || $stock > self::MAX_STOCK) {
                throw ValidationException::withMessages(['inventory' => "Số tồn của phiên bản sách «{$variant->book_name}» không đủ để cập nhật đơn hàng."]);
            }

            DB::table('book_variants')->where('variant_id', $variant->variant_id)->update([
                'stock_on_hand' => $stock,
                'stock_reserved' => $reserved,
            ]);

            if ($movement !== null) {
                $note = match ($status) {
                    'shipping' => 'Xuất kho khi bàn giao đơn',
                    'sold_at_counter' => 'Xuất kho khi bán tại quầy',
                    'returned' => 'Nhập kho khi nhận hàng trả',
                };
                self::recordMovement($variant, $movement, $quantity, $note, $staffId, $orderCode);
            }
        }
    }

    private static function recordMovement(
        stdClass $variant,
        string $direction,
        int $quantity,
        string $note,
        ?int $staffId,
        ?string $orderCode = null,
        ?string $token = null,
    ): void {
        DB::table('inventory_movements')->insert([
            'variant_id' => $variant->variant_id,
            'sku' => $variant->sku,
            'book_name' => $variant->book_name,
            'direction' => $direction,
            'quantity' => $quantity,
            'note' => $note,
            'staff_id' => $staffId,
            'order_code' => $orderCode,
            'request_token' => $token,
            'created_at' => now(),
        ]);
    }
}

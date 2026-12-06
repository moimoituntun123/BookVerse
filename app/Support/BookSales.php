<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BookSales
{
    public static function completedQuantities(): Collection
    {
        $completed = DB::table('orders')->where('orders.status', 'completed');
        $quantities = (clone $completed)
            ->join('order_inventory_items', 'order_inventory_items.order_code', '=', 'orders.order_code')
            ->join('book_variants', 'book_variants.variant_id', '=', 'order_inventory_items.variant_id')
            ->selectRaw('book_variants.book_id, SUM(order_inventory_items.quantity) as sold')
            ->groupBy('book_variants.book_id')->pluck('sold', 'book_id');

        // Older completed orders may have quantities only in their invoice snapshots.
        $legacy = $completed->join('checkout_invoices', 'checkout_invoices.invoice_code', '=', 'orders.order_code')
            ->whereNotExists(fn (Builder $items) => $items->selectRaw('1')->from('order_inventory_items')
                ->whereColumn('order_inventory_items.order_code', 'orders.order_code'))
            ->select('checkout_invoices.invoice_code', 'checkout_invoices.items');

        $catalog = null;
        $legacy->chunkById(200, function (Collection $invoices) use ($quantities, &$catalog): void {
            $catalog ??= DB::table('books')->get(['book_id', 'book_code', 'book_name']);
            $byCode = $catalog->keyBy('book_code');
            $byTitle = $catalog->groupBy('book_name')->filter(fn (Collection $matches) => $matches->count() === 1);

            foreach ($invoices as $invoice) {
                foreach (json_decode($invoice->items, true) ?? [] as $line) {
                    $quantity = filter_var($line['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    $bookId = $line['book_id']
                        ?? $byCode->get($line['code'] ?? '')?->book_id
                        ?? $byTitle->get($line['title'] ?? '')?->first()->book_id;

                    if ($bookId !== null && $quantity !== false) {
                        $quantities->put($bookId, (int) $quantities->get($bookId, 0) + $quantity);
                    }
                }
            }
        }, 'checkout_invoices.invoice_code', 'invoice_code');

        return $quantities;
    }
}

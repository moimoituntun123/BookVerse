<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('received_at')->nullable();
        });

        Schema::create('order_books', function (Blueprint $table) {
            $table->foreignUlid('order_code')->constrained('orders', 'order_code')->cascadeOnDelete();
            $table->foreignId('book_id')->constrained('books', 'book_id');
            $table->primary(['order_code', 'book_id']);
        });

        Schema::create('book_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->ulid('order_code');
            $table->unsignedBigInteger('book_id')->index();
            $table->unsignedTinyInteger('stars');
            $table->timestamp('created_at')->useCurrent();
            $table->foreign(['order_code', 'book_id'])->references(['order_code', 'book_id'])
                ->on('order_books')->cascadeOnDelete();
            $table->unique(['customer_id', 'book_id']);
        });

        // Older invoices only recorded titles. Skip missing and ambiguous matches.
        $bookIds = DB::table('books')->get(['book_name', 'book_id'])->groupBy('book_name')
            ->filter(fn ($matches) => $matches->count() === 1)
            ->map(fn ($matches) => $matches->first()->book_id);
        DB::table('checkout_invoices as i')
            ->join('orders as o', function ($join) {
                $join->on('o.order_code', '=', 'i.invoice_code')->on('o.customer_id', '=', 'i.customer_id');
            })
            ->select('i.invoice_code', 'i.items')
            ->chunkById(200, function ($invoices) use ($bookIds) {
                foreach ($invoices as $invoice) {
                    $ids = collect(json_decode($invoice->items, true))->pluck('title')
                        ->map(fn ($title) => $bookIds->get($title))->filter()->unique();
                    if ($ids->isNotEmpty()) {
                        DB::table('order_books')->insert($ids->map(fn ($id) => [
                            'order_code' => $invoice->invoice_code, 'book_id' => $id,
                        ])->values()->all());
                    }
                }
            }, 'i.invoice_code', 'invoice_code');
    }

    public function down(): void
    {
        Schema::dropIfExists('book_reviews');
        Schema::dropIfExists('order_books');
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('received_at'));
    }
};

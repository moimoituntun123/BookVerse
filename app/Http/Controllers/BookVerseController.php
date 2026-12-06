<?php

namespace App\Http\Controllers;

use App\Support\BookSales;
use App\Support\CheckoutQueue;
use App\Support\DashboardOrderMetrics;
use App\Support\Inventory;
use App\Support\ShoppingCart;
use App\Support\StorefrontCategories;
use App\Support\VoucherCatalog;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BookVerseController extends Controller
{
    private function books(?Collection $sold = null): Collection
    {
        $activeVariants = DB::table('book_variants')->where('status', 1);
        $ratings = DB::table('book_reviews')->groupBy('book_id')
            ->selectRaw('book_id, AVG(stars) as average_stars, COUNT(*) as review_count');
        $books = DB::table('books')->where('books.status', 1)
            ->leftJoinSub($ratings, 'ratings', 'ratings.book_id', '=', 'books.book_id')
            ->select('books.*', 'ratings.average_stars', 'ratings.review_count')
            ->whereIn('books.book_id', (clone $activeVariants)->select('book_id'))
            ->orderBy('books.book_id')
            ->get();
        $ids = $books->pluck('book_id');
        $variants = $activeVariants->whereIn('book_id', $ids)->orderBy('variant_id')
            ->get()->map(function ($variant) {
                $variant->label = Inventory::variantLabel($variant);

                return $variant;
            })->groupBy('book_id');
        $images = DB::table('book_images')->whereIn('book_id', $ids)
            ->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('image_id')
            ->get(['book_id', 'image_path'])->groupBy('book_id');
        $categories = DB::table('book_category')->whereIn('book_id', $ids)
            ->join('categories', 'categories.category_code', '=', 'book_category.category_code')
            ->where('categories.status', 1)->orderBy('categories.category_code')
            ->get(['book_category.book_id', 'categories.category_code'])->groupBy('book_id');

        return $books->filter(fn ($book) => $variants->has($book->book_id))
            ->map(function ($book) use ($images, $categories, $variants, $sold): array {
                $gallery = $images->get($book->book_id, collect())->pluck('image_path')
                    ->map(fn (string $path) => Str::after(ltrim($path, '/'), 'images/books/'));
                $categoryCodes = $categories->get($book->book_id, collect())->pluck('category_code');
                $bookVariants = $variants->get($book->book_id);
                $defaultVariant = $bookVariants->first();

                return [
                    'slug' => $book->book_code,
                    'title' => $book->book_name,
                    'average_stars' => (float) $book->average_stars,
                    'review_count' => (int) $book->review_count,
                    'author' => $book->author,
                    'description' => $book->description,
                    'has_sample' => $book->sample_pdf_path !== null,
                    'price' => (float) $defaultVariant->sale_price,
                    'original_price' => (float) $defaultVariant->original_price,
                    'stock_available' => $bookVariants->sum(fn ($variant) => $variant->stock_on_hand - $variant->stock_reserved),
                    'sold_quantity' => (int) $sold?->get($book->book_id, 0),
                    'variants' => $bookVariants,
                    'cover' => $gallery->first() ?? 'placeholder.svg',
                    'images' => $gallery->all(),
                    'category' => $categoryCodes->first(),
                    'categoryCodes' => $categoryCodes,
                ];
            });
    }

    public function index(Request $request)
    {
        $keyword = trim((string) $request->query('q', ''));
        $category = (string) $request->query('category', '');
        $books = $this->books(BookSales::completedQuantities());
        $categories = StorefrontCategories::active();

        $filtered = $books->filter(function ($book) use ($keyword, $category) {
            if ($category !== '' && ! $book['categoryCodes']->containsStrict($category)) {
                return false;
            }

            if ($keyword === '') {
                return true;
            }

            $haystack = Str::lower(Str::ascii(($book['title'] ?? '').' '.($book['author'] ?? '')));

            return str_contains($haystack, Str::lower(Str::ascii($keyword)));
        })->values();

        return view('storefront.home', [
            'keyword' => $keyword,
            'category' => $category,
            'categories' => $categories,
            'results' => $filtered,
            'bestBooks' => $books->where('sold_quantity', '>', 0)->sortByDesc('sold_quantity')->take(10)->values(),
            'saleBooks' => $books->filter(fn ($book) => $book['original_price'] > $book['price'] && $book['original_price'] > 0)
                ->sortByDesc(fn ($book) => ($book['original_price'] - $book['price']) / $book['original_price'])->values(),
            'newBooks' => $books->reverse()->values(),
            'spotlight' => $books->firstWhere('slug', 'cay-cam-ngot-cua-toi'),
        ]);
    }

    public function show(string $slug)
    {
        $books = $this->books(BookSales::completedQuantities());
        $book = $books->firstWhere('slug', $slug);
        abort_unless($book, 404);

        $categories = StorefrontCategories::active();

        return view('storefront.show', [
            'book' => $book,
            'categories' => $categories,
            'categoryName' => $categories->get($book['category'])['name'] ?? 'Sách',
            'relatedBooks' => $books->where('slug', '!=', $slug)
                ->filter(fn ($other) => $other['categoryCodes']->intersect($book['categoryCodes'])->isNotEmpty())->take(5),
        ]);
    }

    public function sample(string $slug): BinaryFileResponse
    {
        $path = DB::table('books')->where('book_code', $slug)->where('status', 1)
            ->whereIn('book_id', DB::table('book_variants')->where('status', 1)->select('book_id'))
            ->value('sample_pdf_path');
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ])->setContentDisposition('inline', 'doc-thu.pdf');
    }

    public function cart(Request $request)
    {
        ShoppingCart::importSession($request);
        $lines = $request->user() ? ShoppingCart::lines($request->user()->getKey()) : null;
        $quantities = $lines?->map(fn ($line) => $line->quantity)->all() ?? $request->session()->get('bookverse_cart', []);
        $items = $this->cartItems($quantities, $lines);

        $subtotal = $items->sum('lineTotal');
        $shipping = $subtotal <= 0 || $subtotal >= 250000 ? 0 : 30000;

        return view('storefront.cart', compact('items', 'subtotal', 'shipping'));
    }

    public function addToCart(Request $request, string $slug)
    {
        $book = $this->books()->firstWhere('slug', $slug);
        abort_unless($book, 404);
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1|max:20',
            'variant_id' => 'sometimes|required|integer|min:1',
        ]);
        $defaultVariant = $book['variants']->first();
        $variant = isset($validated['variant_id'])
            ? $book['variants']->firstWhere('variant_id', $validated['variant_id'])
            : $defaultVariant;
        if (! $variant) {
            throw ValidationException::withMessages(['variant_id' => 'Biến thể đã chọn hiện không có bán.']);
        }

        if ($user = $request->user()) {
            ShoppingCart::importSession($request);
            ShoppingCart::add($user->getKey(), $variant->variant_id, $validated['quantity'], (string) $variant->sale_price);

            return redirect()->route('cart')->with('success', 'Đã thêm sách vào giỏ hàng.');
        }

        $cart = $request->session()->get('bookverse_cart', []);
        $key = $slug.'~'.$variant->variant_id;
        $previousQuantity = (int) ($cart[$key] ?? 0);
        if ($variant === $defaultVariant && isset($cart[$slug])) {
            $previousQuantity += (int) $cart[$slug];
            unset($cart[$slug]);
        }
        $cart[$key] = min(20, max(0, $previousQuantity) + $validated['quantity']);
        $request->session()->put('bookverse_cart', $cart);

        return redirect()->route('cart')->with('success', 'Đã thêm sách vào giỏ hàng.');
    }

    public function updateCart(Request $request, string $slug)
    {
        $validated = $request->validate(['quantity' => 'required|integer|min:1|max:20']);
        if ($user = $request->user()) {
            ShoppingCart::importSession($request);
            $line = ShoppingCart::lines($user->getKey())->get($slug);
            if ($line) {
                ShoppingCart::setQuantity($user->getKey(), $line->variant_id, $validated['quantity']);
            }

            if ($request->expectsJson()) {
                abort_unless($line, 404);

                return response()->noContent();
            }

            return redirect()->route('cart')->with('success', 'Đã cập nhật số lượng.');
        }

        $cart = $request->session()->get('bookverse_cart', []);
        $exists = array_key_exists($slug, $cart) && $this->cartItems([$slug => $cart[$slug]])->isNotEmpty();
        if ($exists) {
            $cart[$slug] = $validated['quantity'];
            $request->session()->put('bookverse_cart', $cart);
        }

        if ($request->expectsJson()) {
            abort_unless($exists, 404);

            return response()->noContent();
        }

        return redirect()->route('cart')->with('success', 'Đã cập nhật số lượng.');
    }

    public function removeFromCart(Request $request, string $slug)
    {
        if ($user = $request->user()) {
            ShoppingCart::importSession($request);
            $line = ShoppingCart::lines($user->getKey())->get($slug);
            if ($line) {
                ShoppingCart::setQuantity($user->getKey(), $line->variant_id, null);
            }

            return redirect()->route('cart')->with('success', 'Đã xóa sách khỏi giỏ hàng.');
        }

        $cart = $request->session()->get('bookverse_cart', []);
        unset($cart[$slug]);
        $request->session()->put('bookverse_cart', $cart);

        return redirect()->route('cart')->with('success', 'Đã xóa sách khỏi giỏ hàng.');
    }

    public function beginCheckout(Request $request)
    {
        if (! $request->user()) {
            return redirect()->route('login')->with('notice', 'Vui lòng đăng nhập để thanh toán.');
        }

        $validated = $request->validate([
            'selected' => 'required|array|min:1',
            'selected.*' => 'required|integer|min:1|max:20',
        ]);

        ShoppingCart::importSession($request);
        $lines = ShoppingCart::lines($request->user()->getKey());
        $selected = array_intersect_key($validated['selected'], $lines->all());

        if ($selected === []) {
            return redirect()->route('cart')->withErrors(['checkout' => 'Vui lòng chọn ít nhất một sản phẩm.']);
        }

        $request->session()->put('bookverse_checkout', $selected);
        $request->session()->put('bookverse_invoice_code', (string) Str::ulid());
        $request->session()->forget('bookverse_coupon');

        return redirect()->route('checkout');
    }

    public function checkout(Request $request)
    {
        if (! $request->user()) {
            return redirect()->route('login')->with('notice', 'Vui lòng đăng nhập để thanh toán.');
        }

        if ($invoice = $this->confirmedInvoice($request)) {
            return $this->finishCheckout($request, $invoice->invoice_code);
        }
        if ($queued = $this->currentCheckoutRequest($request)) {
            return redirect()->route('checkout.queue.show', $queued->order_code);
        }

        $summary = $this->checkoutSummary($request);
        if ($summary['items']->isEmpty()) {
            return redirect()->route('cart')->withErrors(['checkout' => 'Vui lòng chọn sản phẩm trước khi thanh toán.']);
        }

        $customer = $request->user();
        $request->session()->remember('bookverse_invoice_code', fn () => (string) Str::ulid());

        return view('storefront.checkout', $summary + [
            'customer' => $customer,
            'priceQuote' => $this->checkoutPriceQuote($summary['items']),
            'missingContactFields' => collect([
                'số điện thoại' => $customer->phone_number,
                'địa chỉ nhận hàng' => $customer->address,
            ])->filter(fn ($value) => blank($value))->keys()->implode(' và '),
            'availableVouchers' => VoucherCatalog::usableBy($customer->getKey())
                ->where('minimum_order_amount', '<=', $summary['subtotal'])
                ->orderBy('voucher_code')
                ->get(['voucher_code', 'voucher_name']),
        ]);
    }

    public function confirmCheckout(Request $request)
    {
        if (! $request->user()) {
            return redirect()->route('login')->with('notice', 'Vui lòng đăng nhập để thanh toán.');
        }

        if ($invoice = $this->confirmedInvoice($request)) {
            return $this->finishCheckout($request, $invoice->invoice_code);
        }
        if ($queued = $this->currentCheckoutRequest($request)) {
            return $this->processCheckoutRequest($request, $queued);
        }

        $summary = $this->checkoutSummary($request);
        if ($summary['items']->isEmpty()) {
            return redirect()->route('cart')->withErrors(['checkout' => 'Vui lòng chọn sản phẩm trước khi thanh toán.']);
        }
        if ($summary['items']->count() !== count($request->session()->get('bookverse_checkout', []))) {
            return redirect()->route('cart')->withErrors(['checkout' => 'Một số sản phẩm đã chọn không còn trong giỏ hoặc đã ngừng bán. Vui lòng chọn lại sản phẩm.']);
        }

        $details = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone_number' => ['bail', 'required', 'string', 'max:20', 'regex:/\A(?:0(?:[ -]?[0-9]){8,10}|\+[1-9](?:[ -]?[0-9]){7,14})\z/'],
            'address' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['sometimes', 'required', 'in:cod,bank_transfer'],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên người nhận.',
            'phone_number.required' => 'Vui lòng nhập số điện thoại người nhận.',
            'phone_number.regex' => 'Số điện thoại người nhận không hợp lệ. Ví dụ: 0912345678 hoặc +84912345678.',
            'address.required' => 'Vui lòng nhập địa chỉ nhận hàng.',
            'note.string' => 'Ghi chú phải là văn bản.',
            'note.max' => 'Ghi chú không được vượt quá 500 ký tự.',
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán.',
            'payment_method.in' => 'Phương thức thanh toán không hợp lệ.',
        ]);

        $submittedQuote = $request->input('price_quote');
        $priceChanged = $submittedQuote === null
            ? $summary['items']->contains(fn (array $item) => $item['cartPrice'] !== $item['book']['price'])
            : $submittedQuote !== $this->checkoutPriceQuote($summary['items']);
        if ($priceChanged) {
            return redirect()->route('checkout')->withInput($details)
                ->withErrors(['price' => 'Giá sách hoặc sản phẩm đã chọn đã thay đổi. Vui lòng xem lại và xác nhận lại đơn hàng.']);
        }

        if ($request->session()->has('bookverse_coupon') && $summary['coupon'] === null) {
            $request->session()->forget('bookverse_coupon');

            return redirect()->route('checkout')->withInput($details)
                ->withErrors(['coupon' => 'Mã giảm giá không còn áp dụng được. Vui lòng kiểm tra lại tổng thanh toán.']);
        }

        $code = $request->session()->remember('bookverse_invoice_code', fn () => (string) Str::ulid());
        $request->session()->put('bookverse_checkout_contact.'.$code, $details);
        $position = CheckoutQueue::enqueue($code, $request->user()->getKey(), $details, $summary);
        CheckoutQueue::processThrough($position);

        return $this->checkoutRequestOutcome($request, $this->ownedCheckoutRequest($request, $code));
    }

    public function checkoutQueue(Request $request, string $code): Response|RedirectResponse
    {
        $queued = $this->ownedCheckoutRequest($request, $code);
        if ($queued->status !== 'pending') {
            return $this->checkoutRequestOutcome($request, $queued);
        }

        return response()->view('storefront.checkout-queue', ['code' => $code])->header('Cache-Control', 'private, no-store');
    }

    public function processCheckoutQueue(Request $request, string $code): RedirectResponse
    {
        return $this->processCheckoutRequest($request, $this->ownedCheckoutRequest($request, $code));
    }

    private function processCheckoutRequest(Request $request, stdClass $queued): RedirectResponse
    {
        if ($queued->status === 'pending') {
            CheckoutQueue::processThrough($queued->id);
            $queued = $this->ownedCheckoutRequest($request, $queued->order_code);
        }

        return $this->checkoutRequestOutcome($request, $queued);
    }

    private function checkoutRequestOutcome(Request $request, stdClass $queued): RedirectResponse
    {
        $code = $queued->order_code;
        if ($queued->status === 'pending') {
            return redirect()->route('checkout.queue.show', $code);
        }

        $contact = $request->session()->pull('bookverse_checkout_contact.'.$code, []);
        if ($queued->status === 'accepted') {
            return $this->finishCheckout($request, $code);
        }

        if ($request->session()->get('bookverse_invoice_code') === $code) {
            $request->session()->forget('bookverse_invoice_code');
        }

        $errors = json_decode($queued->errors, true, flags: JSON_THROW_ON_ERROR);
        if (isset($errors['coupon'])) {
            $request->session()->forget('bookverse_coupon');
        }

        if (isset($errors['cart'])) {
            return redirect()->route('cart')->withErrors($errors);
        }

        return redirect()->route('checkout')->withInput($contact)->withErrors($errors);
    }

    private function finishCheckout(Request $request, string $code): RedirectResponse
    {
        if ($request->session()->get('bookverse_invoice_code') === $code) {
            $request->session()->forget(['bookverse_checkout', 'bookverse_coupon', 'bookverse_checkout_contact.'.$code]);
        }

        return redirect()->route('checkout.invoice', $code);
    }

    private function currentCheckoutRequest(Request $request): ?stdClass
    {
        $code = $request->session()->get('bookverse_invoice_code');

        return is_string($code) ? CheckoutQueue::find($code, $request->user()->getKey()) : null;
    }

    private function ownedCheckoutRequest(Request $request, string $code): stdClass
    {
        $queued = CheckoutQueue::find($code, $request->user()->getKey());
        abort_unless($queued, 404);

        return $queued;
    }

    public function showInvoice(Request $request, string $code)
    {
        if (! $request->user()) {
            return redirect()->route('login');
        }

        $invoice = DB::table('checkout_invoices')
            ->leftJoin('orders', function (JoinClause $join): void {
                $join->on('orders.order_code', '=', 'checkout_invoices.invoice_code')
                    ->on('orders.customer_id', '=', 'checkout_invoices.customer_id');
            })
            ->where('checkout_invoices.customer_id', $request->user()->getKey())
            ->where('checkout_invoices.invoice_code', $code)
            ->first(['checkout_invoices.*', 'orders.status', 'orders.payment_method', 'orders.payment_reported_at']);
        abort_unless($invoice, 404);

        $status = $invoice->status;
        $isCashOnDelivery = $invoice->payment_method === 'cod';

        $bankBin = (string) config('payment.bank_bin');
        $accountNumber = (string) config('payment.account_number');
        $accountName = (string) config('payment.account_name');
        $qrUrl = null;

        if (! $isCashOnDelivery && $status !== 'canceled' && $invoice->total > 0 && $invoice->total <= 9999999999999
            && preg_match('/^[0-9]{6}$/D', $bankBin) && preg_match('/^[0-9]{6,19}$/D', $accountNumber)) {
            $parameters = ['amount' => $invoice->total, 'addInfo' => $invoice->invoice_code];
            if ($accountName !== '') {
                $parameters['accountName'] = $accountName;
            }
            $qrUrl = "https://img.vietqr.io/image/{$bankBin}-{$accountNumber}-compact2.svg?"
                .http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
        }

        return response()->view('storefront.invoice', [
            'invoice' => $invoice,
            'items' => json_decode($invoice->items, true, flags: JSON_THROW_ON_ERROR),
            'bankName' => config('payment.bank_name') ?: $bankBin,
            'accountNumber' => $accountNumber,
            'accountName' => $accountName,
            'qrUrl' => $qrUrl,
            'isCanceled' => $status === 'canceled',
            'isCashOnDelivery' => $isCashOnDelivery,
            'canReportBankTransfer' => $qrUrl !== null && $invoice->payment_method === 'bank_transfer',
            'statusLabel' => DashboardOrderMetrics::STATUS_LABELS[$status] ?? $status,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function reportBankTransfer(Request $request, string $code): RedirectResponse
    {
        $order = DB::table('orders')->where('order_code', $code)
            ->where('customer_id', $request->user()->getKey())
            ->where('payment_method', 'bank_transfer')
            ->where('total', '>', 0)
            ->where('status', '<>', 'canceled');
        abort_unless($order->exists(), 404);

        (clone $order)->whereNull('payment_reported_at')->update(['payment_reported_at' => now()]);

        return redirect()->route('home')->with('notice', 'Đang chờ xác nhận thanh toán.');
    }

    private function confirmedInvoice(Request $request): ?object
    {
        $code = $request->session()->get('bookverse_invoice_code');
        if (! $code) {
            return null;
        }

        return DB::table('checkout_invoices')
            ->where('customer_id', $request->user()->getKey())
            ->where('invoice_code', $code)->first();
    }

    public function applyCoupon(Request $request)
    {
        if (! $request->user()) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'coupon' => 'required_without:selected_coupon|nullable|string|max:30',
            'selected_coupon' => 'required_without:coupon|nullable|string|max:30',
        ], [
            'coupon.required_without' => 'Vui lòng nhập hoặc chọn một mã giảm giá.',
            'selected_coupon.required_without' => 'Vui lòng nhập hoặc chọn một mã giảm giá.',
        ]);

        $code = strtoupper(trim($validated['coupon'] ?? $validated['selected_coupon']));
        $checkoutInput = $request->only(['name', 'phone_number', 'address', 'note', 'payment_method']);
        VoucherCatalog::deactivateUnavailable();
        $subtotal = $this->checkoutSummary($request)['subtotal'];
        if (! VoucherCatalog::usableBy($request->user()->getKey())->where('voucher_code', $code)->where('minimum_order_amount', '<=', $subtotal)->exists()) {
            return back()->withErrors(['coupon' => 'Mã không khả dụng. Kiểm tra điều kiện đơn hàng, lượt sử dụng và quyền nhận mã.'])
                ->withInput($checkoutInput + $validated);
        }

        $request->session()->put('bookverse_coupon', $code);

        return back()->withInput($checkoutInput)->with('success', "Đã áp dụng mã {$code}.");
    }

    private function checkoutSummary(Request $request)
    {
        ShoppingCart::importSession($request);
        $lines = ShoppingCart::lines($request->user()->getKey());
        $selected = array_intersect_key($request->session()->get('bookverse_checkout', []), $lines->all());
        $items = $this->cartItems($selected, $lines);

        $subtotal = (int) round($items->sum('lineTotal'));
        $coupon = $request->session()->get('bookverse_coupon');
        $voucher = $coupon === null ? null : VoucherCatalog::usableBy($request->user()->getKey())
            ->where('voucher_code', $coupon)->where('minimum_order_amount', '<=', $subtotal)->first();

        return ['items' => $items, 'subtotal' => $subtotal, 'coupon' => $voucher?->voucher_code]
            + VoucherCatalog::totals($subtotal, $voucher);
    }

    private function checkoutPriceQuote(Collection $items): string
    {
        return hash('sha256', $items->map(fn (array $item) => [
            $item['cartItemId'], $item['quantity'], $item['book']['price'],
        ])->toJson(JSON_THROW_ON_ERROR));
    }

    private function cartItems(array $quantities, ?Collection $persistedLines = null): Collection
    {
        if ($quantities === []) {
            return collect();
        }

        $books = $this->books()->keyBy('slug');

        return collect($quantities)->map(function ($quantity, $key) use ($books, $persistedLines) {
            [$slug, $variantId] = array_pad(explode('~', (string) $key, 2), 2, null);
            $book = $books->get($slug);
            if (! $book) {
                return null;
            }

            $variant = $variantId === null
                ? $book['variants']->first()
                : $book['variants']->first(fn ($variant) => (string) $variant->variant_id === $variantId);
            if (! $variant) {
                return null;
            }

            $line = $persistedLines?->get($key);
            $book['price'] = (float) $variant->sale_price;
            $quantity = max(1, min(20, (int) $quantity));

            return [
                'key' => $key,
                'cartItemId' => $line?->cart_item_id,
                'cartPrice' => (float) ($line?->unit_price ?? $variant->sale_price),
                'book' => $book,
                'variant' => $variant,
                'quantity' => $quantity,
                'lineTotal' => $quantity * $book['price'],
            ];
        })->filter()->values();
    }

    public function login()
    {
        return view('storefront.login');
    }

    public function register()
    {
        return view('storefront.register');
    }
}

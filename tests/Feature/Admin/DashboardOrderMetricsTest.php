<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('groups completed order revenue by date and counts all order statuses', function () {
    $this->travelTo(now()->setDate(2026, 11, 3)->setTime(12, 0));
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);
    $customer = User::factory()->create();

    foreach ([
        ['completed', '2026-11-03 09:00:00', 120_000, 115_000],
        ['completed', '2026-10-30 09:00:00', 65_000, 80_000],
        ['pending', '2026-11-03 09:00:00', 90_000, 105_000],
        ['canceled', '2026-11-02 09:00:00', 90_000, 105_000],
    ] as [$status, $orderedAt, $subtotal, $total]) {
        DB::table('orders')->insert([
            'order_code' => (string) Str::ulid(),
            'customer_id' => $customer->getKey(),
            'shipping_address' => 'BookVerse',
            'ordered_at' => $orderedAt,
            'subtotal' => $subtotal,
            'shipping' => 15_000,
            'discount' => $subtotal + 15_000 - $total,
            'total' => $total,
            'status' => $status,
        ]);
    }

    $response = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    $metrics = $response->viewData('dashboardData')['orderMetrics'];

    expect($metrics['monthRevenue'])->toBe(115_000)
        ->and($metrics['statusCounts'])->toEqual(['completed' => 2, 'pending' => 1, 'canceled' => 1])
        ->and($metrics['revenue']['week'][2])->toBe(['label' => '30/10', 'total' => 80_000, 'books' => 65_000])
        ->and($metrics['revenue']['week'][5])->toBe(['label' => '02/11', 'total' => 0, 'books' => 0])
        ->and($metrics['revenue']['month'][5]['total'])->toBe(195_000)
        ->and($metrics['revenue']['year'][11])->toBe(['label' => '11/2026', 'total' => 115_000, 'books' => 120_000]);

    $download = $this->get(route('admin.dashboard.export'))
        ->assertOk()
        ->assertDownload('bookverse-bao-cao.xlsx')
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $contents = $download->streamedContent();
    $zipHeader = unpack('Vsignature/vversion', $contents);

    expect($zipHeader)->toBe(['signature' => 0x04034B50, 'version' => 20]);

    $temporaryFile = tempnam(sys_get_temp_dir(), 'report-test-');
    $archivePath = $temporaryFile.'.zip';
    try {
        file_put_contents($archivePath, $contents);
        $archive = new PharData($archivePath);
        $sheet = simplexml_load_string($archive['xl/worksheets/sheet1.xml']->getContent());

        expect((string) $sheet->sheetData->row[1]->c[1]['r'])->toBe('B2')
            ->and((string) $sheet->sheetData->row[1]->c[1]->v)->toBe('115000')
            ->and((string) $sheet->sheetData->row[2]->c[1]->v)->toBe('4');
    } finally {
        unset($archive);
        Phar::unlinkArchive($archivePath);
        unlink($temporaryFile);
    }
});

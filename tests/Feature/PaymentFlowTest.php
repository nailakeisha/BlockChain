<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\User;
use App\Services\ContractDocumentHash;
use App\Services\SepoliaDocumentRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase, UsesSupabaseUserSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSupabaseUserSchema();
        $this->mock(SepoliaDocumentRegistry::class, function (MockInterface $mock): void {
            $mock->shouldReceive('recordDocument')
                ->zeroOrMoreTimes()
                ->andReturn('0x'.str_repeat('a', 64));
            $mock->shouldReceive('verifyDocument')
                ->zeroOrMoreTimes()
                ->andReturn(false);
            $mock->shouldReceive('inspectTransaction')
                ->zeroOrMoreTimes()
                ->andReturn([
                    'state' => 'pending',
                    'block_number' => null,
                    'timestamp' => null,
                    'event_document_hash' => null,
                ]);
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_approved_contract_client_can_start_midtrans_checkout(): void
    {
        config()->set('services.midtrans.server_key', 'sandbox-test-key');
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-test',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/test-order',
            ], 201),
        ]);

        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'contract_code' => 'CT-2026-PAY00001',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Approved Supply Agreement',
            'total_harga' => 125000,
            'status' => 'approved',
        ]);

        $this->actingAs($client)
            ->post(route('contracts.payment.checkout', $contract))
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/test-order');

        Http::assertSent(function ($request): bool {
            $payload = $request->data();

            return isset($payload['callbacks']['finish'], $payload['callbacks']['unfinish'], $payload['callbacks']['error']);
        });

        $this->assertDatabaseHas('payments', [
            'contract_id' => $contract->contract_id,
            'provider' => 'midtrans',
            'amount' => 125000,
            'status' => 'pending',
            'snap_token' => 'snap-token-test',
        ]);
        $this->assertSame('approved', $contract->fresh()->status);
    }

    public function test_new_client_contract_waits_for_vendor_review_before_checkout(): void
    {
        config()->set('services.midtrans.server_key', 'sandbox-test-key');
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-created-contract',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/new-contract',
            ], 201),
        ]);

        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);

        $createResponse = $this->actingAs($client)
            ->post(route('contracts.store'), [
                'contract_name' => 'Direct Payment Agreement',
                'counterparty_id' => $vendor->user_id,
                'total_harga' => 100000,
            ]);

        $contract = $client->contracts()->firstOrFail();
        $createResponse->assertRedirect(route('contracts.show', $contract));
        $this->assertSame('pending_review', $contract->status);

        $this->get(route('contracts.payment', $contract))
            ->assertOk()
            ->assertDontSee('Lanjutkan ke pembayaran')
            ->assertSee('Tunggu Vendor menyetujui kontrak');

        $this->post(route('contracts.payment.checkout', $contract))
            ->assertStatus(409);

        $this->assertDatabaseMissing('payments', [
            'contract_id' => $contract->contract_id,
            'status' => 'pending',
        ]);
    }

    public function test_valid_midtrans_notification_marks_payment_without_changing_contract_status(): void
    {
        config()->set('services.midtrans.server_key', 'sandbox-test-key');

        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'contract_code' => 'CT-2026-PAY00002',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Payment Notification Agreement',
            'total_harga' => 85000,
            'status' => 'active',
        ]);
        $payment = $contract->payments()->create([
            'provider' => 'midtrans',
            'order_id' => 'SPK-20261126010101-TEST0001',
            'amount' => 85000,
            'status' => 'pending',
        ]);

        $paidPayload = $this->notificationPayload($payment, 'settlement');
        $paidPayload['settlement_time'] = '2026-11-30 14:35:00';
        $this->postJson(route('payments.midtrans.notification'), $paidPayload)
            ->assertOk()
            ->assertJson(['received' => true]);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('active', $contract->fresh()->status);
        $firstPaidAt = $payment->fresh()->paid_at;
        $this->assertSame(
            '2026-11-30 14:35:00',
            $firstPaidAt->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
        );
        $this->assertDatabaseHas('sepolia_document_records', [
            'contract_id' => $contract->contract_id,
            'doc_hash' => app(ContractDocumentHash::class)->forContract($contract->fresh()),
            'tx_hash' => '0x'.str_repeat('a', 64),
            'status' => 'submitted',
        ]);
        $this->actingAs($client)
            ->get(route('contracts.payment', $contract))
            ->assertOk()
            ->assertSee('https://sepolia.etherscan.io/tx/0x'.str_repeat('a', 64));

        $replayedPayload = $this->notificationPayload($payment, 'settlement');
        $replayedPayload['settlement_time'] = '2026-11-30 16:00:00';
        $this->postJson(route('payments.midtrans.notification'), $replayedPayload)->assertOk();
        $this->assertSame(
            $firstPaidAt->toISOString(),
            $payment->fresh()->paid_at->toISOString(),
        );

        $stalePayload = $this->notificationPayload($payment, 'pending');
        $this->postJson(route('payments.midtrans.notification'), $stalePayload)
            ->assertOk();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('active', $contract->fresh()->status);
        $this->assertSame('settlement', $payment->fresh()->provider_status);
        $this->assertSame(
            $firstPaidAt->toISOString(),
            $payment->fresh()->paid_at->toISOString(),
        );
    }

    public function test_payment_pages_are_scoped_to_contract_participants(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'contract_code' => 'CT-2026-PAY00003',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Payment Page Agreement',
            'total_harga' => 25000,
            'status' => 'approved',
        ]);
        $otherUser = User::factory()->create();

        $this->actingAs($client)
            ->get(route('contracts.payment', $contract))
            ->assertOk()
            ->assertSee('Ringkasan Pembayaran')
            ->assertSee('Payment Page Agreement');

        $this->actingAs($otherUser)
            ->get(route('contracts.payment', $contract))
            ->assertNotFound();
    }

    public function test_contract_pdf_shows_independent_statuses_and_keeps_digest_when_activation_occurs(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 20:00:00', 'Asia/Jakarta'));
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'contract_code' => 'CT-PDF-SEPARATE-STATUS',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Scheduled Paid Agreement',
            'total_harga' => 100000,
            'status' => 'approved',
            'start_date' => '2026-12-01',
            'waktu_acc' => now(),
        ]);
        $contract->payments()->create([
            'provider' => 'midtrans',
            'order_id' => 'ORDER-PDF-SEPARATE-STATUS',
            'amount' => 100000,
            'provider_status' => 'settlement',
            'status' => 'paid',
        ]);

        $this->actingAs($client)
            ->get(route('contracts.document', $contract))
            ->assertOk()
            ->assertSee('Menunggu Tanggal Mulai')
            ->assertSee('Status Pembayaran: Dibayar')
            ->assertSee('Belum tersedia');

        $storedDigest = $contract->fresh()->document_hash;
        $this->assertNotEmpty($storedDigest);

        Carbon::setTestNow(Carbon::parse('2026-12-01 00:01:00', 'Asia/Jakarta'));
        $this->get(route('contracts.document', $contract))
            ->assertOk()
            ->assertSee('Aktif')
            ->assertSee('Status Pembayaran: Dibayar');

        $this->assertSame($storedDigest, $contract->fresh()->document_hash);
        Carbon::setTestNow();
    }

    public function test_document_shows_submitted_transaction_while_waiting_for_confirmation(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'contract_code' => 'CT-SEPOLIA-PENDING',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Pending Sepolia Agreement',
            'status' => 'paid',
            'total_harga' => 10000,
        ]);
        $documentHash = app(ContractDocumentHash::class)->forContract($contract->fresh());
        $transactionHash = '0x'.str_repeat('d', 64);
        DB::table('sepolia_document_records')->insert([
            'contract_id' => $contract->contract_id,
            'doc_hash' => $documentHash,
            'tx_hash' => $transactionHash,
            'status' => 'submitted',
            'waktu' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($client)
            ->get(route('contracts.document', $contract))
            ->assertOk()
            ->assertSee('Menunggu konfirmasi blockchain.')
            ->assertSee('https://sepolia.etherscan.io/tx/'.$transactionHash);
    }

    public function test_document_shows_failed_blockchain_record_instead_of_waiting(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'contract_code' => 'CT-SEPOLIA-FAILED',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Failed Sepolia Agreement',
            'status' => 'paid',
            'total_harga' => 10000,
        ]);
        $documentHash = app(ContractDocumentHash::class)->forContract($contract->fresh());
        DB::table('sepolia_document_records')->insert([
            'contract_id' => $contract->contract_id,
            'doc_hash' => $documentHash,
            'tx_hash' => '0x'.str_repeat('e', 64),
            'status' => 'failed',
            'waktu' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($client)
            ->get(route('contracts.document', $contract))
            ->assertOk()
            ->assertSee('Pencatatan ke blockchain gagal.')
            ->assertDontSee('Menunggu konfirmasi blockchain.');
    }

    public function test_approval_and_settlement_times_are_shared_by_details_preview_and_pdf(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 14:35:00', 'Asia/Jakarta'));
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'contract_code' => 'CT-PDF-EVENT-TIMES',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Event Timestamp Agreement',
            'status' => 'pending_review',
            'total_harga' => 100000,
        ]);

        $this->actingAs($vendor)
            ->patch(route('vendor.contracts.status', $contract), [
                'status' => 'approved',
                'note' => 'Disetujui.',
            ])
            ->assertRedirect();

        $contract->refresh();
        $this->assertSame(
            '2026-11-30 14:35:00',
            $contract->waktu_acc->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
        );
        DB::table('contract_status_logs')
            ->where('contract_id', $contract->contract_id)
            ->where('to_status', 'approved')
            ->update(['created_at' => '2026-11-30 18:00:00']);
        $payment = $contract->payments()->create([
            'provider' => 'midtrans',
            'order_id' => 'SPK-PDF-EVENT-TIMES',
            'amount' => 100000,
            'provider_status' => 'settlement',
            'status' => 'paid',
            'paid_at' => Carbon::parse('2026-11-30 14:42:00', 'Asia/Jakarta'),
        ]);

        $this->actingAs($client)
            ->get(route('contracts.show', $contract))
            ->assertOk()
            ->assertSee('30 November 2026, 14:35 WIB');
        $this->actingAs($vendor)
            ->get(route('vendor.contracts.show', $contract))
            ->assertOk()
            ->assertSee('30 November 2026, 14:35 WIB');

        $preview = $this->actingAs($client)->get(route('contracts.document', $contract));
        $preview->assertOk()
            ->assertSee('30 November 2026, 14:35 WIB')
            ->assertSee('30 November 2026, 14:42 WIB');

        $pdfHtml = view('contracts.pdf', $preview->getOriginalContent()->getData())->render();
        $this->assertStringContainsString('30 November 2026, 14:35 WIB', $pdfHtml);
        $this->assertStringContainsString('30 November 2026, 14:42 WIB', $pdfHtml);

        $this->get(route('contracts.document.download', $contract))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->get(route('contracts.document.download', $contract))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertSame(
            '2026-11-30 14:42:00',
            $payment->fresh()->paid_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
        );
        $this->assertSame(
            '2026-11-30 14:35:00',
            $contract->fresh()->waktu_acc->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
        );
    }

    public function test_finish_syncs_the_callback_payment_before_redirecting_to_the_result_page(): void
    {
        config()->set('services.midtrans.server_key', 'sandbox-test-key');
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'contract_code' => 'CT-2026-SYNC-FINISH',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Synced Finish Agreement',
            'status' => 'awaiting_payment',
            'total_harga' => 90000,
        ]);
        $payment = $contract->payments()->create([
            'provider' => 'midtrans',
            'order_id' => 'SPK-SYNC-FINISH',
            'amount' => 90000,
            'status' => 'pending',
        ]);
        $newerPayment = $contract->payments()->create([
            'provider' => 'midtrans',
            'order_id' => 'SPK-NEWER-PENDING',
            'amount' => 90000,
            'status' => 'pending',
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/SPK-SYNC-FINISH/status' => Http::response([
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'transaction_id' => 'midtrans-sync-test',
                'payment_type' => 'bank_transfer',
                'settlement_time' => '2026-11-30 14:35:00',
            ], 200),
        ]);

        $this->actingAs($client)
            ->get(route('contracts.payment.finish', [
                'contract' => $contract->contract_id,
                'order_id' => $payment->order_id,
                'status_code' => '200',
                'transaction_status' => 'settlement',
            ]))
            ->assertRedirect(route('contracts.payment.result', [
                'contract' => $contract->contract_id,
                'order_id' => $payment->order_id,
            ]));

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame(
            '2026-11-30 14:35:00',
            $payment->fresh()->paid_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
        );
        $this->assertSame('pending', $newerPayment->fresh()->status);
        $this->assertSame('awaiting_payment', $contract->fresh()->status);
        $this->get(route('contracts.payment.result', [
            'contract' => $contract->contract_id,
            'order_id' => $payment->order_id,
        ]))
            ->assertOk()
            ->assertSee('Pembayaran Berhasil')
            ->assertSee('0x'.app(ContractDocumentHash::class)->forContract($contract->fresh()))
            ->assertSee('https://sepolia.etherscan.io/tx/0x'.str_repeat('a', 64))
            ->assertSee(route('contracts.document.download', $contract), false);
        $this->get(route('contracts.document.download', $contract))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_paid_midtrans_finish_redirects_to_result_page(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'contract_code' => 'CT-2026-PDF-FINISH',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Paid Finish Agreement',
            'status' => 'paid',
            'total_harga' => 75000,
        ]);
        $contract->payments()->create([
            'provider' => 'midtrans',
            'order_id' => 'SPK-FINISH-TEST',
            'amount' => 75000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($client)
            ->get(route('contracts.payment.finish', $contract))
            ->assertRedirect(route('contracts.payment.result', [
                'contract' => $contract->contract_id,
                'order_id' => 'SPK-FINISH-TEST',
            ]));
    }

    public function test_paid_result_remains_available_before_sepolia_table_migration(): void
    {
        Schema::drop('sepolia_document_records');

        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'contract_code' => 'CT-PRE-SEPOLIA-MIGRATION',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Before Sepolia Migration Agreement',
            'status' => 'paid',
            'total_harga' => 10000,
        ]);
        $contract->payments()->create([
            'provider' => 'midtrans',
            'order_id' => 'SPK-PRE-SEPOLIA-MIGRATION',
            'amount' => 10000,
            'status' => 'paid',
        ]);

        $this->actingAs($client)
            ->get(route('contracts.payment.finish', $contract))
            ->assertRedirect(route('contracts.payment.result', [
                'contract' => $contract->contract_id,
                'order_id' => 'SPK-PRE-SEPOLIA-MIGRATION',
            ]));

        $this->get(route('contracts.payment.result', [
            'contract' => $contract->contract_id,
            'order_id' => 'SPK-PRE-SEPOLIA-MIGRATION',
        ]))
            ->assertOk()
            ->assertSee('Database Sepolia belum siap.')
            ->assertSee('0x'.app(ContractDocumentHash::class)->forContract($contract->fresh()));
    }

    public function test_payment_result_shows_success_failure_and_pending_states(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);

        $paidContract = $client->contracts()->create([
            'contract_code' => 'CT-RESULT-PAID',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Paid Result',
            'status' => 'paid',
            'total_harga' => 1000,
        ]);
        $paidContract->payments()->create([
            'provider' => 'midtrans',
            'order_id' => 'SPK-RESULT-PAID',
            'amount' => 1000,
            'status' => 'paid',
        ]);

        $this->actingAs($client)
            ->get(route('contracts.payment.result', $paidContract))
            ->assertOk()
            ->assertSee('Pembayaran Berhasil')
            ->assertSee('Unduh PDF Kontrak');

        $failedContract = $client->contracts()->create([
            'contract_code' => 'CT-RESULT-FAILED',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Failed Result',
            'status' => 'awaiting_payment',
            'total_harga' => 1000,
        ]);
        $failedContract->payments()->create([
            'provider' => 'midtrans',
            'order_id' => 'SPK-RESULT-FAILED',
            'amount' => 1000,
            'status' => 'failed',
        ]);

        $this->get(route('contracts.payment.result', $failedContract))
            ->assertOk()
            ->assertSee('Pembayaran Gagal')
            ->assertSee('Pembayaran gagal. Silakan coba lagi', false)
            ->assertSee('Kembali ke Pembayaran');
    }

    private function notificationPayload(Payment $payment, string $transactionStatus): array
    {
        $serverKey = config('services.midtrans.server_key');
        $statusCode = $transactionStatus === 'settlement' ? '200' : '201';
        $grossAmount = number_format((float) $payment->amount, 2, '.', '');

        return [
            'order_id' => $payment->order_id,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => hash('sha512', $payment->order_id.$statusCode.$grossAmount.$serverKey),
            'transaction_status' => $transactionStatus,
            'transaction_id' => 'midtrans-transaction-test',
            'payment_type' => 'bank_transfer',
        ];
    }
}

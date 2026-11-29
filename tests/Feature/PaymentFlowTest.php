<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\User;
use App\Services\ContractDocumentHash;
use App\Services\SepoliaDocumentRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        });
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
        $this->assertSame('awaiting_payment', $contract->fresh()->status);
    }

    public function test_new_client_contract_flows_to_payment_and_checkout_without_vendor_review(): void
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
        $createResponse->assertRedirect(route('contracts.payment', $contract));
        $this->assertSame('awaiting_payment', $contract->status);

        $this->get(route('contracts.payment', $contract))
            ->assertOk()
            ->assertSee('Lanjutkan ke pembayaran');

        $this->post(route('contracts.payment.checkout', $contract))
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/new-contract');

        $this->assertDatabaseHas('payments', [
            'contract_id' => $contract->contract_id,
            'status' => 'pending',
        ]);
    }

    public function test_valid_midtrans_notification_marks_payment_and_contract_paid_and_ignores_stale_pending_event(): void
    {
        config()->set('services.midtrans.server_key', 'sandbox-test-key');

        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'contract_code' => 'CT-2026-PAY00002',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Payment Notification Agreement',
            'total_harga' => 85000,
            'status' => 'awaiting_payment',
        ]);
        $payment = $contract->payments()->create([
            'provider' => 'midtrans',
            'order_id' => 'SPK-20261126010101-TEST0001',
            'amount' => 85000,
            'status' => 'pending',
        ]);

        $paidPayload = $this->notificationPayload($payment, 'settlement');
        $this->postJson(route('payments.midtrans.notification'), $paidPayload)
            ->assertOk()
            ->assertJson(['received' => true]);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $contract->fresh()->status);
        $this->assertNotNull($payment->fresh()->paid_at);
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

        $stalePayload = $this->notificationPayload($payment, 'pending');
        $this->postJson(route('payments.midtrans.notification'), $stalePayload)
            ->assertOk();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $contract->fresh()->status);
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
            ->assertSee('Transaksi sudah dikirim ke Sepolia; menunggu konfirmasi jaringan atau verifikasi digest.')
            ->assertSee('https://sepolia.etherscan.io/tx/'.$transactionHash);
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
        $this->assertSame('pending', $newerPayment->fresh()->status);
        $this->assertSame('paid', $contract->fresh()->status);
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

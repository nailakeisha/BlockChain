<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase, UsesSupabaseUserSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSupabaseUserSchema();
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

        $this->assertDatabaseHas('payments', [
            'contract_id' => $contract->contract_id,
            'provider' => 'midtrans',
            'amount' => 125000,
            'status' => 'pending',
            'snap_token' => 'snap-token-test',
        ]);
        $this->assertSame('awaiting_payment', $contract->fresh()->status);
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
            ->assertSee('Payment Summary')
            ->assertSee('Payment Page Agreement');

        $this->actingAs($otherUser)
            ->get(route('contracts.payment', $contract))
            ->assertNotFound();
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

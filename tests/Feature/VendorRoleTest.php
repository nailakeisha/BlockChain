<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorRoleTest extends TestCase
{
    use RefreshDatabase, UsesSupabaseUserSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSupabaseUserSchema();
    }

    public function test_vendor_dashboard_contracts_payments_and_settings_are_vendor_scoped(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $vendor = User::factory()->create(['role' => 'vendor', 'business_name' => 'Toko Vendor']);
        $otherVendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'vendor_id' => $vendor->user_id,
            'contract_code' => 'CT-VENDOR-001',
            'contract_name' => 'Kontrak Vendor',
            'status' => 'pending_review',
            'total_harga' => 150000,
            'items' => [['name' => 'Kopi', 'quantity' => 2, 'unit' => 'kg', 'unit_price' => 75000, 'subtotal' => 150000]],
        ]);
        $otherContract = $client->contracts()->create([
            'vendor_id' => $otherVendor->user_id,
            'contract_code' => 'CT-VENDOR-002',
            'contract_name' => 'Kontrak Vendor Lain',
            'status' => 'pending_review',
            'total_harga' => 50000,
        ]);

        $this->actingAs($vendor);
        $this->get(route('vendor.dashboard'))->assertOk()->assertSee('Kontrak Vendor')->assertDontSee('Kontrak Vendor Lain');
        $this->get(route('vendor.contracts'))->assertOk()->assertSee('Kontrak Vendor')->assertDontSee('Kontrak Vendor Lain');
        $this->get(route('vendor.contracts.show', $contract))->assertOk()->assertSee('Kopi');
        $this->get(route('vendor.contracts.show', $otherContract))->assertNotFound();
        $this->get(route('vendor.payments'))->assertOk();
        $this->get(route('vendor.settings'))->assertOk()->assertSee('Pengaturan Toko');
    }

    public function test_client_cannot_access_vendor_routes_and_vendor_cannot_access_client_routes(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($client)->get(route('vendor.dashboard'))->assertForbidden();
        $this->actingAs($vendor)->get(route('contracts.index'))->assertForbidden();
        $this->actingAs($vendor)->get(route('payments.index'))->assertForbidden();
    }

    public function test_vendor_can_only_make_allowed_review_transition(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'vendor_id' => $vendor->user_id,
            'contract_code' => 'CT-REVIEW-001',
            'contract_name' => 'Kontrak Revisi',
            'status' => 'pending_review',
            'total_harga' => 100000,
        ]);

        $this->actingAs($vendor)
            ->patch(route('vendor.contracts.status', $contract), [
                'status' => 'revision',
                'note' => 'Perbaiki jadwal pengiriman.',
            ])
            ->assertRedirect();

        $this->assertSame('revision', $contract->fresh()->status);
    }

    public function test_vendor_approval_is_shared_by_detail_and_document_preview(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'vendor_id' => $vendor->user_id,
            'contract_code' => 'CT-APPROVED-PDF',
            'contract_name' => 'Approved PDF Agreement',
            'status' => 'pending_review',
            'total_harga' => 100000,
        ]);

        $this->actingAs($vendor)
            ->patch(route('vendor.contracts.status', $contract), [
                'status' => 'approved',
                'note' => 'Disetujui untuk dilanjutkan.',
            ])
            ->assertRedirect();

        $contract->refresh();
        $this->assertSame('approved', $contract->status);
        $this->assertNotNull($contract->waktu_acc);
        $this->assertDatabaseHas('contract_status_logs', [
            'contract_id' => $contract->contract_id,
            'to_status' => 'approved',
        ]);

        $this->actingAs($client)
            ->get(route('contracts.document', $contract))
            ->assertOk()
            ->assertSee('Disetujui')
            ->assertDontSee('Menunggu Persetujuan');

        $this->actingAs($vendor)
            ->get(route('vendor.contracts.show', $contract))
            ->assertOk()
            ->assertSee('Disetujui');
    }

    public function test_vendor_rejection_is_shared_by_detail_and_document_preview(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'vendor_id' => $vendor->user_id,
            'contract_code' => 'CT-REJECTED-PDF',
            'contract_name' => 'Rejected PDF Agreement',
            'status' => 'pending_review',
            'total_harga' => 100000,
        ]);

        $this->actingAs($vendor)
            ->patch(route('vendor.contracts.status', $contract), [
                'status' => 'rejected',
                'note' => 'Tidak sesuai ketentuan.',
            ])
            ->assertRedirect();

        $this->actingAs($client)
            ->get(route('contracts.document', $contract))
            ->assertOk()
            ->assertSee('Ditolak')
            ->assertDontSee('Menunggu Persetujuan');
    }

    public function test_pending_vendor_decision_is_shown_before_review(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'vendor_id' => $vendor->user_id,
            'contract_code' => 'CT-PENDING-PDF',
            'contract_name' => 'Pending PDF Agreement',
            'status' => 'pending_review',
            'total_harga' => 100000,
        ]);

        $this->actingAs($client)
            ->get(route('contracts.document', $contract))
            ->assertOk()
            ->assertSee('Menunggu Persetujuan');
    }

}

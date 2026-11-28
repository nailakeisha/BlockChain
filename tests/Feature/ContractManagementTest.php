<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContractManagementTest extends TestCase
{
    use RefreshDatabase, UsesSupabaseUserSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSupabaseUserSchema();
    }

    public function test_dashboard_and_contract_management_are_separate_database_backed_pages(): void
    {
        $user = User::factory()->create();
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'business_name' => 'Northwind Supplies',
        ]);
        $contract = $user->contracts()->create([
            'contract_code' => 'CT-2026-TEST0001',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Office Supply Agreement',
            'status' => 'active',
            'total_harga' => 1250000,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);
        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Active Contracts')
            ->assertSee('Office Supply Agreement');

        $this->get(route('contracts.index'))
            ->assertOk()
            ->assertSee('All Contracts')
            ->assertSee('Northwind Supplies');

        $this->assertNotSame(route('dashboard'), route('contracts.index'));
        $this->assertSame(1, $user->contracts()->count());
        $this->assertSame('CT-2026-TEST0001', $contract->contract_code);
    }

    public function test_contracts_are_scoped_to_the_authenticated_user(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $owner->contracts()->create([
            'contract_code' => 'CT-2026-OWNER001',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Private Agreement',
            'total_harga' => 500,
        ]);

        $this->actingAs($otherUser)
            ->get(route('contracts.show', $contract))
            ->assertNotFound();
    }

    public function test_vendor_contracts_are_scoped_by_vendor_id(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Vendor Agreement',
            'total_harga' => 500,
        ]);

        $this->actingAs($vendor)
            ->get(route('contracts.show', $contract))
            ->assertForbidden();

        $this->assertSame(1, $vendor->contracts()->count());
    }

    public function test_admins_do_not_receive_client_or_vendor_contract_scope(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('contracts.index'))
            ->assertForbidden();

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_a_user_can_create_search_and_update_the_status_of_a_contract(): void
    {
        $user = User::factory()->create();
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'business_name' => 'Kopi Senja',
        ]);
        $this->actingAs($user);

        $this->post(route('contracts.store'), [
            'contract_name' => 'Coffee Supply Agreement',
            'counterparty_id' => $vendor->user_id,
            'total_harga' => 950000,
            'start_date' => '2026-02-01',
            'end_date' => '2027-02-01',
            'description' => 'Quarterly supply agreement.',
        ])->assertRedirect(route('contracts.payment', $user->contracts()->latest('contract_id')->first()));

        $contract = $user->contracts()->firstOrFail();
        $this->assertSame('awaiting_payment', $contract->status);
        $this->get(route('contracts.index', ['q' => 'Kopi', 'status' => 'awaiting_payment']))
            ->assertOk()
            ->assertSee('Coffee Supply Agreement');

        $reviewContract = $vendor->contracts()->create([
            'contract_code' => 'CT-2026-REVIEW-DRAFT',
            'client_id' => $user->user_id,
            'contract_name' => 'Reviewable Draft Agreement',
            'status' => 'draft',
            'total_harga' => 950000,
        ]);
        $this->actingAs($vendor)
            ->patch(route('contracts.status', $reviewContract), ['status' => 'approved'])
            ->assertRedirect();

        $this->assertDatabaseHas('contracts', [
            'contract_id' => $reviewContract->contract_id,
            'client_id' => $user->user_id,
            'vendor_id' => $vendor->user_id,
            'status' => 'approved',
        ]);

        $this->assertInstanceOf(Contract::class, $user->contracts()->first());
    }

    public function test_contract_form_saves_line_items_and_calculates_the_total(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($client)
            ->post(route('contracts.store'), [
                'contract_name' => 'Coffee Beans Supply',
                'counterparty_id' => $vendor->user_id,
                'items' => [
                    ['name' => 'Arabica beans', 'unit' => 'kg', 'quantity' => '12', 'unit_price' => '25000'],
                    ['name' => 'Robusta beans', 'unit' => 'kg', 'quantity' => '4', 'unit_price' => '15000'],
                    ['name' => '', 'unit' => '', 'quantity' => '', 'unit_price' => ''],
                ],
            ])
            ->assertRedirect(route('contracts.payment', $client->contracts()->latest('contract_id')->first()));

        $contract = $client->contracts()->firstOrFail();

        $this->assertEquals(360000.00, (float) $contract->getRawOriginal('total_harga'));
        $this->assertCount(2, $contract->items);
        $this->assertEquals(300000.0, $contract->items[0]['subtotal']);
        $this->assertEquals(60000.0, $contract->items[1]['subtotal']);
    }

    public function test_client_can_save_a_contract_as_a_draft_without_starting_payment(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($client)
            ->get(route('contracts.create'))
            ->assertOk()
            ->assertSee('Create and Continue to Payment')
            ->assertDontSee('Contract Summary')
            ->assertDontSee('Need help with contract terms?');

        $response = $this->actingAs($client)
            ->post(route('contracts.store'), [
                'contract_name' => 'Draft Supply Agreement',
                'counterparty_id' => $vendor->user_id,
                'total_harga' => 50000,
                'intent' => 'draft',
            ]);

        $contract = $client->contracts()->firstOrFail();

        $response->assertRedirect(route('contracts.show', $contract));
        $this->assertSame('draft', $contract->status);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_participant_can_preview_contract_document_but_other_users_cannot(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'contract_code' => 'CT-2026-DOC00001',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Printed Agreement',
            'total_harga' => 2500,
            'description' => 'Supply of office materials.',
        ]);

        $this->actingAs($client)
            ->get(route('contracts.document', $contract))
            ->assertOk()
            ->assertSee('Printed Agreement')
            ->assertSee('Supply of office materials.')
            ->assertSee('Cetak / Simpan PDF')
            ->assertSee('SHA-256 digest dari data kontrak')
            ->assertSee('bukan tanda tangan digital')
            ->assertDontSee('sepolia.etherscan.io/tx');

        $this->actingAs(User::factory()->create())
            ->get(route('contracts.document', $contract))
            ->assertNotFound();
    }

    public function test_client_cannot_change_contract_status(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'contract_code' => 'CT-2026-CLIENT-STATUS',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Status Protected Agreement',
            'status' => 'draft',
            'total_harga' => 50000,
        ]);

        $this->actingAs($client)
            ->patch(route('contracts.status', $contract), ['status' => 'approved'])
            ->assertForbidden();

        $this->assertSame('draft', $contract->fresh()->status);
    }

    public function test_paid_contract_document_can_be_downloaded_as_pdf(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'contract_code' => 'CT-2026-PDF00001',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Paid PDF Agreement',
            'status' => 'paid',
            'total_harga' => 125000,
            'items' => [['name' => 'Coffee', 'unit' => 'kg', 'quantity' => 5, 'unit_price' => 25000, 'subtotal' => 125000]],
        ]);

        $this->actingAs($client)
            ->get(route('contracts.document.download', $contract))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertSee('%PDF', false);
    }

    public function test_contract_list_is_paginated(): void
    {
        $user = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);

        foreach (range(1, 11) as $number) {
            $user->contracts()->create([
                'contract_code' => 'CT-2026-PAGE'.str_pad((string) $number, 4, '0', STR_PAD_LEFT),
                'vendor_id' => $vendor->user_id,
                'contract_name' => 'Agreement '.$number,
                'total_harga' => $number * 100,
            ]);
        }

        $this->actingAs($user)
            ->get(route('contracts.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Showing 11')
            ->assertSee('of 11')
            ->assertSee('Agreement 1');
    }
}

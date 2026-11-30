<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\User;
use App\Services\ContractDocumentHash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ContractManagementTest extends TestCase
{
    use RefreshDatabase, UsesSupabaseUserSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSupabaseUserSchema();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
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
            ->assertSee('Kontrak Aktif')
            ->assertSee('Office Supply Agreement');

        $this->get(route('contracts.index'))
            ->assertOk()
            ->assertSee('Semua Kontrak')
            ->assertSee('Northwind Supplies');

        $this->assertNotSame(route('dashboard'), route('contracts.index'));
        $this->assertSame(1, $user->contracts()->count());
        $this->assertSame('CT-2026-TEST0001', $contract->contract_code);
    }

    public function test_client_can_open_contract_details_from_the_contract_list_for_different_statuses(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 10:00:00', 'Asia/Jakarta'));
        $client = User::factory()->create(['business_name' => 'Klien Uji']);
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'business_name' => 'Vendor Uji',
        ]);
        $contracts = collect([
            ['pending_review', null],
            ['approved', '2026-12-01'],
            ['active', '2026-11-30'],
            ['rejected', '2026-11-29'],
        ])->map(function (array $case, int $index) use ($client, $vendor): Contract {
            return $client->contracts()->create([
                'contract_code' => 'CT-DETAIL-'.str_pad((string) $index, 4, '0', STR_PAD_LEFT),
                'vendor_id' => $vendor->user_id,
                'contract_name' => 'Kontrak Detail '.$index,
                'total_harga' => 100000,
                'status' => $case[0],
                'start_date' => $case[1],
            ]);
        });
        $contracts[1]->payments()->create([
            'provider' => 'midtrans',
            'order_id' => 'ORDER-DETAIL-PENDING',
            'amount' => 100000,
            'status' => 'pending',
        ]);
        $contracts[2]->payments()->create([
            'provider' => 'midtrans',
            'order_id' => 'ORDER-DETAIL-PAID',
            'amount' => 100000,
            'status' => 'paid',
        ]);

        $this->actingAs($client);
        $listResponse = $this->get(route('contracts.index'))->assertOk();

        foreach ($contracts as $contract) {
            $listResponse->assertSee(route('contracts.show', $contract), false);

            $detailResponse = $this->get(route('contracts.show', $contract))
                ->assertOk()
                ->assertSee($contract->contract_name)
                ->assertSee('Vendor Uji')
                ->assertSee('Status Pembayaran')
                ->assertDontSee('WIB@endif')
                ->assertSee(route('contracts.document', $contract), false);

            $detailResponse->assertSee(
                \App\Support\StatusPresenter::label($contract->fresh()->display_status),
            );
        }

        $this->get(route('contracts.show', $contracts[0]))
            ->assertOk()
            ->assertSee('Belum Dibayar')
            ->assertSee('Menunggu Persetujuan');
        $this->get(route('contracts.show', $contracts[1]))
            ->assertOk()
            ->assertSee('Menunggu Pembayaran')
            ->assertSee('Menunggu Tanggal Mulai');
        $this->get(route('contracts.show', $contracts[2]))
            ->assertOk()
            ->assertSee('Dibayar')
            ->assertSee('Aktif');
        $this->get(route('contracts.show', $contracts[3]))
            ->assertOk()
            ->assertSee('Ditolak');
    }

    public function test_dashboard_vendor_top_section_has_separate_name_and_contract_count(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'business_name' => 'Bisnis Vendor',
        ]);

        foreach (range(1, 14) as $number) {
            $client->contracts()->create([
                'contract_code' => 'CT-TOP-VENDOR-'.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                'vendor_id' => $vendor->user_id,
                'contract_name' => 'Kontrak '.$number,
                'total_harga' => 10000,
            ]);
        }

        $this->actingAs($client)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Vendor Teratas')
            ->assertDontSee('Vendors Teratas')
            ->assertSee('<strong>Bisnis Vendor</strong>', false)
            ->assertSee('<small>14 Kontrak</small>', false)
            ->assertSee('class="vendor-copy"', false);
    }

    public function test_contract_and_vendor_searches_ignore_letter_case(): void
    {
        $client = User::factory()->create(['business_name' => 'PT Maju Bersama']);
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'business_name' => 'PT Maju Bersama',
        ]);
        $contract = $client->contracts()->create([
            'contract_code' => 'CT-CASE-SEARCH',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Pengadaan Barang',
            'status' => 'pending_review',
            'total_harga' => 25000,
        ]);

        $this->actingAs($client)
            ->get(route('contracts.index', ['q' => 'mAjU bErSaMa']))
            ->assertOk()
            ->assertSee($contract->contract_name);

        $this->actingAs($vendor)
            ->get(route('vendor.contracts', ['q' => 'pT mAjU']))
            ->assertOk()
            ->assertSee($contract->contract_name);

        $this->actingAs($client)
            ->get(route('vendors.index', ['q' => 'MAJU BERSAMA']))
            ->assertOk()
            ->assertSee('PT Maju Bersama');
    }

    public function test_vendor_approval_activates_or_schedules_by_start_date_independently_of_payment(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 10:00:00', 'Asia/Jakarta'));
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $cases = [
            ['today', '2026-11-30', 'active', 'active'],
            ['tomorrow', '2026-12-01', 'approved', 'scheduled'],
            ['future', '2026-12-05', 'approved', 'scheduled'],
            ['past', '2026-11-28', 'active', 'active'],
        ];

        foreach ($cases as [$code, $startDate, $expectedStatus, $expectedDisplayStatus]) {
            $contract = $client->contracts()->create([
                'contract_code' => 'CT-START-'.$code,
                'vendor_id' => $vendor->user_id,
                'contract_name' => 'Tanggal Mulai '.$code,
                'status' => 'pending_review',
                'start_date' => $startDate,
                'total_harga' => 100000,
            ]);

            if ($code === 'tomorrow') {
                $contract->payments()->create([
                    'provider' => 'midtrans',
                    'order_id' => 'ORDER-START-TOMORROW',
                    'amount' => 100000,
                    'status' => 'paid',
                ]);
            }

            $this->actingAs($vendor)
                ->patch(route('vendor.contracts.status', $contract), ['status' => 'approved'])
                ->assertRedirect();

            $this->assertSame($expectedStatus, $contract->fresh()->status);
            $this->assertSame($expectedDisplayStatus, $contract->fresh()->display_status);
            $this->assertNotNull($contract->fresh()->waktu_acc);
        }

        $futureContract = $client->contracts()->where('contract_code', 'CT-START-tomorrow')->firstOrFail();
        $this->assertSame('paid', $futureContract->payments()->firstOrFail()->status);
        $this->assertSame('approved', $futureContract->fresh()->status);
        $this->assertSame('scheduled', $futureContract->fresh()->display_status);
        $this->assertDatabaseHas('contract_status_logs', [
            'contract_id' => $futureContract->contract_id,
            'from_status' => 'pending_review',
            'to_status' => 'approved',
            'changed_by' => $vendor->user_id,
        ]);
    }

    public function test_scheduled_contracts_activate_once_and_rejected_contracts_stay_rejected(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $future = $client->contracts()->create([
            'contract_code' => 'CT-SCHEDULED-ACTIVATE',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Scheduled Agreement',
            'status' => 'approved',
            'start_date' => '2026-12-01',
            'total_harga' => 100000,
        ]);
        $rejected = $client->contracts()->create([
            'contract_code' => 'CT-REJECTED-NO-ACTIVATE',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Rejected Agreement',
            'status' => 'rejected',
            'start_date' => '2026-11-29',
            'total_harga' => 100000,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-01 00:05:00', 'Asia/Jakarta'));
        $activation = app(\App\Services\ContractActivationService::class);

        $this->assertSame(1, $activation->synchronizeAll());
        $this->assertSame('active', $future->fresh()->status);
        $this->assertSame('rejected', $rejected->fresh()->status);
        $this->assertSame(0, $activation->synchronizeAll());
        $this->assertDatabaseCount('contract_status_logs', 1);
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

    public function test_existing_admin_accounts_do_not_receive_client_or_vendor_contract_scope(): void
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
        ])->assertRedirect(route('contracts.show', $user->contracts()->latest('contract_id')->first()));

        $contract = $user->contracts()->firstOrFail();
        $this->assertSame('pending_review', $contract->status);
        $this->get(route('contracts.index', ['q' => 'Kopi', 'status' => 'pending_review']))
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
        $this->assertDatabaseHas('contract_status_logs', [
            'contract_id' => $reviewContract->contract_id,
            'from_status' => 'draft',
            'to_status' => 'approved',
            'changed_by' => $vendor->user_id,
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
            ->assertRedirect(route('contracts.show', $client->contracts()->latest('contract_id')->first()));

        $contract = $client->contracts()->firstOrFail();

        $this->assertEquals(360000.00, (float) $contract->getRawOriginal('total_harga'));
        $this->assertCount(2, $contract->items);
        $this->assertEquals(300000.0, $contract->items[0]['subtotal']);
        $this->assertEquals(60000.0, $contract->items[1]['subtotal']);
    }

    public function test_client_can_submit_contract_with_supported_payment_scheme(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($client)
            ->post(route('contracts.store'), [
                'contract_name' => 'Installment Supply Agreement',
                'counterparty_id' => $vendor->user_id,
                'total_harga' => 500000,
                'payment_scheme' => 'installment',
            ])
            ->assertRedirect();

        $contract = $client->contracts()->firstOrFail();
        $this->assertSame('pending_review', $contract->status);
        $this->assertSame('installment', $contract->payment_scheme);
    }

    public function test_contract_rejects_unsupported_payment_scheme(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($client)
            ->post(route('contracts.store'), [
                'contract_name' => 'Invalid Payment Scheme Agreement',
                'counterparty_id' => $vendor->user_id,
                'total_harga' => 500000,
                'payment_scheme' => 'down_payment',
            ])
            ->assertSessionHasErrors('payment_scheme');

        $this->assertSame(0, $client->contracts()->count());
    }

    public function test_client_can_save_a_contract_as_a_draft_without_starting_payment(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($client)
            ->get(route('contracts.create'))
            ->assertOk()
            ->assertSee('Ajukan Kontrak')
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
            ->assertSee('Hash SHA-256 dari data kontrak')
            ->assertSee('bukan tanda tangan digital')
            ->assertDontSee('sepolia.etherscan.io/tx');

        $this->actingAs(User::factory()->create())
            ->get(route('contracts.document', $contract))
            ->assertNotFound();
    }

    public function test_paid_contract_digest_is_persisted_and_never_recomputed(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'contract_code' => 'CT-2026-HASH0001',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Digest Snapshot Agreement',
            'total_harga' => 10000,
            'status' => 'paid',
        ]);
        $hasher = app(ContractDocumentHash::class);

        $digest = $hasher->freeze($contract);
        $contract->update(['contract_name' => 'Changed after payment']);

        $this->assertSame($digest, $contract->fresh()->document_hash);
        $this->assertSame($digest, $hasher->forContract($contract->fresh()));
    }

    public function test_contract_with_a_digest_cannot_be_edited_through_the_frontend_or_backend(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'contract_code' => 'CT-2026-LOCKED',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Locked Agreement',
            'total_harga' => 10000,
            'status' => 'paid',
        ]);
        $digest = app(ContractDocumentHash::class)->freeze($contract);
        $this->assertNotEmpty($digest);

        $this->actingAs($client)
            ->get(route('contracts.edit', $contract))
            ->assertStatus(409);

        $this->actingAs($client)
            ->put(route('contracts.update', $contract), [
                'contract_name' => 'Manipulated Agreement',
                'counterparty_id' => $vendor->user_id,
                'total_harga' => 20000,
            ])
            ->assertStatus(409);

        $this->assertSame('Locked Agreement', $contract->fresh()->contract_name);
    }

    public function test_vendor_approval_locks_contract_immediately_for_both_participants(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 12:00:00', 'Asia/Jakarta'));
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'contract_code' => 'CT-APPROVAL-LOCK',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Editable Before Approval',
            'status' => 'pending_review',
            'total_harga' => 10000,
            'start_date' => '2026-11-30',
        ]);

        $this->actingAs($client)
            ->get(route('contracts.edit', $contract))
            ->assertOk();
        $this->put(route('contracts.update', $contract), [
            'contract_name' => 'Updated Before Approval',
            'counterparty_id' => $vendor->user_id,
            'total_harga' => 12000,
        ])->assertRedirect(route('contracts.show', $contract));
        $this->assertSame('Updated Before Approval', $contract->fresh()->contract_name);

        $this->actingAs($vendor)
            ->patch(route('vendor.contracts.status', $contract), [
                'status' => 'approved',
                'note' => 'Disetujui.',
            ])
            ->assertRedirect();

        $contract->refresh();
        $this->assertSame('active', $contract->status);
        $this->assertNull($contract->document_hash);
        $this->assertDatabaseCount('payments', 0);

        $this->actingAs($client)
            ->get(route('contracts.show', $contract))
            ->assertOk()
            ->assertSee('Vendor telah menyetujui kontrak ini')
            ->assertDontSee(route('contracts.edit', $contract), false);
        $this->get(route('contracts.edit', $contract))->assertStatus(409);
        $this->put(route('contracts.update', $contract), [
            'contract_name' => 'Manipulated After Approval',
            'counterparty_id' => $vendor->user_id,
            'total_harga' => 20000,
        ])->assertStatus(409);
        $this->assertSame('Updated Before Approval', $contract->fresh()->contract_name);

        $this->actingAs($vendor)
            ->get(route('vendor.contracts.show', $contract))
            ->assertOk()
            ->assertSee('Vendor telah menyetujui kontrak ini');
        $this->put(route('contracts.update', $contract), [
            'contract_name' => 'Vendor Attempted Change',
            'counterparty_id' => $client->user_id,
            'total_harga' => 30000,
        ])->assertForbidden();
        $this->assertSame('Updated Before Approval', $contract->fresh()->contract_name);
        $this->assertDatabaseMissing('sepolia_document_records', [
            'contract_id' => $contract->contract_id,
        ]);
    }

    public function test_contract_digest_sorts_keys_inside_item_lists(): void
    {
        $left = new Contract([
            'client_id' => 1,
            'vendor_id' => 2,
            'contract_name' => 'Canonical Agreement',
            'items' => [[
                'name' => 'Produk',
                'metadata' => ['z' => 'akhir', 'a' => 'awal'],
            ]],
        ]);
        $right = new Contract([
            'client_id' => 1,
            'vendor_id' => 2,
            'contract_name' => 'Canonical Agreement',
            'items' => [[
                'metadata' => ['a' => 'awal', 'z' => 'akhir'],
                'name' => 'Produk',
            ]],
        ]);

        $hasher = app(ContractDocumentHash::class);
        $snapshot = $hasher->canonicalSnapshot($left);
        $this->assertSame($snapshot, $hasher->canonicalSnapshot($right));

        $changed = clone $left;
        $changed->contract_name = 'Updated Agreement';
        $this->assertSame(['contract_name'], $hasher->changedFields($changed, $snapshot));
    }

    public function test_contract_digest_reuses_a_hash_from_an_existing_blockchain_record(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create(['role' => 'vendor']);
        $contract = $client->contracts()->create([
            'contract_code' => 'CT-2026-LEGACYHASH',
            'vendor_id' => $vendor->user_id,
            'contract_name' => 'Existing Blockchain Agreement',
            'total_harga' => 10000,
            'status' => 'paid',
        ]);
        $legacyHash = str_repeat('a', 64);
        DB::table('sepolia_document_records')->insert([
            'contract_id' => $contract->contract_id,
            'doc_hash' => $legacyHash,
            'tx_hash' => '0x'.str_repeat('b', 64),
            'waktu' => now(),
        ]);

        $this->assertSame($legacyHash, app(ContractDocumentHash::class)->freeze($contract));
        $this->assertSame($legacyHash, $contract->fresh()->document_hash);
        $this->assertNull($contract->fresh()->document_snapshot);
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
            ->assertSee('Menampilkan 11–11 dari 11 kontrak')
            ->assertSee('Agreement 1');
    }
}

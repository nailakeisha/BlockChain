<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoVendorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorDirectoryTest extends TestCase
{
    use RefreshDatabase, UsesSupabaseUserSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSupabaseUserSchema();
    }

    public function test_vendor_directory_requires_authentication(): void
    {
        $this->get(route('vendors.index'))
            ->assertRedirect(route('login'));
    }

    public function test_directory_lists_vendors_and_filters_by_search_and_category(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'user_name' => 'Dewi Santoso',
            'business_name' => 'Northwind Supplies',
            'business_category' => 'Office Supplies',
            'business_address' => 'Jakarta',
            'verification_status' => 'verified',
        ]);
        User::factory()->create([
            'role' => 'vendor',
            'user_name' => 'Budi Pratama',
            'business_name' => 'Bumi Foods',
            'business_category' => 'Food',
            'business_address' => 'Bandung',
        ]);
        User::factory()->create([
            'role' => 'client',
            'user_name' => 'Client Account',
            'business_name' => 'Client Business',
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('vendors.index'))
            ->assertOk()
            ->assertSee('Northwind Supplies')
            ->assertSee('Bumi Foods')
            ->assertSee('Office Supplies')
            ->assertDontSee('Client Business')
            ->assertDontSee($vendor->user_email)
            ->assertDontSee('Terverifikasi')
            ->assertDontSee('Menunggu Verifikasi')
            ->assertDontSee('Belum Terverifikasi')
            ->assertDontSee('Ditolak');

        $this->get(route('vendors.index', ['q' => 'Jakarta', 'category' => 'Office Supplies']))
            ->assertOk()
            ->assertSee('Northwind Supplies')
            ->assertDontSee('Bumi Foods')
            ->assertDontSee('Terverifikasi');
    }

    public function test_directory_shows_an_empty_state_when_no_vendors_match(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('vendors.index', ['q' => 'no matching vendor']))
            ->assertOk()
            ->assertSee('Tidak ada vendor yang sesuai dengan filter')
            ->assertSee('Hapus Filter');
    }

    public function test_demo_vendor_seeder_adds_two_local_vendor_choices(): void
    {
        $this->seed(DemoVendorSeeder::class);

        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseHas('users', [
            'user_email' => 'vendor.demo1@example.test',
            'business_name' => 'Kopi Nusantara Supply',
            'role' => 'vendor',
        ]);
        $this->assertDatabaseHas('users', [
            'user_email' => 'vendor.demo2@example.test',
            'business_name' => 'Bumi Kemasan Indonesia',
            'role' => 'vendor',
        ]);
    }

    public function test_client_can_choose_a_vendor_and_start_a_contract_with_that_vendor_selected(): void
    {
        $client = User::factory()->create();
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'business_name' => 'Northwind Supplies',
        ]);
        $this->actingAs($client);

        $this->get(route('vendors.index'))
            ->assertOk()
            ->assertSee('Pilih Vendor')
            ->assertSee(route('contracts.create', ['vendor_id' => $vendor->user_id]));

        $this->get(route('contracts.create', ['vendor_id' => $vendor->user_id]))
            ->assertOk()
            ->assertSee('Northwind Supplies')
            ->assertSee('<option value="'.$vendor->user_id.'" selected>', false);

        $this->get(route('contracts.create', ['vendor_id' => $client->user_id]))
            ->assertOk()
            ->assertDontSee('<option value="'.$client->user_id.'" selected>', false);
    }
}

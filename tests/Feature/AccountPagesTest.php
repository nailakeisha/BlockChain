<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountPagesTest extends TestCase
{
    use RefreshDatabase, UsesSupabaseUserSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSupabaseUserSchema();
    }

    public function test_account_pages_require_authentication(): void
    {
        foreach ([
            route('profile.show'),
            route('profile.edit'),
            route('business.profile'),
            route('business.profile.edit'),
            route('verification.show'),
            route('settings.index'),
        ] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_authenticated_user_can_open_all_account_pages_with_the_existing_navigation(): void
    {
        $this->actingAs(User::factory()->create(['user_name' => 'Ayu Pratama']));

        $this->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Profil Pengguna')
            ->assertSee('Profil Bisnis')
            ->assertSee('href="'.route('settings.index').'"', false)
            ->assertSee('Lihat Profil Bisnis')
            ->assertDontSee('class="account-breadcrumb"', false)
            ->assertDontSee('Create New Contract');

        $this->get(route('business.profile'))
            ->assertOk()
            ->assertSee('Informasi Entitas Bisnis')
            ->assertSee('Verification')
            ->assertSee('My Contracts');

        $this->get(route('business.profile.edit'))
            ->assertOk()
            ->assertSee('Edit Profil Bisnis')
            ->assertSee('Nomor Induk Berusaha (NIB)');

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Edit Profil Pengguna')
            ->assertSee('user_email');

        $this->get(route('verification.show'))
            ->assertOk()
            ->assertSee('Verifikasi Identitas Bisnis')
            ->assertSee('Kirim untuk Pemeriksaan')
            ->assertDontSee('Status verifikasi bisnis');

        $this->get(route('settings.index'))
            ->assertOk()
            ->assertDontSee('class="settings-section-nav"', false)
            ->assertDontSee('Keamanan Akun')
            ->assertDontSee('name="current_password"', false)
            ->assertSee('Simpan Preferensi')
            ->assertSee('Preferensi disimpan di browser ini');
    }

    public function test_user_can_update_their_name_and_login_email(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'user_name' => 'Ayu Sari',
                'user_email' => 'ayu.sari@example.test',
            ])
            ->assertRedirect(route('profile.show'));

        $this->assertDatabaseHas('users', [
            'user_id' => $user->user_id,
            'user_name' => 'Ayu Sari',
            'user_email' => 'ayu.sari@example.test',
        ]);
    }

    public function test_business_profile_update_saves_fields_and_document_without_changing_database_schema(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('business.profile.update'), [
                'business_name' => 'Kopi Senja Baru',
                'business_category' => 'Food and Beverage',
                'nib' => '1234567890123',
                'business_address' => 'Jl. Merdeka No. 10, Jakarta',
                'nib_document' => UploadedFile::fake()->create('nib.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('business.profile'));

        $user->refresh();
        $this->assertSame('Kopi Senja Baru', $user->business_name);
        $this->assertSame('pending', $user->verification_status);
        Storage::disk('local')->assertExists($user->nib_document);
    }

    public function test_changing_verified_business_details_returns_status_to_pending(): void
    {
        $user = User::factory()->create([
            'verification_status' => 'verified',
            'business_name' => 'Original Business',
            'business_category' => 'Retail',
            'nib' => '9876543210123',
            'business_address' => 'Jl. Merdeka No. 1, Jakarta',
        ]);

        $this->actingAs($user)
            ->put(route('business.profile.update'), [
                'business_name' => 'Updated Business',
                'business_category' => $user->business_category,
                'nib' => $user->nib,
                'business_address' => $user->business_address,
            ])
            ->assertRedirect(route('business.profile'))
            ->assertSessionHas('success', 'Profil diperbarui. Perubahan data legal memerlukan verifikasi ulang.');

        $this->assertSame('pending', $user->fresh()->verification_status);
    }

    public function test_verification_submission_stores_document_and_keeps_status_unapproved(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['verification_status' => 'pending']);

        $this->actingAs($user)
            ->post(route('verification.submit'), [
                'nib_document' => UploadedFile::fake()->create('updated-nib.pdf', 100, 'application/pdf'),
                'verification_declaration' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('pending', $user->verification_status);
        Storage::disk('local')->assertExists($user->nib_document);
    }

    public function test_verified_business_cannot_submit_verification_again(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['verification_status' => 'verified']);

        $this->actingAs($user)
            ->post(route('verification.submit'), [
                'nib_document' => UploadedFile::fake()->create('updated-nib.pdf', 100, 'application/pdf'),
                'verification_declaration' => '1',
            ])
            ->assertStatus(409);

        $this->assertNull($user->fresh()->nib_document);
    }
}

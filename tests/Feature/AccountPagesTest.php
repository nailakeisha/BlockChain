<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSee('Lihat Profil Usaha')
            ->assertDontSee('class="account-breadcrumb"', false)
            ->assertDontSee('Create New Contract');

        $this->get(route('business.profile'))
            ->assertOk()
            ->assertSee('Informasi Entitas Bisnis')
            ->assertSee('Kontrak Saya');

        $this->get(route('business.profile.edit'))
            ->assertOk()
            ->assertSee('Ubah Profil Usaha')
            ->assertDontSee('Nomor Induk Berusaha')
            ->assertDontSee('Dokumen NIB');

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Ubah Profil Pengguna')
            ->assertSee('user_email');

        $this->get(route('settings.index'))
            ->assertOk()
            ->assertDontSee('class="settings-section-nav"', false)
            ->assertDontSee('Keamanan Akun')
            ->assertDontSee('name="current_password"', false)
            ->assertSee('Simpan Preferensi')
            ->assertSee('Preferensi disimpan di browser ini')
            ->assertDontSee('Preferensi Notifikasi')
            ->assertDontSee('notify_contracts');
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

    public function test_business_profile_update_saves_basic_fields_without_changing_database_schema(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('business.profile.update'), [
                'business_name' => 'Kopi Senja Baru',
                'business_category' => 'Food and Beverage',
                'business_address' => 'Jl. Merdeka No. 10, Jakarta',
            ])
            ->assertRedirect(route('business.profile'));

        $user->refresh();
        $this->assertSame('Kopi Senja Baru', $user->business_name);
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase, UsesSupabaseUserSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSupabaseUserSchema();
    }

    public function test_guests_are_redirected_to_login_from_dashboard(): void
    {
        $this->get('/dashboard')
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_users_are_redirected_from_login_and_register_to_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('login'))->assertRedirect(route('dashboard'));
        $this->get(route('register'))->assertRedirect(route('dashboard'));
    }

    public function test_contract_management_still_requires_sign_in(): void
    {
        $this->get(route('contracts.index'))->assertRedirect(route('login'));
    }

    public function test_authenticated_header_uses_a_profile_avatar_instead_of_a_sign_out_button(): void
    {
        $this->actingAs(User::factory()->create(['user_name' => 'Ayu Pratama']))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('class="profile-avatar"', false)
            ->assertSee('aria-label="Keluar"', false)
            ->assertDontSee('Create New Contract')
            ->assertSee('Riwayat Pembayaran')
            ->assertSee('Verifikasi')
            ->assertDontSee('Sign out');
    }

    public function test_registration_form_places_password_confirmation_immediately_after_password(): void
    {
        $html = $this->get(route('register'))->assertOk()->getContent();
        $passwordPosition = strpos($html, 'name="password"');
        $confirmationPosition = strpos($html, 'name="password_confirmation"');
        $businessNamePosition = strpos($html, 'name="business_name"');

        $this->assertNotFalse($passwordPosition);
        $this->assertNotFalse($confirmationPosition);
        $this->assertNotFalse($businessNamePosition);
        $this->assertLessThan($confirmationPosition, $passwordPosition);
        $this->assertLessThan($businessNamePosition, $confirmationPosition);
    }

    public function test_login_and_registration_forms_offer_the_supported_roles(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('name="role"', false)
            ->assertSee('value="client"', false)
            ->assertSee('value="vendor"', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="role"', false)
            ->assertSee('value="client"', false)
            ->assertSee('value="vendor"', false);
    }

    public function test_a_user_can_register_then_sign_in_to_reach_the_dashboard(): void
    {
        Storage::fake('local');

        $this->post(route('register.store'), $this->validRegistrationData())
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Account created successfully. Please sign in.');

        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'user_name' => 'Ayu Pratama',
            'user_email' => 'ayu@example.test',
            'business_name' => 'Kopi Senja',
            'nib' => '1234567890123',
            'business_category' => 'Food and Beverage',
            'role' => 'client',
            'verification_status' => 'pending',
        ]);
        $user = User::where('user_email', 'ayu@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('a-strong-password', $user->password));
        $this->assertNotNull($user->update_at);
        Storage::disk('local')->assertExists($user->nib_document);

        $this->post(route('login.store'), [
            'user_email' => 'ayu@example.test',
            'password' => 'a-strong-password',
            'role' => 'client',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Selamat datang kembali, Ayu Pratama!');
        $this->get(route('business.nib-document'))->assertOk();
    }

    public function test_a_registered_user_can_sign_in(): void
    {
        $user = User::factory()->create(['password' => 'a-strong-password']);

        $this->post(route('login.store'), [
            'user_email' => $user->user_email,
            'password' => 'a-strong-password',
            'role' => $user->role,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_vendor_can_register_and_sign_in_with_the_vendor_role(): void
    {
        Storage::fake('local');
        $data = $this->validRegistrationData(['role' => 'vendor']);

        $this->post(route('register.store'), $data)->assertRedirect(route('login'));
        $user = User::where('user_email', $data['user_email'])->firstOrFail();
        $this->assertSame('vendor', $user->role);

        $this->post(route('login.store'), [
            'user_email' => $data['user_email'],
            'password' => $data['password'],
            'role' => 'vendor',
        ])->assertRedirect(route('vendor.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_rejects_a_role_that_does_not_match_the_account(): void
    {
        $user = User::factory()->create(['role' => 'vendor']);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'user_email' => $user->user_email,
                'password' => 'password',
                'role' => 'client',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('user_email');

        $this->assertGuest();
    }

    public function test_existing_admin_accounts_can_still_sign_in(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->post(route('login.store'), [
            'user_email' => $user->user_email,
            'password' => 'password',
            'role' => 'admin',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_logout_invalidates_authentication_and_redirects_to_login(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_login_rejects_an_incorrect_password(): void
    {
        User::factory()->create([
            'user_email' => 'registered@example.test',
            'password' => 'a-strong-password',
        ]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'user_email' => 'registered@example.test',
                'password' => 'incorrect-password',
                'role' => 'client',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('user_email');

        $this->assertGuest();
    }

    public function test_registration_rejects_an_existing_user_email(): void
    {
        Storage::fake('local');
        $this->post(route('register.store'), $this->validRegistrationData());

        $data = $this->validRegistrationData([
            'nib' => '9876543210123',
        ]);

        $this->from(route('register'))
            ->post(route('register.store'), $data)
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('user_email');
    }

    public function test_registration_validates_password_confirmation_email_nib_and_document(): void
    {
        Storage::fake('local');

        $this->from(route('register'))
            ->post(route('register.store'), $this->validRegistrationData([
                'user_email' => 'not-an-email',
                'role' => 'admin',
                'business_category' => '',
                'password_confirmation' => 'a-different-password',
                'nib' => '12345',
                'nib_document' => UploadedFile::fake()->create('nib.txt', 50, 'text/plain'),
            ]))
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors([
                'user_email',
                'role',
                'business_category',
                'password_confirmation',
                'nib',
                'nib_document',
            ]);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_business_document_is_not_accessible_to_another_user(): void
    {
        Storage::fake('local');
        $this->post(route('register.store'), $this->validRegistrationData());
        $otherUser = User::factory()->create();

        $this->actingAs($otherUser)
            ->get(route('business.nib-document'))
            ->assertNotFound();
    }

    public function test_registration_rejects_a_nib_document_larger_than_five_megabytes(): void
    {
        Storage::fake('local');

        $this->from(route('register'))
            ->post(route('register.store'), $this->validRegistrationData([
                'nib_document' => UploadedFile::fake()->create('nib.pdf', 5121, 'application/pdf'),
            ]))
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('nib_document');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_password_reset_uses_the_laravel_password_broker(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $token = null;

        $this->post(route('password.email'), ['email' => $user->user_email])
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->user_email,
            'password' => 'replacement-password',
            'password_confirmation' => 'replacement-password',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('replacement-password', $user->fresh()->password));
    }

    private function validRegistrationData(array $overrides = []): array
    {
        return array_merge([
            'user_name' => 'Ayu Pratama',
            'user_email' => 'ayu@example.test',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
            'role' => 'client',
            'business_name' => 'Kopi Senja',
            'business_category' => 'Food and Beverage',
            'nib' => '1234567890123',
            'nib_document' => UploadedFile::fake()->create('nib.pdf', 100, 'application/pdf'),
            'business_address' => 'Jl. Merdeka No. 10, Jakarta',
        ], $overrides);
    }
}

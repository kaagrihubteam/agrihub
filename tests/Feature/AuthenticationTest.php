<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\User;
use Database\Seeders\AdminAccountSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_user_account_and_signs_in(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('name="address"', false)
            ->assertSee('name="role"', false)
            ->assertSee('data-register-password-toggle="password"', false)
            ->assertSee('data-register-password-toggle="password_confirmation"', false)
            ->assertSee('Customer / Farmer')
            ->assertSee('Provider');

        $response = $this->post(route('register.submit'), [
            'name' => 'Ari Farmer',
            'username' => 'ari-farmer',
            'email' => 'ARI@example.com',
            'password' => 'fieldwork123',
            'password_confirmation' => 'fieldwork123',
            'address' => 'North Valley',
            'role' => 'user',
        ]);

        $response->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'ari@example.com')->firstOrFail();
        $this->assertModelExists($user);
        $this->assertSame('ari-farmer', $user->username);
        $this->assertSame('user', $user->role);
        $this->assertSame('North Valley', $user->address);
        $this->assertDatabaseHas('locations', ['name' => 'North Valley']);
        $this->assertTrue(Hash::check('fieldwork123', $user->password));
        $this->assertAuthenticatedAs($user);
        $this->assertSame('user', auth()->user()->role);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'user_name' => 'Ari Farmer',
            'role' => 'user',
            'action' => 'register.submit',
            'description' => 'Created account',
        ]);

        $this->get(route('user.dashboard'))
            ->assertOk()
            ->assertDontSee('Hello, Ari Farmer')
            ->assertSee('Explore')
            ->assertSee('Welcome to AgriHub,')
            ->assertSee('Ari Farmer!')
            ->assertSee('Profile/settings')
            ->assertSee(route('equipment.index'))
            ->assertSee('is-active', false);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.users.index', [
                'search' => 'Ari Farmer',
                'role' => 'user',
            ]))
            ->assertOk()
            ->assertSee('Ari Farmer')
            ->assertSee('North Valley');
    }

    public function test_registration_creates_and_redirects_provider_accounts(): void
    {
        $response = $this->post(route('register.submit'), [
            'name' => 'Pia Provider',
            'username' => 'pia-provider',
            'email' => 'pia@example.com',
            'password' => 'fieldwork123',
            'password_confirmation' => 'fieldwork123',
            'role' => 'provider',
        ]);

        $response->assertRedirect(route('provider.dashboard'));

        $provider = User::query()->where('email', 'pia@example.com')->firstOrFail();

        $this->assertSame('provider', $provider->role);
        $this->assertAuthenticatedAs($provider);
    }

    public function test_registration_rejects_missing_or_unsupported_account_types(): void
    {
        $registration = [
            'name' => 'Pia Provider',
            'username' => 'pia-provider',
            'email' => 'pia@example.com',
            'password' => 'fieldwork123',
            'password_confirmation' => 'fieldwork123',
        ];

        $this->from(route('register'))
            ->post(route('register.submit'), $registration)
            ->assertSessionHasErrors('role');

        $this->from(route('register'))
            ->post(route('register.submit'), [...$registration, 'role' => 'admin'])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'pia@example.com']);
    }

    public function test_valid_credentials_sign_in_and_invalid_credentials_are_rejected(): void
    {
        $user = User::factory()->create([
            'username' => 'farmer',
            'email' => 'farmer@example.com',
            'password' => 'fieldwork123',
        ]);

        $this->post(route('login.submit'), [
            'username' => 'FARMER',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();

        $response = $this->post(route('login.submit'), [
            'username' => 'FARMER',
            'password' => 'fieldwork123',
        ]);

        $response->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'role' => 'user',
            'action' => 'login.submit',
            'description' => 'Signed in',
        ]);
    }

    public function test_login_page_renders_person_and_lock_icons_with_password_visibility_control(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-login-password-toggle="password"', false)
            ->assertSee('aria-label="Show password"', false)
            ->assertSee('aria-pressed="false"', false)
            ->assertSee('<circle cx="12" cy="8" r="3.5"></circle>', false)
            ->assertSee('<rect x="4" y="10" width="16" height="11" rx="2"></rect>', false);
    }

    public function test_login_page_displays_required_errors_beside_their_fields(): void
    {
        $this->from(route('login'))
            ->followingRedirects()
            ->post(route('login.submit'), [])
            ->assertOk()
            ->assertSee('This field is required.')
            ->assertSee('username-error', false)
            ->assertSee('password-error', false);
    }

    public function test_login_page_does_not_show_google_sign_in_option(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Or continue with')
            ->assertDontSee('>Google</button>', false);
    }

    public function test_demo_user_and_provider_credentials_sign_in_to_their_dashboards(): void
    {
        $this->seed(DemoAccountsSeeder::class);

        $this->post(route('login.submit'), [
            'username' => 'bonife',
            'password' => 'Bonife123',
        ])->assertRedirect(route('user.dashboard'));

        $this->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('<strong>Operator:</strong> Nestor Flores', false)
            ->assertSee('<strong>Provider:</strong> Gildo', false);

        auth()->logout();

        $this->post(route('login.submit'), [
            'username' => 'gildo',
            'password' => 'Gildo123',
        ])->assertRedirect(route('provider.dashboard'));

        $this->get(route('provider.dashboard'))
            ->assertOk()
            ->assertSee('Provider Dashboard');
    }

    public function test_demo_bookings_show_reference_operators_and_provider_after_reseeding(): void
    {
        $this->seed(DemoAccountsSeeder::class);
        $this->seed(DemoAccountsSeeder::class);

        $customer = User::query()->where('username', 'bonife')->firstOrFail();
        $demoCustomerIds = User::query()->where('username', 'bonife')->pluck('id');
        $equipmentIds = Equipment::query()
            ->whereIn('name', ['Corn Planter', 'Grain Dryer', 'Rotary Tiller'])
            ->pluck('id');

        $this->actingAs($customer)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('<strong>Operator:</strong> Nestor Flores', false)
            ->assertSee('<strong>Provider:</strong> Gildo', false)
            ->assertSee('<strong>Operator:</strong> Lito Garcia', false)
            ->assertSee('<strong>Provider:</strong> Gildo', false)
            ->assertSee('<strong>Operator:</strong> Miguel Santos', false)
            ->assertSee('<strong>Provider:</strong> Gildo', false);

        $this->assertSame(
            3,
            Booking::query()
                ->whereIn('user_id', $demoCustomerIds)
                ->whereIn('equipment_id', $equipmentIds)
                ->count(),
        );
    }

    public function test_dashboard_shortcut_redirects_providers_to_the_provider_dashboard(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);

        $this->actingAs($provider)
            ->get(route('dashboard'))
            ->assertRedirect(route('provider.dashboard'));
    }

    public function test_admin_sign_in_and_dashboard_shortcut_redirect_to_the_admin_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post(route('login.submit'), [
            'username' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('dashboard'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_account_seeder_creates_one_admin_account_and_allows_login(): void
    {
        config([
            'agrihub.admin_email' => 'admin@agrihub.local',
            'agrihub.admin_username' => 'agrihubadmin',
            'agrihub.admin_password' => 'AgrihubAdmin123',
        ]);

        $this->seed(AdminAccountSeeder::class);
        $this->seed(AdminAccountSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->assertSame(1, User::query()->where('role', 'admin')->count());
        $this->assertSame('agrihubadmin', $admin->username);
        $this->assertSame('admin@agrihub.local', $admin->email);
        $this->assertTrue(Hash::check((string) config('agrihub.admin_password'), $admin->password));

        $this->post(route('login.submit'), [
            'username' => 'agrihubadmin',
            'password' => config('agrihub.admin_password'),
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_account_seeder_reuses_an_existing_admin_instead_of_creating_a_duplicate(): void
    {
        config([
            'agrihub.admin_email' => 'admin@agrihub.local',
            'agrihub.admin_username' => 'agrihubadmin',
            'agrihub.admin_password' => 'AgrihubAdmin123',
        ]);

        User::factory()->create([
            'username' => 'previous-admin',
            'email' => 'previous-admin@example.com',
            'role' => 'admin',
        ]);

        $this->seed(AdminAccountSeeder::class);

        $this->assertSame(1, User::query()->where('role', 'admin')->count());
        $this->assertDatabaseHas('users', [
            'username' => 'agrihubadmin',
            'email' => 'admin@agrihub.local',
            'role' => 'admin',
        ]);
    }

    public function test_database_seeder_can_run_repeatedly_without_duplicating_default_users(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::query()->where('email', 'test@example.com')->count());
        $this->assertSame(1, User::query()->where('role', 'admin')->count());
    }

    public function test_user_dashboard_requires_authentication_and_provider_dashboard_rejects_users(): void
    {
        $this->get(route('user.dashboard'))
            ->assertRedirect(route('login'));

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('provider.dashboard'))
            ->assertForbidden();
    }

    public function test_password_reset_request_is_generic_and_sends_a_reset_notification(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $status = 'If an account exists for that email, a password reset link has been sent.';

        $this->post(route('password.email'), [
            'email' => $user->email,
        ])->assertRedirect()
            ->assertSessionHas('status', $status);

        $this->post(route('password.email'), [
            'email' => 'unknown@example.com',
        ])->assertRedirect()
            ->assertSessionHas('status', $status);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_valid_reset_token_updates_password_and_allows_login(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'newfieldwork123',
            'password_confirmation' => 'newfieldwork123',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Your password has been reset. You can now sign in.');
        $this->assertTrue(Hash::check('newfieldwork123', $user->fresh()->password));

        $this->post(route('login.submit'), [
            'username' => $user->email,
            'password' => 'newfieldwork123',
        ])->assertRedirect(route('user.dashboard'));
    }

    public function test_logout_invalidates_the_authenticated_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}

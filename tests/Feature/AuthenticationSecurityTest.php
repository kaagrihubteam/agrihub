<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationSecurityTest extends TestCase
{
    use RefreshDatabase;

    public static function dashboardRoutes(): array
    {
        return [
            'customer dashboard' => ['user', 'user.dashboard'],
            'provider dashboard' => ['provider', 'provider.dashboard'],
            'admin dashboard' => ['admin', 'admin.dashboard'],
        ];
    }

    public static function mismatchedDashboardRoles(): array
    {
        return [
            'customer cannot access provider dashboard' => ['user', 'provider.dashboard'],
            'customer cannot access admin dashboard' => ['user', 'admin.dashboard'],
            'provider cannot access customer dashboard' => ['provider', 'user.dashboard'],
            'provider cannot access admin dashboard' => ['provider', 'admin.dashboard'],
            'admin cannot access customer dashboard' => ['admin', 'user.dashboard'],
            'admin cannot access provider dashboard' => ['admin', 'provider.dashboard'],
        ];
    }

    public static function logoutRoles(): array
    {
        return [
            'customer' => ['user', 'user.dashboard'],
            'provider' => ['provider', 'provider.dashboard'],
            'admin' => ['admin', 'admin.dashboard'],
        ];
    }

    #[DataProvider('dashboardRoutes')]
    public function test_guests_are_redirected_to_login_from_each_dashboard(string $role, string $routeName): void
    {
        $this->get(route($routeName))
            ->assertRedirect(route('login'));
    }

    #[DataProvider('mismatchedDashboardRoles')]
    public function test_users_cannot_access_dashboards_for_other_roles(string $role, string $routeName): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)
            ->get(route($routeName))
            ->assertForbidden();
    }

    #[DataProvider('dashboardRoutes')]
    public function test_authorized_dashboards_are_not_cached_by_the_browser(string $role, string $routeName): void
    {
        $user = User::factory()->create(['role' => $role]);

        $response = $this->actingAs($user)->get(route($routeName));

        $response->assertOk()
            ->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private')
            ->assertHeader('Pragma', 'no-cache')
            ->assertHeader('Expires', '0');
    }

    public function test_successful_login_regenerates_the_session_identifier(): void
    {
        $user = User::factory()->create([
            'username' => 'secure-farmer',
            'password' => 'fieldwork123',
        ]);
        $this->get(route('login'));
        $previousSessionId = session()->getId();

        $this->post(route('login.submit'), [
            'username' => 'secure-farmer',
            'password' => 'fieldwork123',
        ])->assertRedirect(route('user.dashboard'));

        $this->assertNotSame($previousSessionId, session()->getId());
    }

    public function test_admin_login_redirects_to_admin_dashboard_from_an_intended_user_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->get(route('user.dashboard'))
            ->assertRedirect(route('login'));

        $this->post(route('login.submit'), [
            'username' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_login_post_without_a_valid_csrf_token_is_rejected_with_419(): void
    {
        $this->app['env'] = 'local';
        $this->withMiddleware();

        $this->post(route('login.submit'), [
            'username' => 'csrf-test-user',
            'password' => 'fieldwork123',
        ])->assertStatus(419);
    }

    #[DataProvider('logoutRoles')]
    public function test_logout_shows_a_one_request_success_message_and_invalidates_the_session(
        string $role,
        string $dashboardRoute
    ): void {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user)
            ->get(route($dashboardRoute))
            ->assertOk()
            ->assertSee('Confirm Logout')
            ->assertSee('Cancel')
            ->assertSee('data-open-modal="logout-confirmation"', false)
            ->assertDontSee('aria-label="Close logout confirmation"', false);
        $previousSessionId = session()->getId();
        $previousSessionToken = session()->token();

        $this->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('logout_success', 'You have successfully logged out.');

        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'role' => $role,
            'action' => 'logout',
            'description' => 'Signed out',
        ]);
        $this->assertNotSame($previousSessionId, session()->getId());
        $this->assertNotSame($previousSessionToken, session()->token());

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('You have successfully logged out.')
            ->assertSee('class="alert alert-success"', false);
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('You have successfully logged out.');

        $this->get(route('user.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_guest_logout_does_not_show_the_success_message(): void
    {
        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('You have successfully logged out.');
    }

    public function test_repeated_failed_login_attempts_are_rate_limited(): void
    {
        User::factory()->create(['username' => 'rate-limited-farmer']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.submit'), [
                'username' => 'rate-limited-farmer',
                'password' => 'incorrect-password',
            ])->assertSessionHasErrors('username');
        }

        $this->post(route('login.submit'), [
            'username' => 'rate-limited-farmer',
            'password' => 'incorrect-password',
        ])->assertTooManyRequests();
    }
}

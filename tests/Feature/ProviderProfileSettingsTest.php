<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProviderProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_provider_profile_shows_owned_equipment_and_active_booking_counts(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $otherProvider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $otherEquipment = Equipment::factory()->for($otherProvider, 'provider')->create();

        foreach (['pending', 'confirmed', 'declined', 'completed'] as $status) {
            Booking::factory()->for($equipment)->for($customer, 'customer')->create(['status' => $status]);
        }

        Booking::factory()->for($otherEquipment)->for($customer, 'customer')->create(['status' => 'pending']);

        $this->actingAs($provider)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Personal Information')
            ->assertSee('Account Security')
            ->assertSee('App Preferences')
            ->assertSee('Farm & Equipment Details')
            ->assertSee('Listed Machinery Equipment')
            ->assertSee('Active Bookings')
            ->assertSee('<strong>1</strong>', false)
            ->assertSee('<strong>2</strong>', false)
            ->assertSee(route('provider.equipment.index'))
            ->assertSee(route('bookings.index'))
            ->assertSee(route('messages.index'));
    }

    public function test_customer_profile_shows_settings_and_support_without_provider_equipment_management(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'name' => 'Customer',
            'email' => 'customer@agrihub.local',
        ]);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('<title>Profile &amp; Settings | AgriHub</title>', false)
            ->assertSee('<h1>Profile &amp; Settings</h1>', false)
            ->assertDontSee('class="profile-sections settings-page"', false)
            ->assertSee('class="settings-page"', false)
            ->assertSee('id="personal-information" open', false)
            ->assertSee('Personal Information')
            ->assertSee('Customer')
            ->assertSee('customer@agrihub.local')
            ->assertDontSee('Edit name')
            ->assertDontSee('Edit email address')
            ->assertDontSee('id="profile-name"', false)
            ->assertDontSee('id="profile-email"', false)
            ->assertSee('Contact Number')
            ->assertSee('Address / Location')
            ->assertSee('id="account-security" open', false)
            ->assertSee('Account Security')
            ->assertSee('Current Password')
            ->assertSee('New Password')
            ->assertSee('Confirm Password')
            ->assertSee('Update Password')
            ->assertSee('App Preferences')
            ->assertSee('Notifications')
            ->assertSee('English')
            ->assertSee('Filipino')
            ->assertSee('Save Preferences')
            ->assertSee('Support')
            ->assertSee(route('bookings.index'))
            ->assertSee(route('messages.index'))
            ->assertDontSee('Farm & Equipment Details')
            ->assertDontSee('Manage Equipment');
    }

    public function test_user_can_update_personal_information(): void
    {
        $user = User::factory()->create([
            'role' => 'provider',
            'name' => 'Provider User',
            'email' => 'provider@example.com',
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Changed Name',
                'email' => 'changed@example.com',
                'contact_number' => '+63 912 345 6789',
                'address' => 'San Francisco, Agusan del Sur',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Profile updated.');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Provider User',
            'email' => 'provider@example.com',
            'contact_number' => '+63 912 345 6789',
            'address' => 'San Francisco, Agusan del Sur',
        ]);
    }

    public function test_user_can_save_notification_and_language_preferences(): void
    {
        $user = User::factory()->create(['role' => 'provider']);

        $this->actingAs($user)
            ->patch(route('profile.preferences.update'), [
                'notifications_enabled' => '0',
                'preferred_language' => 'fil',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Preferences saved.');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'notifications_enabled' => false,
            'preferred_language' => 'fil',
        ]);
    }

    public function test_user_cannot_save_an_unsupported_language_preference(): void
    {
        $user = User::factory()->create(['role' => 'provider']);

        $this->actingAs($user)
            ->patch(route('profile.preferences.update'), [
                'notifications_enabled' => '1',
                'preferred_language' => 'unsupported',
            ])
            ->assertSessionHasErrors('preferred_language');

        $this->assertSame('en', $user->fresh()->preferred_language);
    }

    public function test_user_can_change_password_with_their_current_password(): void
    {
        $user = User::factory()->create(['role' => 'provider']);

        $this->actingAs($user)
            ->patch(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'newsecurepassword',
                'password_confirmation' => 'newsecurepassword',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Password updated.');

        $this->assertTrue(password_verify('newsecurepassword', $user->fresh()->password));
    }

    public function test_user_cannot_change_password_with_an_incorrect_current_password(): void
    {
        $user = User::factory()->create(['role' => 'provider']);
        $originalPasswordHash = $user->password;

        $this->actingAs($user)
            ->patch(route('profile.password.update'), [
                'current_password' => 'incorrect',
                'password' => 'newsecurepassword',
                'password_confirmation' => 'newsecurepassword',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertSame($originalPasswordHash, $user->fresh()->password);
    }

    public function test_profile_settings_require_authentication(): void
    {
        $this->patch(route('profile.preferences.update'), [
            'notifications_enabled' => '1',
            'preferred_language' => 'en',
        ])->assertRedirect(route('login'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_profile_shows_photo_and_editable_account_settings(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'name' => 'AgriHub Admin',
            'email' => 'admin@example.test',
        ]);

        $this->actingAs($admin)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Upload Profile Image')
            ->assertSee('name="profile_photo"', false)
            ->assertSee('name="profile_photo_camera"', false)
            ->assertSee('capture="user"', false)
            ->assertSee('id="profile-name"', false)
            ->assertSee('id="profile-email"', false)
            ->assertSee('AgriHub Admin')
            ->assertSee('admin@example.test')
            ->assertSee('Update Password')
            ->assertDontSee('id="support"', false)
            ->assertDontSee('Report a Problem');
    }

    public function test_admin_can_update_their_name_and_email(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patch(route('profile.update'), [
                'name' => 'Updated Admin',
                'email' => 'updated-admin@example.test',
                'contact_number' => '09123456789',
                'address' => 'Central Valley',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Profile updated.');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'name' => 'Updated Admin',
            'email' => 'updated-admin@example.test',
            'contact_number' => '09123456789',
            'address' => 'Central Valley',
        ]);
    }

    public function test_admin_cannot_use_an_email_owned_by_another_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $otherUser = User::factory()->create(['email' => 'used@example.test']);

        $this->actingAs($admin)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => 'Updated Admin',
                'email' => $otherUser->email,
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('email');

        $this->assertSame($admin->email, $admin->fresh()->email);
    }
}

<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_profile_updates_create_persistent_actor_aware_logs(): void
    {
        $provider = User::factory()->create([
            'role' => 'provider',
            'name' => 'Alex Provider',
        ]);

        $this->actingAs($provider)
            ->patch(route('profile.update'), [
                'contact_number' => '09123456789',
                'address' => 'North Valley',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $provider->id,
            'address' => 'North Valley',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $provider->id,
            'user_name' => 'Alex Provider',
            'role' => 'provider',
            'action' => 'profile.update',
            'description' => 'Updated Profile Update',
        ]);
    }

    public function test_admin_can_search_persistent_activity_logs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        ActivityLog::factory()->create([
            'user_name' => 'Farm Customer',
            'role' => 'user',
            'description' => 'Created a support report',
        ]);
        ActivityLog::factory()->create([
            'user_name' => 'Field Provider',
            'role' => 'provider',
            'description' => 'Updated equipment',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.activity-logs.index', ['search' => 'support report', 'role' => 'user']))
            ->assertOk()
            ->assertSee('Farm Customer')
            ->assertSee('Created a support report')
            ->assertDontSee('Field Provider');
    }

    public function test_non_admins_cannot_read_activity_logs(): void
    {
        $customer = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer)
            ->get(route('admin.activity-logs.index'))
            ->assertForbidden();
    }

    public function test_validation_failures_are_not_recorded_as_successful_activity(): void
    {
        $customer = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer)
            ->patch(route('profile.update'), ['contact_number' => ['invalid']])
            ->assertSessionHasErrors('contact_number');

        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_activity_logs_are_read_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->delete(route('admin.activity-logs.index'))
            ->assertMethodNotAllowed();

        $this->assertDatabaseCount('activity_logs', 0);
    }
}

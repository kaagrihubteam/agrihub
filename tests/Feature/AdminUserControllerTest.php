<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingReview;
use App\Models\Equipment;
use App\Models\EquipmentReview;
use App\Models\TransportationBooking;
use App\Models\TransportationService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_farmer_accounts_by_name_or_location(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create([
            'role' => 'user',
            'name' => 'Farmer One',
            'address' => 'North Valley',
            'contact_number' => '09170000001',
        ]);
        User::factory()->create([
            'role' => 'provider',
            'name' => 'Provider One',
            'address' => 'South Valley',
            'contact_number' => '09170000002',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['role' => 'user', 'search' => 'North Valley']))
            ->assertOk()
            ->assertSee('Farmer One')
            ->assertDontSee('Provider One')
            ->assertSee('Farmer')
            ->assertSee('Total Stars')
            ->assertSee('Contact Information')
            ->assertSee('09170000001');
    }

    public function test_admin_user_rows_offer_confirmed_deletion_for_each_other_role_without_role_save_controls(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Current Admin']);
        User::factory()->create(['role' => 'admin', 'name' => 'Other Admin']);
        $provider = User::factory()->create(['role' => 'provider', 'name' => 'Provider One']);
        $farmer = User::factory()->create(['role' => 'user', 'name' => 'Farmer One']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $booking = Booking::factory()->for($equipment)->for($farmer, 'customer')->create([
            'status' => 'completed',
        ]);
        BookingReview::factory()->create([
            'booking_id' => $booking->id,
            'reviewer_id' => $farmer->id,
            'reviewed_user_id' => $provider->id,
            'reviewer_role' => 'user',
            'rating' => 4,
        ]);
        BookingReview::factory()->create([
            'booking_id' => $booking->id,
            'reviewer_id' => $provider->id,
            'reviewed_user_id' => $farmer->id,
            'reviewer_role' => 'provider',
            'rating' => 3,
        ]);
        $secondBooking = Booking::factory()->for($equipment)->for($farmer, 'customer')->create([
            'status' => 'completed',
        ]);
        BookingReview::factory()->create([
            'booking_id' => $secondBooking->id,
            'reviewer_id' => $farmer->id,
            'reviewed_user_id' => $provider->id,
            'reviewer_role' => 'user',
            'rating' => 3,
        ]);
        $transportationService = TransportationService::factory()
            ->for($provider, 'provider')
            ->create();
        $transportationBooking = TransportationBooking::factory()
            ->for($transportationService, 'transportationService')
            ->for($farmer, 'customer')
            ->create(['status' => 'completed']);
        BookingReview::factory()->create([
            'booking_id' => null,
            'transportation_booking_id' => $transportationBooking->id,
            'reviewer_id' => $farmer->id,
            'reviewed_user_id' => $provider->id,
            'reviewer_role' => 'user',
            'rating' => 5,
        ]);
        EquipmentReview::factory()->create([
            'booking_id' => $booking->id,
            'rating' => 5,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('data-user-filter-form', false)
            ->assertSee('data-user-filter-search', false)
            ->assertSee('data-user-filter-role', false)
            ->assertDontSee('>Apply</button>', false)
            ->assertDontSee('>Save</button>', false)
            ->assertDontSee(route('admin.users.role', $farmer), false)
            ->assertDontSee('Other Admin')
            ->assertDontSee('<span>Current Admin</span>', false)
            ->assertDontSee('value="admin"', false)
            ->assertSee('data-open-modal="delete-user-'.$provider->id.'"', false)
            ->assertSee('data-open-modal="delete-user-'.$farmer->id.'"', false)
            ->assertSeeInOrder([
                'data-open-modal="delete-user-'.$farmer->id.'"',
                'data-open-modal="user-details-'.$farmer->id.'"',
            ], false)
            ->assertDontSee('data-open-modal="delete-user-'.$admin->id.'"', false)
            ->assertSee('id="delete-user-'.$farmer->id.'"', false)
            ->assertSee('action="'.route('admin.users.destroy', $farmer).'"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('Total Stars')
            ->assertSee('★ 12</span>', false)
            ->assertSee('★ 3</span>', false)
            ->assertDontSee('★ 4</span>', false)
            ->assertDontSee('★ 4.0')
            ->assertDontSee('<small>(1)</small>', false);

        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Equipment rating')
            ->assertSee('5.0 / 5');
    }

    public function test_admin_user_list_excludes_admin_accounts_from_all_role_and_search_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Current Admin']);
        User::factory()->create(['role' => 'admin', 'name' => 'Other Admin']);
        User::factory()->create(['role' => 'provider', 'name' => 'Provider One']);
        User::factory()->create(['role' => 'user', 'name' => 'Farmer One']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Provider One')
            ->assertSee('Farmer One')
            ->assertDontSee('<span>Current Admin</span>', false)
            ->assertDontSee('Other Admin');

        $this->get(route('admin.users.index', ['search' => 'Admin']))
            ->assertOk()
            ->assertSee('No users found.')
            ->assertDontSee('<span>Current Admin</span>', false)
            ->assertDontSee('Other Admin');

        $this->get(route('admin.users.index', ['role' => 'admin']))
            ->assertOk()
            ->assertSee('No users found.')
            ->assertDontSee('<span>Current Admin</span>', false)
            ->assertDontSee('Other Admin');
    }

    public function test_admin_can_delete_an_unused_user_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $farmer = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $farmer))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status', 'User account deleted.');

        $this->assertDatabaseMissing('users', ['id' => $farmer->id]);
    }

    public function test_admin_can_delete_unused_provider_and_admin_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $provider = User::factory()->create(['role' => 'provider']);
        $otherAdmin = User::factory()->create(['role' => 'admin']);

        foreach ([$provider, $otherAdmin] as $user) {
            $this->actingAs($admin)
                ->delete(route('admin.users.destroy', $user))
                ->assertRedirect(route('admin.users.index'))
                ->assertSessionHas('status', 'User account deleted.');

            $this->assertDatabaseMissing('users', ['id' => $user->id]);
        }
    }

    public function test_admin_cannot_delete_a_user_with_rental_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $provider = User::factory()->create(['role' => 'provider']);
        $farmer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $booking = Booking::factory()->for($equipment)->for($farmer, 'customer')->create();

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $farmer))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors([
                'user' => 'This account has rental or marketplace history and cannot be deleted.',
            ]);

        $this->assertModelExists($farmer);
        $this->assertModelExists($booking);
    }

    public function test_admin_cannot_delete_a_provider_with_equipment_listings(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $provider = User::factory()->create(['role' => 'provider']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $provider))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors([
                'user' => 'This account has rental or marketplace history and cannot be deleted.',
            ]);

        $this->assertModelExists($provider);
        $this->assertModelExists($equipment);
    }

    public function test_admin_cannot_delete_their_own_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect()
            ->assertSessionHasErrors([
                'user' => 'You cannot delete your own account.',
            ]);

        $this->assertModelExists($admin);
    }

    public function test_non_admin_cannot_delete_a_user_account(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $farmer = User::factory()->create(['role' => 'user']);

        $this->actingAs($provider)
            ->delete(route('admin.users.destroy', $farmer))
            ->assertForbidden();

        $this->assertModelExists($farmer);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\TransportationBooking;
use App\Models\TransportationService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_location_and_see_it_in_the_equipment_forms(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $provider = User::factory()->create(['role' => 'provider']);

        $this->actingAs($admin)
            ->post(route('admin.locations.store'), ['name' => 'North Valley'])
            ->assertRedirect(route('admin.locations.index'))
            ->assertSessionHas('status', 'Location added.');

        $this->assertDatabaseHas('locations', ['name' => 'North Valley']);
        $this->get(route('admin.equipment.create'))
            ->assertOk()
            ->assertSee('<option value="North Valley">', false);

        $this->actingAs($provider)
            ->get(route('provider.equipment.create'))
            ->assertOk()
            ->assertSee('<option value="North Valley">', false);
    }

    public function test_admin_location_list_separates_profile_counts_from_booking_destinations(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $farmer = User::factory()->create(['role' => 'user']);
        $secondFarmer = User::factory()->create(['role' => 'user']);
        $declinedFarmer = User::factory()->create(['role' => 'user']);
        $firstProvider = User::factory()->create(['role' => 'provider']);
        $secondProvider = User::factory()->create(['role' => 'provider']);
        $declinedProvider = User::factory()->create([
            'role' => 'provider',
            'address' => 'Provider Only Valley',
        ]);
        $firstEquipment = Equipment::factory()->for($firstProvider, 'provider')->create(['location' => 'North Equipment Yard']);
        $secondEquipment = Equipment::factory()->for($secondProvider, 'provider')->create(['location' => 'Equipment Yard Two']);
        $declinedEquipment = Equipment::factory()->for($declinedProvider, 'provider')->create(['location' => 'Equipment Yard Three']);
        Location::factory()->create(['name' => 'North Valley']);
        Location::factory()->create(['name' => 'North Unused Valley']);
        Location::factory()->create(['name' => 'North Pending Field']);
        Location::factory()->create(['name' => 'Provider Only Valley']);
        User::factory()->create(['role' => 'user', 'address' => 'North Valley']);
        User::factory()->create(['role' => 'provider', 'address' => 'North Valley']);
        $transportationService = TransportationService::factory()
            ->for($firstProvider, 'provider')
            ->create();
        Booking::factory()->for($firstEquipment)->for($farmer, 'customer')->create([
            'farm_location' => 'North Valley',
            'status' => 'confirmed',
        ]);
        Booking::factory()->for($firstEquipment)->for($farmer, 'customer')->create([
            'farm_location' => 'North Valley',
            'status' => 'completed',
        ]);
        Booking::factory()->for($secondEquipment)->for($secondFarmer, 'customer')->create([
            'farm_location' => 'North Valley',
            'status' => 'confirmed',
        ]);
        Booking::factory()->for($declinedEquipment)->for($declinedFarmer, 'customer')->create([
            'farm_location' => 'North Valley',
            'status' => 'declined',
        ]);
        Booking::factory()->for($declinedEquipment)->for($declinedFarmer, 'customer')->create([
            'farm_location' => 'North Pending Field',
            'status' => 'pending',
        ]);
        TransportationBooking::factory()
            ->for($transportationService, 'transportationService')
            ->for($farmer, 'customer')
            ->create(['destination' => 'North Valley']);

        $response = $this->actingAs($admin)
            ->get(route('admin.locations.index', ['search' => 'North']))
            ->assertOk()
            ->assertSee('Location Management')
            ->assertSee('Search Location')
            ->assertSee('data-location-filter-form', false)
            ->assertSee('data-location-filter-search', false)
            ->assertSee('Location Name')
            ->assertSee('Total Farmer')
            ->assertSee('Total Provider')
            ->assertSee('Total Destination')
            ->assertDontSee('Add Location')
            ->assertDontSee('admin-location-add-form', false)
            ->assertSee('North Valley')
            ->assertSee('North Pending Field')
            ->assertDontSee('North Unused Valley')
            ->assertDontSee('North Equipment Yard');

        $response->assertViewHas('locations', function ($locations): bool {
            $northValley = $locations->getCollection()->firstWhere('name', 'North Valley');

            return $northValley !== null
                && (int) $northValley->farmers_count === 1
                && (int) $northValley->providers_count === 1
                && (int) $northValley->equipment_destinations_count === 4
                && (int) $northValley->transportation_destinations_count === 1;
        });

        $response->assertViewHas('locations', function ($locations): bool {
            $pendingField = $locations->getCollection()->firstWhere('name', 'North Pending Field');

            return $pendingField !== null
                && (int) $pendingField->farmers_count === 0
                && (int) $pendingField->providers_count === 0
                && (int) $pendingField->equipment_destinations_count === 1;
        });

        $providerLocationResponse = $this->actingAs($admin)
            ->get(route('admin.locations.index', ['search' => 'Provider Only']))
            ->assertOk()
            ->assertSee('Provider Only Valley');

        $providerLocationResponse->assertViewHas('locations', function ($locations): bool {
            $providerLocation = $locations->getCollection()->firstWhere('name', 'Provider Only Valley');

            return $providerLocation !== null
                && (int) $providerLocation->farmers_count === 0
                && (int) $providerLocation->providers_count === 1;
        });
    }

    public function test_existing_transport_destinations_are_registered_for_location_management(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $farmer = User::factory()->create(['role' => 'user']);
        $service = TransportationService::factory()->for($provider, 'provider')->create();
        $booking = TransportationBooking::factory()
            ->for($service, 'transportationService')
            ->for($farmer, 'customer')
            ->create(['destination' => '  River Farm  ']);

        $migration = require database_path('migrations/2026_11_29_120834_sync_transportation_booking_destinations_to_locations_table.php');
        $migration->up();

        $this->assertDatabaseHas('transportation_bookings', [
            'id' => $booking->id,
            'destination' => 'River Farm',
        ]);
        $this->assertDatabaseHas('locations', ['name' => 'River Farm']);
    }

    public function test_provider_profile_address_and_contact_appear_in_user_management(): void
    {
        $provider = User::factory()->create([
            'role' => 'provider',
            'name' => 'Provider North',
            'contact_number' => '09171234567',
        ]);

        $this->actingAs($provider)
            ->patch(route('profile.update'), [
                'address' => 'Provider Base',
                'contact_number' => '09171234567',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Profile updated.');

        $this->assertDatabaseHas('locations', ['name' => 'Provider Base']);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Provider North')
            ->assertSee('Provider')
            ->assertSee('Provider Base')
            ->assertSee('09171234567')
            ->assertSee($provider->email)
            ->assertSee('Contact Information');
    }

    public function test_user_management_searches_all_roles_and_filters_farmer_or_provider(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Current Admin']);
        $customer = User::factory()->create([
            'role' => 'user',
            'name' => 'Farmer North',
            'address' => 'Central Valley',
            'contact_number' => '09170000001',
        ]);
        $provider = User::factory()->create([
            'role' => 'provider',
            'name' => 'Provider South',
            'address' => 'Central Valley',
            'contact_number' => '09170000002',
        ]);
        User::factory()->create(['role' => 'user', 'name' => 'No Location Farmer']);

        $this->actingAs($admin)
            ->get(route('admin.users.index', [
                'search' => 'Farmer North',
                'role' => 'user',
            ]))
            ->assertOk()
            ->assertSee('Farmer North')
            ->assertSee('Central Valley')
            ->assertSee('09170000001')
            ->assertSee($customer->email)
            ->assertSee('All Roles')
            ->assertSee('data-user-filter-search', false)
            ->assertSee('data-user-filter-role', false)
            ->assertSee('Contact Information')
            ->assertDontSee('>Search</button>', false)
            ->assertDontSee('Provider South');

        $this->get(route('admin.users.index', [
            'search' => 'Central Valley',
            'role' => 'provider',
        ]))
            ->assertOk()
            ->assertSee('Provider South')
            ->assertSee('Provider')
            ->assertSee('Central Valley')
            ->assertSee('09170000002')
            ->assertSee($provider->email)
            ->assertDontSee('Farmer North');

        $this->get(route('admin.users.index', ['role' => 'all']))
            ->assertOk()
            ->assertSee('No Location Farmer')
            ->assertSee('Provider South')
            ->assertDontSee('<span>Current Admin</span>', false);
    }

    public function test_customer_profile_location_and_contact_appear_in_user_management(): void
    {
        $customer = User::factory()->create([
            'role' => 'user',
            'name' => 'Farmer Fields',
            'contact_number' => '09175550123',
        ]);

        $this->actingAs($customer)
            ->patch(route('profile.update'), [
                'address' => 'River Farm',
                'contact_number' => '09175550123',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Profile updated.');

        $this->assertDatabaseHas('locations', ['name' => 'River Farm']);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.users.index', [
                'search' => 'River Farm',
                'role' => 'user',
            ]))
            ->assertOk()
            ->assertSee('Farmer Fields')
            ->assertSee('River Farm')
            ->assertSee('09175550123')
            ->assertSee($customer->email)
            ->assertSee('Contact Information');
    }

    public function test_equipment_base_location_is_not_counted_as_a_user_or_booking_destination(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $provider = User::factory()->create(['role' => 'provider']);
        $farmer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'location' => 'Central Valley',
        ]);
        Location::query()->firstOrCreate(['name' => 'Central Valley']);
        Booking::factory()->for($equipment)->for($farmer, 'customer')->create([
            'farm_location' => null,
            'status' => 'confirmed',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.locations.index'))
            ->assertOk()
            ->assertDontSee('Central Valley');
    }

    public function test_renaming_a_location_updates_equipment_and_prevents_deleting_an_assigned_location(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $provider = User::factory()->create(['role' => 'provider']);
        $farmer = User::factory()->create([
            'role' => 'user',
            'address' => 'North Valley',
        ]);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'location' => 'Equipment Yard',
        ]);
        $booking = Booking::factory()->for($equipment)->for($farmer, 'customer')->create([
            'farm_location' => 'North Valley',
            'status' => 'confirmed',
        ]);
        $transportationService = TransportationService::factory()->for($provider, 'provider')->create();
        $transportationBooking = TransportationBooking::factory()
            ->for($transportationService, 'transportationService')
            ->for($farmer, 'customer')
            ->create(['destination' => 'North Valley']);
        Location::factory()->create(['name' => 'North Valley']);
        $location = Location::query()->where('name', 'North Valley')->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.locations.update', $location), ['name' => 'South Valley'])
            ->assertRedirect(route('admin.locations.index'))
            ->assertSessionHas('status', 'Location updated.');

        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'location' => 'Equipment Yard',
        ]);
        $this->assertDatabaseHas('locations', ['id' => $location->id, 'name' => 'South Valley']);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'farm_location' => 'South Valley',
        ]);
        $this->assertDatabaseHas('transportation_bookings', [
            'id' => $transportationBooking->id,
            'destination' => 'South Valley',
        ]);
        $this->assertSame('South Valley', $farmer->fresh()->address);

        $this->from(route('admin.locations.index'))
            ->delete(route('admin.locations.destroy', $location))
            ->assertSessionHasErrors([
                'location' => 'A location used by users, equipment, or booking destinations cannot be deleted.',
            ]);

        $this->assertDatabaseHas('locations', ['id' => $location->id, 'name' => 'South Valley']);
    }

    public function test_admin_cannot_delete_a_location_used_only_by_a_rental(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $provider = User::factory()->create(['role' => 'provider']);
        $farmer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create(['location' => 'Equipment Yard']);
        $location = Location::factory()->create(['name' => 'Actual Rental Site']);
        Booking::factory()->for($equipment)->for($farmer, 'customer')->create([
            'farm_location' => 'Actual Rental Site',
            'status' => 'pending',
        ]);

        $this->from(route('admin.locations.index'))
            ->actingAs($admin)
            ->delete(route('admin.locations.destroy', $location))
            ->assertSessionHasErrors([
                'location' => 'A location used by users, equipment, or booking destinations cannot be deleted.',
            ]);

        $this->assertModelExists($location);
    }

    public function test_admin_cannot_delete_a_location_used_only_by_a_transport_destination(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $provider = User::factory()->create(['role' => 'provider']);
        $farmer = User::factory()->create(['role' => 'user']);
        $service = TransportationService::factory()->for($provider, 'provider')->create();
        $location = Location::factory()->create(['name' => 'Transport Destination']);
        TransportationBooking::factory()
            ->for($service, 'transportationService')
            ->for($farmer, 'customer')
            ->create(['destination' => 'Transport Destination']);

        $this->from(route('admin.locations.index'))
            ->actingAs($admin)
            ->delete(route('admin.locations.destroy', $location))
            ->assertSessionHasErrors([
                'location' => 'A location used by users, equipment, or booking destinations cannot be deleted.',
            ]);

        $this->assertModelExists($location);
    }

    public function test_admin_can_delete_an_unused_location(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $location = Location::factory()->create(['name' => 'Unused Valley']);

        $this->actingAs($admin)
            ->delete(route('admin.locations.destroy', $location))
            ->assertRedirect(route('admin.locations.index'))
            ->assertSessionHas('status', 'Location deleted.');

        $this->assertDatabaseMissing('locations', ['id' => $location->id]);
    }

    public function test_location_management_rejects_non_admins_and_invalid_duplicate_names(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $this->actingAs($provider)
            ->get(route('admin.locations.index'))
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        Location::factory()->create(['name' => 'North Valley']);

        $this->actingAs($admin)
            ->post(route('admin.locations.store'), ['name' => 'North Valley'])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Location::query()->where('name', 'North Valley')->count());
    }
}

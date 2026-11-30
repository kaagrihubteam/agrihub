<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingReview;
use App\Models\Equipment;
use App\Models\TransportationService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_home_shows_available_service_cards_and_booking_links(): void
    {
        $provider = User::factory()->create(['role' => 'provider', 'name' => 'AgriHub Provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Corn Planter',
            'category' => 'Planter',
            'location' => 'Barobo',
            'operator_name' => 'Nestor Flores',
            'daily_rate' => 2100,
            'image' => 'Corn Planter.jpg',
        ]);
        $completedBooking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'completed',
        ]);
        BookingReview::factory()->create([
            'booking_id' => $completedBooking->id,
            'reviewer_id' => $customer->id,
            'reviewed_user_id' => $provider->id,
            'reviewer_role' => 'user',
            'rating' => 5,
        ]);
        Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Unavailable Tractor',
            'is_available' => false,
        ]);

        $this->actingAs($customer)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('<h1>Home</h1>', false)
            ->assertSee('Search service')
            ->assertSee('All locations')
            ->assertSee('Nearby services')
            ->assertSee('Nearby services (1)')
            ->assertSee('Click')
            ->assertSee('EXPLORE')
            ->assertSee('to view more available services nearby.')
            ->assertSee(route('equipment.index'))
            ->assertSee('Corn Planter')
            ->assertSee('Home Dashboard')
            ->assertSee('🧰 Category: Planter')
            ->assertSee('📍 Location: Barobo')
            ->assertSee('👤 Provider: AgriHub Provider')
            ->assertSee('aria-label="5 total stars received"', false)
            ->assertSee('🧑‍🌾 Operator/Driver: Nestor Flores')
            ->assertDontSee('Report an Issue')
            ->assertSee('Rental Rate: ₱2,100.00 / day')
            ->assertSee('images/agrihub/Corn Planter.jpg')
            ->assertSee('data-open-modal="booking-'.$equipment->id.'"', false)
            ->assertSee('id="booking-'.$equipment->id.'"', false)
            ->assertSee(route('bookings.store', $equipment))
            ->assertSee('data-open-modal="equipment-details-'.$equipment->id.'"', false)
            ->assertSee('id="equipment-details-'.$equipment->id.'"', false)
            ->assertSee('Equipment Location')
            ->assertSee('Operator')
            ->assertSee('Nestor Flores')
            ->assertSee('Model')
            ->assertSee(route('equipment.show', $equipment))
            ->assertSee('Book Now')
            ->assertSee('View Details')
            ->assertDontSee('Unavailable Tractor')
            ->assertDontSee('Transportation Services')
            ->assertDontSee('Recent bookings')
            ->assertDontSee('View all');

        $this->get(route('equipment.show', $equipment))
            ->assertOk()
            ->assertSee('id="booking-request"', false)
            ->assertSee(route('bookings.store', $equipment));
    }

    public function test_customer_home_shows_all_available_equipment_and_hides_unavailable_equipment(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        foreach (['Utility Tractor', 'Water Pump', 'Rice Harvester', 'Rotary Tiller'] as $equipmentName) {
            Equipment::factory()->for($provider, 'provider')->create([
                'name' => $equipmentName,
                'location' => $equipmentName.' location',
            ]);
        }
        Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Unavailable Harvester',
            'location' => 'Unavailable location',
            'is_available' => false,
        ]);

        $this->actingAs($customer)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Nearby services (4)')
            ->assertSee('Utility Tractor')
            ->assertSee('Water Pump')
            ->assertSee('Rice Harvester')
            ->assertSee('Rotary Tiller')
            ->assertDontSee('Unavailable Harvester')
            ->assertSee('value="Utility Tractor location"', false)
            ->assertSee('value="Water Pump location"', false)
            ->assertSee('value="Rice Harvester location"', false)
            ->assertSee('value="Rotary Tiller location"', false)
            ->assertDontSee('value="Unavailable location"', false);

        $this->get(route('equipment.index'))
            ->assertOk()
            ->assertSee('Utility Tractor')
            ->assertSee('Water Pump')
            ->assertSee('Rice Harvester')
            ->assertSee('Rotary Tiller');
    }

    public function test_customer_home_limits_available_service_cards_to_ten_and_links_to_explore_for_more(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        foreach (range(1, 8) as $number) {
            Equipment::factory()->for($provider, 'provider')->create([
                'name' => 'Home Equipment '.$number,
                'location' => 'Barobo',
            ]);
        }
        foreach (range(1, 5) as $number) {
            TransportationService::factory()->for($provider, 'provider')->create([
                'name' => 'Home Transport '.$number,
                'vehicle_type' => 'Truck',
                'service_area' => 'Barobo',
            ]);
        }

        $response = $this->actingAs($customer)->get(route('user.dashboard'));

        $response->assertOk()
            ->assertSee('Click')
            ->assertSee('EXPLORE')
            ->assertSee('to view more available services nearby.')
            ->assertSee(route('equipment.index'))
            ->assertSee('Home Equipment 8')
            ->assertSee('Home Transport 1')
            ->assertSee('Home Transport 2')
            ->assertDontSee('Home Transport 3');
        $this->assertSame(10, substr_count($response->getContent(), 'class="service-card customer-nearby-card"'));
    }

    public function test_customer_home_shows_available_transportation_and_hides_unavailable_services(): void
    {
        $provider = User::factory()->create(['role' => 'provider', 'name' => 'Farm Provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $farmFlatbed = TransportationService::factory()->for($provider, 'provider')->create([
            'name' => 'Farm Flatbed Truck Transport Service',
            'vehicle_type' => 'Farm Flatbed Truck',
            'service_area' => 'San Francisco',
            'rate_per_day' => 1500,
        ]);
        $heavyFlatbed = TransportationService::factory()->for($provider, 'provider')->create([
            'name' => 'Heavy Flatbed Truck Transport Service',
            'vehicle_type' => 'Heavy Flatbed Truck',
            'service_area' => 'Rosario',
            'rate_per_day' => 1800,
            'image' => 'heavy-flatbed-truck.png',
        ]);
        TransportationService::factory()->for($provider, 'provider')->create([
            'name' => 'Unavailable Farm Truck',
            'vehicle_type' => 'Farm Flatbed Truck',
            'service_area' => 'Unavailable location',
            'is_available' => false,
        ]);
        $farmFlatbed->update(['price_type' => 'trip']);

        $this->actingAs($customer)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Nearby services (2)')
            ->assertSee('Farm Flatbed Truck Transport Service')
            ->assertSee('Heavy Flatbed Truck Transport Service')
            ->assertSee('🧰 Category: Farm Flatbed Truck')
            ->assertSee('📍 Location: San Francisco')
            ->assertSee('👤 Provider: Farm Provider')
            ->assertSee('aria-label="0 total stars received"', false)
            ->assertSee('🧑‍🌾 Operator/Driver: Not provided')
            ->assertSee('Rosario')
            ->assertSee('Rental Rate: ₱1,500.00 / trip')
            ->assertSee('data-open-modal="transportation-service-booking-'.$farmFlatbed->id.'"', false)
            ->assertSee('id="transportation-service-booking-'.$farmFlatbed->id.'"', false)
            ->assertSee('data-open-modal="transportation-service-details-'.$farmFlatbed->id.'"', false)
            ->assertSee(route('transportation.bookings.store', $farmFlatbed))
            ->assertSee('data-open-modal="transportation-service-booking-'.$heavyFlatbed->id.'"', false)
            ->assertSee('id="transportation-service-booking-'.$heavyFlatbed->id.'"', false)
            ->assertSee('data-open-modal="transportation-service-details-'.$heavyFlatbed->id.'"', false)
            ->assertSee('value="San Francisco"', false)
            ->assertSee('value="Rosario"', false)
            ->assertDontSee('Unavailable Farm Truck')
            ->assertDontSee('value="Unavailable location"', false)
            ->assertDontSee('Transportation Services')
            ->assertSee('Nearby services');

        $this->get(route('equipment.index'))
            ->assertOk()
            ->assertSee('Farm Flatbed Truck')
            ->assertSee('Heavy Flatbed Truck')
            ->assertSee('data-open-modal="transportation-service-booking-'.$farmFlatbed->id.'"', false)
            ->assertSee(route('transportation.bookings.store', $farmFlatbed));

        $this->get(route('transportation.index', ['book_service' => $farmFlatbed->id]))
            ->assertRedirect(route('equipment.index'));
        $this->get(route('transportation.show', $farmFlatbed))
            ->assertRedirect(route('equipment.index'));
    }

    public function test_customer_home_filters_available_services_by_search_and_location(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $matchingEquipment = Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Corn Planter',
            'category' => 'Planter',
            'location' => 'Barobo',
        ]);
        Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Rotary Tiller',
            'category' => 'Tiller',
            'location' => 'Barobo',
        ]);
        Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Corn Harvester',
            'category' => 'Harvester',
            'location' => 'Bayugan City',
        ]);
        TransportationService::factory()->for($provider, 'provider')->create([
            'name' => 'Farm Flatbed Rental',
            'vehicle_type' => 'Farm Flatbed Truck',
            'service_area' => 'San Francisco',
        ]);

        $this->actingAs($customer)
            ->get(route('user.dashboard', ['search' => 'planter', 'location' => 'barobo']))
            ->assertOk()
            ->assertSee('Nearby services (1)')
            ->assertSee('Corn Planter')
            ->assertDontSee('Rotary Tiller')
            ->assertDontSee('Corn Harvester')
            ->assertSee('value="planter"', false)
            ->assertSee('value="barobo"', false)
            ->assertSee('id="nearby-location-options"', false)
            ->assertSee('data-open-modal="booking-'.$matchingEquipment->id.'"', false)
            ->assertSee('id="booking-'.$matchingEquipment->id.'"', false)
            ->assertSee(route('bookings.store', $matchingEquipment));

        $this->get(route('user.dashboard', ['search' => 'flatbed', 'location' => 'san francisco']))
            ->assertOk()
            ->assertSee('Nearby services (1)')
            ->assertSee('Farm Flatbed Rental')
            ->assertSee('San Francisco')
            ->assertDontSee('Corn Planter');
    }

    public function test_customer_home_rejects_locations_without_available_listings(): void
    {
        $customer = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer)
            ->get(route('user.dashboard', ['location' => 'Unknown location']))
            ->assertRedirect()
            ->assertSessionHasErrors('location');
    }

    public function test_customer_home_search_does_not_match_an_equipment_category_instead_of_its_name(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Crop Machine',
            'category' => 'Tractors & Power Equipment',
            'description' => 'Equipment for planting crops.',
        ]);

        $this->actingAs($customer)
            ->get(route('user.dashboard', ['search' => 'tractor']))
            ->assertOk()
            ->assertSee('Nearby services (0)')
            ->assertDontSee('Crop Machine');
    }
}

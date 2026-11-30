<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingReview;
use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\Equipment;
use App\Models\TransportationService;
use App\Models\User;
use App\Notifications\BookingStatusChanged;
use App\Notifications\MessageReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EquipmentMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_must_log_in_before_browsing_equipment_or_viewing_details(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();

        $this->get(route('equipment.index'))
            ->assertRedirect(route('login'));

        $this->get(route('equipment.show', $equipment))
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign Up Here');
    }

    public function test_customer_navigation_does_not_show_report_an_issue_link(): void
    {
        $customer = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertDontSee('Report an Issue');
    }

    public function test_login_returns_the_user_to_the_equipment_marketplace(): void
    {
        $customer = User::factory()->create([
            'role' => 'user',
            'username' => 'browse-customer',
        ]);

        $this->get(route('equipment.index'))
            ->assertRedirect(route('login'));

        $this->post(route('login.submit'), [
            'username' => 'browse-customer',
            'password' => 'password',
        ])->assertRedirect(route('equipment.index'));

        $this->assertAuthenticatedAs($customer);
    }

    public function test_farmer_can_request_a_booking_and_provider_can_confirm_it(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $farmer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create(['daily_rate' => 80]);
        $startDate = now()->addDays(3)->toDateString();
        $endDate = now()->addDays(4)->toDateString();

        $this->actingAs($farmer)
            ->post(route('bookings.store', $equipment), [
                'start_date' => $startDate,
                'quantity' => 2,
                'farm_location' => 'North Field',
                'customer_note' => 'Please call before arrival.',
            ])
            ->assertRedirect(route('bookings.index'))
            ->assertSessionHas('status', 'Request sent. The provider will review it.');

        $booking = Booking::firstOrFail();
        $this->assertSame('pending', $booking->status);
        $this->assertSame($startDate, $booking->start_date->toDateString());
        $this->assertSame($endDate, $booking->end_date->toDateString());
        $this->assertSame('North Field', $booking->farm_location);
        $this->assertSame('Please call before arrival.', $booking->customer_note);
        $this->assertSame(2, $booking->quantity);
        $this->assertSame('day', $booking->quantity_unit);
        $this->assertSame('160.00', $booking->total_price);
        $this->assertDatabaseHas('locations', ['name' => 'North Field']);

        $this->actingAs($provider)
            ->patch(route('bookings.status', $booking), ['status' => 'confirmed'])
            ->assertRedirect();

        $this->assertSame('confirmed', $booking->fresh()->status);
        $statusNotification = $customer->notifications()->firstOrFail();
        $this->assertSame(BookingStatusChanged::class, $statusNotification->type);
        $this->assertSame('approved', $statusNotification->data['status_label']);

        $this->actingAs($customer)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Your equipment booking for '.$equipment->name.' was approved by your provider.');

        $this->post(route('notifications.open', $statusNotification->id))
            ->assertRedirect(route('bookings.index', ['status' => 'approved']));
        $this->assertNotNull($statusNotification->fresh()->read_at);
    }

    public function test_booking_request_requires_farm_location_and_positive_quantity(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();

        $this->actingAs($customer)
            ->post(route('bookings.store', $equipment), [
                'start_date' => now()->addDays(3)->toDateString(),
                'quantity' => 0,
            ])
            ->assertSessionHasErrors(['farm_location', 'quantity']);

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_declines_and_farmer_cancellations_notify_the_other_booking_participant(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $farmer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $declinedBooking = Booking::factory()->for($equipment)->for($farmer, 'customer')->create();
        $cancelledBooking = Booking::factory()->for($equipment)->for($farmer, 'customer')->create();

        $this->actingAs($provider)
            ->patch(route('bookings.status', $declinedBooking), ['status' => 'declined'])
            ->assertRedirect();

        $farmerNotification = $farmer->notifications()->firstOrFail();
        $this->assertSame(BookingStatusChanged::class, $farmerNotification->type);
        $this->assertSame('declined', $farmerNotification->data['status']);
        $this->assertSame('Your equipment booking for '.$equipment->name.' was declined by your provider.', $farmerNotification->data['message']);

        $this->actingAs($farmer)
            ->patch(route('bookings.cancel', $cancelledBooking))
            ->assertRedirect()
            ->assertSessionHas('status', 'Equipment request cancelled.');

        $providerNotification = $provider->notifications()->firstOrFail();
        $this->assertSame(BookingStatusChanged::class, $providerNotification->type);
        $this->assertSame('cancelled', $providerNotification->data['status']);
        $this->assertSame('Farmer cancelled the equipment booking for '.$equipment->name.'.', $providerNotification->data['message']);
    }

    public function test_equipment_booking_rejects_fractional_quantity(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();

        $this->actingAs($customer)
            ->post(route('bookings.store', $equipment), [
                'start_date' => now()->addDays(3)->toDateString(),
                'quantity' => '1.5',
                'farm_location' => 'North Field',
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_booking_registers_a_long_rental_location_without_truncating_it(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $farmer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $farmLocation = str_repeat('A', 180);

        $this->actingAs($farmer)
            ->post(route('bookings.store', $equipment), [
                'start_date' => now()->addDays(3)->toDateString(),
                'quantity' => 1,
                'farm_location' => $farmLocation,
            ])
            ->assertRedirect(route('bookings.index'));

        $this->assertDatabaseHas('bookings', ['farm_location' => $farmLocation]);
        $this->assertDatabaseHas('locations', ['name' => $farmLocation]);
    }

    public function test_equipment_booking_prices_quantity_by_the_listings_unit(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $farmer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'daily_rate' => 80,
            'price_type' => 'hc',
        ]);
        $startDate = now()->addDays(3)->toDateString();

        $this->actingAs($farmer)
            ->post(route('bookings.store', $equipment), [
                'start_date' => $startDate,
                'quantity' => 3,
                'farm_location' => 'North Field',
            ])
            ->assertRedirect(route('bookings.index'));

        $this->assertDatabaseHas('bookings', [
            'equipment_id' => $equipment->id,
            'quantity' => 3,
            'quantity_unit' => 'hc',
            'total_price' => '240.00',
        ]);
        $this->assertSame(
            $startDate,
            Booking::query()->where('equipment_id', $equipment->id)->firstOrFail()->end_date->toDateString(),
        );

        $booking = Booking::query()->where('equipment_id', $equipment->id)->firstOrFail();

        $this->actingAs($farmer)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('<dt>Quantity</dt>', false)
            ->assertSee('<dd>3 hc</dd>', false)
            ->assertSee('₱240.00');
    }

    public function test_equipment_marketplace_shows_available_cards_and_booking_links(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Corn Planter',
            'category' => 'Planter',
            'location' => 'Barobo',
            'daily_rate' => 2100,
            'image' => 'Corn Planter.jpg',
        ]);
        Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Unavailable Tractor',
            'is_available' => false,
        ]);

        $this->actingAs($customer)
            ->get(route('equipment.index'))
            ->assertOk()
            ->assertSee('Search service')
            ->assertSee('Search location')
            ->assertSee('All locations')
            ->assertSee('Nearby services (1)')
            ->assertDontSee('Equipment marketplace')
            ->assertDontSee('Explore available rentals')
            ->assertSee('Corn Planter')
            ->assertSee('Barobo')
            ->assertSee('Planter')
            ->assertSee('₱2,100.00')
            ->assertSee('images/agrihub/Corn Planter.jpg')
            ->assertSee('data-open-modal="booking-'.$equipment->id.'"', false)
            ->assertSee('data-open-modal="equipment-details-'.$equipment->id.'"', false)
            ->assertSee(route('bookings.store', $equipment))
            ->assertSee('name="farm_location"', false)
            ->assertSee('name="quantity"', false)
            ->assertSee('name="start_date"', false)
            ->assertSee('name="customer_note"', false)
            ->assertSee('data-booking-total', false)
            ->assertSee(route('equipment.conversations.open', $equipment))
            ->assertSee('Book Now')
            ->assertSee('View Details')
            ->assertDontSee('Unavailable Tractor');
    }

    public function test_confirmed_equipment_booking_hides_listing_until_completion_and_blocks_other_requests(): void
    {
        $this->travelTo('2031-03-10 12:00:00');

        $provider = User::factory()->create(['role' => 'provider']);
        $firstCustomer = User::factory()->create(['role' => 'user']);
        $secondCustomer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Reserved Corn Planter',
        ]);
        $today = now()->toDateString();
        $firstBooking = Booking::factory()
            ->for($equipment)
            ->for($firstCustomer, 'customer')
            ->create([
                'start_date' => $today,
                'end_date' => $today,
                'status' => 'pending',
            ]);
        $secondBooking = Booking::factory()
            ->for($equipment)
            ->for($secondCustomer, 'customer')
            ->create([
                'start_date' => now()->addDay()->toDateString(),
                'end_date' => now()->addDay()->toDateString(),
                'status' => 'pending',
            ]);

        $this->actingAs($firstCustomer)
            ->get(route('equipment.index'))
            ->assertOk()
            ->assertSee('Nearby services (1)')
            ->assertSee($equipment->name)
            ->assertSee('class="equipment-available">Available</span>', false);

        $this->actingAs($provider)
            ->patch(route('bookings.status', $firstBooking), ['status' => 'confirmed'])
            ->assertRedirect();

        $this->actingAs($secondCustomer)
            ->get(route('equipment.index'))
            ->assertOk()
            ->assertSee('Nearby services (0)')
            ->assertDontSee($equipment->name);

        $this->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Nearby services (0)')
            ->assertDontSee($equipment->name);

        $this->from(route('equipment.index'))
            ->post(route('bookings.store', $equipment), [
                'start_date' => now()->addDays(5)->toDateString(),
                'quantity' => 1,
                'farm_location' => 'North Field',
            ])
            ->assertRedirect(route('equipment.index'))
            ->assertSessionHasErrors([
                'start_date' => 'This equipment already has an active confirmed booking.',
            ]);

        $this->actingAs($provider)
            ->patch(route('bookings.status', $secondBooking), ['status' => 'confirmed'])
            ->assertRedirect()
            ->assertSessionHasErrors('status');

        $this->assertSame('pending', $secondBooking->fresh()->status);

        $this->patch(route('bookings.status', $firstBooking), ['status' => 'completed'])
            ->assertRedirect();

        $this->actingAs($secondCustomer)
            ->get(route('equipment.index'))
            ->assertOk()
            ->assertSee('Nearby services (1)')
            ->assertSee($equipment->name)
            ->assertSee('class="equipment-available">Available</span>', false);

        $this->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Nearby services (1)')
            ->assertSee($equipment->name);

        $this->post(route('bookings.store', $equipment), [
            'start_date' => now()->addDays(5)->toDateString(),
            'quantity' => 1,
            'farm_location' => 'North Field',
        ])->assertRedirect(route('bookings.index'))
            ->assertSessionHas('status', 'Request sent. The provider will review it.');

        $this->assertDatabaseHas('bookings', [
            'equipment_id' => $equipment->id,
            'user_id' => $secondCustomer->id,
            'status' => 'pending',
        ]);
    }

    public function test_explore_lists_available_transport_trucks_and_filters_them_by_search_and_location(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $enclosedTruck = TransportationService::factory()->for($provider, 'provider')->create([
            'name' => 'Enclosed Cargo Truck Transport Service',
            'vehicle_type' => 'Enclosed Cargo Truck',
            'service_area' => 'Bayugan City',
            'rate_per_day' => 1500,
            'image' => 'enclosed-cargo-truck.png',
        ]);
        $farmFlatbed = TransportationService::factory()->for($provider, 'provider')->create([
            'name' => 'Farm Flatbed Truck Transport Service',
            'vehicle_type' => 'Farm Flatbed Truck',
            'service_area' => 'San Francisco',
            'rate_per_day' => 1500,
            'image' => 'farm-flatbed-truck.png',
        ]);
        $heavyFlatbed = TransportationService::factory()->for($provider, 'provider')->create([
            'name' => 'Heavy Flatbed Truck Transport Service',
            'vehicle_type' => 'Heavy Flatbed Truck',
            'service_area' => 'Rosario',
            'rate_per_day' => 1500,
            'image' => 'heavy-flatbed-truck.png',
        ]);

        $this->actingAs($customer)
            ->get(route('equipment.index'))
            ->assertOk()
            ->assertSee('Nearby services (3)')
            ->assertSee('Search service')
            ->assertSee('Search location')
            ->assertSee($enclosedTruck->name)
            ->assertSee($farmFlatbed->name)
            ->assertSee($heavyFlatbed->name)
            ->assertSee('images/agrihub/enclosed-cargo-truck.png')
            ->assertSee('images/agrihub/farm-flatbed-truck.png')
            ->assertSee('images/agrihub/heavy-flatbed-truck.png')
            ->assertSee('data-open-modal="transportation-service-booking-'.$enclosedTruck->id.'"', false)
            ->assertSee('id="transportation-service-booking-'.$enclosedTruck->id.'"', false)
            ->assertSee('data-open-modal="transportation-service-details-'.$enclosedTruck->id.'"', false)
            ->assertSee(route('transportation.bookings.store', $enclosedTruck))
            ->assertSee('data-open-modal="transportation-service-booking-'.$farmFlatbed->id.'"', false)
            ->assertSee('id="transportation-service-booking-'.$farmFlatbed->id.'"', false)
            ->assertSee('data-open-modal="transportation-service-details-'.$farmFlatbed->id.'"', false)
            ->assertSee(route('transportation.bookings.store', $farmFlatbed))
            ->assertSee('data-open-modal="transportation-service-booking-'.$heavyFlatbed->id.'"', false)
            ->assertSee('id="transportation-service-booking-'.$heavyFlatbed->id.'"', false)
            ->assertSee('data-open-modal="transportation-service-details-'.$heavyFlatbed->id.'"', false)
            ->assertSee(route('transportation.bookings.store', $heavyFlatbed));

        $this->get(route('equipment.index', ['search' => 'Farm Flatbed Truck', 'location' => 'San Francisco']))
            ->assertOk()
            ->assertSee('Nearby services (1)')
            ->assertSee($farmFlatbed->name)
            ->assertDontSee($enclosedTruck->name)
            ->assertDontSee($heavyFlatbed->name);
    }

    public function test_customer_book_now_on_equipment_marketplace_opens_the_booking_modal(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Corn Planter',
            'location' => 'Bayugan City',
            'price_type' => 'hr',
            'is_available' => true,
        ]);

        $this->actingAs($customer)
            ->get(route('equipment.index'))
            ->assertOk()
            ->assertSee('data-open-modal="booking-'.$equipment->id.'"', false)
            ->assertSee('id="booking-'.$equipment->id.'"', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee(route('bookings.store', $equipment))
            ->assertSee('Quantity (hr)')
            ->assertSee('<strong>Equipment Name:</strong> Corn Planter', false)
            ->assertSee('<strong>Equipment Location:</strong> Bayugan City', false)
            ->assertSee('<strong>Category:</strong>', false)
            ->assertSee('<strong>Provider:</strong>', false)
            ->assertSee('<strong>Operator/Driver:</strong>', false)
            ->assertSee('<form class="customer-booking-message-form" method="POST" action="'.route('equipment.conversations.open', $equipment).'">', false)
            ->assertSee('customer-booking-message-button">Message</button>', false)
            ->assertSee('Additional Notes (Optional)')
            ->assertSee('data-booking-total', false)
            ->assertSee('Booking Details');
    }

    public function test_equipment_details_page_shows_the_same_booking_fields(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'price_type' => 'hc',
        ]);

        $this->actingAs($customer)
            ->get(route('equipment.show', $equipment))
            ->assertOk()
            ->assertSee('Farm Location')
            ->assertSee('Quantity (hc)')
            ->assertSee('Additional Notes (Optional)')
            ->assertSee('name="quantity"', false)
            ->assertSee('data-booking-total', false);
    }

    public function test_equipment_marketplace_filters_by_search_and_location(): void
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

        $this->actingAs($customer)
            ->get(route('equipment.index', ['search' => 'planter', 'location' => 'barobo']))
            ->assertOk()
            ->assertSee('Nearby services (1)')
            ->assertSee('Corn Planter')
            ->assertDontSee('Rotary Tiller')
            ->assertDontSee('Corn Harvester')
            ->assertSee('value="planter"', false)
            ->assertSee('value="barobo"', false)
            ->assertSee('data-open-modal="booking-'.$matchingEquipment->id.'"', false);
    }

    public function test_explore_shows_all_available_equipment_and_transportation_without_pagination(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        foreach (range(1, 13) as $number) {
            Equipment::factory()->for($provider, 'provider')->create([
                'name' => 'Marketplace Equipment '.$number,
            ]);
        }
        $firstTransport = TransportationService::factory()->for($provider, 'provider')->create([
            'name' => 'Marketplace Transport One',
        ]);
        $secondTransport = TransportationService::factory()->for($provider, 'provider')->create([
            'name' => 'Marketplace Transport Two',
        ]);

        $response = $this->actingAs($customer)->get(route('equipment.index'));

        $response->assertOk()
            ->assertSee('Nearby services (15)')
            ->assertSee('Marketplace Equipment 13')
            ->assertSee($firstTransport->name)
            ->assertSee($secondTransport->name)
            ->assertDontSee('pagination-wrap');
        $this->assertSame(15, substr_count($response->getContent(), 'class="service-card customer-nearby-card"'));
    }

    public function test_equipment_marketplace_rejects_locations_without_available_listings(): void
    {
        $customer = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer)
            ->get(route('equipment.index', ['location' => 'Unknown location']))
            ->assertRedirect()
            ->assertSessionHasErrors('location');
    }

    public function test_customer_bookings_show_rental_record_filters_and_cancellation_status(): void
    {
        $provider = User::factory()->create(['role' => 'provider', 'name' => 'Local Provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $otherCustomer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Corn Planter',
            'operator_name' => 'Farm Operator',
            'location' => 'Barobo',
            'daily_rate' => 1500,
            'image' => 'Corn Planter.jpg',
        ]);

        foreach (['pending', 'confirmed', 'completed', 'declined', 'cancelled'] as $status) {
            $booking = Booking::factory()->for($equipment)->for($customer, 'customer')->create(['status' => $status]);

            if ($status === 'pending') {
                $pendingBooking = $booking;
            }
        }
        $completedBooking = Booking::query()->where('equipment_id', $equipment->id)->where('status', 'completed')->firstOrFail();
        BookingReview::factory()->create([
            'booking_id' => $completedBooking->id,
            'reviewer_id' => $customer->id,
            'reviewed_user_id' => $provider->id,
            'reviewer_role' => 'user',
            'rating' => 5,
        ]);

        $otherEquipment = Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Private Customer Rental',
        ]);
        Booking::factory()->for($otherEquipment)->for($otherCustomer, 'customer')->create([
            'status' => 'cancelled',
        ]);

        $this->actingAs($customer)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertDontSee('<h2>My Bookings</h2>', false)
            ->assertDontSee('Rental records')
            ->assertDontSee('Track your equipment bookings and provider responses.')
            ->assertSee('All')
            ->assertSee('Approved')
            ->assertSee('Pending')
            ->assertSee('Completed')
            ->assertSee('Declined')
            ->assertSee('Cancelled')
            ->assertSee('Search bookings')
            ->assertSee('Newest first')
            ->assertSee('Oldest first')
            ->assertSee('customer-booking-sort-icon', false)
            ->assertDontSee('<button class="btn btn-sm btn-outline" type="submit">Search</button>', false)
            ->assertSee('data-customer-booking-search', false)
            ->assertSee('5 bookings')
            ->assertDontSee('class="booking-person-icon"', false)
            ->assertSee('<strong>Date Rented:</strong>', false)
            ->assertSee('<strong>Destination:</strong>', false)
            ->assertSee('<strong>Operator:</strong>', false)
            ->assertSee('<strong>Provider:</strong>', false)
            ->assertSee('<strong>Provider:</strong> <span>Local Provider <span aria-label="5 total stars received">★ 5</span></span>', false)
            ->assertSee('Operator:</strong> Farm Operator', false)
            ->assertSee('<strong>Rental Rate: ₱1,500.00 / day</strong>', false)
            ->assertDontSee('<strong>Rental Rate:</strong>', false)
            ->assertSee(route('bookings.show', $pendingBooking))
            ->assertSee('View booking')
            ->assertSee('data-open-modal="equipment-booking-details-'.$pendingBooking->id.'"', false)
            ->assertSee('id="equipment-booking-details-'.$pendingBooking->id.'"', false)
            ->assertSee('Open booking page')
            ->assertSee('alt="Corn Planter"', false)
            ->assertSee('images/agrihub/Corn Planter.jpg')
            ->assertSee(route('equipment.show', $equipment))
            ->assertDontSee('Private Customer Rental');

        $this->get(route('bookings.index', ['status' => 'cancelled']))
            ->assertOk()
            ->assertSee('Cancelled')
            ->assertSee('Corn Planter')
            ->assertSee('1 booking')
            ->assertDontSee('Private Customer Rental');
    }

    public function test_customer_approved_filter_shows_confirmed_bookings_only(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $pendingEquipment = Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Pending Water Pump',
        ]);
        Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'confirmed',
        ]);
        Booking::factory()->for($pendingEquipment)->for($customer, 'customer')->create([
            'status' => 'pending',
        ]);

        $this->actingAs($customer)
            ->get(route('bookings.index', ['status' => 'approved']))
            ->assertOk()
            ->assertSee($equipment->name)
            ->assertSee('Approved')
            ->assertSee('1 booking')
            ->assertDontSee('Pending Water Pump');
    }

    public function test_customer_can_search_bookings_and_sort_oldest_first(): void
    {
        $provider = User::factory()->create(['role' => 'provider', 'name' => 'Local Provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Corn Planter',
            'location' => 'Barobo',
        ]);
        Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'start_date' => '2031-02-01',
            'end_date' => '2031-02-01',
            'created_at' => '2026-01-01 10:00:00',
        ]);
        Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'start_date' => '2031-02-02',
            'end_date' => '2031-02-02',
            'created_at' => '2026-02-01 10:00:00',
        ]);
        $otherEquipment = Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Water Pump',
        ]);
        Booking::factory()->for($otherEquipment)->for($customer, 'customer')->create();

        $this->actingAs($customer)
            ->get(route('bookings.index', [
                'search' => 'corn',
                'sort' => 'oldest',
            ]))
            ->assertOk()
            ->assertSeeInOrder(['Corn Planter', 'February 1, 2031', 'Corn Planter', 'February 2, 2031'])
            ->assertSee('value="corn"', false)
            ->assertSee('value="oldest" selected', false)
            ->assertDontSee('Water Pump')
            ->assertSee('2 bookings');
    }

    public function test_customer_bookings_reject_unsupported_filters(): void
    {
        $customer = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer)
            ->get(route('bookings.index', ['status' => 'invalid']))
            ->assertRedirect()
            ->assertSessionHasErrors('status');
    }

    public function test_provider_cannot_change_a_booking_for_another_provider(): void
    {
        $owner = User::factory()->create(['role' => 'provider']);
        $intruder = User::factory()->create(['role' => 'provider']);
        $farmer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($owner, 'provider')->create();
        $booking = Booking::factory()->for($equipment)->for($farmer, 'customer')->create();

        $this->actingAs($intruder)
            ->patch(route('bookings.status', $booking), ['status' => 'confirmed'])
            ->assertNotFound();

        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_provider_cannot_confirm_overlapping_booking_dates(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $farmer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        Booking::factory()->for($equipment)->for($farmer, 'customer')->create([
            'start_date' => '2031-02-01',
            'end_date' => '2031-02-03',
            'status' => 'confirmed',
        ]);
        $requestedBooking = Booking::factory()->for($equipment)->for($farmer, 'customer')->create([
            'start_date' => '2031-02-03',
            'end_date' => '2031-02-04',
        ]);

        $this->actingAs($provider)
            ->patch(route('bookings.status', $requestedBooking), ['status' => 'confirmed'])
            ->assertSessionHasErrors('status');

        $this->assertSame('pending', $requestedBooking->fresh()->status);
    }

    public function test_customer_cannot_request_equipment_for_confirmed_booking_dates(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'start_date' => '2031-02-10',
            'end_date' => '2031-02-12',
            'status' => 'confirmed',
        ]);

        $this->actingAs($customer)
            ->post(route('bookings.store', $equipment), [
                'start_date' => '2031-02-12',
                'quantity' => 2,
                'farm_location' => 'North Field',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('start_date');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_customer_can_cancel_only_their_pending_equipment_request(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $otherCustomer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $pendingBooking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'pending',
        ]);

        $this->actingAs($otherCustomer)
            ->patch(route('bookings.cancel', $pendingBooking))
            ->assertNotFound();

        $this->actingAs($customer)
            ->patch(route('bookings.cancel', $pendingBooking))
            ->assertRedirect()
            ->assertSessionHas('status', 'Equipment request cancelled.');

        $this->assertSame('cancelled', $pendingBooking->fresh()->status);

        $this->patch(route('bookings.cancel', $pendingBooking))
            ->assertSessionHasErrors('booking');
    }

    public function test_user_can_update_their_profile(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'contact_number' => '09171234567',
                'address' => 'Barobo, Surigao del Sur',
            ])
            ->assertRedirect();

        $this->assertSame('09171234567', $user->fresh()->contact_number);
        $this->assertSame('Barobo, Surigao del Sur', $user->fresh()->address);
        $this->assertDatabaseHas('locations', ['name' => 'Barobo, Surigao del Sur']);
    }

    public function test_farmer_can_start_a_conversation_and_only_participants_can_read_it(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $farmer = User::factory()->create(['role' => 'user']);
        $outsider = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();

        $response = $this->actingAs($farmer)
            ->post(route('messages.start', $equipment), ['body' => 'Could I rent this next week?']);

        $conversation = Conversation::firstOrFail();
        $response->assertRedirect(route('messages.show', $conversation));
        $providerNotification = $provider->notifications()->firstOrFail();
        $this->assertSame(MessageReceived::class, $providerNotification->type);
        $this->assertSame('Farmer', $providerNotification->data['sender_role']);
        $this->actingAs($provider)
            ->get(route('provider.dashboard'))
            ->assertOk()
            ->assertSee('New message from Farmer')
            ->assertSee('Could I rent this next week?');
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $farmer->id,
            'body' => 'Could I rent this next week?',
        ]);

        $this->actingAs($outsider)
            ->get(route('messages.show', $conversation))
            ->assertNotFound();

        $this->actingAs($provider)
            ->get(route('messages.show', $conversation))
            ->assertOk()
            ->assertSee('(Farmer)');

        $this->actingAs($provider)
            ->post(route('messages.store', $conversation), ['body' => 'Yes, it is available.'])
            ->assertRedirect();
        $farmerNotification = $farmer->notifications()->firstOrFail();
        $this->assertSame(MessageReceived::class, $farmerNotification->type);
        $this->assertSame('Provider', $farmerNotification->data['sender_role']);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $provider->id,
            'body' => 'Yes, it is available.',
        ]);

        $this->actingAs($farmer)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('New message from Provider')
            ->assertSee('Yes, it is available.');

        $this->post(route('notifications.open', $farmerNotification->id))
            ->assertRedirect(route('messages.show', $conversation));
        $this->assertNotNull($farmerNotification->fresh()->read_at);
    }

    public function test_customer_can_open_equipment_conversation_without_sending_a_message(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();

        $response = $this->actingAs($customer)
            ->post(route('equipment.conversations.open', $equipment));

        $conversation = Conversation::firstOrFail();
        $response->assertRedirect(route('messages.show', $conversation));
        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'equipment_id' => null,
        ]);
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_provider_can_save_an_optional_equipment_purchase_date(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);

        $this->actingAs($provider)
            ->get(route('provider.equipment.create'))
            ->assertOk()
            ->assertSee('Purchase Date')
            ->assertSee('name="purchase_date"', false)
            ->assertSee('name="price_type"', false)
            ->assertSee('name="operator_name"', false);

        $this->post(route('provider.equipment.store'), [
            'name' => 'Farm Tractor',
            'category' => 'Tractor',
            'description' => 'A tractor for field work.',
            'location' => 'North Valley',
            'operator_name' => 'Juan Operator',
            'daily_rate' => 100,
            'price_type' => 'day',
            'image' => 'Utility Tractor.jpeg',
            'is_available' => '1',
            'purchase_date' => '2020-06-15',
        ])->assertRedirect(route('provider.equipment.index'));

        $equipment = Equipment::query()->where('provider_id', $provider->id)->firstOrFail();
        $this->assertSame('Farm Tractor', $equipment->name);
        $this->assertSame('Juan Operator', $equipment->operator_name);
        $this->assertSame('day', $equipment->price_type);
        $this->assertSame('2020-06-15', $equipment->purchase_date->toDateString());
    }

    public function test_provider_can_upload_an_equipment_image(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);

        $this->actingAs($provider)->post(route('provider.equipment.store'), [
            'name' => 'Uploaded Tractor',
            'category' => 'Tractor',
            'description' => 'A tractor with a provider uploaded image.',
            'location' => 'North Valley',
            'daily_rate' => 125,
            'price_type' => 'hr',
            'is_available' => '1',
            'image_upload' => UploadedFile::fake()->image('tractor.jpg'),
        ])->assertRedirect(route('provider.equipment.index'));

        $equipment = Equipment::query()->where('provider_id', $provider->id)->firstOrFail();
        $this->assertSame('hr', $equipment->price_type);
        $this->assertNotEmpty($equipment->image);
        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'image' => $equipment->image,
        ]);
        $this->assertFileExists(public_path('images/agrihub/'.$equipment->image));

        @unlink(public_path('images/agrihub/'.$equipment->image));
    }

    public function test_provider_can_capture_and_preview_a_replacement_equipment_image(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'image' => 'Utility Tractor.jpeg',
        ]);

        $this->actingAs($provider)
            ->get(route('provider.equipment.edit', $equipment))
            ->assertOk()
            ->assertSee('data-equipment-image-preview', false)
            ->assertSee('<div class="equipment-image-picker" data-equipment-image-picker>', false)
            ->assertSee('images/agrihub/Utility Tractor.jpeg');

        $this->put(route('provider.equipment.update', $equipment), [
            'name' => $equipment->name,
            'category' => $equipment->category,
            'description' => $equipment->description,
            'location' => $equipment->location,
            'operator_name' => $equipment->operator_name,
            'daily_rate' => $equipment->daily_rate,
            'price_type' => 'trip',
            'is_available' => '1',
            'camera_upload' => UploadedFile::fake()->image('captured-tractor.jpg'),
        ])->assertRedirect(route('provider.equipment.index'));

        $updatedEquipment = $equipment->fresh();
        $this->assertSame('trip', $updatedEquipment->price_type);
        $this->assertNotEmpty($updatedEquipment->image);
        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'image' => $updatedEquipment->image,
        ]);
        $this->assertFileExists(public_path('images/agrihub/'.$updatedEquipment->image));

        @unlink(public_path('images/agrihub/'.$updatedEquipment->image));
    }

    public function test_provider_can_update_equipment_from_manage_info_with_a_photo(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'image' => 'Utility Tractor.jpeg',
            'price_type' => 'day',
        ]);

        $response = $this->actingAs($provider)
            ->get(route('provider.equipment.index'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="image_upload"', false)
            ->assertSee('name="camera_upload"', false)
            ->assertSee('name="operator_name"', false)
            ->assertSee('id="equipment-price-type-'.$equipment->id.'" name="price_type"', false)
            ->assertSee('images/agrihub/Utility Tractor.jpeg');

        $content = $response->getContent();
        $formStart = strpos($content, 'action="'.route('provider.equipment.update', $equipment).'"');
        $imageField = strpos($content, 'class="field full equipment-manage-image-field"', $formStart);
        $nameField = strpos($content, 'id="equipment-name-'.$equipment->id.'"', $formStart);

        $this->assertNotFalse($formStart);
        $this->assertNotFalse($imageField);
        $this->assertNotFalse($nameField);
        $this->assertLessThan($nameField, $imageField);

        $this->withHeader('Accept', 'application/json')
            ->post(route('provider.equipment.update', $equipment), [
                '_method' => 'PUT',
                'name' => $equipment->name,
                'category' => $equipment->category,
                'description' => $equipment->description,
                'location' => $equipment->location,
                'operator_name' => 'Updated Operator',
                'daily_rate' => 135,
                'price_type' => 'trip',
                'is_available' => '1',
                'image_upload' => UploadedFile::fake()->image('managed-tractor.jpg'),
            ])
            ->assertOk()
            ->assertJson(['message' => 'Equipment listing updated.']);

        $updatedEquipment = $equipment->fresh();
        $this->assertSame('Updated Operator', $updatedEquipment->operator_name);
        $this->assertSame('trip', $updatedEquipment->price_type);
        $this->assertNotSame('Utility Tractor.jpeg', $updatedEquipment->image);
        $this->assertFileExists(public_path('images/agrihub/'.$updatedEquipment->image));

        $this->get(route('provider.equipment.index'))
            ->assertOk()
            ->assertSee('src="'.asset('images/agrihub/'.$updatedEquipment->image).'"', false)
            ->assertSee('₱135.00 / trip');

        @unlink(public_path('images/agrihub/'.$updatedEquipment->image));
    }

    public function test_provider_cannot_set_an_equipment_purchase_date_in_the_future(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);

        $this->actingAs($provider)
            ->from(route('provider.equipment.create'))
            ->post(route('provider.equipment.store'), [
                'name' => 'Farm Tractor',
                'category' => 'Tractor',
                'description' => 'A tractor for field work.',
                'location' => 'North Valley',
                'daily_rate' => 100,
                'is_available' => '1',
                'purchase_date' => now()->addDay()->toDateString(),
            ])
            ->assertRedirect(route('provider.equipment.create'))
            ->assertSessionHasErrors('purchase_date');

        $this->assertDatabaseCount('equipment', 0);
    }

    public function test_customer_reuses_existing_equipment_conversation_when_opening_it(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $conversation = Conversation::factory()
            ->for($customer, 'customer')
            ->for($provider, 'provider')
            ->for($equipment)
            ->create();

        $this->actingAs($customer)
            ->post(route('equipment.conversations.open', $equipment))
            ->assertRedirect(route('messages.show', $conversation));

        $this->assertDatabaseCount('conversations', 1);
        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'equipment_id' => null,
        ]);
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_provider_cannot_open_an_equipment_conversation_as_a_customer(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $otherProvider = User::factory()->create(['role' => 'provider']);
        $equipment = Equipment::factory()->for($otherProvider, 'provider')->create();

        $this->actingAs($provider)
            ->post(route('equipment.conversations.open', $equipment))
            ->assertForbidden();

        $this->assertDatabaseCount('conversations', 0);
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_guest_is_redirected_to_login_when_opening_an_equipment_conversation(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();

        $this->post(route('equipment.conversations.open', $equipment))
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('conversations', 0);
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_provider_messages_page_shows_conversation_preview_without_manual_new_message_form(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create([
            'role' => 'user',
            'name' => 'Farm Customer',
        ]);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $conversation = Conversation::factory()
            ->for($customer, 'customer')
            ->for($provider, 'provider')
            ->for($equipment)
            ->create();
        $conversation->messages()->create([
            'sender_id' => $customer->id,
            'body' => 'Please call me.',
        ]);

        $this->actingAs($provider)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('1 conversation')
            ->assertSee('<h2>Messages</h2>', false)
            ->assertDontSee('Keep conversations with farmers and providers in one place.')
            ->assertDontSee('New message')
            ->assertDontSee('Select customer')
            ->assertSee('Farm Customer')
            ->assertSee('(Farmer)')
            ->assertSee('Please call me.')
            ->assertDontSee($equipment->name)
            ->assertSee($conversation->updated_at->format('M j'))
            ->assertSee(route('messages.show', $conversation));
    }

    public function test_customer_message_search_matches_contacts_roles_visible_history_and_admin_support(): void
    {
        $provider = User::factory()->create(['role' => 'provider', 'name' => 'Searchable Provider']);
        $customer = User::factory()->create(['role' => 'user', 'name' => 'Searchable Customer']);
        $conversation = Conversation::factory()
            ->for($customer, 'customer')
            ->for($provider, 'provider')
            ->create();
        $hiddenMessage = $conversation->messages()->create([
            'sender_id' => $provider->id,
            'body' => 'Hidden archived phrase.',
        ]);
        DB::table('conversations')
            ->where('id', $conversation->id)
            ->update(['hidden_for_customer_through_message_id' => $hiddenMessage->id]);
        $conversation->messages()->create([
            'sender_id' => $provider->id,
            'body' => 'Visible current phrase.',
        ]);

        for ($index = 0; $index < 12; $index++) {
            $otherProvider = User::factory()->create(['role' => 'provider']);
            Conversation::factory()
                ->for($customer, 'customer')
                ->for($otherProvider, 'provider')
                ->create(['updated_at' => now()->addSeconds($index + 1)]);
        }

        $admin = User::factory()->create(['role' => 'admin']);
        $supportReport = Complaint::factory()->for($customer)->create([
            'admin_response' => 'Support history contains a unique support phrase.',
            'responded_at' => now(),
        ]);
        $supportReport->responses()->create([
            'admin_id' => $admin->id,
            'sender_role' => 'admin',
            'body' => 'Support history contains a unique support phrase.',
        ]);

        $this->actingAs($customer)
            ->get(route('messages.index', ['search' => 'Hidden archived phrase']))
            ->assertOk()
            ->assertSee('0 conversations')
            ->assertDontSee(route('messages.show', $conversation), false);

        $this->get(route('messages.index', ['search' => 'Visible current phrase']))
            ->assertOk()
            ->assertSee('1 conversation')
            ->assertSee(route('messages.show', $conversation), false)
            ->assertSee('Visible current phrase.');

        $ajaxResponse = $this->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('messages.index', ['search' => 'Visible current phrase']))
            ->assertOk()
            ->assertJsonStructure(['countHtml', 'listHtml']);
        $this->assertStringContainsString('1 conversation', $ajaxResponse->json('countHtml'));
        $this->assertStringContainsString(route('messages.show', $conversation), $ajaxResponse->json('listHtml'));

        $this->withHeader('X-Requested-With', '')
            ->get(route('messages.index', ['search' => 'Support history contains a unique support phrase']))
            ->assertOk()
            ->assertSee('/messages/support/'.$supportReport->id, false)
            ->assertSee('1 conversation');

        $this->get(route('messages.index', ['search' => 'Provider']))
            ->assertOk()
            ->assertSee('13 conversations')
            ->assertSee('search=Provider');
    }

    public function test_customer_messages_page_shows_conversations_without_manual_provider_selector(): void
    {
        $provider = User::factory()->create(['role' => 'provider', 'name' => 'Farm Provider']);
        $otherProvider = User::factory()->create(['role' => 'provider', 'name' => 'Second Provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $otherCustomer = User::factory()->create(['role' => 'user', 'name' => 'Other Customer']);
        $conversation = Conversation::factory()
            ->for($customer, 'customer')
            ->for($provider, 'provider')
            ->create(['equipment_id' => null]);
        $conversation->messages()->create([
            'sender_id' => $provider->id,
            'body' => 'Palihog ko.',
        ]);

        $this->actingAs($customer)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('1 conversation')
            ->assertDontSee('New message')
            ->assertDontSee('Select provider')
            ->assertDontSee('Second Provider')
            ->assertDontSee('Send Message')
            ->assertSee('Farm Provider')
            ->assertSee('(Provider)')
            ->assertSee('Palihog ko.')
            ->assertSee($conversation->updated_at->format('M j'))
            ->assertSee(route('messages.show', $conversation))
            ->assertSee(route('messages.destroy', $conversation))
            ->assertSee('data-open-modal="delete-conversation-confirmation"', false)
            ->assertSee('id="delete-conversation-confirmation"', false)
            ->assertSee('Delete conversation?', false)
            ->assertDontSee('onsubmit="return confirm(', false)
            ->assertSee('aria-label="Delete conversation with Farm Provider"', false)
            ->assertDontSee('Other Customer');
    }

    public function test_message_thread_uses_a_compact_back_to_messages_button(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $conversation = Conversation::factory()
            ->for($customer, 'customer')
            ->for($provider, 'provider')
            ->create(['equipment_id' => null]);

        $this->actingAs($customer)
            ->get(route('messages.show', $conversation))
            ->assertOk()
            ->assertSee('aria-label="Back to messages"', false)
            ->assertSee('class="customer-thread-back"', false)
            ->assertSee('href="'.route('messages.index').'"', false)
            ->assertSee(asset('images/agrihub/conversation-back-icon.png'), false);
    }

    public function test_customer_can_hide_old_messages_and_restore_the_conversation_after_sending_again(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $outsider = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $transportationService = TransportationService::factory()->for($provider, 'provider')->create();
        $conversation = Conversation::factory()
            ->for($customer, 'customer')
            ->for($provider, 'provider')
            ->create(['equipment_id' => null]);
        $oldMessage = $conversation->messages()->create([
            'sender_id' => $provider->id,
            'body' => 'I can still reply.',
        ]);

        $this->actingAs($outsider)
            ->delete(route('messages.destroy', $conversation))
            ->assertNotFound();

        $this->actingAs($customer)
            ->delete(route('messages.destroy', $conversation))
            ->assertRedirect(route('messages.index'))
            ->assertSessionHas('status', 'Conversation removed from your message list.');

        $this->assertDatabaseMissing('conversations', [
            'id' => $conversation->id,
            'hidden_for_customer_at' => null,
        ]);
        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'hidden_for_provider_at' => null,
        ]);
        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'hidden_for_customer_through_message_id' => $oldMessage->id,
        ]);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'body' => 'I can still reply.',
        ]);

        $this->actingAs($customer)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('0 conversations')
            ->assertDontSee(route('messages.show', $conversation));

        $this->actingAs($provider)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('1 conversation')
            ->assertSee(route('messages.show', $conversation))
            ->assertSee('I can still reply.');

        $this->actingAs($customer)
            ->post(route('equipment.conversations.open', $equipment))
            ->assertRedirect(route('messages.show', $conversation));

        $this->actingAs($customer)
            ->post(route('transportation.conversations.open', $transportationService))
            ->assertRedirect(route('messages.show', $conversation));

        $this->actingAs($customer)
            ->post(route('messages.start', $equipment), ['body' => 'I am continuing this conversation.'])
            ->assertRedirect(route('messages.show', $conversation));

        $this->actingAs($customer)
            ->get(route('messages.show', $conversation))
            ->assertOk()
            ->assertSee('I am continuing this conversation.')
            ->assertDontSee('I can still reply.');

        $this->actingAs($provider)
            ->get(route('messages.show', $conversation))
            ->assertOk()
            ->assertSee('I can still reply.')
            ->assertSee('I am continuing this conversation.');

        $this->assertDatabaseCount('conversations', 1);
        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'hidden_for_provider_at' => null,
        ]);
        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'hidden_for_customer_at' => null,
        ]);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $customer->id,
            'body' => 'I am continuing this conversation.',
        ]);

        $this->actingAs($customer)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('1 conversation')
            ->assertSee(route('messages.show', $conversation))
            ->assertSee('I am continuing this conversation.');

        $this->actingAs($provider)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('1 conversation')
            ->assertSee(route('messages.show', $conversation))
            ->assertSee('I am continuing this conversation.');
    }

    public function test_provider_can_hide_old_messages_and_restore_the_conversation_when_a_reply_arrives(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $conversation = Conversation::factory()
            ->for($customer, 'customer')
            ->for($provider, 'provider')
            ->create(['equipment_id' => null]);
        $oldMessage = $conversation->messages()->create([
            'sender_id' => $customer->id,
            'body' => 'Old customer message.',
        ]);

        $this->actingAs($provider)
            ->delete(route('messages.destroy', $conversation))
            ->assertRedirect(route('messages.index'));

        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'hidden_for_customer_at' => null,
        ]);
        $this->assertDatabaseMissing('conversations', [
            'id' => $conversation->id,
            'hidden_for_provider_at' => null,
        ]);
        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'hidden_for_provider_through_message_id' => $oldMessage->id,
        ]);

        $this->actingAs($customer)
            ->post(route('messages.store', $conversation), ['body' => 'Following up after the provider hid this chat.'])
            ->assertRedirect();

        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'hidden_for_provider_at' => null,
        ]);
        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'hidden_for_customer_at' => null,
        ]);

        $this->actingAs($customer)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('1 conversation')
            ->assertSee(route('messages.show', $conversation));

        $this->actingAs($provider)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('1 conversation')
            ->assertSee(route('messages.show', $conversation))
            ->assertSee('Following up after the provider hid this chat.');

        $this->actingAs($provider)
            ->get(route('messages.show', $conversation))
            ->assertOk()
            ->assertSee('Following up after the provider hid this chat.')
            ->assertDontSee('Old customer message.');

        $this->actingAs($customer)
            ->get(route('messages.show', $conversation))
            ->assertOk()
            ->assertSee('Old customer message.')
            ->assertSee('Following up after the provider hid this chat.');
    }

    public function test_customer_can_start_a_direct_conversation_with_a_provider(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($customer)
            ->post(route('messages.start-direct'), [
                'provider_id' => $provider->id,
                'body' => 'Is the equipment available?',
            ]);

        $conversation = Conversation::firstOrFail();
        $response->assertRedirect(route('messages.show', $conversation))
            ->assertSessionHas('status', 'Message sent.');
        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'equipment_id' => null,
        ]);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $customer->id,
            'body' => 'Is the equipment available?',
        ]);
    }

    public function test_provider_can_start_a_direct_conversation_with_a_customer(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($provider)
            ->post(route('messages.start-direct'), [
                'customer_id' => $customer->id,
                'body' => 'Palihog ko.',
            ]);

        $conversation = Conversation::firstOrFail();
        $response->assertRedirect(route('messages.show', $conversation))
            ->assertSessionHas('status', 'Message sent.');
        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'equipment_id' => null,
        ]);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $provider->id,
            'body' => 'Palihog ko.',
        ]);
    }

    public function test_provider_direct_message_reuses_existing_customer_conversation(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $conversation = Conversation::factory()
            ->for($customer, 'customer')
            ->for($provider, 'provider')
            ->create(['equipment_id' => null]);

        $this->actingAs($provider)
            ->post(route('messages.start-direct'), [
                'customer_id' => $customer->id,
                'body' => 'Following up.',
            ])
            ->assertRedirect(route('messages.show', $conversation));

        $this->assertDatabaseCount('conversations', 1);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $provider->id,
            'body' => 'Following up.',
        ]);
    }

    public function test_provider_cannot_start_direct_message_with_non_customer_account(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $otherProvider = User::factory()->create(['role' => 'provider']);

        $this->actingAs($provider)
            ->post(route('messages.start-direct'), [
                'customer_id' => $otherProvider->id,
                'body' => 'Hello.',
            ])
            ->assertSessionHasErrors('customer_id');

        $this->assertDatabaseCount('conversations', 0);
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_customer_cannot_start_direct_message_with_another_customer(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $otherCustomer = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer)
            ->post(route('messages.start-direct'), [
                'provider_id' => $otherCustomer->id,
                'body' => 'Hello.',
            ])
            ->assertSessionHasErrors('provider_id');

        $this->assertDatabaseCount('conversations', 0);
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_provider_can_create_and_permanently_delete_only_owned_listings(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $intruder = User::factory()->create(['role' => 'provider']);

        $this->actingAs($provider)
            ->get(route('provider.equipment.index'))
            ->assertOk()
            ->assertSee('data-open-modal="add-machinery-modal"', false)
            ->assertSee('id="add-machinery-modal"', false)
            ->assertSee('action="'.route('provider.equipment.store').'"', false)
            ->assertSee('<div class="equipment-image-picker" data-equipment-image-picker>', false)
            ->assertSee('equipment-manage-image-placeholder', false)
            ->assertSee('name="image_upload"', false)
            ->assertSee('name="camera_upload"', false)
            ->assertSee('id="listing-search"', false)
            ->assertSee('No result, try another.');

        $this->actingAs($provider)
            ->post(route('provider.equipment.store'), [
                'name' => 'Corn Planter',
                'category' => 'Planting',
                'description' => 'A maintained planter.',
                'location' => 'Central Valley',
                'operator_name' => 'Field Operator',
                'daily_rate' => 75,
                'image_upload' => UploadedFile::fake()->image('Corn Planter.jpg'),
            ])
            ->assertRedirect(route('provider.equipment.index'));

        $equipment = Equipment::where('name', 'Corn Planter')->firstOrFail();
        $uploadedImage = $equipment->image;
        $this->assertFileExists(public_path('images/agrihub/'.$uploadedImage));

        $this->actingAs($provider)
            ->get(route('provider.equipment.index'))
            ->assertOk()
            ->assertSeeInOrder(['Owned Machinery', 'Owned Transportation', 'Under Maintenance'])
            ->assertSee('<select id="equipment-category-'.$equipment->id.'" name="category" required>', false)
            ->assertSee('Planting (Current)', false);

        $this->assertSame($provider->id, $equipment->provider_id);
        $this->assertSame('Field Operator', $equipment->operator_name);
        $this->assertTrue($equipment->is_available);

        $farmer = User::factory()->create(['role' => 'user']);
        $booking = Booking::factory()
            ->for($equipment)
            ->for($farmer, 'customer')
            ->create(['status' => 'completed']);
        $booking->equipmentReview()->create([
            'equipment_id' => $equipment->id,
            'reviewer_id' => $farmer->id,
            'rating' => 5,
            'review' => 'Reliable equipment.',
        ]);
        $equipment->update(['is_available' => false]);

        $this->actingAs($provider)
            ->get(route('provider.equipment.index'))
            ->assertOk()
            ->assertSee('data-open-modal="delete-equipment-'.$equipment->id.'"', false)
            ->assertSee('This cannot be undone.');

        $this->actingAs($intruder)
            ->delete(route('provider.equipment.destroy', $equipment))
            ->assertNotFound();

        $this->actingAs($provider)
            ->deleteJson(route('provider.equipment.destroy', $equipment))
            ->assertOk()
            ->assertJsonPath('message', 'Listing permanently deleted.');

        $this->assertDatabaseMissing('equipment', ['id' => $equipment->id]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'equipment_id' => null,
        ]);
        $this->assertDatabaseHas('equipment_reviews', [
            'booking_id' => $booking->id,
            'equipment_id' => null,
        ]);
        $this->assertFileDoesNotExist(public_path('images/agrihub/'.$uploadedImage));

        $this->actingAs($farmer)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Deleted listing')
            ->assertDontSee('Corn Planter');

        $this->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Deleted listing')
            ->assertDontSee('Corn Planter');

        $this->get(route('equipment.index'))
            ->assertOk()
            ->assertDontSee('Corn Planter');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.equipment.index'))
            ->assertOk()
            ->assertDontSee('Corn Planter');

        $this->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee('Deleted listing')
            ->assertDontSee('Corn Planter');
    }

    public function test_provider_equipment_form_offers_upload_camera_and_price_type(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);

        $response = $this->actingAs($provider)
            ->get(route('provider.equipment.create'))
            ->assertOk()
            ->assertSee('<select id="equipment-category" name="category" required>', false)
            ->assertSee('Land Preparation &amp; Tillage', false)
            ->assertSee('<div class="equipment-image-picker" data-equipment-image-picker>', false)
            ->assertSee('equipment-manage-image-placeholder', false)
            ->assertSee('class="equipment-image-picker-toggle" type="button" data-equipment-image-menu-toggle', false)
            ->assertSee('Upload image')
            ->assertSee('Take photo')
            ->assertSee('capture="environment"', false)
            ->assertSee('name="image_upload"', false)
            ->assertSee('name="camera_upload"', false)
            ->assertSee('name="price_type"', false)
            ->assertSee('>hc</option>', false)
            ->assertSee('>hr</option>', false)
            ->assertSee('name="operator_name"', false);

        $content = $response->getContent();
        $formStart = strpos($content, '<form class="listing-form"');
        $uploadInput = strpos($content, 'name="image_upload"');
        $priceTypeInput = strpos($content, 'name="price_type"');
        $rateInput = strpos($content, 'name="daily_rate"');
        $operatorInput = strpos($content, 'name="operator_name"');
        $formEnd = strpos($content, '</form>', $formStart);

        $this->assertNotFalse($formStart);
        $this->assertNotFalse($uploadInput);
        $this->assertNotFalse($priceTypeInput);
        $this->assertNotFalse($rateInput);
        $this->assertNotFalse($operatorInput);
        $this->assertNotFalse($formEnd);
        $this->assertGreaterThan($formStart, $uploadInput);
        $this->assertLessThan($formEnd, $uploadInput);
        $this->assertLessThan($rateInput, $priceTypeInput);
        $this->assertLessThan($operatorInput, $rateInput);
    }

    public function test_authenticated_listing_page_escapes_listing_content(): void
    {
        $provider = User::factory()->create(['role' => 'provider', 'name' => '<script>alert(1)</script>']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'name' => '<script>alert(2)</script>',
            'description' => '<script>alert(3)</script>',
        ]);

        $this->actingAs($customer)
            ->get(route('equipment.show', $equipment))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(2)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(3)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(2)</script>', false)
            ->assertDontSee('<script>alert(3)</script>', false)
            ->assertSee('Booking Details');
    }
}

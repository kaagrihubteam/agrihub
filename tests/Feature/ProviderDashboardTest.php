<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingReview;
use App\Models\Conversation;
use App\Models\Equipment;
use App\Models\TransportationBooking;
use App\Models\TransportationService;
use App\Models\User;
use App\Notifications\BookingRequestReceived;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProviderDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_provider_sidebar_uses_the_required_order_without_an_issue_link(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $routes = [
            route('provider.dashboard'),
            route('provider.equipment.index'),
            route('bookings.index'),
            route('transportation.index'),
            route('messages.index'),
            route('profile.edit'),
        ];
        $html = (string) $this->actingAs($provider)
            ->get(route('provider.dashboard'))
            ->assertOk()
            ->getContent();
        $navStart = strpos($html, '<nav aria-label="Primary navigation">');
        $navEnd = strpos($html, '</nav>', $navStart);
        $navigation = substr($html, $navStart, $navEnd - $navStart);
        $positions = array_map(
            fn (string $url): int|false => strpos($navigation, 'href="'.$url.'"'),
            $routes,
        );

        $this->assertNotContains(false, $positions);
        $this->assertSame($positions, [...$positions]);
        $sortedPositions = $positions;
        sort($sortedPositions);
        $this->assertSame($sortedPositions, $positions);
        $this->assertGreaterThan(end($positions), strpos($navigation, 'Log out'));
        $this->assertStringNotContainsString('Report an Issue', $navigation);
    }

    public function test_provider_dashboard_shows_recent_booking_requests_and_messages_without_network_overview(): void
    {
        $provider = User::factory()->create(['role' => 'provider', 'name' => 'Gildo']);
        $customer = User::factory()->create(['role' => 'user', 'name' => 'Farm Customer']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Corn Planter',
            'category' => 'Planting',
            'location' => 'Central Valley',
            'operator_name' => 'Nestor Flores',
            'daily_rate' => 2100,
        ]);
        $booking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'created_at' => now()->subMinutes(2),
        ]);
        $completedBooking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'completed',
            'total_price' => '123.45',
        ]);
        BookingReview::factory()->create([
            'booking_id' => $completedBooking->id,
            'reviewer_id' => $customer->id,
            'reviewed_user_id' => $provider->id,
            'reviewer_role' => 'user',
            'rating' => 4,
            'review' => 'Reliable provider and good equipment.',
        ]);
        $secondCustomer = User::factory()->create(['role' => 'user', 'name' => 'Completed Customer']);
        $secondCompletedBooking = Booking::factory()->for($equipment)->for($secondCustomer, 'customer')->create([
            'status' => 'completed',
        ]);
        BookingReview::factory()->create([
            'booking_id' => $secondCompletedBooking->id,
            'reviewer_id' => $secondCustomer->id,
            'reviewed_user_id' => $provider->id,
            'reviewer_role' => 'user',
            'rating' => 5,
            'review' => 'Very helpful and easy to coordinate with.',
        ]);
        $transportationCustomer = User::factory()->create(['role' => 'user', 'name' => 'Transport Customer']);
        $transportationService = TransportationService::factory()
            ->for($provider, 'provider')
            ->create(['name' => 'Farm Flatbed Service']);
        TransportationBooking::factory()
            ->for($transportationService, 'transportationService')
            ->for($transportationCustomer, 'customer')
            ->create(['created_at' => now()]);

        $otherProvider = User::factory()->create(['role' => 'provider']);
        $otherProviderCustomer = User::factory()->create(['role' => 'user', 'name' => 'Other Provider Customer']);
        $otherProviderEquipment = Equipment::factory()
            ->for($otherProvider, 'provider')
            ->create(['name' => 'Other Provider Equipment']);
        Booking::factory()
            ->for($otherProviderEquipment)
            ->for($otherProviderCustomer, 'customer')
            ->create(['created_at' => now()->addMinute()]);

        $conversation = Conversation::factory()
            ->for($customer, 'customer')
            ->for($provider, 'provider')
            ->for($equipment)
            ->create();
        $conversation->messages()->create(['sender_id' => $customer->id, 'body' => 'Is it available next week?']);

        $response = $this->actingAs($provider)
            ->get(route('provider.dashboard'))
            ->assertOk()
            ->assertSee('Provider Dashboard')
            ->assertSee('Welcome to AgriHub,')
            ->assertSee('Gildo!')
            ->assertSee('aria-label="9 total stars received"', false)
            ->assertSee('<span>9</span>', false)
            ->assertSee('Log out')
            ->assertDontSee('Report an Issue')
            ->assertSee('href="'.route('profile.edit').'"', false)
            ->assertSee('is-active', false)
            ->assertSee('Active Listings')
            ->assertSee('Pending Requests')
            ->assertSee('Total Earnings')
            ->assertSee('223.45')
            ->assertSee('Quick Actions')
            ->assertSee('data-open-modal="add-machinery-modal"', false)
            ->assertSee('data-open-modal="add-transportation-modal"', false)
            ->assertSee('id="add-machinery-modal"', false)
            ->assertSee('id="add-transportation-modal"', false)
            ->assertSee('action="'.route('provider.equipment.store').'"', false)
            ->assertSee('action="'.route('provider.transportation.store').'"', false)
            ->assertSee('name="image_upload"', false)
            ->assertSee('name="camera_upload"', false)
            ->assertSee('name="vehicle_type"', false)
            ->assertSee('View Listings')
            ->assertSee('Recent Booking Requests')
            ->assertSee('Farm Customer')
            ->assertSee('Corn Planter')
            ->assertSee('Transport Customer')
            ->assertSee('Farm Flatbed Service')
            ->assertSee(route('bookings.index'))
            ->assertSee(route('transportation.bookings.index'))
            ->assertDontSee('Completed Customer')
            ->assertDontSee('Other Provider Customer')
            ->assertDontSee('Nearby services')
            ->assertSee('Recent Customer Messages')
            ->assertSee('Is it available next week?')
            ->assertSee(route('messages.show', $conversation))
            ->assertDontSee('Farm Network Overview')
            ->assertDontSee('Recently Registered Farmers')
            ->assertSee(route('messages.index'))
            ->assertSee('class="sidebar-badge">2</span>', false);

        $this->assertSame(5, substr_count($response->getContent(), '<span class="brand-rating-star">★</span>'));

        $html = (string) $response->getContent();
        $quickActionsStart = strpos($html, '<section class="panel" aria-label="Quick actions">');
        $quickActionsEnd = strpos($html, '</section>', $quickActionsStart);
        $quickActions = substr($html, $quickActionsStart, $quickActionsEnd - $quickActionsStart);
        $actionPositions = array_map(
            fn (string $label): int|false => strpos($quickActions, $label),
            [
                '+ Add Machinery Equipment',
                '+ Add Transportation Service',
                'Manage Bookings',
                'View Listings',
                'View Messages',
            ],
        );
        $this->assertNotContains(false, $actionPositions);
        $sortedActionPositions = $actionPositions;
        sort($sortedActionPositions);
        $this->assertSame($sortedActionPositions, $actionPositions);
        $this->assertModelExists($booking);
    }

    public function test_equipment_is_unavailable_when_it_has_a_confirmed_rental_today(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Corn Planter',
        ]);
        Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'confirmed',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDay()->toDateString(),
        ]);

        $this->actingAs($customer)
            ->get(route('equipment.show', $equipment))
            ->assertOk()
            ->assertSee('Unavailable');
    }

    public function test_provider_role_is_shown_in_the_sidebar_on_marketplace_pages(): void
    {
        $provider = User::factory()->create(['role' => 'provider', 'name' => 'Gildo']);

        $this->actingAs($provider)
            ->get(route('equipment.index'))
            ->assertOk()
            ->assertSee('Welcome to AgriHub,')
            ->assertSee('Gildo!')
            ->assertDontSee('Provider!');
    }

    public function test_provider_bookings_default_to_pending_and_show_renter_and_equipment_details(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create([
            'role' => 'user',
            'name' => 'Farm Customer',
            'email' => 'farmer@example.com',
        ]);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Disc Plow',
            'image' => 'DiscPlow.jpg',
            'location' => 'Lapinigan',
            'daily_rate' => 1500,
        ]);
        $pendingBooking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'total_price' => 3000,
        ]);
        $secondPendingBooking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'start_date' => '2031-02-03',
            'end_date' => '2031-02-03',
        ]);
        Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'confirmed',
        ]);

        $this->actingAs($provider)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Booking Status')
            ->assertSee('Pending')
            ->assertSee('Approved')
            ->assertSee('Declined')
            ->assertSee('Completed')
            ->assertSee('Awaiting Action')
            ->assertSee('2 Requests')
            ->assertSee('Disc Plow')
            ->assertSee('images/agrihub/DiscPlow.jpg')
            ->assertDontSee('class="booking-person-icon"', false)
            ->assertSee('Farm Customer')
            ->assertSee('farmer@example.com')
            ->assertSee('Lapinigan')
            ->assertSee('₱1,500.00')
            ->assertSee('Rental Rate / day')
            ->assertSee('✓ Approve')
            ->assertSee('Decline')
            ->assertDontSee('○ Decline')
            ->assertSee('data-open-modal="approve-booking-'.$pendingBooking->id.'"', false)
            ->assertSee('data-open-modal="decline-booking-'.$pendingBooking->id.'"', false)
            ->assertSee('id="booking-details-'.$pendingBooking->id.'"', false)
            ->assertDontSee('Booking Number')
            ->assertDontSee('Booking #')
            ->assertSee(route('bookings.messages.start', $pendingBooking))
            ->assertDontSee('Mark Completed');
    }

    public function test_provider_booking_search_covers_all_owned_booking_types_and_statuses(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $otherProvider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user', 'name' => 'Global Search Customer']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create(['name' => 'Unique Corn Planter']);
        $equipmentStatuses = ['pending', 'confirmed', 'declined', 'completed', 'cancelled'];

        $equipmentBooking = null;
        foreach ($equipmentStatuses as $status) {
            $attributes = ['status' => $status];
            if ($status === 'declined') {
                $attributes['id'] = 9127;
            }

            $booking = Booking::factory()->for($equipment)->for($customer, 'customer')->create($attributes);
            if ($status === 'declined') {
                $equipmentBooking = $booking;
            }
        }
        $service = TransportationService::factory()
            ->for($provider, 'provider')
            ->create([
                'name' => 'Unique Farm Hauler',
                'vehicle_type' => 'Special Dump Truck',
            ]);
        TransportationBooking::factory()
            ->for($service, 'transportationService')
            ->for($customer, 'customer')
            ->create(['status' => 'confirmed']);

        $otherEquipment = Equipment::factory()->for($otherProvider, 'provider')->create(['name' => 'Other Provider Listing']);
        Booking::factory()->for($otherEquipment)->for($customer, 'customer')->create(['status' => 'pending']);

        $response = $this->actingAs($provider)
            ->get(route('bookings.index', ['status' => 'pending', 'search' => 'Global Search Customer']));

        $response->assertOk()
            ->assertSee('6 matching bookings')
            ->assertDontSee('Booking Status')
            ->assertSee('Unique Corn Planter')
            ->assertSee('Unique Farm Hauler')
            ->assertSee('Pending')
            ->assertSee('Approved')
            ->assertSee('Declined')
            ->assertSee('Completed')
            ->assertSee('Cancelled')
            ->assertDontSee('Other Provider Listing')
            ->assertSee('data-open-modal="booking-details-'.$equipmentBooking->id.'"', false);

        $this->get(route('bookings.index', ['status' => 'cancelled', 'search' => 'Special Dump Truck']))
            ->assertOk()
            ->assertSee('Unique Farm Hauler')
            ->assertSee('Approved')
            ->assertDontSee('Booking Status')
            ->assertDontSee('Unique Corn Planter');

        $this->get(route('bookings.index', ['status' => 'completed', 'search' => 'Unique Corn Planter']))
            ->assertOk()
            ->assertSee('Unique Corn Planter')
            ->assertDontSee('Unique Farm Hauler');

        $this->get(route('bookings.index', ['status' => 'pending', 'search' => 'Unique Farm Hauler']))
            ->assertOk()
            ->assertSee('Unique Farm Hauler')
            ->assertDontSee('Unique Corn Planter');

        $this->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('bookings.index', ['status' => 'pending', 'search' => '9127']))
            ->assertOk()
            ->assertSee('Search Results')
            ->assertSee('booking-details-9127')
            ->assertDontSee('<html', false);

        $this->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('bookings.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Booking Status')
            ->assertSee('aria-current="page"', false)
            ->assertSee('Awaiting Action');
    }

    public function test_new_booking_request_notifies_owning_provider_and_is_visible_until_bookings_are_opened(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $otherProvider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user', 'name' => 'Farm Customer']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create(['name' => 'Corn Planter']);
        Equipment::factory()->for($otherProvider, 'provider')->create(['name' => 'Different Tractor']);

        $this->actingAs($customer)
            ->post(route('bookings.store', $equipment), [
                'start_date' => '2031-02-01',
                'quantity' => 2,
                'farm_location' => 'South Field',
                'customer_note' => 'Please call on arrival.',
            ])
            ->assertRedirect(route('bookings.index'));

        $notification = $provider->notifications()->firstOrFail();
        $this->assertSame(BookingRequestReceived::class, $notification->type);
        $this->assertSame('Farm Customer', $notification->data['customer_name']);
        $this->assertSame('Corn Planter', $notification->data['equipment_name']);
        $this->assertSame('South Field', $notification->data['farm_location']);
        $this->assertSame('Please call on arrival.', $notification->data['customer_note']);
        $this->assertDatabaseMissing('notifications', ['notifiable_id' => $otherProvider->id]);

        $this->actingAs($provider)
            ->get(route('provider.dashboard'))
            ->assertOk()
            ->assertSee('Booking requests')
            ->assertSee('Farm Customer booked Corn Planter')
            ->assertSee('Check booking screen')
            ->assertSee('aria-label="1 pending bookings"', false);

        $this->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('<strong>Farm Location:</strong> South Field', false)
            ->assertSee('<dt>Customer Note</dt><dd>Please call on arrival.</dd>', false);

        $this->actingAs($customer)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Farm Location:</strong> South Field', false)
            ->assertSee('Additional Notes:</strong> Please call on arrival.', false);

        $this->actingAs($provider)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('<strong>Renter:</strong> Farm Customer</div>', false)
            ->assertDontSee('<strong>Renter:</strong> Farm Customer · Booking #', false)
            ->assertDontSee('Booking Number');

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_booking_request_does_not_notify_provider_when_notifications_are_disabled(): void
    {
        $provider = User::factory()->create([
            'role' => 'provider',
            'notifications_enabled' => false,
        ]);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();

        $this->actingAs($customer)
            ->post(route('bookings.store', $equipment), [
                'start_date' => '2031-02-01',
                'quantity' => 2,
                'farm_location' => 'South Field',
            ])
            ->assertRedirect(route('bookings.index'));

        $this->assertDatabaseMissing('notifications', [
            'notifiable_id' => $provider->id,
            'type' => BookingRequestReceived::class,
        ]);
    }

    public function test_customer_can_view_only_their_own_booking_details(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user', 'name' => 'Farm Customer']);
        $otherCustomer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'operator_name' => 'Field Operator',
            'location' => 'Lapinigan',
            'daily_rate' => 1500,
        ]);
        $booking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'total_price' => 3000,
            'farm_location' => 'West Farm',
            'customer_note' => 'Call before operating.',
        ]);
        $otherBooking = Booking::factory()->for($equipment)->for($otherCustomer, 'customer')->create();

        $this->actingAs($customer)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Booking Details')
            ->assertSee('Lapinigan')
            ->assertSee('West Farm')
            ->assertSee('Call before operating.')
            ->assertSee('2 days')
            ->assertSee('Field Operator')
            ->assertSee('₱1,500.00 / day')
            ->assertSee('₱3,000.00')
            ->assertSee(route('bookings.index'));

        $this->get(route('bookings.show', $otherBooking))
            ->assertNotFound();
    }

    public function test_provider_approved_bookings_filter_confirmed_records_only(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $approvedBooking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'confirmed',
            'start_date' => now()->subDays(3)->toDateString(),
            'end_date' => now()->subDays(2)->toDateString(),
        ]);
        Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'pending',
        ]);

        $this->actingAs($provider)
            ->get(route('bookings.index', ['status' => 'approved']))
            ->assertOk()
            ->assertDontSee('Booking #')
            ->assertSee('Approved')
            ->assertSee('Mark Completed')
            ->assertDontSee('Awaiting Action')
            ->assertSee('1 Bookings');
    }

    public function test_provider_can_start_a_conversation_from_an_owned_booking(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $booking = Booking::factory()->for($equipment)->for($customer, 'customer')->create();

        $response = $this->actingAs($provider)
            ->post(route('bookings.messages.start', $booking));

        $conversation = Conversation::firstOrFail();
        $response->assertRedirect(route('messages.show', $conversation));
        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'equipment_id' => $equipment->id,
        ]);
    }

    public function test_provider_cannot_start_a_conversation_from_another_providers_booking(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $owner = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($owner, 'provider')->create();
        $booking = Booking::factory()->for($equipment)->for($customer, 'customer')->create();

        $this->actingAs($provider)
            ->post(route('bookings.messages.start', $booking))
            ->assertNotFound();

        $this->assertDatabaseCount('conversations', 0);
    }

    public function test_provider_explore_lists_only_owned_machinery_and_management_actions(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $otherProvider = User::factory()->create(['role' => 'provider']);
        $availableEquipment = Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Corn Planter',
            'daily_rate' => 2100,
            'created_at' => '2026-01-01 00:00:00',
        ]);
        Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Water Pump',
            'is_available' => false,
        ]);
        Equipment::factory()->for($otherProvider, 'provider')->create(['name' => 'Other Provider Tractor']);

        $this->actingAs($provider)
            ->get(route('provider.equipment.index'))
            ->assertOk()
            ->assertSee('Listings')
            ->assertSee('My Listings')
            ->assertSee('🚜 My Listing')
            ->assertDontSee('🚚 Transportation Services')
            ->assertSee('Unavailable')
            ->assertSee('2 listed')
            ->assertSee('<strong>Added:</strong> 2026', false)
            ->assertSee('<strong>Rental Rate:</strong> ₱2,100.00 / day', false)
            ->assertSee('Manage Info')
            ->assertSee('data-open-modal="manage-equipment-'.$availableEquipment->id.'"', false)
            ->assertSee('action="'.route('provider.equipment.update', $availableEquipment).'"', false)
            ->assertSee('View Details')
            ->assertSee('id="equipment-details-'.$availableEquipment->id.'"', false)
            ->assertSee('class="equipment-details-hero"', false)
            ->assertSee('images/agrihub/Corn Planter.jpg')
            ->assertSee('alt="Corn Planter"', false)
            ->assertSee('data-open-modal="delete-equipment-'.$availableEquipment->id.'"', false)
            ->assertSee('href="'.route('provider.equipment.create').'"', false)
            ->assertSee('id="add-transportation-modal"', false)
            ->assertSee('Delete')
            ->assertSee('Water Pump')
            ->assertDontSee('Other Provider Tractor')
            ->assertSee('href="'.route('provider.equipment.index').'"', false)
            ->assertSee('is-active', false);
    }

    public function test_provider_and_admin_list_all_eight_machinery_items_and_three_trucks_together(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $admin = User::factory()->create(['role' => 'admin']);

        for ($index = 1; $index <= 8; $index++) {
            Equipment::factory()->for($provider, 'provider')->create([
                'name' => 'Machinery '.$index,
                'is_available' => true,
            ]);
        }

        $truckNames = [
            'Enclosed Cargo Truck Transport Service',
            'Farm Flatbed Truck Transport Service',
            'Heavy Flatbed Truck Transport Service',
        ];
        foreach ($truckNames as $truckName) {
            TransportationService::factory()->for($provider, 'provider')->create([
                'name' => $truckName,
                'is_available' => true,
            ]);
        }

        $this->actingAs($provider)
            ->get(route('provider.dashboard'))
            ->assertOk()
            ->assertSee('<div class="num">11</div>', false);

        $this->get(route('provider.equipment.index'))
            ->assertOk()
            ->assertSee('11 listed')
            ->assertSee('<small>Owned Machinery</small><strong>8</strong>', false)
            ->assertSee('<small>Under Maintenance</small><strong>0</strong>', false)
            ->assertSee('<small>Owned Transportation</small><strong>3</strong>', false)
            ->assertSee($truckNames[0])
            ->assertSee($truckNames[1])
            ->assertSee($truckNames[2]);

        $this->actingAs($admin)
            ->get(route('admin.equipment.index'))
            ->assertOk()
            ->assertSee('11 total listings')
            ->assertSee('Machinery 1')
            ->assertSee($truckNames[0])
            ->assertSee($truckNames[1])
            ->assertSee($truckNames[2])
            ->assertDontSee('Transportation Listings');
    }

    public function test_demo_provider_listings_show_reference_rental_rates(): void
    {
        $this->seed(DemoAccountsSeeder::class);
        $provider = User::query()->where('username', 'gildo')->firstOrFail();

        $response = $this->actingAs($provider)
            ->get(route('provider.equipment.index'))
            ->assertOk();

        foreach ([
            'Corn Planter' => '₱2,100.00',
            'Disc Plow' => '₱1,500.00',
            'Field Sprayer' => '₱1,800.00',
            'Grain Dryer' => '₱3,200.00',
            'Rice Harvester' => '₱4,800.00',
            'Rotary Tiller' => '₱1,600.00',
            'Utility Tractor' => '₱5,200.00',
            'Water Pump' => '₱900.00',
        ] as $equipmentName => $rentalRate) {
            $response->assertSee($equipmentName)
                ->assertSee('<strong>Rental Rate:</strong> '.$rentalRate.' / day', false);
        }
    }

    public function test_demo_provider_can_see_pending_bookings_for_all_reference_equipment(): void
    {
        $this->seed(DemoAccountsSeeder::class);
        $provider = User::query()->where('username', 'gildo')->firstOrFail();

        $this->actingAs($provider)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('3 Requests')
            ->assertSee('Corn Planter')
            ->assertSee('Grain Dryer')
            ->assertSee('Rotary Tiller');
    }

    public function test_users_cannot_access_provider_explore(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get(route('provider.equipment.index'))
            ->assertForbidden();
    }

    public function test_guest_requests_to_provider_explore_redirect_to_login(): void
    {
        $this->get(route('provider.equipment.index'))
            ->assertRedirect(route('login'));
    }

    public function test_provider_dashboard_does_not_render_nearby_service_cards(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        Equipment::factory()->for($provider, 'provider')->create(['name' => 'Corn Planter']);

        $this->actingAs($provider)
            ->get(route('provider.dashboard'))
            ->assertOk()
            ->assertSee('Recent Booking Requests')
            ->assertSee('No recent booking requests.')
            ->assertDontSee('Nearby services')
            ->assertDontSee('provider-dashboard-equipment-card')
            ->assertDontSee('Corn Planter');
    }

    public function test_provider_dashboard_does_not_render_nearby_equipment_details_modals(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $otherProvider = User::factory()->create(['role' => 'provider']);
        Equipment::factory()->for($provider, 'provider')->create(['name' => 'Corn Planter']);
        Equipment::factory()->for($otherProvider, 'provider')->create(['name' => 'Grain Dryer']);

        $this->actingAs($provider)
            ->get(route('provider.dashboard'))
            ->assertOk()
            ->assertSee('Recent Booking Requests')
            ->assertDontSee('equipment-details-dialog')
            ->assertDontSee('data-open-modal="equipment-details-', false);
    }

    public function test_farmer_cannot_open_provider_equipment_management(): void
    {
        $farmer = User::factory()->create(['role' => 'user']);

        $this->actingAs($farmer)
            ->get(route('provider.equipment.create'))
            ->assertForbidden();
    }

    public function test_provider_dashboard_does_not_show_another_providers_booking_activity(): void
    {
        $owner = User::factory()->create(['role' => 'provider']);
        $otherProvider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user', 'name' => 'Hidden Customer']);
        $equipment = Equipment::factory()->for($owner, 'provider')->create(['name' => 'Owner Listing']);
        Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'start_date' => '2031-02-01',
            'end_date' => '2031-02-02',
        ]);

        $this->actingAs($otherProvider)
            ->get(route('provider.dashboard'))
            ->assertOk()
            ->assertDontSee('Feb 1–Feb 2');
    }
}

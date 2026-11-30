<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingReview;
use App\Models\Conversation;
use App\Models\Equipment;
use App\Models\TransportationBooking;
use App\Models\TransportationService;
use App\Models\User;
use App\Notifications\BookingStatusChanged;
use App\Notifications\TransportationBookingRequestReceived;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TransportationServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_provider_can_create_update_and_permanently_delete_an_owned_service(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $otherProvider = User::factory()->create(['role' => 'provider']);
        $attributes = [
            'name' => 'Farm Cargo Hauling',
            'vehicle_type' => 'Cargo truck',
            'capacity' => '2 tons',
            'description' => 'Transport farm supplies and harvests.',
            'service_area' => 'Central Valley',
            'operator_name' => 'Nestor Flores',
            'rate_per_day' => 1250,
            'image' => 'enclosed-cargo-truck.png',
        ];

        $this->actingAs($provider)
            ->get(route('provider.transportation.create'))
            ->assertOk()
            ->assertSee('Farm Flatbed Truck')
            ->assertSee('Operator/Driver')
            ->assertSee('value="1500.00"', false)
            ->assertSee('heavy-flatbed-truck.png');

        $this->get(route('provider.transportation.create', [
            'image' => 'heavy-flatbed-truck.png',
            'vehicle_type' => 'Heavy Flatbed Truck',
        ]))
            ->assertOk()
            ->assertSee('value="Heavy Flatbed Truck"', false)
            ->assertSee('value="heavy-flatbed-truck.png"', false);

        $this->actingAs($provider)
            ->post(route('provider.transportation.store'), $attributes)
            ->assertRedirect(route('provider.equipment.index'))
            ->assertSessionHas('status', 'Transportation service added.');

        $service = TransportationService::query()->firstOrFail();
        $this->assertSame($provider->id, $service->provider_id);

        $this->get(route('transportation.index', ['search' => 'Cargo']))
            ->assertRedirect(route('equipment.index'));

        $this->get(route('provider.equipment.index'))
            ->assertOk()
            ->assertSee('My Listings')
            ->assertDontSee('My Transportation Services')
            ->assertSee('Farm Cargo Hauling')
            ->assertSee('1 listed')
            ->assertSee('owner-listing-card', false)
            ->assertSee('images/agrihub/enclosed-cargo-truck.png')
            ->assertSee('Added:')
            ->assertSee('Rental Rate:')
            ->assertSee('Status: Available')
            ->assertSee('Manage Info')
            ->assertSee(route('provider.transportation.update', $service))
            ->assertSee('Vehicle Name *')
            ->assertSee('Save Changes')
            ->assertDontSee('Manage Service')
            ->assertDontSee('Open Service Page')
            ->assertSee(route('provider.transportation.destroy', $service))
            ->assertSee('Delete')
            ->assertDontSee('Make Unavailable');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.transportation.index'))
            ->assertOk()
            ->assertSee('Farm Cargo Hauling')
            ->assertSee('Cargo truck')
            ->assertSee('Central Valley')
            ->assertSee($provider->name)
            ->assertDontSee('href="'.route('admin.transportation.edit', $service).'"', false)
            ->assertSee('data-admin-transportation-filter-form', false)
            ->assertDontSee('>Apply</button>', false);

        $this->actingAs($provider)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Transportation Bookings (0)')
            ->assertSee('Equipment Bookings');

        $this->put(route('provider.transportation.update', $service), [
            ...$attributes,
            'name' => 'Updated Cargo Service',
            'image' => 'farm-flatbed-truck.png',
            'operator_name' => 'Updated Driver',
            'is_available' => 1,
        ])->assertRedirect(route('provider.equipment.index'));

        $this->assertDatabaseHas('transportation_services', [
            'id' => $service->id,
            'provider_id' => $provider->id,
            'name' => 'Updated Cargo Service',
            'image' => 'farm-flatbed-truck.png',
            'operator_name' => 'Updated Driver',
            'is_available' => true,
        ]);

        $customer = User::factory()->create(['role' => 'user']);
        $booking = TransportationBooking::factory()
            ->for($service)
            ->for($customer, 'customer')
            ->create();

        $this->actingAs($otherProvider)
            ->put(route('provider.transportation.update', $service), [
                ...$attributes,
                'name' => 'Unauthorized update',
            ])
            ->assertNotFound();

        $this->actingAs($otherProvider)
            ->delete(route('provider.transportation.destroy', $service))
            ->assertNotFound();

        $this->assertDatabaseHas('transportation_services', ['id' => $service->id]);

        $service->update(['is_available' => false]);
        $this->actingAs($provider)
            ->get(route('provider.equipment.index'))
            ->assertOk()
            ->assertSee('Status: Under Maintenance')
            ->assertSee('data-open-modal="delete-transportation-'.$service->id.'"', false)
            ->assertSee('This cannot be undone.');

        $this->actingAs($provider)
            ->delete(route('provider.transportation.destroy', $service))
            ->assertRedirect(route('provider.equipment.index'));

        $this->assertDatabaseMissing('transportation_services', [
            'id' => $service->id,
        ]);
        $this->assertDatabaseHas('transportation_bookings', [
            'id' => $booking->id,
            'transportation_service_id' => null,
        ]);

        $this->actingAs($provider)
            ->get(route('provider.equipment.index'))
            ->assertOk()
            ->assertDontSee('Updated Cargo Service');

        $this->actingAs($customer)
            ->get(route('transportation.index'))
            ->assertRedirect(route('equipment.index'));

        $this->actingAs($customer)
            ->get(route('equipment.index'))
            ->assertOk()
            ->assertDontSee('Updated Cargo Service');

        $this->actingAs($customer)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Deleted listing');

        $this->actingAs($admin)
            ->get(route('admin.transportation.index'))
            ->assertOk()
            ->assertDontSee('Updated Cargo Service');
    }

    public function test_provider_transportation_details_show_the_service_image_and_truck_fallback(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $serviceWithImage = TransportationService::factory()
            ->for($provider, 'provider')
            ->create([
                'name' => 'Image Cargo Service',
                'image' => 'enclosed-cargo-truck.png',
            ]);
        $serviceWithoutImage = TransportationService::factory()
            ->for($provider, 'provider')
            ->create([
                'name' => 'Unmapped Vehicle Service',
                'vehicle_type' => 'Unmapped Vehicle',
                'image' => null,
            ]);

        $this->actingAs($provider)
            ->get(route('provider.equipment.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'id="transportation-details-'.$serviceWithImage->id.'"',
                '<div class="equipment-details-hero">',
                '<img src="'.asset('images/agrihub/enclosed-cargo-truck.png').'" alt="Image Cargo Service">',
            ], false)
            ->assertSeeInOrder([
                'id="transportation-details-'.$serviceWithoutImage->id.'"',
                '<div class="equipment-details-hero">',
                '<div class="equipment-detail-placeholder" aria-hidden="true">🚚</div>',
                'Vehicle Type',
                'Manage Info',
            ], false);
    }

    public function test_provider_can_add_a_transportation_service_with_an_uploaded_photo_and_price_type(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $imageContents = file_get_contents(public_path('images/agrihub/enclosed-cargo-truck.png'));
        $this->assertIsString($imageContents);

        $page = $this->actingAs($provider)
            ->get(route('provider.equipment.index'))
            ->assertOk();

        $html = $page->getContent();
        $this->assertLessThan(
            strpos($html, 'id="new-transport-rate"'),
            strpos($html, 'id="new-transport-price-type"'),
        );
        $this->assertLessThan(
            strpos($html, 'id="new-transport-area"'),
            strpos($html, 'id="new-transport-rate"'),
        );
        $this->assertStringContainsString(
            'id="new-transport-rate" type="number" name="rate_per_day" value=""',
            $html,
        );

        $page
            ->assertSee('Vehicle Name *')
            ->assertSee('Vehicle Location *')
            ->assertSee('Farm Tractor with Trailer')
            ->assertSee('name="price_type"', false)
            ->assertSee('data-rate-unit-target="new-transport-rate-unit"', false)
            ->assertSee('id="new-transport-rate-unit">day</span>', false)
            ->assertSee('capture="environment"', false)
            ->assertSee('Under Maintenance');

        $storedImagePath = null;

        try {
            $this->actingAs($provider)
                ->post(route('provider.transportation.store'), [
                    'name' => 'Farm Tractor Hauling',
                    'vehicle_type' => 'Farm Tractor with Trailer',
                    'capacity' => '2 tons',
                    'description' => 'Hauls produce and farm equipment.',
                    'service_area' => 'Central Valley',
                    'rate_per_day' => 2400,
                    'price_type' => 'hr',
                    'is_available' => '0',
                    'image_upload' => UploadedFile::fake()->createWithContent('tractor.png', $imageContents),
                ], ['Accept' => 'application/json'])
                ->assertCreated()
                ->assertJson(['message' => 'Transportation service added.']);

            $service = TransportationService::query()->firstOrFail();
            $storedImagePath = public_path('images/agrihub/'.$service->image);

            $this->assertDatabaseHas('transportation_services', [
                'id' => $service->id,
                'provider_id' => $provider->id,
                'vehicle_type' => 'Farm Tractor with Trailer',
                'price_type' => 'hr',
                'is_available' => false,
            ]);
            $this->assertFileExists($storedImagePath);

            $this->get(route('provider.equipment.index'))
                ->assertOk()
                ->assertSee('Farm Tractor Hauling')
                ->assertSee('₱2,400.00 / hr')
                ->assertSee('Status: Under Maintenance')
                ->assertSee('src="'.asset('images/agrihub/'.$service->image).'"', false);
        } finally {
            if ($storedImagePath !== null && is_file($storedImagePath)) {
                unlink($storedImagePath);
            }
        }
    }

    public function test_legacy_transportation_pages_redirect_to_explore(): void
    {
        $provider = User::factory()->create(['role' => 'provider', 'name' => 'Northland Transport']);
        $service = TransportationService::factory()->for($provider, 'provider')->create();

        $this->get(route('transportation.index'))
            ->assertRedirect(route('equipment.index'));
        $this->get(route('transportation.show', $service))
            ->assertRedirect(route('equipment.index'));
    }

    public function test_home_transportation_booking_uses_the_shared_service_modal(): void
    {
        $provider = User::factory()->create(['role' => 'provider', 'name' => 'Northland Transport']);
        $customer = User::factory()->create(['role' => 'user']);
        $service = TransportationService::factory()->for($provider, 'provider')->create([
            'name' => 'Harvest Cargo Service',
            'vehicle_type' => 'Farm Flatbed Truck',
            'service_area' => 'Central Valley',
            'operator_name' => 'Nestor Flores',
            'rate_per_day' => 1500,
            'image' => 'farm-flatbed-truck.png',
            'price_type' => 'hr',
            'is_available' => true,
        ]);

        $this->actingAs($customer)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('data-open-modal="transportation-service-booking-'.$service->id.'"', false)
            ->assertSee('id="transportation-service-booking-'.$service->id.'"', false)
            ->assertSee('data-open-modal="transportation-service-details-'.$service->id.'"', false)
            ->assertSee(route('transportation.bookings.store', $service))
            ->assertSee('class="modal-dialog customer-booking-dialog transportation-booking-dialog"', false)
            ->assertSee('class="transportation-booking-summary"', false)
            ->assertSee('<strong>Transportation Service:</strong> Harvest Cargo Service', false)
            ->assertSee('<strong>Transportation Location:</strong> Central Valley', false)
            ->assertSee('Quantity (hr)')
            ->assertSee('name="quantity"', false)
            ->assertSee('Total: <span data-booking-total aria-live="polite">₱0.00</span>', false)
            ->assertSee(route('transportation.conversations.open', $service));
    }

    public function test_legacy_transportation_booking_url_redirects_to_explore(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $service = TransportationService::factory()->for($provider, 'provider')->create();

        $this->actingAs($customer)
            ->get(route('transportation.index', ['book_service' => $service->id]))
            ->assertRedirect(route('equipment.index'));
    }

    public function test_admin_can_update_a_transportation_service_but_provider_cannot(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $provider = User::factory()->create(['role' => 'provider', 'name' => 'Hauling Provider']);
        $newProvider = User::factory()->create(['role' => 'provider', 'name' => 'Updated Provider']);
        $service = TransportationService::factory()->for($provider, 'provider')->create([
            'name' => 'Local Cargo Truck',
            'image' => 'enclosed-cargo-truck.png',
        ]);
        $attributes = [
            'provider_id' => $newProvider->id,
            'name' => 'Updated Farm Transport',
            'vehicle_type' => 'Farm Flatbed Truck',
            'capacity' => '3 tons',
            'description' => 'Transports farm equipment and supplies.',
            'service_area' => 'North District',
            'operator_name' => 'Updated Driver',
            'rate_per_day' => 1750,
            'image' => 'heavy-flatbed-truck.png',
            'is_available' => 1,
        ];

        $this->actingAs($admin)
            ->get(route('admin.transportation.index'))
            ->assertOk()
            ->assertSee('Local Cargo Truck')
            ->assertSee('Hauling Provider')
            ->assertDontSee('href="'.route('admin.transportation.edit', $service).'"', false);

        $this->get(route('admin.transportation.edit', $service))
            ->assertOk()
            ->assertSee('Update Transportation Service')
            ->assertSee('Updated Provider');

        $this->actingAs($admin)
            ->put(route('admin.transportation.update', $service), $attributes)
            ->assertRedirect(route('admin.transportation.index'))
            ->assertSessionHas('status', 'Transportation service updated.');

        $this->assertDatabaseHas('transportation_services', [
            'id' => $service->id,
            'provider_id' => $newProvider->id,
            'name' => 'Updated Farm Transport',
            'image' => 'heavy-flatbed-truck.png',
            'operator_name' => 'Updated Driver',
        ]);

        $this->actingAs($provider)
            ->put(route('admin.transportation.update', $service), $attributes)
            ->assertForbidden();
    }

    public function test_admin_can_permanently_delete_transportation_from_the_transportation_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $provider = User::factory()->create(['role' => 'provider', 'name' => 'Hauling Provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $service = TransportationService::factory()
            ->for($provider, 'provider')
            ->create([
                'name' => 'Enclosed Cargo Truck Transport Service',
                'image' => 'enclosed-cargo-truck.png',
                'operator_name' => 'Driver One',
                'description' => 'Hauls farm supplies and harvests.',
                'service_area' => 'Bayugan City',
            ]);
        $booking = TransportationBooking::factory()
            ->for($service)
            ->for($customer, 'customer')
            ->create(['status' => 'completed']);
        BookingReview::factory()->create([
            'transportation_booking_id' => $booking->id,
            'reviewer_id' => $customer->id,
            'reviewed_user_id' => $provider->id,
            'reviewer_role' => 'user',
            'rating' => 5,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.transportation.index'))
            ->assertOk()
            ->assertSee('Enclosed Cargo Truck Transport Service')
            ->assertSee('Hauling Provider')
            ->assertSee('★ 5</span>', false)
            ->assertSee('data-open-modal="delete-admin-transportation-'.$service->id.'"', false)
            ->assertSee('id="delete-admin-transportation-'.$service->id.'"', false)
            ->assertSee('action="'.route('admin.transportation.destroy', $service).'"', false)
            ->assertSee('Delete Service')
            ->assertDontSee('Deactivate')
            ->assertDontSee('>Edit</a>', false)
            ->assertDontSee('>Apply</button>', false);

        $this->actingAs($provider)
            ->delete(route('admin.transportation.destroy', $service))
            ->assertForbidden();

        $this->actingAs($admin)
            ->from(route('admin.transportation.index'))
            ->delete(route('admin.transportation.destroy', $service))
            ->assertRedirect(route('admin.transportation.index'))
            ->assertSessionHas('status', 'Transportation service permanently deleted.');

        $this->assertDatabaseMissing('transportation_services', [
            'id' => $service->id,
        ]);
        $this->assertDatabaseHas('transportation_bookings', [
            'id' => $booking->id,
            'transportation_service_id' => null,
        ]);
    }

    public function test_customer_can_request_a_trip_provider_can_manage_it_and_roles_are_isolated(): void
    {
        $provider = User::factory()->create(['role' => 'provider', 'name' => 'Hauling Provider']);
        $customer = User::factory()->create(['role' => 'user', 'name' => 'Farm Customer']);
        $service = TransportationService::factory()->for($provider, 'provider')->create([
            'name' => 'Harvest Hauling',
            'operator_name' => 'Nestor Flores',
            'rate_per_day' => 1825.50,
            'price_type' => 'trip',
            'image' => 'enclosed-cargo-truck.png',
        ]);
        $trip = [
            'service_date' => now()->addDays(3)->toDateString(),
            'quantity' => 2,
            'pickup_location' => 'North Field',
            'destination' => 'Farm Market',
            'cargo_description' => 'Harvested corn in crates',
            'estimated_load' => '500 kg',
            'customer_note' => 'Handle the crates carefully.',
        ];

        $this->actingAs($customer)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Book Now')
            ->assertSee('View Details')
            ->assertSee('transportation-service-booking-'.$service->id, false)
            ->assertSee(route('transportation.bookings.store', $service))
            ->assertSee('class="modal-dialog equipment-details-dialog"', false)
            ->assertSee('class="equipment-details-hero"', false)
            ->assertSee('class="modal-dialog customer-booking-dialog transportation-booking-dialog"', false)
            ->assertSee('class="transportation-booking-summary"', false)
            ->assertSee('data-close-modal="transportation-service-details-'.$service->id.'" data-open-modal="transportation-service-booking-'.$service->id.'"', false)
            ->assertSee('<strong>Transportation Service:</strong> Harvest Hauling', false)
            ->assertSee('<strong>Transportation Location:</strong> '.$service->service_area, false)
            ->assertSeeInOrder(['name="pickup_location"', 'name="destination"'], false)
            ->assertSee('Transportation Date')
            ->assertSee('Nestor Flores')
            ->assertSee('Cargo/Product Description')
            ->assertSee('Estimated Cargo Load')
            ->assertSee('Quantity (TRIP)')
            ->assertSee('name="quantity"', false)
            ->assertSee('Total: <span data-booking-total aria-live="polite">₱0.00</span>', false)
            ->assertSee('<form class="customer-booking-message-form" method="POST" action="'.route('transportation.conversations.open', $service).'">', false)
            ->assertSee('customer-booking-message-button" type="submit">Message</button>', false)
            ->assertSee('Message');

        $this->actingAs($customer)
            ->post(route('transportation.bookings.store', $service), $trip)
            ->assertRedirect(route('bookings.index'))
            ->assertSessionHas('status', 'Transportation request sent to the provider.');

        $booking = TransportationBooking::query()->firstOrFail();
        $this->assertDatabaseHas('transportation_bookings', [
            'id' => $booking->id,
            'transportation_service_id' => $service->id,
            'user_id' => $customer->id,
            'pickup_location' => 'North Field',
            'cargo_description' => 'Harvested corn in crates',
            'estimated_load' => '500 kg',
            'quantity' => 2,
            'quantity_unit' => 'trip',
            'total_price' => '3651.00',
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $provider->id,
            'type' => TransportationBookingRequestReceived::class,
        ]);

        $this->actingAs($provider)
            ->get(route('provider.dashboard'))
            ->assertOk()
            ->assertSee('Booking requests')
            ->assertSee('Farm Customer')
            ->assertSee('Farm Customer booked Harvest Hauling')
            ->assertSee('Check booking screen')
            ->assertSee('Harvest Hauling')
            ->assertSee('href="'.route('bookings.index', ['status' => 'pending']).'#transportation-booking-'.$booking->id.'"', false);

        $this->get(route('bookings.index'))
            ->assertOk()
            ->assertDontSee('Provider workspace')
            ->assertDontSee('Manage Listings')
            ->assertSee('Transportation Bookings (1)')
            ->assertSee(route('bookings.index', ['status' => 'approved']), false)
            ->assertSee('<strong>Pickup:</strong> North Field', false)
            ->assertSeeInOrder([
                '<dt>Pickup Location</dt><dd>North Field</dd>',
                '<dt>Destination</dt><dd>Farm Market</dd>',
            ], false)
            ->assertSee('Farm Market')
            ->assertSee('Harvested corn in crates')
            ->assertSee('500 kg')
            ->assertSee('images/agrihub/enclosed-cargo-truck.png')
            ->assertSee('class="transportation-booking-thumb"', false)
            ->assertSee('<strong>Renter:</strong> Farm Customer', false)
            ->assertDontSee('<strong>Booking #:</strong>', false)
            ->assertDontSee('Booking Number')
            ->assertDontSee('booking-person-icon')
            ->assertSee('<strong>Contact:</strong> '.$customer->email, false)
            ->assertSee('View Details')
            ->assertSee('Message Customer')
            ->assertSee('id="transportation-booking-details-'.$booking->id.'"', false)
            ->assertSee(route('transportation.bookings.messages.open', $booking), false)
            ->assertSee('₱3,651.00')
            ->assertSee('Total for 2 TRIP')
            ->assertSee('Approve')
            ->assertSee('Decline');

        $this->assertNotNull($provider->notifications()->firstOrFail()->fresh()->read_at);

        $this->actingAs($provider)
            ->patch(route('transportation.bookings.status', $booking), [
                'status' => 'confirmed',
                'provider_note' => 'Confirmed for the requested date.',
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('transportation_bookings', [
            'id' => $booking->id,
            'status' => 'confirmed',
            'provider_note' => 'Confirmed for the requested date.',
        ]);
        $statusNotification = $customer->notifications()
            ->where('type', BookingStatusChanged::class)
            ->firstOrFail();
        $this->assertSame('transportation', $statusNotification->data['booking_type']);
        $this->assertSame('approved', $statusNotification->data['status_label']);

        $this->patch(route('transportation.bookings.status', $booking), ['status' => 'completed'])
            ->assertRedirect();
        $this->assertDatabaseHas('transportation_bookings', [
            'id' => $booking->id,
            'status' => 'completed',
        ]);
        $completedNotification = $customer->notifications()
            ->where('type', BookingStatusChanged::class)
            ->latest()
            ->firstOrFail();
        $this->assertSame('completed', $completedNotification->data['status']);
        $this->assertSame(
            'Your transportation booking for Harvest Hauling was completed by your provider. You can now rate and review your provider.',
            $completedNotification->data['message'],
        );

        $this->actingAs($customer)
            ->get(route('bookings.index', ['status' => 'completed']))
            ->assertOk()
            ->assertSee('Harvest Hauling')
            ->assertSee('Completed');

        $this->actingAs($customer)
            ->get('/provider/transportation')
            ->assertMethodNotAllowed();

        $this->actingAs($provider)
            ->post(route('transportation.bookings.store', $service), $trip)
            ->assertForbidden();
    }

    public function test_customer_can_open_a_conversation_with_a_transport_provider(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $service = TransportationService::factory()->for($provider, 'provider')->create();
        $equipment = Equipment::factory()->for($provider, 'provider')->create();

        $response = $this->actingAs($customer)
            ->post(route('transportation.conversations.open', $service));

        $conversation = Conversation::firstOrFail();
        $response->assertRedirect(route('messages.show', $conversation));
        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'equipment_id' => null,
        ]);
        $this->assertDatabaseCount('messages', 0);

        $this->actingAs($customer)
            ->post(route('equipment.conversations.open', $equipment))
            ->assertRedirect(route('messages.show', $conversation));
        $this->assertDatabaseCount('conversations', 1);

        $this->actingAs($provider)
            ->post(route('messages.store', $conversation), ['body' => 'I can help with that trip.'])
            ->assertRedirect();
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $provider->id,
            'body' => 'I can help with that trip.',
        ]);

        $this->actingAs($customer)
            ->post(route('messages.store', $conversation), ['body' => 'Thank you.'])
            ->assertRedirect();
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $customer->id,
            'body' => 'Thank you.',
        ]);

        $this->actingAs($provider)
            ->post(route('transportation.conversations.open', $service))
            ->assertForbidden();
    }

    public function test_migration_merges_legacy_conversations_for_the_same_provider(): void
    {
        Schema::table('conversations', function (Blueprint $table): void {
            $table->dropUnique('conversations_customer_id_provider_id_unique');
            $table->unique(['customer_id', 'provider_id', 'equipment_id']);
        });

        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $firstEquipment = Equipment::factory()->for($provider, 'provider')->create();
        $secondEquipment = Equipment::factory()->for($provider, 'provider')->create();
        $firstConversation = Conversation::factory()
            ->for($customer, 'customer')
            ->for($provider, 'provider')
            ->for($firstEquipment)
            ->create();
        $secondConversation = Conversation::factory()
            ->for($customer, 'customer')
            ->for($provider, 'provider')
            ->for($secondEquipment)
            ->create();
        $firstMessage = $firstConversation->messages()->create([
            'sender_id' => $customer->id,
            'body' => 'First listing message',
        ]);
        $secondMessage = $secondConversation->messages()->create([
            'sender_id' => $provider->id,
            'body' => 'Second listing reply',
        ]);

        $migration = require database_path('migrations/2026_11_29_074758_merge_conversations_per_provider.php');
        $migration->up();

        $this->assertDatabaseCount('conversations', 1);
        $this->assertDatabaseHas('conversations', [
            'id' => $firstConversation->id,
            'equipment_id' => null,
        ]);
        $this->assertDatabaseHas('messages', [
            'id' => $firstMessage->id,
            'conversation_id' => $firstConversation->id,
        ]);
        $this->assertDatabaseHas('messages', [
            'id' => $secondMessage->id,
            'conversation_id' => $firstConversation->id,
        ]);
    }

    public function test_customer_cannot_book_unavailable_transportation_service(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $service = TransportationService::factory()
            ->for($provider, 'provider')
            ->create(['is_available' => false]);
        $trip = [
            'service_date' => now()->addDays(3)->toDateString(),
            'quantity' => 1,
            'pickup_location' => 'North Field',
            'destination' => 'Farm Market',
            'cargo_description' => 'Corn harvest',
        ];

        $this->actingAs($customer)
            ->get(route('equipment.index'))
            ->assertOk()
            ->assertDontSee($service->name)
            ->assertDontSee('data-open-modal="transportation-service-booking-'.$service->id.'"', false);

        $this->from(route('equipment.index'))
            ->post(route('transportation.bookings.store', $service), $trip)
            ->assertRedirect(route('equipment.index'))
            ->assertSessionHasErrors([
                'service' => 'This transportation service is not currently available.',
            ]);

        $this->assertDatabaseCount('transportation_bookings', 0);
    }

    public function test_confirmed_transport_booking_hides_service_until_completion_and_blocks_other_requests(): void
    {
        $this->travelTo('2031-03-10 12:00:00');

        $provider = User::factory()->create(['role' => 'provider']);
        $firstCustomer = User::factory()->create(['role' => 'user']);
        $secondCustomer = User::factory()->create(['role' => 'user']);
        $service = TransportationService::factory()
            ->for($provider, 'provider')
            ->create(['name' => 'Reserved Harvest Truck']);
        $firstBooking = TransportationBooking::factory()
            ->for($service, 'transportationService')
            ->for($firstCustomer, 'customer')
            ->create([
                'service_date' => now()->toDateString(),
                'status' => 'pending',
            ]);
        $secondBooking = TransportationBooking::factory()
            ->for($service, 'transportationService')
            ->for($secondCustomer, 'customer')
            ->create([
                'service_date' => now()->addDay()->toDateString(),
                'status' => 'pending',
            ]);

        $this->actingAs($firstCustomer)
            ->get(route('equipment.index'))
            ->assertOk()
            ->assertSee('Nearby services (1)')
            ->assertSee($service->name);

        $this->actingAs($provider)
            ->patch(route('transportation.bookings.status', $firstBooking), ['status' => 'confirmed'])
            ->assertRedirect();

        $this->actingAs($secondCustomer)
            ->get(route('equipment.index'))
            ->assertOk()
            ->assertSee('Nearby services (0)')
            ->assertDontSee($service->name);

        $this->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Nearby services (0)')
            ->assertDontSee($service->name);

        $this->from(route('equipment.index'))
            ->post(route('transportation.bookings.store', $service), [
                'service_date' => now()->addDays(5)->toDateString(),
                'quantity' => 1,
                'pickup_location' => 'North Field',
                'destination' => 'Farm Market',
                'cargo_description' => 'Harvested corn',
            ])
            ->assertRedirect(route('equipment.index'))
            ->assertSessionHasErrors([
                'service' => 'This transportation service already has an active confirmed booking.',
            ]);

        $this->actingAs($provider)
            ->patch(route('transportation.bookings.status', $secondBooking), ['status' => 'confirmed'])
            ->assertRedirect()
            ->assertSessionHasErrors('status');

        $this->assertSame('pending', $secondBooking->fresh()->status);

        $this->patch(route('transportation.bookings.status', $firstBooking), ['status' => 'completed'])
            ->assertRedirect();

        $this->actingAs($secondCustomer)
            ->get(route('equipment.index'))
            ->assertOk()
            ->assertSee('Nearby services (1)')
            ->assertSee($service->name);

        $this->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Nearby services (1)')
            ->assertSee($service->name);

        $this->post(route('transportation.bookings.store', $service), [
            'service_date' => now()->addDays(5)->toDateString(),
            'quantity' => 1,
            'pickup_location' => 'North Field',
            'destination' => 'Farm Market',
            'cargo_description' => 'Harvested corn',
        ])->assertRedirect(route('bookings.index'))
            ->assertSessionHas('status', 'Transportation request sent to the provider.');

        $this->assertDatabaseHas('transportation_bookings', [
            'transportation_service_id' => $service->id,
            'user_id' => $secondCustomer->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('locations', ['name' => 'Farm Market']);
    }

    public function test_customer_must_describe_cargo_when_requesting_transportation(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $service = TransportationService::factory()->for($provider, 'provider')->create();

        $this->actingAs($customer)
            ->from(route('user.dashboard'))
            ->post(route('transportation.bookings.store', $service), [
                '_transportation_service_id' => $service->id,
                'service_date' => now()->addDays(3)->toDateString(),
                'quantity' => 1,
                'pickup_location' => 'North Field',
                'destination' => 'Farm Market',
                'estimated_load' => '500 kg',
            ])
            ->assertRedirect(route('user.dashboard'))
            ->assertSessionHasErrors([
                'cargo_description' => 'The cargo description field is required.',
            ]);

        $this->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('class="modal" id="transportation-service-booking-'.$service->id.'"', false)
            ->assertSee('value="Farm Market"', false);

        $this->assertDatabaseCount('transportation_bookings', 0);
    }

    public function test_transportation_booking_rejects_fractional_quantity(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $service = TransportationService::factory()->for($provider, 'provider')->create();

        $this->actingAs($customer)
            ->post(route('transportation.bookings.store', $service), [
                'service_date' => now()->addDays(3)->toDateString(),
                'quantity' => '1.5',
                'pickup_location' => 'North Field',
                'destination' => 'Farm Market',
                'cargo_description' => 'Harvested corn',
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('transportation_bookings', 0);
    }

    public function test_customers_can_cancel_only_their_pending_transportation_requests(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $otherCustomer = User::factory()->create(['role' => 'user']);
        $service = TransportationService::factory()->for($provider, 'provider')->create();
        $booking = TransportationBooking::factory()
            ->for($service, 'transportationService')
            ->for($customer, 'customer')
            ->create(['status' => 'pending']);

        $this->actingAs($otherCustomer)
            ->patch(route('transportation.bookings.cancel', $booking))
            ->assertNotFound();

        $this->actingAs($customer)
            ->patch(route('transportation.bookings.cancel', $booking))
            ->assertRedirect()
            ->assertSessionHas('status', 'Transportation request cancelled.');

        $this->assertDatabaseHas('transportation_bookings', [
            'id' => $booking->id,
            'status' => 'cancelled',
        ]);
        $providerNotification = $provider->notifications()->firstOrFail();
        $this->assertSame(BookingStatusChanged::class, $providerNotification->type);
        $this->assertSame('cancelled', $providerNotification->data['status']);

        $this->patch(route('transportation.bookings.cancel', $booking))
            ->assertSessionHasErrors('booking');
    }

    public function test_transportation_provider_cannot_confirm_the_same_service_for_the_same_date_twice(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $service = TransportationService::factory()->for($provider, 'provider')->create();
        TransportationBooking::factory()
            ->for($service, 'transportationService')
            ->for($customer, 'customer')
            ->create([
                'service_date' => '2031-03-10',
                'status' => 'confirmed',
            ]);
        $requestedBooking = TransportationBooking::factory()
            ->for($service, 'transportationService')
            ->for($customer, 'customer')
            ->create([
                'service_date' => '2031-03-10',
                'status' => 'pending',
            ]);

        $this->actingAs($provider)
            ->patch(route('transportation.bookings.status', $requestedBooking), ['status' => 'confirmed'])
            ->assertSessionHasErrors('status');

        $this->assertSame('pending', $requestedBooking->fresh()->status);
    }

    public function test_customer_cannot_request_a_transportation_service_when_provider_has_another_confirmed_booking_that_date(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $confirmedService = TransportationService::factory()->for($provider, 'provider')->create();
        $requestedService = TransportationService::factory()->for($provider, 'provider')->create();
        TransportationBooking::factory()
            ->for($confirmedService, 'transportationService')
            ->for($customer, 'customer')
            ->create([
                'service_date' => '2031-03-10',
                'status' => 'confirmed',
            ]);

        $this->actingAs($customer)
            ->post(route('transportation.bookings.store', $requestedService), [
                'service_date' => '2031-03-10',
                'quantity' => 1,
                'pickup_location' => 'North Field',
                'destination' => 'Farm Market',
                'cargo_description' => 'Harvested corn',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('service');

        $this->assertDatabaseCount('transportation_bookings', 1);
    }

    public function test_provider_cannot_confirm_a_different_service_on_a_date_already_confirmed_for_the_provider(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $confirmedService = TransportationService::factory()->for($provider, 'provider')->create();
        $requestedService = TransportationService::factory()->for($provider, 'provider')->create();
        TransportationBooking::factory()
            ->for($confirmedService, 'transportationService')
            ->for($customer, 'customer')
            ->create([
                'service_date' => '2031-03-10',
                'status' => 'confirmed',
            ]);
        $requestedBooking = TransportationBooking::factory()
            ->for($requestedService, 'transportationService')
            ->for($customer, 'customer')
            ->create([
                'service_date' => '2031-03-10',
                'status' => 'pending',
            ]);

        $this->actingAs($provider)
            ->patch(route('transportation.bookings.status', $requestedBooking), ['status' => 'confirmed'])
            ->assertRedirect()
            ->assertSessionHasErrors('status');

        $this->assertSame('pending', $requestedBooking->fresh()->status);
    }

    public function test_customer_cannot_request_transportation_for_confirmed_service_date(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $service = TransportationService::factory()->for($provider, 'provider')->create();
        TransportationBooking::factory()
            ->for($service, 'transportationService')
            ->for($customer, 'customer')
            ->create([
                'service_date' => '2031-03-10',
                'status' => 'confirmed',
            ]);

        $this->actingAs($customer)
            ->post(route('transportation.bookings.store', $service), [
                'service_date' => '2031-03-10',
                'quantity' => 1,
                'pickup_location' => 'North Field',
                'destination' => 'Farm Market',
                'cargo_description' => 'Harvested corn',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('service');

        $this->assertDatabaseCount('transportation_bookings', 1);
    }

    public function test_provider_cannot_change_another_providers_transportation_booking(): void
    {
        $owner = User::factory()->create(['role' => 'provider']);
        $intruder = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $service = TransportationService::factory()->for($owner, 'provider')->create();
        $booking = TransportationBooking::factory()
            ->for($service, 'transportationService')
            ->for($customer, 'customer')
            ->create(['status' => 'pending']);

        $this->actingAs($intruder)
            ->patch(route('transportation.bookings.status', $booking), ['status' => 'confirmed'])
            ->assertNotFound();

        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_admin_cannot_delete_users_with_transportation_records_and_cannot_access_trip_management(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $service = TransportationService::factory()->for($provider, 'provider')->create();
        $booking = TransportationBooking::factory()
            ->for($service, 'transportationService')
            ->for($customer, 'customer')
            ->create();

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $provider))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors('user');

        $this->delete(route('admin.users.destroy', $customer))
            ->assertSessionHasErrors('user');

        $this->get(route('transportation.bookings.index'))
            ->assertForbidden();

        $this->assertModelExists($provider);
        $this->assertModelExists($customer);
        $this->assertModelExists($booking);
    }

    public function test_customer_transportation_bookings_have_search_sort_and_booking_details(): void
    {
        $provider = User::factory()->create(['role' => 'provider', 'name' => 'Gildo']);
        $customer = User::factory()->create(['role' => 'user']);
        $olderService = TransportationService::factory()
            ->for($provider, 'provider')
            ->create([
                'name' => 'Farm Cargo Hauling',
                'image' => 'enclosed-cargo-truck.png',
                'operator_name' => 'Miguel Santos',
            ]);
        $olderBooking = TransportationBooking::factory()
            ->for($olderService, 'transportationService')
            ->for($customer, 'customer')
            ->create([
                'quantity' => 2,
                'quantity_unit' => 'HR',
                'pickup_location' => 'North Field',
                'destination' => 'Central Market',
                'cargo_description' => 'Harvested corn in crates',
                'created_at' => now()->subDay(),
            ]);
        $newerService = TransportationService::factory()
            ->for($provider, 'provider')
            ->create(['name' => 'New Farm Transport']);
        TransportationBooking::factory()
            ->for($newerService, 'transportationService')
            ->for($customer, 'customer')
            ->create(['created_at' => now()]);

        $this->actingAs($customer)
            ->get(route('bookings.index', ['sort' => 'oldest']))
            ->assertOk()
            ->assertSee('My Bookings')
            ->assertSee('Transportation Bookings (2)')
            ->assertSee('Search bookings')
            ->assertSee('Oldest first')
            ->assertSee('All (2 bookings)')
            ->assertSeeInOrder(['Farm Cargo Hauling', 'New Farm Transport'])
            ->assertSee('<strong>Quantity:</strong> 2 hr', false)
            ->assertSee('Trip Date:')
            ->assertSee('Pickup Location:')
            ->assertSee('Destination:')
            ->assertSee('Operator:')
            ->assertSee('Provider:')
            ->assertSee('View booking')
            ->assertSee('data-open-modal="transportation-booking-details-'.$olderBooking->id.'"', false)
            ->assertDontSee('Booking Number')
            ->assertDontSee('Booking #')
            ->assertSee('images/agrihub/enclosed-cargo-truck.png')
            ->assertSee(route('transportation.bookings.cancel', $olderBooking), false);

        $this->get(route('bookings.index', ['search' => 'North Field', 'status' => 'pending']))
            ->assertOk()
            ->assertSee('Farm Cargo Hauling')
            ->assertDontSee('New Farm Transport');
    }

    public function test_equipment_and_transportation_bookings_appear_together_for_provider_and_customer(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()
            ->for($provider, 'provider')
            ->create(['name' => 'Corn Planter booking']);
        $service = TransportationService::factory()
            ->for($provider, 'provider')
            ->create(['name' => 'Farm Cargo Hauling']);

        Booking::factory()
            ->for($equipment)
            ->for($customer, 'customer')
            ->create(['status' => 'pending']);
        $transportationBooking = TransportationBooking::factory()
            ->for($service, 'transportationService')
            ->for($customer, 'customer')
            ->create([
                'quantity' => 2,
                'quantity_unit' => 'HR',
                'status' => 'pending',
            ]);

        $this->actingAs($provider)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Equipment Bookings (1)')
            ->assertSee('Transportation Bookings (1)')
            ->assertSee('Corn Planter booking')
            ->assertSee('Farm Cargo Hauling')
            ->assertSee('Total for 2 hr');

        $this->actingAs($customer)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('All (2 bookings)')
            ->assertSee('Equipment Bookings (1)')
            ->assertSee('Transportation Bookings (1)')
            ->assertSee('Corn Planter booking')
            ->assertSee('Farm Cargo Hauling')
            ->assertSee('2 hr');
    }

    public function test_legacy_transportation_bookings_url_redirects_to_combined_bookings_page(): void
    {
        $customer = User::factory()->create(['role' => 'user']);

        $this->actingAs($customer)
            ->get(route('transportation.bookings.index', ['status' => 'confirmed', 'sort' => 'oldest']))
            ->assertRedirect(route('bookings.index', ['status' => 'approved', 'sort' => 'oldest']));
    }
}

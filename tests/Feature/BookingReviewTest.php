<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingReview;
use App\Models\Equipment;
use App\Models\TransportationBooking;
use App\Models\TransportationService;
use App\Models\User;
use App\Notifications\BookingReviewReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_profile_shows_the_average_of_provider_ratings(): void
    {
        $customer = User::factory()->create(['role' => 'user', 'name' => 'Bonife']);
        $providerOne = User::factory()->create(['role' => 'provider']);
        $providerTwo = User::factory()->create(['role' => 'provider']);

        foreach ([
            [$providerOne, 4],
            [$providerTwo, 5],
        ] as [$provider, $rating]) {
            $equipment = Equipment::factory()->for($provider, 'provider')->create();
            $booking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
                'status' => 'completed',
            ]);
            BookingReview::factory()->create([
                'booking_id' => $booking->id,
                'reviewer_id' => $provider->id,
                'reviewed_user_id' => $customer->id,
                'reviewer_role' => 'provider',
                'rating' => $rating,
                'review' => 'Good customer.',
            ]);
        }

        $this->actingAs($customer)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('<strong aria-label="9 total stars received"><span class="profile-rating-total-star" aria-hidden="true">★</span> 9</strong>', false)
            ->assertDontSee('4.5 / 5')
            ->assertSee('aria-label="9 total stars received"', false)
            ->assertSee('Bonife')
            ->assertSee('Good customer.');
    }

    public function test_customer_and_provider_can_each_review_the_other_after_a_completed_booking(): void
    {
        $provider = User::factory()->create(['role' => 'provider', 'name' => 'Provider One']);
        $customer = User::factory()->create(['role' => 'user', 'name' => 'Customer One']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $booking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'completed',
        ]);

        $this->actingAs($customer)
            ->post(route('bookings.party-review.store', $booking), [
                'rating' => 5,
                'review' => 'Helpful and reliable provider.',
            ])
            ->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHas('status', 'Your review was submitted.');

        $this->actingAs($customer)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Your review has already been submitted and cannot be edited.')
            ->assertSee('Helpful and reliable provider.')
            ->assertDontSee('Update Review')
            ->assertDontSee('name="rating"', false);

        $this->actingAs($provider)
            ->post(route('bookings.party-review.store', $booking), [
                'rating' => 4,
                'review' => 'Clear trip details.',
            ])
            ->assertRedirect(route('bookings.show', $booking));

        $providerNotification = $provider->notifications()->firstOrFail();
        $customerNotification = $customer->notifications()->firstOrFail();

        $this->assertSame(BookingReviewReceived::class, $providerNotification->type);
        $this->assertSame('Customer One', $providerNotification->data['reviewer_name']);
        $this->assertSame('Farmer', $providerNotification->data['reviewer_role']);
        $this->assertSame(5, $providerNotification->data['rating']);
        $this->assertSame('Helpful and reliable provider.', $providerNotification->data['review']);
        $this->assertSame(BookingReviewReceived::class, $customerNotification->type);
        $this->assertSame('Provider One', $customerNotification->data['reviewer_name']);
        $this->assertSame('Provider', $customerNotification->data['reviewer_role']);
        $this->assertSame(4, $customerNotification->data['rating']);
        $this->assertSame('Clear trip details.', $customerNotification->data['review']);

        $this->actingAs($provider)
            ->get(route('provider.dashboard'))
            ->assertOk()
            ->assertSee('Customer One gave you 5 stars')
            ->assertSee('Helpful and reliable provider.');

        $this->actingAs($customer)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Provider One gave you 4 stars')
            ->assertSee('Clear trip details.');

        $this->assertDatabaseHas('booking_reviews', [
            'booking_id' => $booking->id,
            'reviewer_id' => $customer->id,
            'reviewed_user_id' => $provider->id,
            'reviewer_role' => 'user',
            'rating' => 5,
        ]);
        $this->assertDatabaseHas('booking_reviews', [
            'booking_id' => $booking->id,
            'reviewer_id' => $provider->id,
            'reviewed_user_id' => $customer->id,
            'reviewer_role' => 'provider',
            'rating' => 4,
        ]);
        $this->assertSame(2, BookingReview::query()->where('booking_id', $booking->id)->count());

        $this->actingAs($customer)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Ratings &amp; Reviews', false)
            ->assertSee('<strong aria-label="4 total stars received"><span class="profile-rating-total-star" aria-hidden="true">★</span> 4</strong>', false)
            ->assertSee('aria-label="4 total stars received"', false)
            ->assertSee('Provider One gave you 4 stars')
            ->assertSee('Customer One')
            ->assertSee('Clear trip details.');

        $this->actingAs($provider)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('<strong aria-label="5 total stars received"><span class="profile-rating-total-star" aria-hidden="true">★</span> 5</strong>', false)
            ->assertSee('aria-label="5 total stars received"', false)
            ->assertSee('Customer One gave you 5 stars')
            ->assertSee('Provider One')
            ->assertSee('Farmer')
            ->assertSee('Helpful and reliable provider.');

        $this->actingAs($customer)
            ->post(route('notifications.reviews.read', $providerNotification->id))
            ->assertNotFound();

        $this->actingAs($provider)
            ->post(route('notifications.reviews.read', $providerNotification->id))
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($providerNotification->fresh()->read_at);
        $this->assertNull($customerNotification->fresh()->read_at);

        $this->actingAs($customer)
            ->from(route('bookings.show', $booking))
            ->post(route('bookings.party-review.store', $booking), [
                'rating' => 3,
                'review' => 'A second review.',
            ])
            ->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHasErrors([
                'rating' => 'You have already submitted a review for this booking. Reviews cannot be edited.',
            ]);

        $this->assertSame(2, BookingReview::query()->where('booking_id', $booking->id)->count());
        $this->assertDatabaseHas('booking_reviews', [
            'booking_id' => $booking->id,
            'reviewer_id' => $customer->id,
            'rating' => 5,
            'review' => 'Helpful and reliable provider.',
        ]);
    }

    public function test_only_booking_participants_can_review_completed_bookings_and_ratings_are_validated(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $otherCustomer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $pendingBooking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'pending',
        ]);
        $completedBooking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'completed',
        ]);

        $this->actingAs($customer)
            ->from(route('bookings.show', $pendingBooking))
            ->post(route('bookings.party-review.store', $pendingBooking), [
                'rating' => 5,
                'review' => 'Not completed yet.',
            ])
            ->assertRedirect(route('bookings.show', $pendingBooking))
            ->assertSessionHasErrors(['rating' => 'You can only review completed bookings.']);

        $this->actingAs($otherCustomer)
            ->post(route('bookings.party-review.store', $completedBooking), [
                'rating' => 5,
                'review' => 'Not a participant.',
            ])
            ->assertNotFound();

        $this->actingAs($customer)
            ->from(route('bookings.show', $completedBooking))
            ->post(route('bookings.party-review.store', $completedBooking), [
                'rating' => 0,
                'review' => 'Invalid rating.',
            ])
            ->assertRedirect(route('bookings.show', $completedBooking))
            ->assertSessionHasErrors('rating');

        $this->assertDatabaseCount('booking_reviews', 0);
    }

    public function test_review_notifications_respect_the_recipient_notification_preference(): void
    {
        $provider = User::factory()->create([
            'role' => 'provider',
            'notifications_enabled' => false,
        ]);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $booking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'completed',
        ]);

        $this->actingAs($customer)
            ->post(route('bookings.party-review.store', $booking), [
                'rating' => 5,
                'review' => 'Helpful provider.',
            ])
            ->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseCount('booking_reviews', 1);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_provider_can_complete_a_booking_from_its_details_after_the_rental_end_date_and_both_parties_can_rate(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $booking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'confirmed',
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
        ]);

        $this->actingAs($provider)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('This rental is scheduled through')
            ->assertDontSee('Mark Completed');

        $this->patch(route('bookings.status', $booking), ['status' => 'completed'])
            ->assertSessionHasErrors([
                'status' => 'A booking can only be completed on or after its rental end date.',
            ]);
        $this->assertSame('confirmed', $booking->fresh()->status);

        $booking->update([
            'start_date' => now()->subDays(2)->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
        ]);

        $this->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Mark Completed');

        $this->patch(route('bookings.status', $booking), ['status' => 'completed'])
            ->assertSessionHas('status', 'Booking updated.');
        $this->assertSame('completed', $booking->fresh()->status);

        $this->actingAs($customer)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Rate the provider')
            ->assertSee('Submit Review');

        $this->actingAs($provider)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Rate the customer')
            ->assertSee('Submit Review');
    }

    public function test_provider_can_complete_a_booking_on_its_rental_end_date_in_the_philippine_timezone(): void
    {
        $this->travelTo('2026-11-29 15:59:00');

        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $booking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'confirmed',
            'start_date' => '2026-11-30',
            'end_date' => '2026-11-30',
        ]);

        $this->actingAs($provider)
            ->get(route('bookings.index', ['status' => 'approved']))
            ->assertOk()
            ->assertDontSee('Mark Completed')
            ->assertSee('Complete after Nov 30, 2026');

        $this->patch(route('bookings.status', $booking), ['status' => 'completed'])
            ->assertSessionHasErrors([
                'status' => 'A booking can only be completed on or after its rental end date.',
            ]);

        $this->travelTo('2026-11-29 16:01:00');

        $this->get(route('bookings.index', ['status' => 'approved']))
            ->assertOk()
            ->assertSee('Mark Completed');

        $this->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Mark Completed');

        $this->patch(route('bookings.status', $booking), ['status' => 'completed'])
            ->assertSessionHas('status', 'Booking updated.');

        $this->assertSame('completed', $booking->fresh()->status);
    }

    public function test_completed_equipment_bookings_offer_rate_and_review_to_both_participants(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user', 'name' => 'Renter One']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Corn Planter',
            'image' => 'Corn Planter.jpg',
            'location' => 'Lapinigan',
        ]);
        $booking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'completed',
            'quantity' => 2,
            'quantity_unit' => 'HR',
            'farm_location' => 'North Field',
        ]);

        $this->actingAs($customer)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Rate &amp; Review', false)
            ->assertSee('customer-booking-view rate-review-action', false)
            ->assertSee('data-open-modal="equipment-booking-review-'.$booking->id.'"', false)
            ->assertSee('id="equipment-booking-review-'.$booking->id.'"', false)
            ->assertSee(route('bookings.party-review.store', $booking), false)
            ->assertSee('aria-label="Close provider review"', false)
            ->assertDontSee('View booking details')
            ->assertDontSee('<button class="btn btn-secondary btn-sm" type="button" data-close-modal="equipment-booking-review-'.$booking->id.'">Close</button>', false)
            ->assertDontSee('class="customer-booking-view" type="button" data-open-modal="equipment-booking-details-'.$booking->id.'"', false);

        $this->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('booking-detail-image', false)
            ->assertSee('images/agrihub/Corn Planter.jpg', false)
            ->assertSee('booking-party-review-panel', false)
            ->assertDontSee('Rate this equipment');

        $this->actingAs($provider)
            ->get(route('bookings.index', ['status' => 'completed']))
            ->assertOk()
            ->assertSee('Rate &amp; Review', false)
            ->assertSee('class="btn btn-sm btn-outline rate-review-action"', false)
            ->assertSee('data-open-modal="provider-booking-review-'.$booking->id.'"', false)
            ->assertSee('id="provider-booking-review-'.$booking->id.'"', false)
            ->assertSee('data-open-modal="booking-details-'.$booking->id.'"', false)
            ->assertSee('<img class="equipment-booking-detail-image" src="'.asset('images/agrihub/Corn Planter.jpg').'" alt="Corn Planter">', false)
            ->assertDontSee('Booking Number')
            ->assertSee('<strong>Renter:</strong> Renter One</div>', false)
            ->assertDontSee('class="booking-person-icon"', false)
            ->assertSee('<strong>Rented Date:</strong>', false)
            ->assertSee('<strong>Quantity:</strong> 2 hr</div>', false)
            ->assertSee('<strong>Equipment Location:</strong> Lapinigan', false)
            ->assertSee('<strong>Farm Location:</strong> North Field', false)
            ->assertSee('<strong>Contact:</strong>', false)
            ->assertSee('aria-label="Close customer review"', false)
            ->assertDontSee('View booking details')
            ->assertDontSee('<button class="btn btn-secondary btn-sm" type="button" data-close-modal="provider-booking-review-'.$booking->id.'">Close</button>', false)
            ->assertSee('<span class="booking-decision-note"><strong>Decision recorded</strong></span>', false)
            ->assertSee('Rate the customer')
            ->assertSee(route('bookings.party-review.store', $booking), false);
    }

    public function test_transportation_reviews_are_reciprocal_and_cannot_be_edited_after_submission(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $equipmentBooking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'completed',
        ]);
        BookingReview::factory()->create([
            'booking_id' => $equipmentBooking->id,
            'reviewer_id' => $customer->id,
            'reviewed_user_id' => $provider->id,
            'reviewer_role' => 'user',
            'rating' => 5,
            'review' => 'Great equipment provider.',
        ]);
        $service = TransportationService::factory()->for($provider, 'provider')->create([
            'image' => 'enclosed-cargo-truck.png',
        ]);
        $transportationBooking = TransportationBooking::factory()
            ->for($service, 'transportationService')
            ->for($customer, 'customer')
            ->create(['status' => 'completed']);

        $this->actingAs($customer)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Rate &amp; Review', false)
            ->assertSee('customer-booking-view rate-review-action', false)
            ->assertSee('transportation-booking-detail-image', false)
            ->assertSee('images/agrihub/enclosed-cargo-truck.png', false)
            ->assertSee('aria-label="5 total stars received">★ 5</span>', false);

        $this->post(route('transportation.bookings.party-review.store', $transportationBooking), [
            'rating' => 5,
            'review' => 'Reliable transportation provider.',
        ])->assertRedirect(route('bookings.index', ['status' => 'completed']));

        $this->actingAs($customer)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Your review has already been submitted and cannot be edited.')
            ->assertSee('Reliable transportation provider.')
            ->assertDontSee('Update Review')
            ->assertDontSee('name="rating"', false);

        $this->post(route('transportation.bookings.party-review.store', $transportationBooking), [
            'rating' => 3,
            'review' => 'Updated transportation review.',
        ])
            ->assertRedirect(route('bookings.index'))
            ->assertSessionHasErrors([
                'rating' => 'You have already submitted a review for this booking. Reviews cannot be edited.',
            ]);

        $this->actingAs($provider)
            ->post(route('transportation.bookings.party-review.store', $transportationBooking), [
                'rating' => 4,
                'review' => 'Clear trip details.',
            ])
            ->assertRedirect(route('bookings.index', ['status' => 'completed']));

        $this->assertDatabaseHas('booking_reviews', [
            'booking_id' => null,
            'transportation_booking_id' => $transportationBooking->id,
            'reviewer_id' => $customer->id,
            'reviewed_user_id' => $provider->id,
            'reviewer_role' => 'user',
            'rating' => 5,
            'review' => 'Reliable transportation provider.',
        ]);
        $this->assertDatabaseCount('booking_reviews', 3);

        $this->actingAs($customer)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('aria-label="10 total stars received">★ 10</span>', false);

        $this->actingAs($provider)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('<strong aria-label="10 total stars received"><span class="profile-rating-total-star" aria-hidden="true">★</span> 10</strong>', false)
            ->assertSee('2 reviews');

        $this->actingAs($customer)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('<strong aria-label="4 total stars received"><span class="profile-rating-total-star" aria-hidden="true">★</span> 4</strong>', false)
            ->assertSee('1 review');

        $this->actingAs($provider)
            ->get(route('bookings.index', ['status' => 'completed']))
            ->assertOk()
            ->assertSee('Rate &amp; Review', false)
            ->assertSee('transportation-booking-detail-image', false)
            ->assertSee('Your review has already been submitted and cannot be edited.')
            ->assertDontSee('Update Review');
    }

    public function test_incomplete_transportation_bookings_and_nonparticipants_cannot_review(): void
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
            ->post(route('transportation.bookings.party-review.store', $booking), [
                'rating' => 5,
                'review' => 'Not a participant.',
            ])
            ->assertNotFound();

        $this->actingAs($customer)
            ->from(route('bookings.index'))
            ->post(route('transportation.bookings.party-review.store', $booking), [
                'rating' => 5,
                'review' => 'Not completed yet.',
            ])
            ->assertRedirect(route('bookings.index'))
            ->assertSessionHasErrors(['rating' => 'You can only review completed bookings.']);

        $this->assertDatabaseCount('booking_reviews', 0);
    }
}

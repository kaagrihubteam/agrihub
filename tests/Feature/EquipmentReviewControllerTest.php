<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentReviewControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_review_a_completed_booking_and_admin_sees_review_without_rating_row(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'purchase_date' => '2021-05-12',
        ]);
        $booking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'completed',
        ]);

        $this->actingAs($customer)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Rate the provider')
            ->assertDontSee('Rate this equipment')
            ->assertDontSee('equipment-rating-panel', false);

        $this->post(route('bookings.review.store', $booking), [
            'rating' => 4,
            'review' => '<script>alert(1)</script>',
        ])
            ->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHas('status', 'Your equipment review was submitted.');

        $this->assertDatabaseHas('equipment_reviews', [
            'booking_id' => $booking->id,
            'equipment_id' => $equipment->id,
            'reviewer_id' => $customer->id,
            'rating' => 4,
            'review' => '<script>alert(1)</script>',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.equipment.index'))
            ->assertOk()
            ->assertSee('May 12, 2021')
            ->assertSee($provider->name)
            ->assertSee('★ 4 / 5')
            ->assertDontSee('<dt>Rating</dt>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('4.0')
            ->assertSee('Farmer')
            ->assertSee('Provider');
    }

    public function test_demo_seed_gives_every_equipment_a_rating(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.equipment.index'))
            ->assertOk()
            ->assertDontSee('No ratings yet');

        $unratedEquipmentCount = Equipment::query()
            ->whereDoesntHave('reviews')
            ->count();

        $this->assertSame(0, $unratedEquipmentCount);
    }

    public function test_customer_cannot_review_another_customers_booking(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $otherCustomer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $booking = Booking::factory()->for($equipment)->for($otherCustomer, 'customer')->create([
            'status' => 'completed',
        ]);

        $this->actingAs($customer)
            ->post(route('bookings.review.store', $booking), ['rating' => 5])
            ->assertNotFound();

        $this->assertDatabaseCount('equipment_reviews', 0);
    }

    public function test_customer_cannot_review_a_booking_until_it_is_completed(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $booking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'confirmed',
        ]);

        $this->actingAs($customer)
            ->from(route('bookings.show', $booking))
            ->post(route('bookings.review.store', $booking), ['rating' => 5])
            ->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHasErrors([
                'rating' => 'You can only review completed rentals.',
            ]);

        $this->assertDatabaseCount('equipment_reviews', 0);
    }

    public function test_customer_can_only_submit_one_review_per_completed_booking(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $booking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'completed',
        ]);

        $this->actingAs($customer)
            ->post(route('bookings.review.store', $booking), ['rating' => 4])
            ->assertRedirect(route('bookings.show', $booking));

        $this->from(route('bookings.show', $booking))
            ->post(route('bookings.review.store', $booking), ['rating' => 5])
            ->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHasErrors([
                'rating' => 'You have already reviewed this rental.',
            ]);

        $this->assertDatabaseCount('equipment_reviews', 1);
    }

    public function test_rating_must_be_between_one_and_five(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $booking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'completed',
        ]);

        $this->actingAs($customer)
            ->from(route('bookings.show', $booking))
            ->post(route('bookings.review.store', $booking), ['rating' => 6])
            ->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHasErrors('rating');

        $this->assertDatabaseCount('equipment_reviews', 0);
    }

    public function test_provider_cannot_submit_an_equipment_review(): void
    {
        $provider = User::factory()->create(['role' => 'provider']);
        $customer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create();
        $booking = Booking::factory()->for($equipment)->for($customer, 'customer')->create([
            'status' => 'completed',
        ]);

        $this->actingAs($provider)
            ->post(route('bookings.review.store', $booking), ['rating' => 5])
            ->assertForbidden();

        $this->assertDatabaseCount('equipment_reviews', 0);
    }
}

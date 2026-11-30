<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingReview;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminEquipmentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_equipment_list_shows_live_filters_and_provider_star_totals(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $provider = User::factory()->create(['role' => 'provider', 'name' => 'Provider One']);
        $farmer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Farm Harvester',
            'category' => 'Harvester Equipment',
            'is_available' => true,
        ]);
        foreach ([3, 4] as $rating) {
            $booking = Booking::factory()->for($equipment)->for($farmer, 'customer')->create([
                'status' => 'completed',
            ]);
            BookingReview::factory()->create([
                'booking_id' => $booking->id,
                'reviewer_id' => $farmer->id,
                'reviewed_user_id' => $provider->id,
                'reviewer_role' => 'user',
                'rating' => $rating,
            ]);
        }
        Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Unavailable Tractor',
            'is_available' => false,
        ]);
        Equipment::factory()->for(
            User::factory()->create(['role' => 'provider', 'name' => 'Provider Two']),
            'provider',
        )->create([
            'name' => 'Seeder',
            'category' => 'Harvester Equipment',
            'is_available' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.equipment.index', [
                'search' => 'Provider One',
                'availability' => 'available',
            ]))
            ->assertOk()
            ->assertSee('Farm Harvester')
            ->assertSee('Provider One')
            ->assertSee('(★ 7)</span>', false)
            ->assertDontSee('Unavailable Tractor')
            ->assertSee('data-admin-equipment-filter-form', false)
            ->assertSee('data-admin-equipment-filter-search', false)
            ->assertSee('data-admin-equipment-filter-availability', false)
            ->assertDontSee('>Apply</button>', false)
            ->assertDontSee('+ Add Equipment')
            ->assertDontSee('>Edit</a>', false)
            ->assertDontSee('<th>Rating</th>', false)
            ->assertSee('data-open-modal="delete-admin-equipment-'.$equipment->id.'"', false)
            ->assertSeeInOrder([
                'data-open-modal="delete-admin-equipment-'.$equipment->id.'"',
                '>View Details</button>',
            ], false)
            ->assertSee('action="'.route('admin.equipment.destroy', $equipment).'"', false)
            ->assertSee('Delete Equipment')
            ->assertSeeInOrder([
                '<dt>Provider</dt>',
                'Provider One',
                '(★ 7)</span>',
            ], false)
            ->assertDontSee('<dt>Rating</dt>', false);

        $this->get(route('admin.equipment.index', ['search' => 'Harvester', 'availability' => 'available']))
            ->assertOk()
            ->assertSee('Farm Harvester')
            ->assertDontSee('Seeder');
    }

    public function test_admin_can_permanently_delete_equipment_while_preserving_booking_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $provider = User::factory()->create(['role' => 'provider']);
        $farmer = User::factory()->create(['role' => 'user']);
        $equipment = Equipment::factory()->for($provider, 'provider')->create([
            'name' => 'Farm Harvester',
            'image' => 'Utility Tractor.jpeg',
        ]);
        $booking = Booking::factory()->for($equipment)->for($farmer, 'customer')->create();

        $this->actingAs($admin)
            ->get(route('admin.equipment.index'))
            ->assertOk()
            ->assertSee('id="delete-admin-equipment-'.$equipment->id.'"', false)
            ->assertSee('action="'.route('admin.equipment.destroy', $equipment).'"', false)
            ->assertSee('Delete equipment?');

        $this->actingAs($provider)
            ->delete(route('admin.equipment.destroy', $equipment))
            ->assertForbidden();

        $this->actingAs($admin)
            ->from(route('admin.equipment.index'))
            ->delete(route('admin.equipment.destroy', $equipment))
            ->assertRedirect(route('admin.equipment.index'))
            ->assertSessionHas('status', 'Equipment listing permanently deleted.');

        $this->assertDatabaseMissing('equipment', ['id' => $equipment->id]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'equipment_id' => null,
        ]);

        $this->actingAs($farmer)
            ->get(route('equipment.index'))
            ->assertOk()
            ->assertDontSee('Farm Harvester');
    }
}

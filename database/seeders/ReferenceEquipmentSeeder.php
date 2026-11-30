<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\User;
use App\Notifications\BookingRequestReceived;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReferenceEquipmentSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $listings = [
            [
                'provider_username' => 'gildo',
                'name' => 'Corn Planter',
                'operator_name' => 'Nestor Flores',
                'category' => 'Planting',
                'description' => 'Plant corn in consistent rows with this maintained planter.',
                'location' => 'San Francisco',
                'daily_rate' => 2100,
                'image' => 'Corn Planter.jpg',
            ],
            [
                'provider_username' => 'provider3',
                'name' => 'Disc Plow',
                'operator_name' => 'Joel Reyes',
                'category' => 'Soil preparation',
                'description' => 'Prepare fields for planting with a disc plow.',
                'location' => 'Rosario',
                'daily_rate' => 1500,
                'image' => 'DiscPlow.jpg',
            ],
            [
                'provider_username' => 'provider3',
                'name' => 'Field Sprayer',
                'operator_name' => 'Ramon Cruz',
                'category' => 'Crop care',
                'description' => 'Apply crop treatments across fields with a field sprayer.',
                'location' => 'Rosario',
                'daily_rate' => 1800,
                'image' => 'FieldSprayer.jpg',
            ],
            [
                'provider_username' => 'provider4',
                'name' => 'Grain Dryer',
                'operator_name' => 'Lito Garcia',
                'category' => 'Post-harvest',
                'description' => 'Dry harvested grain before storage.',
                'location' => 'Bayugan City',
                'daily_rate' => 3200,
                'image' => 'Grain Dryer.jpg',
            ],
            [
                'provider_username' => 'provider4',
                'name' => 'Rice Harvester',
                'operator_name' => 'Manuel Dizon',
                'category' => 'Harvesting',
                'description' => 'Harvest rice efficiently with this rice harvester.',
                'location' => 'Bayugan City',
                'daily_rate' => 4800,
                'image' => 'Harvester.jpg',
            ],
            [
                'provider_username' => 'provider5',
                'name' => 'Rotary Tiller',
                'operator_name' => 'Miguel Santos',
                'category' => 'Soil preparation',
                'description' => 'Prepare the soil for planting with a rotary tiller.',
                'location' => 'Talacogon',
                'daily_rate' => 1600,
                'image' => 'Rotary Tiller.jpg',
            ],
            [
                'provider_username' => 'provider5',
                'name' => 'Utility Tractor',
                'operator_name' => 'Andres Bautista',
                'category' => 'Farm machinery',
                'description' => 'A utility tractor for everyday farm work.',
                'location' => 'Talacogon',
                'daily_rate' => 5200,
                'image' => 'Utility Tractor.jpeg',
            ],
            [
                'provider_username' => 'provider5',
                'name' => 'Water Pump',
                'operator_name' => 'Edwin Ramos',
                'category' => 'Irrigation',
                'description' => 'A portable pump service for irrigation and water transfer.',
                'location' => 'Talacogon',
                'daily_rate' => 900,
                'image' => 'Water Pump.jpg',
            ],
            [
                'provider_username' => 'gildo',
                'name' => 'Tractor',
                'operator_name' => 'Nestor Flores',
                'category' => 'Farm machinery',
                'description' => 'A dependable tractor for field work and hauling.',
                'location' => 'San Francisco',
                'daily_rate' => 3500,
                'image' => 'Tractor.jpg',
            ],
            [
                'provider_username' => 'provider3',
                'name' => 'Corn Harvester',
                'operator_name' => 'Ramon Cruz',
                'category' => 'Harvesting',
                'description' => 'A harvester for efficient corn and grain harvesting.',
                'location' => 'Rosario',
                'daily_rate' => 4500,
                'image' => 'Harvester.jpg',
            ],
            [
                'provider_username' => 'provider4',
                'name' => 'Seed Planter',
                'operator_name' => 'Joel Reyes',
                'category' => 'Planting',
                'description' => 'Plant seeds consistently across prepared fields.',
                'location' => 'Bayugan City',
                'daily_rate' => 2000,
                'image' => 'Corn Planter.jpg',
            ],
        ];

        $managedProviderIds = User::query()
            ->whereIn('username', ['gildo', 'provider3', 'provider4', 'provider5'])
            ->pluck('id');

        foreach ($listings as $listing) {
            $provider = User::query()->where('username', $listing['provider_username'])->firstOrFail();
            unset($listing['provider_username']);

            $equipment = Equipment::query()
                ->where('name', $listing['name'])
                ->whereIn('provider_id', $managedProviderIds)
                ->first();
            $attributes = $listing + ['provider_id' => $provider->id, 'is_available' => true];

            if ($equipment) {
                $equipment->update($attributes);

                continue;
            }

            $provider->equipment()->create($attributes);
        }

        if (Schema::hasTable('notifications')) {
            $equipmentIds = Equipment::query()
                ->whereIn('name', array_column($listings, 'name'))
                ->whereIn('provider_id', $managedProviderIds)
                ->pluck('id');
            $bookings = Booking::query()
                ->with(['customer', 'equipment.provider'])
                ->whereIn('equipment_id', $equipmentIds)
                ->get()
                ->keyBy('id');
            $notifiedBookingIds = [];

            foreach (DB::table('notifications')->where('type', BookingRequestReceived::class)->get() as $notification) {
                $notificationData = json_decode($notification->data, true, flags: JSON_THROW_ON_ERROR);
                $bookingId = $notificationData['booking_id'] ?? null;
                $booking = $bookings->get($bookingId);

                if (! $booking) {
                    continue;
                }

                DB::table('notifications')
                    ->where('id', $notification->id)
                    ->update([
                        'notifiable_type' => User::class,
                        'notifiable_id' => $booking->equipment->provider_id,
                    ]);
                $notifiedBookingIds[$booking->id] = true;
            }

            foreach ($bookings->where('status', 'pending') as $booking) {
                $provider = $booking->equipment->provider;

                if (! isset($notifiedBookingIds[$booking->id]) && $provider->notifications_enabled) {
                    $provider->notify(new BookingRequestReceived($booking, $booking->customer, $booking->equipment));
                }
            }
        }
    }
}

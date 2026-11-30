<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\BookingReview;
use App\Models\EquipmentReview;
use App\Models\Conversation;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\User;
use App\Models\TransportationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        if (! User::query()->where('username', 'bonife')->exists()) {
            User::query()
                ->where('username', 'user')
                ->where('role', 'user')
                ->update(['username' => 'bonife']);
        }

        $customer = User::updateOrCreate(
            ['username' => 'bonife'],
            [
                'name' => 'Bonife',
                'email' => 'user@agrihub.local',
                'password' => Hash::make('Bonife123'),
                'role' => 'user',
                'address' => 'San Francisco',
                'contact_number' => '09171234567',
            ],
        );

        if (! User::query()->where('username', 'gildo')->exists()) {
            User::query()
                ->where('username', 'provider')
                ->where('role', 'provider')
                ->update(['username' => 'gildo']);
        }

        User::updateOrCreate(
            ['username' => 'gildo'],
            [
                'name' => 'Gildo',
                'email' => 'provider@agrihub.local',
                'password' => Hash::make('Gildo123'),
                'role' => 'provider',
                'address' => 'San Francisco',
                'contact_number' => '09181234567',
            ],
        );

        User::updateOrCreate(
            ['username' => 'provider2'],
            [
                'name' => 'FarmLink Cooperative',
                'email' => 'provider2@agrihub.local',
                'password' => Hash::make('provider123'),
                'role' => 'user',
                'address' => 'Rosario',
                'contact_number' => '09191234567',
            ],
        );

        User::updateOrCreate(
            ['username' => 'provider3'],
            [
                'name' => 'HarvestPro Services',
                'email' => 'provider3@agrihub.local',
                'password' => Hash::make('provider123'),
                'role' => 'provider',
                'address' => 'Rosario',
                'contact_number' => '09201234567',
            ],
        );

        User::updateOrCreate(
            ['username' => 'provider4'],
            [
                'name' => 'Cruz Agri Rentals',
                'email' => 'provider4@agrihub.local',
                'password' => Hash::make('provider123'),
                'role' => 'provider',
                'address' => 'Bayugan City',
                'contact_number' => '09211234567',
            ],
        );

        User::updateOrCreate(
            ['username' => 'provider5'],
            [
                'name' => 'Ramos Waterworks',
                'email' => 'provider5@agrihub.local',
                'password' => Hash::make('provider123'),
                'role' => 'provider',
                'address' => 'Talacogon',
                'contact_number' => '09221234567',
            ],
        );

        $secondCustomer = User::updateOrCreate(
            ['username' => 'user2'],
            [
                'name' => 'Ari Farmer',
                'email' => 'user2@agrihub.local',
                'password' => Hash::make('user123'),
                'role' => 'user',
                'address' => 'Talacogon',
                'contact_number' => '09231234567',
            ],
        );

        $this->call(ReferenceEquipmentSeeder::class);

        $transportationProviders = [
            'gildo' => [
                'name' => 'Enclosed Cargo Truck Transport Service',
                'vehicle_type' => 'Enclosed Cargo Truck',
                'capacity' => '3 tons',
                'service_area' => 'San Francisco',
                'operator_name' => 'Nestor Flores',
                'rate_per_day' => 1500,
                'image' => 'enclosed-cargo-truck.png',
            ],
            'provider3' => [
                'name' => 'Farm Flatbed Truck Transport Service',
                'vehicle_type' => 'Farm Flatbed Truck',
                'capacity' => '5 tons',
                'service_area' => 'Rosario',
                'operator_name' => 'Ramon Cruz',
                'rate_per_day' => 1700,
                'image' => 'farm-flatbed-truck.png',
            ],
            'provider4' => [
                'name' => 'Heavy Flatbed Truck Transport Service',
                'vehicle_type' => 'Heavy Flatbed Truck',
                'capacity' => '10 tons',
                'service_area' => 'Bayugan City',
                'operator_name' => 'Joel Reyes',
                'rate_per_day' => 2200,
                'image' => 'heavy-flatbed-truck.png',
            ],
        ];

        foreach ($transportationProviders as $providerUsername => $serviceData) {
            $provider = User::query()->where('username', $providerUsername)->firstOrFail();
            TransportationService::updateOrCreate(
                ['provider_id' => $provider->id, 'name' => $serviceData['name']],
                $serviceData + [
                    'provider_id' => $provider->id,
                    'description' => 'Reliable farm transportation and cargo delivery.',
                    'is_available' => true,
                ],
            );
        }

        $managedProviderIds = User::query()
            ->whereIn('username', ['gildo', 'provider3', 'provider4', 'provider5'])
            ->pluck('id');
        $planter = Equipment::query()
            ->where('name', 'Corn Planter')
            ->whereIn('provider_id', $managedProviderIds)
            ->firstOrFail();
        $sampleBookings = [
            ['equipment' => $planter, 'customer' => $customer, 'start_days' => 5, 'end_days' => 6],
            [
                'equipment' => Equipment::query()
                    ->where('name', 'Grain Dryer')
                    ->whereIn('provider_id', $managedProviderIds)
                    ->firstOrFail(),
                'customer' => $customer,
                'start_days' => 8,
                'end_days' => 9,
            ],
            [
                'equipment' => Equipment::query()
                    ->where('name', 'Rotary Tiller')
                    ->whereIn('provider_id', $managedProviderIds)
                    ->firstOrFail(),
                'customer' => $customer,
                'start_days' => 8,
                'end_days' => 9,
            ],
        ];
        $managedCustomerIds = User::query()
            ->whereIn('username', ['bonife', 'user2', 'user3'])
            ->pluck('id');

        foreach ($sampleBookings as $sampleBooking) {
            $equipment = $sampleBooking['equipment'];
            $sampleCustomer = $sampleBooking['customer'];
            $booking = Booking::query()
                ->where('equipment_id', $equipment->id)
                ->whereIn('user_id', $managedCustomerIds)
                ->where('status', 'pending')
                ->first();

            if ($booking) {
                if ($booking->user_id !== $sampleCustomer->id) {
                    $booking->update(['user_id' => $sampleCustomer->id]);
                }

                continue;
            }

            Booking::firstOrCreate(
                [
                    'equipment_id' => $equipment->id,
                    'user_id' => $sampleCustomer->id,
                    'status' => 'pending',
                ],
                [
                    'start_date' => now()->addDays($sampleBooking['start_days'])->toDateString(),
                    'end_date' => now()->addDays($sampleBooking['end_days'])->toDateString(),
                    'total_price' => (float) $equipment->daily_rate * 2,
                ],
            );
        }

        $demoProviders = [
            'gildo' => [
                'equipment' => 'Corn Planter',
                'category' => 'Planting',
                'description' => 'Plant corn in consistent rows with this maintained planter.',
                'location' => 'San Francisco',
                'daily_rate' => 2100,
                'comments' => [
                    ['customer' => $customer, 'rating' => 4, 'review' => 'Reliable provider and the equipment was in good condition.'],
                    ['customer' => $secondCustomer, 'rating' => 5, 'review' => 'Very helpful operator and easy to coordinate with.'],
                ],
            ],
        ];

        foreach ($demoProviders as $providerUsername => $providerData) {
            $provider = User::query()->where('username', $providerUsername)->firstOrFail();
            $equipment = Equipment::query()->firstOrCreate(
                [
                    'provider_id' => $provider->id,
                    'name' => $providerData['equipment'],
                ],
                [
                    'category' => $providerData['category'],
                    'description' => $providerData['description'],
                    'location' => $providerData['location'],
                    'daily_rate' => $providerData['daily_rate'],
                    'is_available' => true,
                ],
            );

            foreach ($providerData['comments'] as $index => $demoReview) {
                $demoBooking = Booking::firstOrCreate(
                    [
                        'equipment_id' => $equipment->id,
                        'user_id' => $demoReview['customer']->id,
                        'status' => 'completed',
                    ],
                    [
                        'start_date' => now()->subDays(12 - $index)->toDateString(),
                        'end_date' => now()->subDays(11 - $index)->toDateString(),
                        'total_price' => (float) $equipment->daily_rate * (12 - $index),
                    ],
                );

                BookingReview::updateOrCreate(
                    [
                        'booking_id' => $demoBooking->id,
                        'reviewer_id' => $demoReview['customer']->id,
                    ],
                    [
                        'reviewed_user_id' => $provider->id,
                        'reviewer_role' => 'user',
                        'rating' => $demoReview['rating'],
                        'review' => $demoReview['review'],
                    ],
                );

                EquipmentReview::updateOrCreate(
                    [
                        'booking_id' => $demoBooking->id,
                        'equipment_id' => $equipment->id,
                        'reviewer_id' => $demoReview['customer']->id,
                    ],
                    [
                        'rating' => $demoReview['rating'],
                        'review' => $demoReview['review'],
                    ],
                );
            }
        }

        foreach ([
            'provider2' => 'Grain Dryer',
            'provider3' => 'Rotary Tiller',
        ] as $providerUsername => $duplicateName) {
            $duplicateProvider = User::query()->where('username', $providerUsername)->first();

            if ($duplicateProvider) {
                $duplicateEquipment = Equipment::query()
                    ->where('provider_id', $duplicateProvider->id)
                    ->where('name', $duplicateName)
                    ->get();

                foreach ($duplicateEquipment as $equipment) {
                    Booking::query()->where('equipment_id', $equipment->id)->delete();
                    $equipment->delete();
                }
            }
        }

        $equipmentRatings = [
            'Corn Planter' => [4, 5],
            'Disc Plow' => [4, 4],
            'Field Sprayer' => [5, 4],
            'Grain Dryer' => [5, 4],
            'Rice Harvester' => [4, 5],
            'Rotary Tiller' => [4, 5],
            'Utility Tractor' => [5, 5],
            'Water Pump' => [4, 4],
        ];
        $reviewCustomers = [$customer, $secondCustomer];

        foreach (Equipment::query()->get() as $equipment) {
            $ratings = $equipmentRatings[$equipment->name] ?? [4, 5];

            foreach ($reviewCustomers as $index => $reviewCustomer) {
                $completedBooking = Booking::firstOrCreate(
                    [
                        'equipment_id' => $equipment->id,
                        'user_id' => $reviewCustomer->id,
                        'status' => 'completed',
                    ],
                    [
                        'start_date' => now()->subDays(20 - $index)->toDateString(),
                        'end_date' => now()->subDays(19 - $index)->toDateString(),
                        'total_price' => (float) $equipment->daily_rate * 2,
                    ],
                );

                EquipmentReview::updateOrCreate(
                    [
                        'booking_id' => $completedBooking->id,
                        'equipment_id' => $equipment->id,
                        'reviewer_id' => $reviewCustomer->id,
                    ],
                    [
                        'rating' => $ratings[$index],
                        'review' => $index === 0
                            ? 'The equipment was well maintained and worked reliably.'
                            : 'Good equipment condition and a smooth rental experience.',
                    ],
                );
            }
        }

        $bonifeProviderRatings = [
            ['provider_username' => 'gildo', 'equipment_name' => 'Corn Planter', 'rating' => 4, 'review' => 'Bonife was prepared and completed the rental responsibly.'],
            ['provider_username' => 'provider4', 'equipment_name' => 'Grain Dryer', 'rating' => 5, 'review' => 'Bonife communicated clearly and handled the equipment carefully.'],
        ];

        foreach ($bonifeProviderRatings as $index => $providerRating) {
            $provider = User::query()->where('username', $providerRating['provider_username'])->firstOrFail();
            $equipment = Equipment::query()
                ->where('provider_id', $provider->id)
                ->where('name', $providerRating['equipment_name'])
                ->firstOrFail();
            $completedBooking = Booking::firstOrCreate(
                [
                    'equipment_id' => $equipment->id,
                    'user_id' => $customer->id,
                    'status' => 'completed',
                ],
                [
                    'start_date' => now()->subDays(20 - $index)->toDateString(),
                    'end_date' => now()->subDays(19 - $index)->toDateString(),
                    'total_price' => (float) $equipment->daily_rate * 2,
                ],
            );

            BookingReview::updateOrCreate(
                [
                    'booking_id' => $completedBooking->id,
                    'reviewer_id' => $provider->id,
                ],
                [
                    'reviewed_user_id' => $customer->id,
                    'reviewer_role' => 'provider',
                    'rating' => $providerRating['rating'],
                    'review' => $providerRating['review'],
                ],
            );
        }

        foreach (['San Francisco', 'Rosario', 'Bayugan City', 'Talacogon'] as $locationName) {
            Location::firstOrCreate(['name' => $locationName]);
        }

        foreach (['Central Valley', 'North Valley'] as $oldLocationName) {
            $oldLocation = Location::query()->where('name', $oldLocationName)->first();

            if ($oldLocation
                && ! $oldLocation->equipment()->exists()
                && ! $oldLocation->providers()->exists()
                && ! $oldLocation->farmers()->exists()
                && ! $oldLocation->bookings()->exists()) {
                $oldLocation->delete();
            }
        }

        $conversation = Conversation::firstOrCreate([
            'customer_id' => $customer->id,
            'provider_id' => $planter->provider_id,
            'equipment_id' => $planter->id,
        ]);
        if ($conversation->messages()->doesntExist()) {
            $conversation->messages()->create([
                'sender_id' => $customer->id,
                'body' => 'Hi, is the corn planter available for my upcoming planting week?',
            ]);
        }
    }
}

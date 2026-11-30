<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\Message;
use App\Models\TransportationBooking;
use App\Models\TransportationService;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function adminDashboard(): View
    {
        $user = Auth::user();
        abort_unless($user->role === 'admin', 403);

        return view('dashboard.admin', [
            'counts' => [
                'customers' => User::query()->where('role', 'user')->count(),
                'providers' => User::query()->where('role', 'provider')->count(),
                'equipment' => Equipment::query()->where('is_available', true)->count()
                    + TransportationService::query()->where('is_available', true)->count(),
                'reports' => Complaint::query()->count(),
            ],
            'recentActivity' => ActivityLog::query()
                ->latest('created_at')
                ->latest('id')
                ->limit(8)
                ->get(),
        ]);
    }

    public function userDashboard(Request $request): View
    {
        $user = Auth::user();
        abort_unless($user->role === 'user', 403);
        $homeServiceLimit = 10;

        $withProviderRatingTotal = static function (BelongsTo $provider): void {
            $provider->withSum([
                'bookingReviewsReceived as provider_ratings_total' => static fn (Builder $reviews): Builder => $reviews
                    ->where('reviewer_role', 'user'),
            ], 'rating');
        };
        $transportationServicesQuery = TransportationService::availableForBooking()
            ->with(['provider' => $withProviderRatingTotal]);
        $locations = Equipment::availableForBooking()
            ->whereNotNull('location')
            ->distinct()
            ->pluck('location')
            ->merge(
                (clone $transportationServicesQuery)
                    ->whereNotNull('service_area')
                    ->distinct()
                    ->pluck('service_area')
            )
            ->filter()
            ->unique()
            ->sort()
            ->values();
        $normalizedLocations = $locations->map(fn (string $location): string => mb_strtolower($location));

        if (is_string($request->query('location')) && $request->query('location') !== '') {
            $request->merge(['location' => mb_strtolower($request->query('location'))]);
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', Rule::in($normalizedLocations->all())],
        ]);
        $equipmentQuery = Equipment::availableForBooking()
            ->with(['provider' => $withProviderRatingTotal]);

        if (! empty($filters['search'])) {
            $search = '%'.mb_strtolower($filters['search']).'%';
            $equipmentQuery->whereRaw('LOWER(name) LIKE ?', [$search]);
            $transportationServicesQuery->where(function (Builder $query) use ($search): void {
                $query->whereRaw('LOWER(name) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(vehicle_type) LIKE ?', [$search]);
            });
        }

        if (! empty($filters['location'])) {
            $equipmentQuery->whereRaw('LOWER(location) = ?', [$filters['location']]);
            $transportationServicesQuery->whereRaw('LOWER(service_area) = ?', [$filters['location']]);
        }

        $availableCount = (clone $equipmentQuery)->count() + (clone $transportationServicesQuery)->count();
        $equipment = $equipmentQuery
            ->orderBy('name')
            ->limit($homeServiceLimit)
            ->get();
        $remainingTransportationServiceSlots = max(0, $homeServiceLimit - $equipment->count());

        return view('dashboard.user', [
            'user' => $user,
            'equipment' => $equipment,
            'nearbyTransportationServices' => $transportationServicesQuery
                ->orderBy('vehicle_type')
                ->orderBy('name')
                ->limit($remainingTransportationServiceSlots)
                ->get(),
            'availableCount' => $availableCount,
            'locations' => $locations,
            'filters' => $filters,
        ]);
    }

    public function providerDashboard(): View
    {
        $user = Auth::user();
        abort_unless($user->role === 'provider', 403);

        $equipmentIds = $user->equipment()->select('id');
        $recentEquipmentRequests = Booking::query()
            ->with(['customer:id,name', 'equipment:id,name,provider_id'])
            ->where('status', 'pending')
            ->whereHas('equipment', fn (Builder $query) => $query->where('provider_id', $user->id))
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Booking $booking): array => [
                'customerName' => $booking->customer?->name ?? 'Customer',
                'listingName' => $booking->equipment?->name ?? 'Listing removed',
                'listingType' => 'Machinery',
                'requestedAt' => $booking->created_at,
                'serviceDate' => $booking->start_date?->format('M j, Y') ?? 'Not set',
                'routeName' => 'bookings.index',
            ]);
        $recentTransportationRequests = TransportationBooking::query()
            ->with(['customer:id,name', 'transportationService:id,name,provider_id'])
            ->where('status', 'pending')
            ->whereHas('transportationService', fn (Builder $query) => $query->where('provider_id', $user->id))
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (TransportationBooking $booking): array => [
                'customerName' => $booking->customer?->name ?? 'Customer',
                'listingName' => $booking->transportationService?->name ?? 'Listing removed',
                'listingType' => 'Transportation',
                'requestedAt' => $booking->created_at,
                'serviceDate' => $booking->service_date?->format('M j, Y') ?? 'Not set',
                'routeName' => 'transportation.bookings.index',
            ]);

        return view('dashboard.provider', [
            'user' => $user,
            'newEquipment' => new Equipment,
            'categories' => EquipmentController::CATEGORY_OPTIONS,
            'locations' => Location::query()->orderBy('name')->pluck('name'),
            'vehicleTypeOptions' => TransportationServiceController::VEHICLE_TYPE_OPTIONS,
            'stats' => [
                'activeListings' => $user->equipment()->where('is_available', true)->count()
                    + $user->transportationServices()->where('is_available', true)->count(),
                'pendingRequests' => Booking::whereIn('equipment_id', $equipmentIds)->where('status', 'pending')->count()
                    + TransportationBooking::query()
                        ->whereHas('transportationService', fn (Builder $query) => $query->where('provider_id', $user->id))
                        ->where('status', 'pending')
                        ->count(),
                'totalEarnings' => Booking::whereIn('equipment_id', $equipmentIds)
                    ->where('status', 'completed')
                    ->sum('total_price'),
            ],
            'recentBookingRequests' => $recentEquipmentRequests
                ->concat($recentTransportationRequests)
                ->sortByDesc('requestedAt')
                ->take(5)
                ->values(),
            'recentMessages' => Message::query()
                ->with(['conversation.customer'])
                ->whereHas('conversation', fn (Builder $query) => $query->where('provider_id', $user->id))
                ->latest('id')
                ->limit(5)
                ->get(),
        ]);
    }
}

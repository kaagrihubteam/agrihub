<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\TransportationBooking;
use App\Notifications\BookingRequestReceived;
use App\Notifications\BookingStatusChanged;
use App\Notifications\TransportationBookingRequestReceived;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function show(Request $request, Booking $booking): View
    {
        $user = $request->user();
        $booking->load(['equipment.provider', 'customer', 'reviews.reviewer']);

        $canViewBooking = $user->role === 'admin'
            || ($user->role === 'user' && $booking->user_id === $user->id)
            || ($user->role === 'provider' && $booking->equipment?->provider_id === $user->id);

        abort_unless($canViewBooking, 404);

        return view('bookings.show', ['booking' => $booking]);
    }

    public function adminIndex(Request $request): View
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['all', 'pending', 'confirmed', 'declined', 'completed', 'cancelled'])],
            'search' => ['nullable', 'string', 'max:120'],
        ]);
        $bookingsQuery = Booking::query()->with(['equipment.provider', 'customer'])->latest();

        if (($filters['status'] ?? 'all') !== 'all') {
            $bookingsQuery->where('status', $filters['status']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $bookingsQuery->where(function (Builder $query) use ($search): void {
                $query->where('id', 'like', '%'.$search.'%')
                    ->orWhereHas('equipment', fn (Builder $equipmentQuery) => $equipmentQuery->where('name', 'like', '%'.$search.'%'))
                    ->orWhereHas('customer', fn (Builder $customerQuery) => $customerQuery->where('name', 'like', '%'.$search.'%'))
                    ->orWhereHas('equipment.provider', fn (Builder $providerQuery) => $providerQuery->where('name', 'like', '%'.$search.'%'));
            });
        }

        return view('admin.bookings.index', [
            'bookings' => $bookingsQuery->paginate(15)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function index(Request $request): View|string
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['user', 'provider'], true), 403);
        $user->unreadNotifications()
            ->where('type', BookingStatusChanged::class)
            ->update(['read_at' => now()]);

        if ($user->role === 'provider') {
            $validated = $request->validate([
                'status' => ['nullable', Rule::in(['pending', 'approved', 'declined', 'completed', 'cancelled'])],
                'search' => ['nullable', 'string', 'max:120'],
            ]);
            $user->unreadNotifications()
                ->where('type', BookingRequestReceived::class)
                ->update(['read_at' => now()]);
            $user->unreadNotifications()
                ->where('type', TransportationBookingRequestReceived::class)
                ->update(['read_at' => now()]);
            $selectedStatus = $validated['status'] ?? 'pending';
            $bookingQuery = Booking::query()
                ->whereHas('equipment', fn (Builder $query) => $query->where('provider_id', $user->id));
            $transportationBookingQuery = TransportationBooking::query()
                ->whereHas('transportationService', fn (Builder $query) => $query->where('provider_id', $user->id));
            $statusCounts = (clone $bookingQuery)
                ->selectRaw('status, count(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status');
            $transportationStatusCounts = (clone $transportationBookingQuery)
                ->selectRaw('status, count(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status');
            foreach ($transportationStatusCounts as $status => $count) {
                $statusCounts[$status] = $statusCounts->get($status, 0) + $count;
            }
            $databaseStatus = $selectedStatus === 'approved' ? 'confirmed' : $selectedStatus;
            $search = trim($validated['search'] ?? '');

            if ($search !== '') {
                $keyword = '%'.$search.'%';

                $bookingQuery->where(function (Builder $query) use ($keyword): void {
                    $query->where('id', 'like', $keyword)
                        ->orWhereHas('customer', fn (Builder $q) => $q->where('name', 'like', $keyword))
                        ->orWhereHas('equipment', fn (Builder $q) => $q->where('name', 'like', $keyword));
                });

                $transportationBookingQuery->where(function (Builder $query) use ($keyword): void {
                    $query->where('id', 'like', $keyword)
                        ->orWhereHas('customer', fn (Builder $q) => $q->where('name', 'like', $keyword))
                        ->orWhereHas('transportationService', fn (Builder $q) => $q->where('name', 'like', $keyword)->orWhere('vehicle_type', 'like', $keyword));
                });
            } else {
                $bookingQuery->where('status', $databaseStatus);
                $transportationBookingQuery->where('status', $databaseStatus);
            }
            $bookings = (clone $bookingQuery)
                ->with(['equipment.provider', 'customer', 'reviews'])
                ->latest()
                ->paginate(12)
                ->withQueryString();
            $transportationBookings = (clone $transportationBookingQuery)
                ->with(['transportationService.provider', 'customer', 'reviews'])
                ->latest()
                ->paginate(12, ['*'], 'transportation_page')
                ->withQueryString();

            $view = view('bookings.index', [
                'bookings' => $bookings,
                'transportationBookings' => $transportationBookings,
                'isProvider' => true,
                'search' => $search,
                'selectedStatus' => $selectedStatus,
                'statusCounts' => $statusCounts,
                'totalBookingCount' => $bookings->total() + $transportationBookings->total(),
            ]);

            if ($request->ajax()) {
                return $view->fragment('provider-booking-results');
            }

            return $view;
        }

        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['all', 'approved', 'pending', 'completed', 'declined', 'cancelled'])],
            'search' => ['nullable', 'string', 'max:120'],
            'sort' => ['nullable', Rule::in(['newest', 'oldest'])],
        ]);
        $selectedStatus = $validated['status'] ?? 'all';
        $sortOrder = $validated['sort'] ?? 'newest';
        $bookingQuery = $user->bookings();
        $transportationBookingQuery = $user->transportationBookings();
        $withProviderRatingTotal = static function (BelongsTo $provider): void {
            $provider->withSum([
                'bookingReviewsReceived as provider_ratings_total' => static fn (Builder $reviews): Builder => $reviews
                    ->where('reviewer_role', 'user'),
            ], 'rating');
        };
        $statusCounts = (clone $bookingQuery)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $transportationStatusCounts = (clone $transportationBookingQuery)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $customerStatusCounts = collect([
            'all' => $statusCounts->sum() + $transportationStatusCounts->sum(),
            'approved' => $statusCounts->get('confirmed', 0) + $transportationStatusCounts->get('confirmed', 0),
            'pending' => $statusCounts->get('pending', 0) + $transportationStatusCounts->get('pending', 0),
            'completed' => $statusCounts->get('completed', 0) + $transportationStatusCounts->get('completed', 0),
            'declined' => $statusCounts->get('declined', 0) + $transportationStatusCounts->get('declined', 0),
            'cancelled' => $statusCounts->get('cancelled', 0) + $transportationStatusCounts->get('cancelled', 0),
        ]);

        if (! empty($validated['search'])) {
            $search = '%'.mb_strtolower($validated['search']).'%';
            $bookingIdSearch = '%'.$validated['search'].'%';
            $bookingQuery->whereHas('equipment', function (Builder $query) use ($search): void {
                $query->where(function (Builder $equipmentQuery) use ($search): void {
                    $equipmentQuery->whereRaw('LOWER(name) LIKE ?', [$search])
                        ->orWhereRaw('LOWER(category) LIKE ?', [$search])
                        ->orWhereRaw('LOWER(location) LIKE ?', [$search])
                        ->orWhereHas('provider', fn (Builder $providerQuery) => $providerQuery->whereRaw('LOWER(name) LIKE ?', [$search]));
                });
            });
            $transportationBookingQuery->where(function (Builder $query) use ($search, $bookingIdSearch): void {
                $query->where('id', 'like', $bookingIdSearch)
                    ->orWhereRaw('LOWER(pickup_location) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(destination) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(cargo_description) LIKE ?', [$search])
                    ->orWhereHas('transportationService', function (Builder $serviceQuery) use ($search): void {
                        $serviceQuery->whereRaw('LOWER(name) LIKE ?', [$search])
                            ->orWhereRaw('LOWER(vehicle_type) LIKE ?', [$search])
                            ->orWhereRaw('LOWER(service_area) LIKE ?', [$search])
                            ->orWhereHas('provider', fn (Builder $providerQuery) => $providerQuery->whereRaw('LOWER(name) LIKE ?', [$search]));
                    });
            });
        }

        if ($selectedStatus !== 'all') {
            $databaseStatus = $selectedStatus === 'approved' ? 'confirmed' : $selectedStatus;
            $bookingQuery->where('status', $databaseStatus);
            $transportationBookingQuery->where('status', $databaseStatus);
        }

        $bookings = $bookingQuery
            ->with(['equipment.provider' => $withProviderRatingTotal, 'customer', 'reviews'])
            ->orderBy('created_at', $sortOrder === 'newest' ? 'desc' : 'asc')
            ->orderBy('id', $sortOrder === 'newest' ? 'desc' : 'asc')
            ->paginate(12)
            ->withQueryString();
        $transportationBookings = $transportationBookingQuery
            ->with([
                'transportationService.provider' => $withProviderRatingTotal,
                'customer',
                'reviews',
            ])
            ->orderBy('created_at', $sortOrder === 'newest' ? 'desc' : 'asc')
            ->orderBy('id', $sortOrder === 'newest' ? 'desc' : 'asc')
            ->paginate(12, ['*'], 'transportation_page')
            ->withQueryString();

        return view('bookings.index', [
            'bookings' => $bookings,
            'transportationBookings' => $transportationBookings,
            'totalBookingCount' => $bookings->total() + $transportationBookings->total(),
            'isProvider' => false,
            'selectedStatus' => $selectedStatus,
            'statusCounts' => $customerStatusCounts,
            'search' => $validated['search'] ?? '',
            'sortOrder' => $sortOrder,
        ]);
    }

    public function store(Request $request, Equipment $equipment): RedirectResponse
    {
        abort_unless($request->user()->role === 'user', 403);
        abort_unless($equipment->is_available, 404);

        $validated = $request->validate([
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'quantity' => ['required', 'integer', 'min:1'],
            'farm_location' => ['required', 'string', 'max:255'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $startDate = Carbon::parse($validated['start_date']);
        $customer = $request->user();
        $farmLocation = trim($validated['farm_location']);
        $result = DB::transaction(static function () use ($equipment, $customer, $validated, $startDate, $farmLocation): Booking|string {
            $lockedEquipment = Equipment::query()
                ->lockForUpdate()
                ->findOrFail($equipment->id);

            if (! $lockedEquipment->is_available) {
                return 'This equipment is not currently available.';
            }

            $quantity = (int) $validated['quantity'];
            $quantityUnit = $lockedEquipment->price_type;
            $endDate = $startDate->copy();

            if ($quantityUnit === 'day') {
                $endDate->addDays($quantity - 1);
            }

            $hasActiveConfirmedBooking = $lockedEquipment->bookings()
                ->where('status', 'confirmed')
                ->exists();

            if ($hasActiveConfirmedBooking) {
                return 'This equipment already has an active confirmed booking.';
            }

            $location = Location::query()->firstOrCreate(['name' => $farmLocation]);

            return $lockedEquipment->bookings()->create([
                'user_id' => $customer->id,
                'start_date' => $validated['start_date'],
                'end_date' => $endDate->toDateString(),
                'farm_location' => $location->name,
                'customer_note' => $validated['customer_note'] ?? null,
                'quantity' => $quantity,
                'quantity_unit' => $quantityUnit,
                'total_price' => (float) $lockedEquipment->daily_rate * $quantity,
                'status' => 'pending',
            ]);
        });

        if (is_string($result)) {
            return back()->withErrors(['start_date' => $result]);
        }

        $booking = $result;
        $provider = $equipment->provider;

        if ($provider->notifications_enabled) {
            $provider->notify(new BookingRequestReceived($booking, $request->user(), $equipment));
        }

        return redirect()->route('bookings.index')->with('status', 'Request sent. The provider will review it.');
    }

    public function updateStatus(Request $request, Booking $booking): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->role === 'provider', 403);
        abort_unless($booking->equipment()->where('provider_id', $request->user()->id)->exists(), 404);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['confirmed', 'declined', 'completed'])],
            'provider_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $failure = DB::transaction(function () use ($request, $booking, $validated): ?string {
            $lockedBooking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($booking->id);
            abort_unless(
                $lockedBooking->equipment()->where('provider_id', $request->user()->id)->exists(),
                404,
            );

            $allowedTransitions = [
                'pending' => ['confirmed', 'declined'],
                'confirmed' => ['completed'],
            ];
            if (! in_array($validated['status'], $allowedTransitions[$lockedBooking->status] ?? [], true)) {
                return 'This booking cannot be updated to that status.';
            }

            if (
                $validated['status'] === 'completed'
                && $lockedBooking->end_date->toDateString() > today('Asia/Manila')->toDateString()
            ) {
                return 'A booking can only be completed on or after its rental end date.';
            }

            if ($validated['status'] === 'confirmed') {
                Equipment::query()->lockForUpdate()->findOrFail($lockedBooking->equipment_id);
                $hasActiveConfirmedBooking = Booking::query()
                    ->where('equipment_id', $lockedBooking->equipment_id)
                    ->where('id', '!=', $lockedBooking->id)
                    ->where('status', 'confirmed')
                    ->exists();
                if ($hasActiveConfirmedBooking) {
                    return 'This equipment already has an active confirmed booking.';
                }
            }

            $lockedBooking->update([
                'status' => $validated['status'],
                'provider_note' => $validated['provider_note'] ?? null,
            ]);

            return null;
        });

        if ($failure !== null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $failure,
                    'errors' => ['status' => [$failure]],
                ], 422);
            }

            return back()->withErrors(['status' => $failure]);
        }

        $booking->loadMissing(['equipment', 'customer']);
        if ($booking->customer->notifications_enabled) {
            $booking->customer->notify(new BookingStatusChanged(
                'equipment',
                $booking->id,
                $booking->equipment?->name ?? 'Equipment',
                $validated['status'],
                'provider',
            ));
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Booking updated.']);
        }

        return back()->with('status', 'Booking updated.');
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($request->user()?->role === 'user', 403);
        abort_unless($booking->user_id === $request->user()->id, 404);

        $cancelled = DB::transaction(function () use ($request, $booking): bool {
            $lockedBooking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($booking->id);

            abort_unless($lockedBooking->user_id === $request->user()->id, 404);

            if ($lockedBooking->status !== 'pending') {
                return false;
            }

            $lockedBooking->update(['status' => 'cancelled']);

            return true;
        });

        if (! $cancelled) {
            return back()->withErrors(['booking' => 'Only pending equipment requests can be cancelled.']);
        }

        $booking->loadMissing('equipment.provider');
        $provider = $booking->equipment?->provider;
        if ($provider?->notifications_enabled) {
            $provider->notify(new BookingStatusChanged(
                'equipment',
                $booking->id,
                $booking->equipment?->name ?? 'Equipment',
                'cancelled',
                'user',
            ));
        }

        return back()->with('status', 'Equipment request cancelled.');
    }
}

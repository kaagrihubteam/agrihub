<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\TransportationBooking;
use App\Models\TransportationService;
use App\Models\User;
use App\Notifications\BookingStatusChanged;
use App\Notifications\TransportationBookingRequestReceived;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TransportationBookingController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['user', 'provider'], true), 403);
        $filters = $request->query();

        if (($filters['status'] ?? null) === 'confirmed') {
            $filters['status'] = 'approved';
        }

        return redirect()->route('bookings.index', $filters);
    }

    public function store(Request $request, TransportationService $transportationService): RedirectResponse
    {
        abort_unless($request->user()?->role === 'user', 403);
        $validated = $request->validate([
            'service_date' => ['required', 'date', 'after_or_equal:today'],
            'quantity' => ['required', 'integer', 'min:1'],
            'pickup_location' => ['nullable', 'string', 'max:255'],
            'destination' => ['required', 'string', 'max:255'],
            'cargo_description' => ['required', 'string', 'max:2000'],
            'estimated_load' => ['nullable', 'string', 'max:255'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $validated['pickup_location'] = $validated['pickup_location'] ?? $validated['destination'];
        $customer = $request->user();

        $result = DB::transaction(function () use ($transportationService, $customer, $validated): TransportationBooking|string {
            $service = TransportationService::query()
                ->lockForUpdate()
                ->findOrFail($transportationService->id);

            if (! $service->is_available) {
                return 'This transportation service is not currently available.';
            }

            if ($service->bookings()->where('status', 'confirmed')->exists()) {
                return 'This transportation service already has an active confirmed booking.';
            }

            User::query()
                ->lockForUpdate()
                ->findOrFail($service->provider_id);

            if ($this->hasConfirmedProviderBooking($service->provider_id, $validated['service_date'])) {
                return 'This provider already has a confirmed transportation booking for that date.';
            }

            $location = Location::query()->firstOrCreate([
                'name' => trim($validated['destination']),
            ]);

            return $service->bookings()->create([
                ...$validated,
                'destination' => $location->name,
                'user_id' => $customer->id,
                'quantity' => (int) $validated['quantity'],
                'quantity_unit' => $service->price_type,
                'total_price' => (float) $service->rate_per_day * (int) $validated['quantity'],
                'status' => 'pending',
            ]);
        });

        if (is_string($result)) {
            return back()->withErrors(['service' => $result])->withInput();
        }

        $provider = $result->transportationService->provider;
        if ($provider->notifications_enabled) {
            $provider->notify(new TransportationBookingRequestReceived($result->load(['customer', 'transportationService'])));
        }

        return redirect()
            ->route('bookings.index')
            ->with('status', 'Transportation request sent to the provider.');
    }

    public function updateStatus(Request $request, TransportationBooking $transportationBooking): RedirectResponse
    {
        abort_unless($request->user()?->role === 'provider', 403);
        abort_unless(
            $transportationBooking->transportationService()->where('provider_id', $request->user()->id)->exists(),
            404,
        );

        $validated = $request->validate([
            'status' => ['required', Rule::in(['confirmed', 'declined', 'completed'])],
            'provider_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $failure = DB::transaction(function () use ($request, $transportationBooking, $validated): ?string {
            $booking = TransportationBooking::query()
                ->lockForUpdate()
                ->findOrFail($transportationBooking->id);

            $service = TransportationService::query()
                ->lockForUpdate()
                ->findOrFail($booking->transportation_service_id);
            abort_unless($service->provider_id === $request->user()->id, 404);

            $allowedTransitions = [
                'pending' => ['confirmed', 'declined'],
                'confirmed' => ['completed'],
            ];

            if (! in_array($validated['status'], $allowedTransitions[$booking->status] ?? [], true)) {
                return 'This transportation booking cannot be updated to that status.';
            }

            if ($validated['status'] === 'confirmed') {
                User::query()
                    ->lockForUpdate()
                    ->findOrFail($service->provider_id);

                $hasActiveConfirmedBooking = TransportationBooking::query()
                    ->where('transportation_service_id', $service->id)
                    ->where('id', '!=', $booking->id)
                    ->where('status', 'confirmed')
                    ->exists();

                if ($hasActiveConfirmedBooking) {
                    return 'This transportation service already has an active confirmed booking.';
                }

                if ($this->hasConfirmedProviderBooking(
                    $service->provider_id,
                    $booking->service_date->toDateString(),
                    $booking->id,
                )) {
                    return 'This provider already has a confirmed transportation booking for that date.';
                }
            }

            $booking->update([
                'status' => $validated['status'],
                'provider_note' => $validated['provider_note'] ?? null,
            ]);

            return null;
        });

        if ($failure !== null) {
            return back()->withErrors(['status' => $failure]);
        }

        $transportationBooking->loadMissing(['transportationService', 'customer']);
        if ($transportationBooking->customer->notifications_enabled) {
            $transportationBooking->customer->notify(new BookingStatusChanged(
                'transportation',
                $transportationBooking->id,
                $transportationBooking->transportationService?->name ?? 'Transportation service',
                $validated['status'],
                'provider',
            ));
        }

        return back()->with('status', 'Transportation booking updated.');
    }

    public function cancel(Request $request, TransportationBooking $transportationBooking): RedirectResponse
    {
        abort_unless($request->user()?->role === 'user', 403);
        abort_unless($transportationBooking->user_id === $request->user()->id, 404);

        $cancelled = DB::transaction(function () use ($request, $transportationBooking): bool {
            $booking = TransportationBooking::query()
                ->lockForUpdate()
                ->findOrFail($transportationBooking->id);

            abort_unless($booking->user_id === $request->user()->id, 404);

            if ($booking->status !== 'pending') {
                return false;
            }

            $booking->update(['status' => 'cancelled']);

            return true;
        });

        if (! $cancelled) {
            return back()->withErrors(['booking' => 'Only pending transportation requests can be cancelled.']);
        }

        $transportationBooking->loadMissing('transportationService.provider');
        $provider = $transportationBooking->transportationService?->provider;
        if ($provider?->notifications_enabled) {
            $provider->notify(new BookingStatusChanged(
                'transportation',
                $transportationBooking->id,
                $transportationBooking->transportationService?->name ?? 'Transportation service',
                'cancelled',
                'user',
            ));
        }

        return back()->with('status', 'Transportation request cancelled.');
    }

    private function hasConfirmedProviderBooking(
        int $providerId,
        string $serviceDate,
        ?int $exceptBookingId = null,
    ): bool {
        $query = TransportationBooking::query()
            ->where('status', 'confirmed')
            ->whereDate('service_date', $serviceDate)
            ->whereHas('transportationService', fn (Builder $serviceQuery) => $serviceQuery->where('provider_id', $providerId));

        if ($exceptBookingId !== null) {
            $query->where('id', '!=', $exceptBookingId);
        }

        return $query->exists();
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminLocationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
        ]);
        $locationsQuery = Location::query()
            ->where(static function (Builder $query): void {
                $query->whereHas('bookings')
                    ->orWhereHas('transportationBookings')
                    ->orWhereHas('providers')
                    ->orWhereHas('farmers')
                    ;
            })
            ->withCount([
                'providers as providers_count',
                'farmers as farmers_count',
                'bookings as equipment_destinations_count',
                'transportationBookings as transportation_destinations_count',
            ])
            ->orderBy('name');

        if (! empty($filters['search'])) {
            $locationsQuery->where('name', 'like', '%'.$filters['search'].'%');
        }

        return view('admin.locations.index', [
            'locations' => $locationsQuery->paginate(15, ['*'], 'location_page')->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('locations', 'name')],
        ]);
        Location::query()->create(['name' => trim($validated['name'])]);

        return redirect()->route('admin.locations.index')->with('status', 'Location added.');
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('locations', 'name')->ignore($location->id),
            ],
        ]);
        $oldName = $location->name;
        $newName = trim($validated['name']);

        DB::transaction(static function () use ($location, $oldName, $newName): void {
            Equipment::query()->where('location', $oldName)->update(['location' => $newName]);
            User::query()->where('address', $oldName)->update(['address' => $newName]);
            Booking::query()->where('farm_location', $oldName)->update(['farm_location' => $newName]);
            $location->transportationBookings()->update(['destination' => $newName]);
            $location->update(['name' => $newName]);
        });

        return redirect()->route('admin.locations.index')->with('status', 'Location updated.');
    }

    public function destroy(Request $request, Location $location): RedirectResponse
    {
        $this->authorizeAdmin($request);

        if ($location->equipment()->exists()
            || $location->farmers()->exists()
            || $location->providers()->exists()
            || $location->bookings()->exists()
            || $location->transportationBookings()->exists()) {
            return back()->withErrors([
                'location' => 'A location used by users, equipment, or booking destinations cannot be deleted.',
            ]);
        }

        $location->delete();

        return redirect()->route('admin.locations.index')->with('status', 'Location deleted.');
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403);
    }
}

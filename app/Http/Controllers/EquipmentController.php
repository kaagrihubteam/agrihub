<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Location;
use App\Models\TransportationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class EquipmentController extends Controller
{
    public const CATEGORY_OPTIONS = [
        'Tractors & Power Equipment',
        'Land Preparation & Tillage',
        'Planting & Seeding',
        'Fertilizer Equipment',
        'Crop Care & Spraying',
        'Irrigation & Water Pumps',
        'Harvesting',
        'Post-Harvest & Grain Processing',
        'Farm Machinery & Implements',
        'Other Agricultural Equipment',
    ];

    public const IMAGE_OPTIONS = [
        'Utility Tractor.jpeg',
        'Corn Planter.jpg',
        'FieldSprayer.jpg',
        'DiscPlow.jpg',
        'Grain Dryer.jpg',
        'Water Pump.jpg',
    ];

    public function index(Request $request): View
    {
        $withProviderRatingTotal = static function (BelongsTo $provider): void {
            $provider->withSum([
                'bookingReviewsReceived as provider_ratings_total' => static fn (Builder $reviews): Builder => $reviews
                    ->where('reviewer_role', 'user'),
            ], 'rating');
        };
        $transportationQuery = TransportationService::availableForBooking()
            ->with(['provider' => $withProviderRatingTotal]);
        $locations = Equipment::availableForBooking()
            ->whereNotNull('location')
            ->distinct()
            ->pluck('location')
            ->merge(
                (clone $transportationQuery)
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
            $equipmentQuery->where(function (Builder $query) use ($search): void {
                $query->whereRaw('LOWER(name) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(category) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(description) LIKE ?', [$search]);
            });
            $transportationQuery->where(function (Builder $query) use ($search): void {
                $query->whereRaw('LOWER(name) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(vehicle_type) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(description) LIKE ?', [$search])
                    ->orWhereRaw('LOWER(service_area) LIKE ?', [$search])
                    ->orWhereHas('provider', fn (Builder $providerQuery) => $providerQuery->whereRaw('LOWER(name) LIKE ?', [$search]));
            });
        }

        if (! empty($filters['location'])) {
            $equipmentQuery->whereRaw('LOWER(location) = ?', [$filters['location']]);
            $transportationQuery->whereRaw('LOWER(service_area) = ?', [$filters['location']]);
        }

        $availableCount = (clone $equipmentQuery)->count() + (clone $transportationQuery)->count();
        $equipment = $equipmentQuery->orderBy('name')->get();
        $nearbyTransportationServices = $transportationQuery
            ->orderBy('vehicle_type')
            ->orderBy('name')
            ->get();

        return view('equipment.index', [
            'equipment' => $equipment,
            'nearbyTransportationServices' => $nearbyTransportationServices,
            'availableCount' => $availableCount,
            'locations' => $locations,
            'filters' => $filters,
        ]);
    }

    public function show(Equipment $equipment): View
    {
        $equipment->load('provider');

        return view('equipment.show', compact('equipment'));
    }

    public function providerIndex(): View
    {
        $this->authorizeProvider();
        $provider = request()->user();
        $equipment = $provider->equipment()->with('provider')->latest()->paginate(12);
        $transportationServices = $provider->transportationServices()->with('provider')->latest()->get();

        return view('provider.equipment-index', [
            'equipment' => $equipment,
            'newEquipment' => new Equipment,
            'transportationServices' => $transportationServices,
            'listingCount' => $equipment->total() + $transportationServices->count(),
            'ownedCount' => $provider->equipment()->count(),
            'transportationCount' => $transportationServices->count(),
            'unavailableCount' => $provider->equipment()->where('is_available', false)->count(),
            'categories' => self::CATEGORY_OPTIONS,
            'locations' => Location::query()->orderBy('name')->pluck('name'),
            'vehicleTypeOptions' => TransportationServiceController::VEHICLE_TYPE_OPTIONS,
            'vehicleOptions' => TransportationServiceController::VEHICLE_OPTIONS,
            'defaultRatePerDay' => TransportationServiceController::DEFAULT_RATE_PER_DAY,
        ]);
    }

    public function create(): View
    {
        $this->authorizeProvider();

        return view('provider.equipment-form', [
            'equipment' => new Equipment,
            'images' => self::IMAGE_OPTIONS,
            'categories' => self::CATEGORY_OPTIONS,
            'locations' => Location::query()->orderBy('name')->pluck('name'),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeProvider();
        $validated = $request->validate($this->rules());
        $upload = $request->file('image_upload') ?? $request->file('camera_upload');
        if ($upload !== null) {
            $filename = Str::uuid()->toString().'.'.$upload->extension();
            $upload->move(public_path('images/agrihub'), $filename);
            $validated['image'] = $filename;
        }
        unset($validated['image_upload'], $validated['camera_upload']);
        $request->user()->equipment()->create($validated);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Equipment listing created.'], 201);
        }

        return redirect()->route('provider.equipment.index')->with('status', 'Equipment listing created.');
    }

    public function edit(Equipment $equipment): View
    {
        $this->authorizeOwner($equipment);

        return view('provider.equipment-form', [
            'equipment' => $equipment,
            'images' => self::IMAGE_OPTIONS,
            'categories' => self::CATEGORY_OPTIONS,
            'locations' => Location::query()->orderBy('name')->pluck('name'),
        ]);
    }

    public function update(Request $request, Equipment $equipment): RedirectResponse|JsonResponse
    {
        $this->authorizeOwner($equipment);
        $validated = $request->validate($this->rules());
        $upload = $request->file('image_upload') ?? $request->file('camera_upload');
        if ($upload !== null) {
            $filename = Str::uuid()->toString().'.'.$upload->extension();
            $upload->move(public_path('images/agrihub'), $filename);
            $validated['image'] = $filename;
        }
        unset($validated['image_upload'], $validated['camera_upload']);
        $equipment->update($validated);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Equipment listing updated.']);
        }

        return redirect()->route('provider.equipment.index')->with('status', 'Equipment listing updated.');
    }

    public function destroy(Request $request, Equipment $equipment): RedirectResponse|JsonResponse
    {
        $this->authorizeOwner($equipment);
        $image = $equipment->image;
        $equipment->delete();
        $this->deleteUploadedImage($image);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Listing permanently deleted.']);
        }

        return redirect()->route('provider.equipment.index')->with('status', 'Listing permanently deleted.');
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:2000'],
            'location' => ['required', 'string', 'max:160'],
            'operator_name' => ['nullable', 'string', 'max:255'],
            'daily_rate' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'price_type' => ['sometimes', 'required', Rule::in(['hc', 'hr', 'day', 'trip'])],
            'purchase_date' => ['nullable', 'date', 'before_or_equal:today'],
            'image' => ['nullable', 'string', 'max:255'],
            'image_upload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'camera_upload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'is_available' => ['sometimes', 'boolean'],
        ];
    }

    private function authorizeProvider(): void
    {
        abort_unless(request()->user()?->role === 'provider', 403);
    }

    private function authorizeOwner(Equipment $equipment): void
    {
        abort_unless(
            request()->user()?->role === 'provider' && $equipment->provider_id === request()->user()->id,
            404,
        );
    }

    private function deleteUploadedImage(?string $image): void
    {
        if (
            $image === null
            || basename($image) !== $image
            || ! Str::isUuid(pathinfo($image, PATHINFO_FILENAME))
            || ! in_array(strtolower(pathinfo($image, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true)
        ) {
            return;
        }

        $imagePath = public_path('images/agrihub/'.$image);

        if (File::exists($imagePath) && ! File::delete($imagePath)) {
            throw new RuntimeException('Unable to delete the uploaded equipment image.');
        }
    }
}

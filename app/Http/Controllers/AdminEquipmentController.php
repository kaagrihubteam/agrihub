<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class AdminEquipmentController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'availability' => ['nullable', Rule::in(['all', 'available', 'unavailable'])],
        ]);

        $withProviderRatingTotal = static function (BelongsTo $provider): void {
            $provider->select(['id', 'name']);
            $provider->withSum([
                'bookingReviewsReceived as provider_ratings_total' => static fn (Builder $reviews): Builder => $reviews
                    ->where('reviewer_role', 'user'),
            ], 'rating');
        };

        $equipmentQuery = Equipment::query()
            ->with([
                'provider' => $withProviderRatingTotal,
                'reviews' => fn ($query) => $query->with('reviewer:id,name')->latest()->limit(3),
            ])
            ->latest();

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $equipmentQuery->where(function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhereHas('provider', fn ($providerQuery) => $providerQuery->where('name', 'like', '%'.$search.'%'));
            });
        }

        if (($filters['availability'] ?? 'all') !== 'all') {
            $isAvailable = $filters['availability'] === 'available';
            $equipmentQuery->where('is_available', $isAvailable);
        }

        $equipment = $equipmentQuery->paginate(15)->withQueryString();

        return view('admin.equipment.index', [
            'equipment' => $equipment,
            'listingCount' => $equipment->total(),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('provider.equipment-form', [
            'equipment' => new Equipment,
            'images' => EquipmentController::IMAGE_OPTIONS,
            'categories' => EquipmentController::CATEGORY_OPTIONS,
            'isAdmin' => true,
            'providers' => User::query()->where('role', 'provider')->orderBy('name')->get(['id', 'name']),
            'locations' => Location::query()->orderBy('name')->pluck('name'),
            'vehicleTypeOptions' => TransportationServiceController::VEHICLE_TYPE_OPTIONS,
            'vehicleOptions' => TransportationServiceController::VEHICLE_OPTIONS,
            'defaultRatePerDay' => TransportationServiceController::DEFAULT_RATE_PER_DAY,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $validated = $request->validate($this->rules(true));
        Equipment::query()->create($validated);

        return redirect()->route('admin.equipment.index')->with('status', 'Equipment listing created.');
    }

    public function edit(Request $request, Equipment $equipment): View
    {
        $this->authorizeAdmin($request);

        return view('provider.equipment-form', [
            'equipment' => $equipment,
            'images' => EquipmentController::IMAGE_OPTIONS,
            'categories' => EquipmentController::CATEGORY_OPTIONS,
            'isAdmin' => true,
            'providers' => User::query()->where('role', 'provider')->orderBy('name')->get(['id', 'name']),
            'locations' => Location::query()->orderBy('name')->pluck('name'),
            'vehicleTypeOptions' => TransportationServiceController::VEHICLE_TYPE_OPTIONS,
            'vehicleOptions' => TransportationServiceController::VEHICLE_OPTIONS,
            'defaultRatePerDay' => TransportationServiceController::DEFAULT_RATE_PER_DAY,
        ]);
    }

    public function update(Request $request, Equipment $equipment): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $equipment->update($request->validate($this->rules(true)));

        return redirect()->route('admin.equipment.index')->with('status', 'Equipment listing updated.');
    }

    public function destroy(Request $request, Equipment $equipment): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $image = $equipment->image;
        $equipment->delete();
        $this->deleteUploadedImage($image);

        return back()->with('status', 'Equipment listing permanently deleted.');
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

    private function rules(bool $includeProvider): array
    {
        return [
            'provider_id' => $includeProvider
                ? ['required', 'integer', Rule::exists('users', 'id')->where('role', 'provider')]
                : ['sometimes', 'integer', Rule::exists('users', 'id')->where('role', 'provider')],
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
            'is_available' => ['required', 'boolean'],
        ];
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\TransportationService;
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

class AdminTransportationServiceController extends Controller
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
        $servicesQuery = TransportationService::query()
            ->with(['provider' => $withProviderRatingTotal])
            ->latest();

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $servicesQuery->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('vehicle_type', 'like', '%'.$search.'%')
                    ->orWhere('service_area', 'like', '%'.$search.'%')
                    ->orWhereHas('provider', fn (Builder $providerQuery) => $providerQuery->where('name', 'like', '%'.$search.'%'));
            });
        }

        if (($filters['availability'] ?? 'all') !== 'all') {
            $servicesQuery->where('is_available', $filters['availability'] === 'available');
        }

        return view('admin.transportation.index', [
            'services' => $servicesQuery->paginate(15)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function edit(Request $request, TransportationService $transportationService): View
    {
        $this->authorizeAdmin($request);

        return view('provider.transportation-form', [
            'service' => $transportationService,
            'vehicleOptions' => TransportationServiceController::VEHICLE_OPTIONS,
            'isAdmin' => true,
            'providers' => User::query()->where('role', 'provider')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, TransportationService $transportationService): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $transportationService->update($request->validate([
            'provider_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'provider')],
            'name' => ['required', 'string', 'max:120'],
            'vehicle_type' => ['required', 'string', 'max:80'],
            'capacity' => ['required', 'string', 'max:120'],
            'operator_name' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'service_area' => ['required', 'string', 'max:255'],
            'rate_per_day' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'image' => ['nullable', Rule::in(array_column(TransportationServiceController::VEHICLE_OPTIONS, 'image'))],
            'is_available' => ['required', 'boolean'],
        ]));

        return redirect()
            ->route('admin.transportation.index')
            ->with('status', 'Transportation service updated.');
    }

    public function destroy(Request $request, TransportationService $transportationService): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $image = $transportationService->image;
        $transportationService->delete();
        $this->deleteUploadedImage($image);

        return back()->with('status', 'Transportation service permanently deleted.');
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
            throw new RuntimeException('Unable to delete the uploaded transportation image.');
        }
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403);
    }
}

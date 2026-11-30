<?php

namespace App\Http\Controllers;

use App\Models\TransportationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class TransportationServiceController extends Controller
{
    public const DEFAULT_RATE_PER_DAY = 1500;

    public const VEHICLE_TYPE_OPTIONS = [
        'Enclosed Cargo Truck',
        'Farm Flatbed Truck',
        'Heavy Flatbed Truck',
        'Agricultural Tractor',
        'Farm Tractor with Trailer',
        'Farm Pickup Truck',
        'Farm Trailer',
        'Grain Transport Truck',
        'Harvest Transport Truck',
        'Livestock Transport Truck',
        'Refrigerated Produce Truck',
        'Farm Dump Truck',
        'Mini Dump Truck',
        'Utility Terrain Vehicle (UTV)',
        'Motorcycle with Cargo Sidecar',
        'Cargo truck',
        'Pickup',
        'Farm trailer',
    ];

    public const VEHICLE_OPTIONS = [
        [
            'image' => 'enclosed-cargo-truck.png',
            'label' => 'Enclosed Cargo Truck',
            'description' => 'A covered cargo area for farm supplies and harvests that need protection during transport.',
        ],
        [
            'image' => 'farm-flatbed-truck.png',
            'label' => 'Farm Flatbed Truck',
            'description' => 'An open-bed truck option for bulky farm loads and equipment.',
        ],
        [
            'image' => 'heavy-flatbed-truck.png',
            'label' => 'Heavy Flatbed Truck',
            'description' => 'A heavy flatbed option for large equipment and oversized farm loads.',
        ],
    ];

    public function index(): RedirectResponse
    {
        return redirect()->route('equipment.index');
    }

    public function show(TransportationService $transportationService): RedirectResponse
    {
        return redirect()->route('equipment.index');
    }

    public function create(Request $request): View
    {
        $this->authorizeProvider($request);

        $service = new TransportationService;
        $service->rate_per_day = self::DEFAULT_RATE_PER_DAY;
        foreach (self::VEHICLE_OPTIONS as $option) {
            if ($request->query('image') === $option['image'] && $request->query('vehicle_type') === $option['label']) {
                $service->fill([
                    'image' => $option['image'],
                    'vehicle_type' => $option['label'],
                ]);
                break;
            }
        }

        return view('provider.transportation-form', [
            'service' => $service,
            'vehicleOptions' => self::VEHICLE_OPTIONS,
            'defaultRatePerDay' => self::DEFAULT_RATE_PER_DAY,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeProvider($request);
        $request->user()->transportationServices()->create($this->validatedData($request));

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Transportation service added.'], 201);
        }

        return redirect()
            ->route('provider.equipment.index')
            ->with('status', 'Transportation service added.');
    }

    public function edit(Request $request, TransportationService $transportationService): View
    {
        $this->authorizeOwner($request, $transportationService);

        return view('provider.transportation-form', [
            'service' => $transportationService,
            'vehicleOptions' => self::VEHICLE_OPTIONS,
        ]);
    }

    public function update(Request $request, TransportationService $transportationService): RedirectResponse|JsonResponse
    {
        $this->authorizeOwner($request, $transportationService);
        $transportationService->update($this->validatedData($request));

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Transportation service updated.']);
        }

        return redirect()
            ->route('provider.equipment.index')
            ->with('status', 'Transportation service updated.');
    }

    public function destroy(Request $request, TransportationService $transportationService): RedirectResponse|JsonResponse
    {
        $this->authorizeOwner($request, $transportationService);
        $image = $transportationService->image;
        $transportationService->delete();
        $this->deleteUploadedImage($image);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Transportation service permanently deleted.']);
        }

        return redirect()
            ->route('provider.equipment.index')
            ->with('status', 'Transportation service permanently deleted.');
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'vehicle_type' => ['required', 'string', 'max:80'],
            'capacity' => ['required', 'string', 'max:120'],
            'operator_name' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'service_area' => ['required', 'string', 'max:255'],
            'rate_per_day' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'price_type' => ['sometimes', 'required', Rule::in(['hr', 'day', 'trip'])],
            'image' => ['nullable', Rule::in(array_column(self::VEHICLE_OPTIONS, 'image'))],
            'image_upload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'camera_upload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'is_available' => ['sometimes', 'boolean'],
        ];
    }

    private function validatedData(Request $request): array
    {
        $validated = $request->validate($this->rules());
        $upload = $request->file('image_upload') ?? $request->file('camera_upload');

        if ($upload !== null) {
            $filename = Str::uuid()->toString().'.'.$upload->extension();
            $upload->move(public_path('images/agrihub'), $filename);
            $validated['image'] = $filename;
        }

        unset($validated['image_upload'], $validated['camera_upload']);

        return $validated;
    }

    private function authorizeProvider(Request $request): void
    {
        abort_unless($request->user()?->role === 'provider', 403);
    }

    private function authorizeOwner(Request $request, TransportationService $service): void
    {
        abort_unless(
            $request->user()?->role === 'provider' && $service->provider_id === $request->user()->id,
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
            throw new RuntimeException('Unable to delete the uploaded transportation image.');
        }
    }
}

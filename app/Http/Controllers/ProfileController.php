<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Location;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $bookingReviewsQuery = $user->bookingReviewsReceived();
        if ($user->role === 'provider') {
            $bookingReviewsQuery->where('reviewer_role', 'user');
        } elseif ($user->role === 'user') {
            $bookingReviewsQuery->where('reviewer_role', 'provider');
        }
        $viewData = [
            'user' => $user,
            'complaints' => $user->complaints()->latest()->limit(10)->get(),
            'bookingReviews' => (clone $bookingReviewsQuery)->with('reviewer')->latest()->limit(10)->get(),
            'ratingTotal' => (int) (clone $bookingReviewsQuery)->sum('rating'),
            'ratingCount' => (clone $bookingReviewsQuery)->count(),
        ];

        if ($user->role === 'provider') {
            $viewData['listedEquipmentCount'] = $user->equipment()->count();
            $viewData['activeBookingsCount'] = Booking::query()
                ->whereIn('status', ['pending', 'confirmed'])
                ->whereHas('equipment', fn (Builder $query) => $query->where('provider_id', $user->id))
                ->count();
        }

        return view('profile.edit', $viewData);
    }

    public function update(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $rules = [
            'contact_number' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
        ];

        if ($user->role === 'admin') {
            $rules['name'] = ['required', 'string', 'max:255'];
            $rules['email'] = ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)];
        }

        $validated = $request->validate($rules);

        if (array_key_exists('address', $validated)) {
            $validated['address'] = filled($validated['address']) ? trim($validated['address']) : null;

            if ($validated['address'] !== null) {
                Location::query()->firstOrCreate(['name' => $validated['address']]);
            }
        }

        $user->update($validated);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Profile updated.']);
        }

        return back()->with('status', 'Profile updated.');
    }

    public function updatePhoto(Request $request): RedirectResponse|JsonResponse
    {
        $photoRules = [
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:5120',
            'dimensions:max_width=6000,max_height=6000',
        ];
        $validated = $request->validate([
            'profile_photo' => [
                'nullable',
                'required_without:profile_photo_camera',
                ...$photoRules,
            ],
            'profile_photo_camera' => [
                'nullable',
                'required_without:profile_photo',
                ...$photoRules,
            ],
        ]);
        $photo = $validated['profile_photo'] ?? $validated['profile_photo_camera'] ?? null;

        if ($photo === null) {
            throw new RuntimeException('Profile photo validation passed without an uploaded file.');
        }

        $user = $request->user();
        $oldPhotoPath = $user->profile_photo_path;
        $photoPath = $photo->storePublicly('profile-photos', 'public');

        if ($photoPath === false) {
            throw new RuntimeException('Unable to save the uploaded profile photo.');
        }

        $user->update(['profile_photo_path' => $photoPath]);

        if (is_string($oldPhotoPath) && str_starts_with($oldPhotoPath, 'profile-photos/') && $oldPhotoPath !== $photoPath) {
            if (! Storage::disk('public')->delete($oldPhotoPath)) {
                report(new RuntimeException('Unable to remove a replaced profile photo.'));
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Profile photo updated.']);
        }

        return redirect()->route('dashboard')->with('status', 'Profile photo updated.');
    }

    public function updatePassword(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update(['password' => $validated['password']]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Password updated.']);
        }

        return back()->with('status', 'Password updated.');
    }

    public function updatePreferences(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'notifications_enabled' => ['required', 'boolean'],
            'preferred_language' => ['required', Rule::in(['en', 'fil'])],
        ]);

        $request->user()->update($validated);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Preferences saved.']);
        }

        return back()->with('status', 'Preferences saved.');
    }
}

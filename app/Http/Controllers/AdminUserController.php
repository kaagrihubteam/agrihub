<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingReview;
use App\Models\EquipmentReview;
use App\Models\Message;
use App\Models\TransportationBooking;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin($request);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'role' => ['nullable', Rule::in(['all', 'user', 'provider', 'admin'])],
        ]);
        $usersQuery = User::query()
            ->whereIn('role', ['user', 'provider'])
            ->withSum([
                'bookingReviewsReceived as farmer_ratings_total' => fn ($query) => $query->where('reviewer_role', 'provider'),
            ], 'rating')
            ->withCount([
                'bookingReviewsReceived as farmer_ratings_count' => fn ($query) => $query->where('reviewer_role', 'provider'),
            ])
            ->withSum([
                'bookingReviewsReceived as provider_ratings_total' => fn ($query) => $query->where('reviewer_role', 'user'),
            ], 'rating')
            ->withCount([
                'bookingReviewsReceived as provider_ratings_count' => fn ($query) => $query->where('reviewer_role', 'user'),
            ])
            ->withAvg([
                'equipmentReviewsReceived as equipment_reviews_received_avg_rating',
            ], 'rating')
            ->withCount([
                'equipmentReviewsReceived as equipment_reviews_received_count',
            ])
            ->latest();

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $usersQuery->where(function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('username', 'like', '%'.$search.'%')
                    ->orWhere('address', 'like', '%'.$search.'%');
            });
        }

        if (! empty($filters['role']) && $filters['role'] !== 'all') {
            $usersQuery->where('role', $filters['role']);
        }

        return view('admin.users.index', [
            'users' => $usersQuery->paginate(15)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAdmin($request);
        abort_if($request->user()->is($user), 403);

        $validated = $request->validate([
            'role' => ['required', Rule::in(['user', 'provider', 'admin'])],
        ]);

        if ($user->role === 'admin' && $validated['role'] !== 'admin'
            && User::query()->where('role', 'admin')->count() <= 1) {
            return back()->withErrors(['role' => 'At least one Admin account must remain.']);
        }

        $user->update(['role' => $validated['role']]);

        return back()->with('status', 'User role updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAdmin($request);

        if ($request->user()->is($user)) {
            return back()->withErrors(['user' => 'You cannot delete your own account.']);
        }

        $hasMarketplaceHistory = $user->equipment()->exists()
            || $user->bookings()->exists()
            || Booking::query()
                ->whereHas('equipment', fn ($query) => $query->where('provider_id', $user->id))
                ->exists()
            || $user->transportationServices()->exists()
            || TransportationBooking::query()
                ->whereHas('transportationService', fn ($query) => $query->where('provider_id', $user->id))
                ->exists()
            || $user->transportationBookings()->exists()
            || BookingReview::query()
                ->where('reviewer_id', $user->id)
                ->orWhere('reviewed_user_id', $user->id)
                ->exists()
            || $user->customerConversations()->exists()
            || $user->providerConversations()->exists()
            || Message::query()->where('sender_id', $user->id)->exists()
            || $user->complaints()->exists()
            || $user->notifications()->exists()
            || EquipmentReview::query()->where('reviewer_id', $user->id)->exists();

        if ($hasMarketplaceHistory) {
            return back()->withErrors([
                'user' => 'This account has rental or marketplace history and cannot be deleted.',
            ]);
        }

        $profilePhotoPath = $user->profile_photo_path;
        $user->delete();

        if (is_string($profilePhotoPath)
            && str_starts_with($profilePhotoPath, 'profile-photos/')
            && ! Storage::disk('public')->delete($profilePhotoPath)) {
            report(new RuntimeException('Unable to remove the deleted user profile photo.'));
        }

        return redirect()->route('admin.users.index')->with('status', 'User account deleted.');
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403);
    }
}

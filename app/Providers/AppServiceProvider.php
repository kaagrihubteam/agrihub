<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\TransportationBooking;
use App\Notifications\AdminResponseReceived;
use App\Notifications\BookingRequestReceived;
use App\Notifications\BookingReviewReceived;
use App\Notifications\BookingStatusChanged;
use App\Notifications\ComplaintStatusUpdated;
use App\Notifications\ComplaintSubmitted;
use App\Notifications\MessageReceived;
use App\Notifications\TransportationBookingRequestReceived;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ViewFacade::composer('layouts.dashboard', function (View $view): void {
            $userActivityTypes = [
                BookingStatusChanged::class,
                MessageReceived::class,
                AdminResponseReceived::class,
                ComplaintStatusUpdated::class,
            ];
            $user = Auth::user();
            $pendingBookings = 0;
            $pendingTransportationBookings = 0;
            $sidebarRatingTotal = 0;
            $sidebarRatingCount = 0;

            if ($user?->role === 'provider') {
                $pendingBookings = Booking::query()
                    ->whereHas('equipment', fn ($query) => $query->where('provider_id', $user->id))
                    ->where('status', 'pending')
                    ->count();
                $pendingTransportationBookings = TransportationBooking::query()
                    ->whereHas('transportationService', fn ($query) => $query->where('provider_id', $user->id))
                    ->where('status', 'pending')
                    ->count();
                $farmerReviews = $user->bookingReviewsReceived()
                    ->where('reviewer_role', 'user');
                $sidebarRatingTotal = (int) $farmerReviews->sum('rating');
                $sidebarRatingCount = $farmerReviews->count();
            } elseif ($user?->role === 'user') {
                $pendingBookings = $user->bookings()->where('status', 'pending')->count();
                $pendingTransportationBookings = $user->transportationBookings()->where('status', 'pending')->count();
                $farmerReviews = $user->bookingReviewsReceived()
                    ->where('reviewer_role', 'provider');
                $sidebarRatingTotal = (int) $farmerReviews->sum('rating');
                $sidebarRatingCount = $farmerReviews->count();
            } elseif ($user?->role === 'admin') {
                $pendingBookings = Booking::query()->where('status', 'pending')->count();
            }

            $sidebarReviewNotifications = in_array($user?->role, ['user', 'provider'], true)
                ? $user->unreadNotifications()
                    ->where('type', BookingReviewReceived::class)
                    ->latest()
                    ->limit(8)
                    ->get()
                : collect();
            $sidebarUnreadReviewCount = in_array($user?->role, ['user', 'provider'], true)
                ? $user->unreadNotifications()->where('type', BookingReviewReceived::class)->count()
                : 0;

            $view->with('sidebarPendingBookings', $pendingBookings);
            $view->with('sidebarPendingTransportationBookings', $pendingTransportationBookings);
            $view->with('sidebarRatingTotal', $sidebarRatingTotal);
            $view->with('sidebarRatingCount', $sidebarRatingCount);
            $view->with('sidebarReviewNotifications', $sidebarReviewNotifications);
            $view->with('sidebarUnreadReviewCount', $sidebarUnreadReviewCount);
            $view->with('sidebarBookingRequestNotifications', $user?->role === 'provider'
                ? $user->unreadNotifications()
                    ->whereIn('type', [
                        BookingRequestReceived::class,
                        TransportationBookingRequestReceived::class,
                    ])
                    ->latest()
                    ->limit(8)
                    ->get()
                : collect());
            $view->with('sidebarActivityNotifications', in_array($user?->role, ['user', 'provider'], true)
                ? $user->unreadNotifications()
                    ->whereIn('type', $userActivityTypes)
                    ->latest()
                    ->limit(8)
                    ->get()
                : collect());
            $view->with('sidebarUnreadActivityCount', in_array($user?->role, ['user', 'provider'], true)
                ? $user->unreadNotifications()->whereIn('type', $userActivityTypes)->count()
                : 0);

            $unreadComplaints = $user?->role === 'admin'
                ? $user->unreadNotifications()
                    ->where('type', ComplaintSubmitted::class)
                    ->latest()
                    ->limit(8)
                    ->get()
                : collect();

            $view->with('sidebarUnreadComplaints', $unreadComplaints);
            $view->with('sidebarUnreadComplaintCount', $user?->role === 'admin'
                ? $user->unreadNotifications()->where('type', ComplaintSubmitted::class)->count()
                : 0);
        });
    }
}

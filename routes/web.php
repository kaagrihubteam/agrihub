<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AdminComplaintController;
use App\Http\Controllers\AdminEquipmentController;
use App\Http\Controllers\AdminLocationController;
use App\Http\Controllers\AdminNotificationController;
use App\Http\Controllers\AdminTransportationServiceController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AgriHubChatController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BookingReviewController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\EquipmentReviewController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TransportationBookingController;
use App\Http\Controllers\TransportationServiceController;
use App\Http\Middleware\RecordActivityLog;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::view('/activities', 'activities.index')->name('activities.index');
Route::get('/transportation', [TransportationServiceController::class, 'index'])->name('transportation.index');
Route::get('/transportation/{transportationService}', [TransportationServiceController::class, 'show'])->name('transportation.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginPage'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware(['throttle:5,1', RecordActivityLog::class])
        ->name('login.submit');
    Route::get('/register', [AuthController::class, 'registerPage'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware(['throttle:5,1', RecordActivityLog::class])
        ->name('register.submit');

    Route::get('/forgot-password', [PasswordResetController::class, 'requestPage'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetPage'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::get('/dashboard', function () {
    $dashboardRoute = match (auth()->user()->role) {
        'provider' => 'provider.dashboard',
        'admin' => 'admin.dashboard',
        default => 'user.dashboard',
    };

    return redirect()->route($dashboardRoute);
})->middleware('auth')->name('dashboard');

Route::middleware(['auth', 'no-store', RecordActivityLog::class])->group(function () {
    Route::get('/equipment', [EquipmentController::class, 'index'])->name('equipment.index');
    Route::get('/equipment/{equipment}', [EquipmentController::class, 'show'])->name('equipment.show');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/logout/browse-equipment', [AuthController::class, 'logout'])->name('logout.browse');
    Route::post('/notifications/{notificationId}/open', [NotificationController::class, 'open'])->name('notifications.open');

    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/dashboard', [DashboardController::class, 'adminDashboard'])->name('admin.dashboard');
        Route::get('/admin/users', [AdminUserController::class, 'index'])->name('admin.users.index');
        Route::patch('/admin/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('admin.users.role');
        Route::delete('/admin/users/{user}', [AdminUserController::class, 'destroy'])->name('admin.users.destroy');
        Route::get('/admin/locations', [AdminLocationController::class, 'index'])->name('admin.locations.index');
        Route::post('/admin/locations', [AdminLocationController::class, 'store'])->name('admin.locations.store');
        Route::patch('/admin/locations/{location}', [AdminLocationController::class, 'update'])->name('admin.locations.update');
        Route::delete('/admin/locations/{location}', [AdminLocationController::class, 'destroy'])->name('admin.locations.destroy');
        Route::get('/admin/complaints', [AdminComplaintController::class, 'index'])->name('admin.complaints.index');
        Route::patch('/admin/complaints/{complaint}/response', [AdminComplaintController::class, 'updateResponse'])->name('admin.complaints.response');
        Route::patch('/admin/complaints/{complaint}/status', [AdminComplaintController::class, 'updateStatus'])->name('admin.complaints.status');
        Route::get('/admin/activity-logs', [ActivityLogController::class, 'index'])->name('admin.activity-logs.index');
        Route::get('/admin/equipment', [AdminEquipmentController::class, 'index'])->name('admin.equipment.index');
        Route::get('/admin/equipment/create', [AdminEquipmentController::class, 'create'])->name('admin.equipment.create');
        Route::post('/admin/equipment', [AdminEquipmentController::class, 'store'])->name('admin.equipment.store');
        Route::get('/admin/equipment/{equipment}/edit', [AdminEquipmentController::class, 'edit'])->name('admin.equipment.edit');
        Route::put('/admin/equipment/{equipment}', [AdminEquipmentController::class, 'update'])->name('admin.equipment.update');
        Route::delete('/admin/equipment/{equipment}', [AdminEquipmentController::class, 'destroy'])->name('admin.equipment.destroy');
        Route::get('/admin/transportation', [AdminTransportationServiceController::class, 'index'])->name('admin.transportation.index');
        Route::get('/admin/transportation/{transportationService}/edit', [AdminTransportationServiceController::class, 'edit'])->name('admin.transportation.edit');
        Route::put('/admin/transportation/{transportationService}', [AdminTransportationServiceController::class, 'update'])->name('admin.transportation.update');
        Route::delete('/admin/transportation/{transportationService}', [AdminTransportationServiceController::class, 'destroy'])->name('admin.transportation.destroy');
        Route::get('/admin/bookings', [BookingController::class, 'adminIndex'])->name('admin.bookings.index');
        Route::get('/admin/bookings/{booking}', [BookingController::class, 'show'])->name('admin.bookings.show');
        Route::post('/admin/notifications/read', [AdminNotificationController::class, 'markAllRead'])->name('admin.notifications.read');
    });

    Route::middleware('role:user')->group(function () {
        Route::get('/user/dashboard', [DashboardController::class, 'userDashboard'])->name('user.dashboard');
        Route::post('/equipment/{equipment}/bookings', [BookingController::class, 'store'])->name('bookings.store');
        Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::post('/bookings/{booking}/review', [EquipmentReviewController::class, 'store'])->name('bookings.review.store');
        Route::post('/transportation/{transportationService}/bookings', [TransportationBookingController::class, 'store'])->name('transportation.bookings.store');
        Route::post('/transportation/{transportationService}/conversation', [ConversationController::class, 'openTransportation'])->name('transportation.conversations.open');
        Route::patch('/transportation-bookings/{transportationBooking}/cancel', [TransportationBookingController::class, 'cancel'])->name('transportation.bookings.cancel');
        Route::post('/equipment/{equipment}/conversation', [ConversationController::class, 'open'])->name('equipment.conversations.open');
        Route::post('/equipment/{equipment}/messages', [ConversationController::class, 'start'])->name('messages.start');
    });

    Route::middleware('role:provider')->group(function () {
        Route::get('/provider/dashboard', [DashboardController::class, 'providerDashboard'])->name('provider.dashboard');
        Route::get('/provider/equipment', [EquipmentController::class, 'providerIndex'])->name('provider.equipment.index');
        Route::get('/provider/equipment/create', [EquipmentController::class, 'create'])->name('provider.equipment.create');
        Route::post('/provider/equipment', [EquipmentController::class, 'store'])->name('provider.equipment.store');
        Route::get('/provider/equipment/{equipment}/edit', [EquipmentController::class, 'edit'])->name('provider.equipment.edit');
        Route::put('/provider/equipment/{equipment}', [EquipmentController::class, 'update'])->name('provider.equipment.update');
        Route::delete('/provider/equipment/{equipment}', [EquipmentController::class, 'destroy'])->name('provider.equipment.destroy');
        Route::get('/provider/transportation/create', [TransportationServiceController::class, 'create'])->name('provider.transportation.create');
        Route::post('/provider/transportation', [TransportationServiceController::class, 'store'])->name('provider.transportation.store');
        Route::get('/provider/transportation/{transportationService}/edit', [TransportationServiceController::class, 'edit'])->name('provider.transportation.edit');
        Route::put('/provider/transportation/{transportationService}', [TransportationServiceController::class, 'update'])->name('provider.transportation.update');
        Route::delete('/provider/transportation/{transportationService}', [TransportationServiceController::class, 'destroy'])->name('provider.transportation.destroy');
        Route::patch('/bookings/{booking}/status', [BookingController::class, 'updateStatus'])->name('bookings.status');
        Route::patch('/transportation-bookings/{transportationBooking}/status', [TransportationBookingController::class, 'updateStatus'])->name('transportation.bookings.status');
        Route::post('/bookings/{booking}/messages', [ConversationController::class, 'startFromBooking'])->name('bookings.messages.start');
        Route::post('/transportation-bookings/{transportationBooking}/messages/open', [ConversationController::class, 'openFromTransportation'])->name('transportation.bookings.messages.open');
    });

    Route::middleware('role:user,provider,admin')->group(function () {
        Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
        Route::get('/messages', [ConversationController::class, 'index'])->name('messages.index');
        Route::get('/messages/support/{complaint}', [ConversationController::class, 'showSupport'])->name('messages.support.show');
        Route::get('/messages/{conversation}', [ConversationController::class, 'show'])->name('messages.show');
    });

    Route::middleware('role:user,provider')->group(function () {
        Route::get('/assistant/messages', [AgriHubChatController::class, 'history'])->name('assistant.chat.history');
        Route::post('/assistant/messages', [AgriHubChatController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('assistant.chat.store');
        Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/transportation-bookings', [TransportationBookingController::class, 'index'])->name('transportation.bookings.index');
        Route::post('/bookings/{booking}/party-review', [BookingReviewController::class, 'store'])->name('bookings.party-review.store');
        Route::post('/transportation-bookings/{transportationBooking}/party-review', [BookingReviewController::class, 'storeTransportation'])->name('transportation.bookings.party-review.store');
        Route::post('/notifications/reviews/{notificationId}/read', [NotificationController::class, 'markReviewAsRead'])->name('notifications.reviews.read');
        Route::post('/messages', [ConversationController::class, 'startDirect'])->name('messages.start-direct');
        Route::post('/messages/{conversation}', [ConversationController::class, 'store'])->name('messages.store');
        Route::delete('/messages/{conversation}', [ConversationController::class, 'destroy'])->name('messages.destroy');
        Route::post('/messages/support/{complaint}', [ConversationController::class, 'storeSupportReply'])->name('messages.support.reply');
        Route::delete('/messages/support/{complaint}', [ConversationController::class, 'destroySupport'])->name('messages.support.destroy');
        Route::post('/complaints', [ComplaintController::class, 'store'])->name('complaints.store');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');
    Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:5,1')
        ->name('profile.password.update');
    Route::patch('/profile/preferences', [ProfileController::class, 'updatePreferences'])
        ->name('profile.preferences.update');
});

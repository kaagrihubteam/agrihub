<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') | AgriHub</title>
    <link rel="icon" type="image/png" href="{{ asset('images/agrihub/agrihub-favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/agrihub-dashboard.css') }}?v={{ filemtime(public_path('css/agrihub-dashboard.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/agrihub-reference.css') }}?v={{ filemtime(public_path('css/agrihub-reference.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/agrihub-original-dashboard.css') }}?v={{ filemtime(public_path('css/agrihub-original-dashboard.css')) }}">
    @auth
        @if (in_array(auth()->user()->role, ['user', 'provider'], true))
            <link rel="stylesheet" href="{{ asset('css/agrihub-chatbot.css') }}?v={{ filemtime(public_path('css/agrihub-chatbot.css')) }}">
        @endif
    @endauth
</head>
<body>
    @php
        $role = auth()->user()?->role;
        $isProvider = $role === 'provider';
        $isAdmin = $role === 'admin';
        $dashboardRoute = $isProvider ? 'provider.dashboard' : ($isAdmin ? 'admin.dashboard' : 'user.dashboard');
        $roleLabel = $isProvider ? 'Provider' : ($isAdmin ? 'Admin' : 'Farmer');
        $dashboardLayout = $isProvider ? 'provider-layout' : ($isAdmin ? 'admin-layout' : 'customer-layout');
        $isComplaintsPage = request()->routeIs('admin.complaints.*')
            || (request()->routeIs('profile.edit') && request()->query('section') === 'support');
        $bookingCount = $sidebarPendingBookings + $sidebarPendingTransportationBookings;
        $notificationCount = $isAdmin
            ? $sidebarPendingBookings + $sidebarUnreadComplaintCount
            : $bookingCount + $sidebarUnreadReviewCount + $sidebarUnreadActivityCount;
    @endphp
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <div class="layout {{ $dashboardLayout }}">
        <aside class="sidebar" id="sidebar">
            <div class="brand">
                <div class="brand-header">
                    <a class="brand-mark" href="{{ auth()->check() ? route($dashboardRoute) : route('login') }}">
                        <img class="brand-logo" src="{{ asset('images/agrihub/agrihub-logo.png') }}" alt="AgriHub logo">
                        <h2>AgriHub</h2>
                    </a>
                    <button class="sidebar-toggle" id="sidebarMenuToggle" type="button" data-sidebar-toggle aria-label="Close navigation" aria-controls="sidebar" aria-expanded="true">☰</button>
                </div>
                <div class="brand-user-block">
                    <span class="brand-user-label">Welcome to AgriHub,</span>
                    <strong>{{ auth()->user()?->name ?? $roleLabel }}!</strong>
                    @unless ($isAdmin)
                        @php
                            $sidebarRatingTotal = (int) ($sidebarRatingTotal ?? 0);
                            $sidebarRatingCount = (int) ($sidebarRatingCount ?? 0);
                        @endphp
                        <div class="brand-user-rating" aria-label="{{ $sidebarRatingCount > 0 ? $sidebarRatingTotal.' total stars received' : 'No ratings yet' }}">
                            @if ($sidebarRatingCount > 0)
                                <span class="brand-rating-stars" aria-hidden="true">
                                    @for ($star = 1; $star <= 5; $star++)
                                        <span class="brand-rating-star">★</span>
                                    @endfor
                                </span>
                                <span>{{ $sidebarRatingTotal }}</span>
                            @else
                                <span>No ratings yet</span>
                            @endif
                        </div>
                    @endunless
                </div>
            </div>
            <nav aria-label="Primary navigation">
                @if ($isAdmin)
                    <a href="{{ route('admin.dashboard') }}" class="customer-nav-link {{ request()->routeIs('admin.dashboard') ? 'active is-active' : '' }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>🏠 Dashboard</a>
                    <div class="group-title">Management</div>
                    <a href="{{ route('admin.users.index') }}" class="customer-nav-link {{ request()->routeIs('admin.users.*') ? 'active is-active' : '' }}" @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>👥 User Management</a>
                    <a href="{{ route('admin.equipment.index') }}" class="customer-nav-link {{ request()->routeIs('admin.equipment.*') ? 'active is-active' : '' }}" @if (request()->routeIs('admin.equipment.*')) aria-current="page" @endif>🚜 Equipment Management</a>
                    <a href="{{ route('admin.locations.index') }}" class="customer-nav-link {{ request()->routeIs('admin.locations.*') ? 'active is-active' : '' }}" @if (request()->routeIs('admin.locations.*')) aria-current="page" @endif>📍 Location Management</a>
                    <a href="{{ route('admin.complaints.index') }}" class="customer-nav-link {{ $isComplaintsPage ? 'active is-active' : '' }}" @if ($isComplaintsPage) aria-current="page" @endif>📣 Report Management</a>
                    <div class="group-title">Account</div>
                @else
                    <a href="{{ route($dashboardRoute) }}" class="customer-nav-link {{ request()->routeIs('provider.dashboard', 'user.dashboard') ? 'active is-active' : '' }}" @if (request()->routeIs('provider.dashboard', 'user.dashboard')) aria-current="page" @endif>🏠 Home</a>
                    @php
                        $listingNavigationIsActive = $isProvider
                            ? request()->routeIs('provider.equipment.*', 'provider.transportation.*')
                            : request()->routeIs('equipment.*');
                    @endphp
                    <a href="{{ $isProvider ? route('provider.equipment.index') : route('equipment.index') }}" class="customer-nav-link {{ $listingNavigationIsActive ? 'active is-active' : '' }}" @if ($listingNavigationIsActive) aria-current="page" @endif>{{ $isProvider ? '🚜 My Listing' : '🔎 Explore' }}</a>
                    <a href="{{ route('bookings.index') }}" class="customer-nav-link {{ request()->routeIs('bookings.*', 'transportation.bookings.*') ? 'active is-active' : '' }}" @if (request()->routeIs('bookings.*', 'transportation.bookings.*')) aria-current="page" @endif>📅 Bookings @if ($bookingCount > 0)<span class="sidebar-badge">{{ $bookingCount > 99 ? '99+' : $bookingCount }}</span>@endif</a>
                    <a href="{{ route('messages.index') }}" class="customer-nav-link {{ request()->routeIs('messages.*') ? 'active is-active' : '' }}" @if (request()->routeIs('messages.*')) aria-current="page" @endif>💬 Messages</a>
                @endif
                <a href="{{ route('profile.edit') }}" class="customer-nav-link {{ request()->routeIs('profile.*') && ! $isComplaintsPage ? 'active is-active' : '' }}" @if (request()->routeIs('profile.*') && ! $isComplaintsPage) aria-current="page" @endif>👤 {{ $isAdmin ? 'Profile & Settings' : 'Profile/settings' }}</a>
                @auth
                    <button class="sidebar-nav-logout customer-nav-link" type="button" data-open-modal="logout-confirmation">🚪 Log out</button>
                @else
                    <a href="{{ route('login') }}" class="customer-nav-link">🔑 Log in</a>
                @endauth
            </nav>
        </aside>
        <button type="button" class="sidebar-backdrop" id="sidebarBackdrop" aria-label="Close navigation" tabindex="-1" hidden></button>
        <div class="main">
            <header class="topbar">
                <button type="button" class="menu-toggle" id="menuToggle" data-sidebar-toggle aria-label="Open navigation" aria-controls="sidebar" aria-expanded="false">☰</button>
                @if (request()->routeIs('provider.dashboard', 'provider.equipment.index', 'admin.dashboard', 'bookings.*', 'messages.*'))
                    <h1 class="large-page-title">@yield('title', 'Dashboard')</h1>
                @else
                    <h1>@yield('title', 'Dashboard')</h1>
                @endif
                <div class="user-box">
                    @auth
                        <details class="topbar-notification-menu">
                            <summary aria-label="{{ $isAdmin || $sidebarUnreadReviewCount > 0 || $sidebarUnreadActivityCount > 0 ? $notificationCount.' notifications' : $bookingCount.' pending bookings' }}" aria-haspopup="true">🔔<span class="topbar-notification-count" @if ($notificationCount === 0) hidden @endif>{{ $notificationCount > 99 ? '99+' : $notificationCount }}</span></summary>
                            <div class="topbar-notification-popover">
                                <div class="admin-notification-heading">
                                    <strong>Notifications</strong>
                                    <span>{{ $notificationCount }} need attention</span>
                                    <button type="button" data-close-notifications aria-label="Close notifications">×</button>
                                </div>
                                @if ($isAdmin)
                                    @if ($sidebarUnreadComplaints->isNotEmpty())
                                        <section class="admin-notification-group">
                                            <h3>Complaint reports <span>{{ $sidebarUnreadComplaintCount }} unread</span></h3>
                                            @foreach ($sidebarUnreadComplaints as $notification)
                                                @php
                                                    $notificationData = $notification->data;
                                                @endphp
                                                <a class="admin-notification-item" href="{{ route('admin.complaints.index') }}#complaint-{{ $notificationData['complaint_id'] ?? '' }}">
                                                    <span class="admin-notification-icon" aria-hidden="true">📣</span>
                                                    <span>
                                                        <strong>{{ $notificationData['subject'] ?? 'New complaint' }}</strong>
                                                        <small>{{ $notificationData['reporter_name'] ?? 'Account' }} · {{ ($notificationData['reporter_role'] ?? '') === 'provider' ? 'Provider' : 'Farmer' }}: {{ $notificationData['message'] ?? '' }}</small>
                                                    </span>
                                                </a>
                                            @endforeach
                                        </section>
                                        <form class="admin-notification-read-form" method="POST" action="{{ route('admin.notifications.read') }}">
                                            @csrf
                                            <button class="admin-notification-all" type="submit">Mark all as read</button>
                                        </form>
                                    @endif
                                    @if ($sidebarPendingBookings > 0)
                                        <a class="admin-notification-item" href="{{ route('admin.dashboard').'#recent-activity' }}">
                                            <span class="admin-notification-icon" aria-hidden="true">📅</span>
                                            <span><strong>Pending bookings</strong><small>{{ $sidebarPendingBookings }} request(s) need attention</small></span>
                                        </a>
                                    @endif
                                @elseif ($isProvider && $sidebarBookingRequestNotifications->isNotEmpty())
                                    <section class="admin-notification-group">
                                        <h3>Booking requests <span>{{ $bookingCount }} pending</span></h3>
                                        @foreach ($sidebarBookingRequestNotifications as $notification)
                                            @php
                                                $notificationData = $notification->data;
                                                $isTransportationRequest = isset($notificationData['service_name']);
                                                $listingName = $notificationData['equipment_name'] ?? $notificationData['service_name'] ?? 'listing';
                                                $bookingId = (int) ($notificationData['booking_id'] ?? 0);
                                                $bookingHref = route('bookings.index', ['status' => 'pending'])
                                                    .($isTransportationRequest ? '#transportation-booking-' : '#booking-').$bookingId;
                                            @endphp
                                            <a class="admin-notification-item" href="{{ $bookingHref }}">
                                                <span class="admin-notification-icon" aria-hidden="true">{{ $isTransportationRequest ? '🚚' : '🚜' }}</span>
                                                <span>
                                                    <strong>{{ $notificationData['customer_name'] ?? 'Farmer' }} booked {{ $listingName }}</strong>
                                                    <small>Check booking screen · {{ $notificationData['service_date'] ?? $notificationData['start_date'] ?? '' }}</small>
                                                </span>
                                            </a>
                                        @endforeach
                                    </section>
                                @elseif ($bookingCount > 0)
                                    <a class="admin-notification-item" href="{{ route('bookings.index', ['status' => 'pending']) }}">
                                        <span class="admin-notification-icon" aria-hidden="true">📅</span>
                                        <span>
                                            <strong>{{ $isProvider ? 'Pending booking requests' : 'Your pending bookings' }}</strong>
                                            <small>{{ $bookingCount }} booking(s) awaiting provider review</small>
                                        </span>
                                    </a>
                                @endif
                                @if (! $isAdmin && $sidebarReviewNotifications->isNotEmpty())
                                    <section class="admin-notification-group">
                                        <h3>New ratings <span>{{ $sidebarUnreadReviewCount }} unread</span></h3>
                                        @foreach ($sidebarReviewNotifications as $notification)
                                            @php
                                                $notificationData = $notification->data;
                                            @endphp
                                            <form method="POST" action="{{ route('notifications.reviews.read', $notification->id) }}">
                                                @csrf
                                                <button class="admin-notification-item review-notification-item" type="submit">
                                                    <span class="admin-notification-icon" aria-hidden="true">⭐</span>
                                                    <span>
                                                        <strong>{{ $notificationData['reviewer_name'] ?? 'A user' }} gave you {{ $notificationData['rating'] ?? '' }} stars</strong>
                                                        <small>{{ $notificationData['reviewer_role'] ?? 'User' }} · {{ $notificationData['booking_label'] ?? 'Completed booking' }} · {{ $notificationData['review'] ?? '' }}</small>
                                                    </span>
                                                </button>
                                            </form>
                                        @endforeach
                                    </section>
                                @endif
                                @if (! $isAdmin && $sidebarActivityNotifications->isNotEmpty())
                                    <section class="admin-notification-group">
                                        <h3>{{ $isProvider ? 'Farmer and admin updates' : 'Booking and message updates' }} <span>{{ $sidebarUnreadActivityCount }} unread</span></h3>
                                        @foreach ($sidebarActivityNotifications as $notification)
                                            @php
                                                $notificationData = $notification->data;
                                            @endphp
                                            <form method="POST" action="{{ route('notifications.open', $notification->id) }}">
                                                @csrf
                                                <button class="admin-notification-item review-notification-item" type="submit">
                                                    <span class="admin-notification-icon" aria-hidden="true">{{ $notificationData['icon'] ?? '🔔' }}</span>
                                                    <span>
                                                        <strong>{{ $notificationData['title'] }}</strong>
                                                        <small>{{ $notificationData['message'] }}</small>
                                                    </span>
                                                </button>
                                            </form>
                                        @endforeach
                                    </section>
                                @endif
                                @if ($notificationCount === 0)
                                    <p class="admin-notification-empty">You're all caught up.</p>
                                @endif
                            </div>
                        </details>
                        <details class="topbar-profile-menu">
                            <summary aria-label="Profile and photo settings">
                                @if (auth()->user()->profile_photo_path)
                                    <img src="{{ asset('storage/'.auth()->user()->profile_photo_path) }}" alt="">
                                @else
                                    <span>{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                                @endif
                            </summary>
                            <div class="topbar-profile-popover">
                                <div class="topbar-profile-identity">
                                    @if (auth()->user()->profile_photo_path)
                                        <img
                                            class="topbar-profile-identity-avatar"
                                            src="{{ asset('storage/'.auth()->user()->profile_photo_path) }}"
                                            alt="{{ auth()->user()->name }} profile photo"
                                        >
                                    @else
                                        <span class="topbar-profile-identity-avatar topbar-profile-identity-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                                    @endif
                                    <div class="topbar-profile-identity-details">
                                        <strong>{{ auth()->user()->name }}</strong>
                                        <small>{{ $roleLabel }}</small>
                                    </div>
                                </div>
                                <button class="btn btn-primary btn-sm" type="button" data-open-modal="profile-photo-modal">Change profile photo</button>
                                <a class="topbar-profile-settings" href="{{ route('profile.edit') }}">Profile &amp; Settings</a>
                            </div>
                        </details>
                    @else
                        <a class="topbar-profile-settings" href="{{ route('login') }}">Log in</a>
                    @endauth
                </div>
            </header>
            <main class="content" id="main-content" tabindex="-1">
                @if (session('status'))
                    <div class="alert alert-success" role="status" aria-live="polite">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-error" role="alert" aria-live="assertive">{{ $errors->first() }}</div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
    @if (in_array($role, ['user', 'provider'], true))
        @include('partials.agrihub-chatbot')
    @endif
    <div class="modal hidden" id="logout-confirmation" role="dialog" aria-modal="true" aria-labelledby="logout-confirmation-title">
        <div class="modal-backdrop" data-close-modal="logout-confirmation" aria-hidden="true"></div>
        <section class="modal-dialog">
            <div class="modal-header">
                <h3 id="logout-confirmation-title">Log out?</h3>
            </div>
            <p>Are you sure you want to log out of AgriHub?</p>
            <div class="modal-actions">
                <button class="btn btn-outline" type="button" data-close-modal="logout-confirmation">Cancel</button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-primary" type="submit">Confirm Logout</button>
                </form>
            </div>
        </section>
    </div>
    @auth
        <div class="modal hidden" id="profile-photo-modal" role="dialog" aria-modal="true" aria-labelledby="profile-photo-title">
            <div class="modal-backdrop" data-close-modal="profile-photo-modal" aria-hidden="true"></div>
            <section class="modal-dialog">
                <div class="modal-header">
                    <h3 id="profile-photo-title">Update Profile Photo</h3>
                    <button class="modal-close" type="button" data-close-modal="profile-photo-modal" aria-label="Close profile photo form">×</button>
                </div>
                <form class="modal-form" method="POST" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data" data-ajax-modal>
                    @csrf
                    <div class="field">
                        <label for="profile-photo-upload">Upload a profile photo</label>
                        <input id="profile-photo-upload" type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp" data-profile-photo-upload required>
                        <div class="profile-photo-source-actions">
                            <button class="btn btn-outline btn-sm" type="button" data-profile-photo-camera-button>Take photo</button>
                            <input id="profile-photo-camera" class="profile-photo-camera-input" type="file" name="profile_photo_camera" accept="image/jpeg,image/png,image/webp" capture="user" data-profile-photo-camera>
                        </div>
                        <small>JPG, PNG, or WebP · up to 5 MB</small>
                    </div>
                    <p class="modal-form-feedback" data-form-feedback role="status" aria-live="polite"></p>
                    <div class="modal-actions">
                        <button class="btn btn-outline" type="button" data-close-modal="profile-photo-modal">Cancel</button>
                        <button class="btn btn-primary" type="submit">Upload Photo</button>
                    </div>
                </form>
            </section>
        </div>
    @endauth
    @stack('scripts')
    <script>
        const sidebar = document.getElementById('sidebar');
        const sidebarToggles = document.querySelectorAll('[data-sidebar-toggle]');
        const sidebarBackdrop = document.getElementById('sidebarBackdrop');

        document.querySelectorAll('[data-profile-photo-camera-button]').forEach((button) => {
            const form = button.closest('form');
            const uploadInput = form?.querySelector('[data-profile-photo-upload]');
            const cameraInput = form?.querySelector('[data-profile-photo-camera]');

            if (!(uploadInput instanceof HTMLInputElement) || !(cameraInput instanceof HTMLInputElement)) {
                return;
            }

            button.addEventListener('click', () => cameraInput.click());
            cameraInput.addEventListener('change', () => {
                if (cameraInput.files?.length) {
                    uploadInput.value = '';
                    uploadInput.required = false;
                }
            });
            uploadInput.addEventListener('change', () => {
                if (uploadInput.files?.length) {
                    cameraInput.value = '';
                    uploadInput.required = true;
                }
            });
        });

        if (sidebarToggles.length > 0 && sidebar && sidebarBackdrop) {
            const isMobileSidebar = () => window.matchMedia('(max-width: 1024px)').matches;
            const updateSidebarToggleState = (isExpanded) => {
                sidebarToggles.forEach((toggle) => {
                    toggle.setAttribute('aria-expanded', String(isExpanded));
                    toggle.setAttribute('aria-label', isExpanded ? 'Close navigation' : 'Open navigation');
                });
            };
            const closeMenu = () => {
                if (!isMobileSidebar()) {
                    return;
                }

                sidebar.classList.remove('open');
                document.body.classList.remove('sidebar-menu-open');
                sidebarBackdrop.hidden = true;
                updateSidebarToggleState(false);
            };

            const toggleSidebar = () => {
                if (isMobileSidebar()) {
                    const isOpen = sidebar.classList.toggle('open');
                    document.body.classList.toggle('sidebar-menu-open', isOpen);
                    sidebarBackdrop.hidden = !isOpen;
                    updateSidebarToggleState(isOpen);

                    return;
                }

                const isCollapsed = document.body.classList.toggle('sidebar-collapsed');
                updateSidebarToggleState(!isCollapsed);
            };

            const syncSidebarForViewport = () => {
                if (isMobileSidebar()) {
                    document.body.classList.remove('sidebar-collapsed');
                    const isOpen = sidebar.classList.contains('open');
                    document.body.classList.toggle('sidebar-menu-open', isOpen);
                    sidebarBackdrop.hidden = !isOpen;
                    updateSidebarToggleState(isOpen);

                    return;
                }

                sidebar.classList.remove('open');
                document.body.classList.remove('sidebar-menu-open');
                sidebarBackdrop.hidden = true;
                updateSidebarToggleState(!document.body.classList.contains('sidebar-collapsed'));
            };

            sidebarToggles.forEach((toggle) => {
                toggle.addEventListener('click', toggleSidebar);
            });

            sidebarBackdrop.addEventListener('click', closeMenu);

            sidebar.addEventListener('click', (event) => {
                if (event.target.closest('a, button[type="submit"]')) {
                    closeMenu();
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeMenu();
                }
            });

            syncSidebarForViewport();
            window.addEventListener('resize', syncSidebarForViewport);
        }

        const modalTriggers = new WeakMap();
        let originalBodyOverflow = document.body.style.overflow;
        const visibleModals = () => [...document.querySelectorAll('.modal:not(.hidden)')];
        const modalFocusableSelector = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

        const focusModal = (modal) => {
            const focusableElements = [...modal.querySelectorAll(modalFocusableSelector)]
                .filter((element) => element.getClientRects().length > 0 && !element.closest('[hidden]'));
            const initialTarget = focusableElements[0] || modal.querySelector('.modal-dialog') || modal;

            if (initialTarget === modal || initialTarget.classList.contains('modal-dialog')) {
                initialTarget.setAttribute('tabindex', '-1');
            }

            initialTarget.focus();
        };

        const openModal = (modal, trigger) => {
            if (!modal) {
                return;
            }

            if (visibleModals().length === 0) {
                originalBodyOverflow = document.body.style.overflow;
            }

            modalTriggers.set(modal, trigger || document.activeElement);
            modal.classList.remove('hidden');
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            focusModal(modal);
        };

        const closeModal = (modal) => {
            if (!modal || modal.classList.contains('hidden')) {
                return;
            }

            modal.classList.add('hidden');
            modal.setAttribute('aria-hidden', 'true');

            if (visibleModals().length === 0) {
                document.body.style.overflow = originalBodyOverflow;
                const trigger = modalTriggers.get(modal);
                if (trigger instanceof HTMLElement && trigger.isConnected && !trigger.hasAttribute('disabled')) {
                    trigger.focus();
                }
            }
        };

        document.querySelectorAll('.modal').forEach((modal) => {
            modal.setAttribute('aria-hidden', modal.classList.contains('hidden') ? 'true' : 'false');
            if (!modal.classList.contains('hidden')) {
                document.body.style.overflow = 'hidden';
            }
        });

        document.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) {
                return;
            }

            if (event.target.closest('[data-close-notifications]')) {
                event.target.closest('.topbar-notification-menu')?.removeAttribute('open');
            }

            const openTrigger = event.target.closest('[data-open-modal], [data-open-equipment-dialog]');
            const closeTrigger = event.target.closest('[data-close-modal]');

            if (closeTrigger) {
                const modal = document.getElementById(closeTrigger.getAttribute('data-close-modal'));
                closeModal(modal);
            }

            if (openTrigger) {
                const modalId = openTrigger.getAttribute('data-open-modal') || openTrigger.getAttribute('data-open-equipment-dialog');
                openModal(document.getElementById(modalId), openTrigger);
            }
        });

        document.addEventListener('keydown', (event) => {
            const openDialogs = visibleModals();
            const modal = openDialogs[openDialogs.length - 1];
            if (!modal) {
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                if (!modal.hasAttribute('data-close-on-button-only')) {
                    closeModal(modal);
                }
                return;
            }

            if (event.key === 'Tab') {
                const focusableElements = [...modal.querySelectorAll(modalFocusableSelector)]
                    .filter((element) => element.getClientRects().length > 0 && !element.closest('[hidden]'));
                const firstElement = focusableElements[0];
                const lastElement = focusableElements[focusableElements.length - 1];

                if (!firstElement) {
                    event.preventDefault();
                    focusModal(modal);
                } else if (event.shiftKey && (document.activeElement === firstElement || !modal.contains(document.activeElement))) {
                    event.preventDefault();
                    lastElement.focus();
                } else if (!event.shiftKey && (document.activeElement === lastElement || !modal.contains(document.activeElement))) {
                    event.preventDefault();
                    firstElement.focus();
                }
            }
        });

        document.addEventListener('submit', async (event) => {
            const form = event.target instanceof HTMLFormElement ? event.target : null;
            if (!form?.matches('[data-ajax-modal]')) {
                return;
            }

            event.preventDefault();
            const feedback = form.querySelector('[data-form-feedback]');
            const submitButtons = [...form.querySelectorAll('button[type="submit"], input[type="submit"]')];
            const previousDisabledStates = submitButtons.map((button) => button.disabled);
            if (feedback) {
                feedback.textContent = '';
                feedback.classList.remove('is-error', 'is-success');
                feedback.setAttribute('role', 'status');
            }

            form.querySelectorAll('[aria-invalid="true"]').forEach((field) => field.removeAttribute('aria-invalid'));
            submitButtons.forEach((button) => {
                button.disabled = true;
            });
            form.setAttribute('aria-busy', 'true');

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const contentType = response.headers.get('content-type') || '';
                const payload = contentType.includes('application/json') ? await response.json() : null;

                if (!response.ok) {
                    const errors = payload?.errors || {};
                    const messages = Object.values(errors).flat();
                    if (feedback) {
                        feedback.textContent = messages.join(' ') || payload?.message || 'Unable to save these changes. Please try again.';
                        feedback.classList.add('is-error');
                        feedback.setAttribute('role', 'alert');
                    }

                    const firstInvalidFieldName = Object.keys(errors)[0];
                    if (firstInvalidFieldName) {
                        const field = form.elements.namedItem(firstInvalidFieldName);
                        const invalidControls = field instanceof RadioNodeList ? [...field] : field ? [field] : [];
                        invalidControls.forEach((control) => control.setAttribute('aria-invalid', 'true'));
                        invalidControls[0]?.focus();
                    }

                    return;
                }

                if (feedback) {
                    feedback.textContent = payload?.message || 'Saved successfully. Refreshing this page…';
                    feedback.classList.add('is-success');
                    feedback.setAttribute('role', 'status');
                }
                window.setTimeout(() => window.location.reload(), 700);
            } catch (error) {
                console.error('Modal form submission failed.', error);
                if (feedback) {
                    feedback.textContent = 'Unable to submit the form. Check your connection and try again.';
                    feedback.classList.add('is-error');
                    feedback.setAttribute('role', 'alert');
                }
            } finally {
                submitButtons.forEach((button, index) => {
                    button.disabled = previousDisabledStates[index];
                });
                form.removeAttribute('aria-busy');
            }
        });

        document.querySelectorAll('[data-booking-form]').forEach((form) => {
            const quantityInput = form.querySelector('[name="quantity"]');
            const total = form.querySelector('[data-booking-total]');
            const dailyRate = Number(form.dataset.dailyRate);

            if (!quantityInput || !total || !Number.isFinite(dailyRate)) {
                return;
            }

            const updateTotal = () => {
                const quantity = Number(quantityInput.value);
                const amount = Number.isInteger(quantity) && quantity > 0 ? dailyRate * quantity : 0;
                total.textContent = `₱${amount.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
            };

            quantityInput.addEventListener('input', updateTotal);
            updateTotal();
        });

        document.querySelectorAll('[data-toggle-password]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.togglePassword);
                if (!input) {
                    return;
                }

                const showing = input.type === 'password';
                input.type = showing ? 'text' : 'password';
                button.setAttribute('aria-label', `${showing ? 'Hide' : 'Show'} password`);
            });
        });

    </script>
</body>
</html>

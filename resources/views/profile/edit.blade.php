@extends('layouts.dashboard')

@section('title', 'Profile & Settings')

@section('content')
    <div class="settings-page">
        @if ($user->role === 'admin')
            <section class="panel admin-profile-photo-panel">
                <div class="admin-profile-photo-preview">
                    @if ($user->profile_photo_path)
                        <img src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="{{ $user->name }} profile photo">
                    @else
                        <span aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    @endif
                </div>
                <div>
                    <h2>Admin Profile</h2>
                    <p>Update your profile image and account details.</p>
                </div>
                <form method="POST" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data">
                    @csrf
                    <label for="admin-profile-photo">Upload Profile Image</label>
                    <input id="admin-profile-photo" type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp" data-profile-photo-upload required>
                    <div class="profile-photo-source-actions">
                        <button class="btn btn-outline btn-sm" type="button" data-profile-photo-camera-button>Take photo</button>
                        <input id="admin-profile-photo-camera" class="profile-photo-camera-input" type="file" name="profile_photo_camera" accept="image/jpeg,image/png,image/webp" capture="user" data-profile-photo-camera>
                    </div>
                    <small>JPG, PNG, or WebP · up to 5 MB</small>
                    @error('profile_photo')
                        <small class="form-error">{{ $message }}</small>
                    @enderror
                    @error('profile_photo_camera')
                        <small class="form-error">{{ $message }}</small>
                    @enderror
                    <button class="btn btn-primary" type="submit">Upload Image</button>
                </form>
            </section>
        @endif

        <details class="profile-section settings-section" id="personal-information" open>
            <summary>
                <span class="profile-section-icon" aria-hidden="true">👤</span>
                <span><strong>Personal Information</strong></span>
            </summary>
            <div class="profile-section-body">
                <div class="settings-profile-list">
                    @foreach ([
                        'Name' => $user->name,
                        'Contact Number' => $user->contact_number,
                        'Email Address' => $user->email,
                        'Address / Location' => $user->address,
                    ] as $label => $value)
                        <div class="settings-profile-row">
                            <div>
                                <span>{{ $label }}</span>
                                <strong>{{ filled($value) ? $value : 'Not set' }}</strong>
                            </div>
                            @if ($user->role === 'admin' || ! in_array($label, ['Name', 'Email Address'], true))
                                <button type="button" class="settings-edit-field" data-open-modal="profile-editor-modal" aria-label="Edit {{ strtolower($label) }}">✎</button>
                            @endif
                        </div>
                    @endforeach
                </div>
                <div class="modal hidden" id="profile-editor-modal" role="dialog" aria-modal="true" aria-labelledby="profile-editor-title">
                    <div class="modal-backdrop" data-close-modal="profile-editor-modal" aria-hidden="true"></div>
                    <section class="modal-dialog">
                        <div class="modal-header">
                            <h3 id="profile-editor-title">Edit Profile</h3>
                            <button class="modal-close" type="button" data-close-modal="profile-editor-modal" aria-label="Close profile editor">×</button>
                        </div>
                        <form class="settings-form modal-form" id="profile-editor" method="POST" action="{{ route('profile.update') }}" data-ajax-modal>
                            @csrf
                            @method('PATCH')
                            <div class="form-grid">
                                @if ($user->role === 'admin')
                                    <div class="field">
                                        <label for="profile-name">Full Name</label>
                                        <input id="profile-name" type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="255" required>
                                    </div>
                                    <div class="field">
                                        <label for="profile-email">Email Address</label>
                                        <input id="profile-email" type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" required>
                                    </div>
                                @endif
                                <div class="field">
                                    <label for="profile-contact-number">Contact Number</label>
                                    <input id="profile-contact-number" type="tel" name="contact_number" value="{{ old('contact_number', $user->contact_number) }}" maxlength="40">
                                </div>
                                <div class="field">
                                    <label for="profile-address">Address / Location</label>
                                    <input id="profile-address" type="text" name="address" value="{{ old('address', $user->address) }}" maxlength="255">
                                </div>
                            </div>
                            <p class="modal-form-feedback" data-form-feedback role="status" aria-live="polite"></p>
                            <div class="modal-actions">
                                <button class="btn btn-outline" type="button" data-close-modal="profile-editor-modal">Cancel</button>
                                <button class="btn btn-primary" type="submit">Save Changes</button>
                            </div>
                        </form>
                    </section>
                </div>
            </div>
        </details>

        @if (in_array($user->role, ['user', 'provider'], true))
            <section class="profile-section settings-section profile-ratings-panel" aria-labelledby="profile-ratings-title">
                <div class="profile-ratings-heading">
                    <div>
                        <h2 id="profile-ratings-title">Ratings &amp; Reviews</h2>
                        <p>Reviews from completed bookings</p>
                    </div>
                    <div class="profile-rating-summary">
                        <strong aria-label="{{ $ratingTotal }} total stars received"><span class="profile-rating-total-star" aria-hidden="true">★</span> {{ $ratingTotal }}</strong>
                        <span>{{ $ratingCount }} {{ $ratingCount === 1 ? 'review' : 'reviews' }}</span>
                    </div>
                </div>
                <div class="profile-reviews-list">
                    @forelse ($bookingReviews as $review)
                        <article class="profile-review-card">
                            <div class="profile-review-heading">
                                <strong>{{ $review->reviewer->name }}</strong>
                                <span>{{ $review->reviewer_role === 'user' ? 'Farmer' : 'Provider' }}</span>
                            </div>
                            <p class="booking-review-stars" aria-label="{{ $review->rating }} out of 5 stars">
                                @for ($star = 1; $star <= 5; $star++)
                                    <span class="{{ $star <= $review->rating ? 'filled-star' : 'empty-star' }}" aria-hidden="true">{{ $star <= $review->rating ? '★' : '☆' }}</span>
                                @endfor
                            </p>
                            <p>{{ $review->review }}</p>
                            <time datetime="{{ $review->created_at->toAtomString() }}">{{ $review->created_at->format('M j, Y') }}</time>
                        </article>
                    @empty
                        <p class="empty-state small">No reviews received yet.</p>
                    @endforelse
                </div>
            </section>
        @endif

        <details class="profile-section settings-section" id="account-security" open>
            <summary>
                <span class="profile-section-icon" aria-hidden="true">🔒</span>
                <span><strong>Account Security</strong></span>
            </summary>
            <div class="profile-section-body">
                <button class="btn btn-primary" type="button" data-open-modal="profile-password-modal">Update Password</button>
                <div class="modal hidden" id="profile-password-modal" role="dialog" aria-modal="true" aria-labelledby="profile-password-title">
                    <div class="modal-backdrop" data-close-modal="profile-password-modal" aria-hidden="true"></div>
                    <section class="modal-dialog">
                        <div class="modal-header">
                            <h3 id="profile-password-title">Update Account Password</h3>
                            <button class="modal-close" type="button" data-close-modal="profile-password-modal" aria-label="Close password form">×</button>
                        </div>
                        <form class="settings-form modal-form" method="POST" action="{{ route('profile.password.update') }}" data-ajax-modal>
                            @csrf
                            @method('PATCH')
                            <div class="settings-password-grid">
                                @foreach ([
                                    'current-password' => ['Current Password', 'current_password', 'current-password'],
                                    'new-password' => ['New Password', 'password', 'new-password'],
                                    'confirm-password' => ['Confirm Password', 'password_confirmation', 'new-password'],
                                ] as $id => [$label, $name, $autocomplete])
                                    <div class="field">
                                        <label for="{{ $id }}">{{ $label }}</label>
                                        <div class="settings-password-control">
                                            <input id="{{ $id }}" type="password" name="{{ $name }}" autocomplete="{{ $autocomplete }}" @if ($name !== 'current_password') minlength="8" @endif required>
                                            <button type="button" class="password-toggle" data-toggle-password="{{ $id }}" aria-label="Show {{ strtolower($label) }}">◉</button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <p class="modal-form-feedback" data-form-feedback role="status" aria-live="polite"></p>
                            <div class="modal-actions">
                                <button class="btn btn-outline" type="button" data-close-modal="profile-password-modal">Cancel</button>
                                <button class="btn btn-primary" type="submit">Update Password</button>
                            </div>
                        </form>
                    </section>
                </div>
            </div>
        </details>

        <details class="profile-section settings-section" id="app-preferences">
            <summary>
                <span class="profile-section-icon" aria-hidden="true">🔔</span>
                <span><strong>App Preferences</strong></span>
            </summary>
            <div class="profile-section-body">
                <button class="btn btn-primary" type="button" data-open-modal="profile-preferences-modal">Manage Preferences</button>
                <div class="modal hidden" id="profile-preferences-modal" role="dialog" aria-modal="true" aria-labelledby="profile-preferences-title">
                    <div class="modal-backdrop" data-close-modal="profile-preferences-modal" aria-hidden="true"></div>
                    <section class="modal-dialog">
                        <div class="modal-header">
                            <h3 id="profile-preferences-title">Update Account Information</h3>
                            <button class="modal-close" type="button" data-close-modal="profile-preferences-modal" aria-label="Close preferences form">×</button>
                        </div>
                        <form class="settings-preferences-form modal-form" method="POST" action="{{ route('profile.preferences.update') }}" data-ajax-modal>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="notifications_enabled" value="0">
                            <label class="settings-preference-row" for="notifications-enabled">
                                <span>Notifications</span>
                                <span class="settings-switch">
                                    <input id="notifications-enabled" type="checkbox" name="notifications_enabled" value="1" @checked(old('notifications_enabled', $user->notifications_enabled))>
                                    <span aria-hidden="true"></span>
                                </span>
                            </label>
                            <label class="settings-preference-row" for="preferred-language">
                                <span>Language</span>
                                <select id="preferred-language" name="preferred_language" required>
                                    <option value="en" @selected(old('preferred_language', $user->preferred_language) === 'en')>English</option>
                                    <option value="fil" @selected(old('preferred_language', $user->preferred_language) === 'fil')>Filipino</option>
                                </select>
                            </label>
                            <p class="modal-form-feedback" data-form-feedback role="status" aria-live="polite"></p>
                            <div class="modal-actions">
                                <button class="btn btn-outline" type="button" data-close-modal="profile-preferences-modal">Cancel</button>
                                <button class="btn btn-primary" type="submit">Save Preferences</button>
                            </div>
                        </form>
                    </section>
                </div>
            </div>
        </details>

        @if ($user->role === 'provider')
            <details class="profile-section settings-section" id="farm-equipment-details">
                <summary>
                    <span class="profile-section-icon" aria-hidden="true">🚜</span>
                    <span><strong>Farm &amp; Equipment Details</strong></span>
                </summary>
                <div class="profile-section-body">
                    <div class="stat-grid">
                        <div class="stat-card"><div class="num"><strong>{{ $listedEquipmentCount }}</strong></div><div class="label">Listed Machinery Equipment</div></div>
                        <div class="stat-card accent"><div class="num"><strong>{{ $activeBookingsCount }}</strong></div><div class="label">Active Bookings</div></div>
                    </div>
                    <div class="equipment-management">
                        <h4>Equipment Management</h4>
                        <p>Review your listings or update your machinery equipment.</p>
                        <div class="equipment-management-actions">
                            <a class="btn btn-outline" href="{{ route('provider.equipment.index') }}">View Listings</a>
                            <a class="btn btn-primary" href="{{ route('provider.equipment.create') }}">Add Equipment</a>
                        </div>
                    </div>
                </div>
            </details>
        @endif

        @unless ($user->role === 'admin')
            <details class="profile-section settings-section" id="support" @if (request()->query('section') === 'support') open @endif>
            <summary>
                <span class="profile-section-icon" aria-hidden="true">❔</span>
                <span><strong>Support</strong></span>
            </summary>
            <div class="profile-section-body profile-support-links">
                <details class="support-item">
                    <summary>User Guide</summary>
                    <div class="support-subitems">
                        @if ($user->role === 'provider')
                            <details class="support-subitem">
                                <summary>Equipment Management</summary>
                                <div class="guide-content">
                                    <strong>Add Equipment</strong>
                                    <ul>
                                        <li>Select Add Equipment.</li>
                                        <li>Enter the equipment name, type, rental fee, location, and other required details.</li>
                                        <li>Select Save to add the equipment to your listings.</li>
                                    </ul>
                                    <strong>Manage Equipment Requests</strong>
                                    <ul>
                                        <li>Open Bookings to review the farmer's details and rental information.</li>
                                        <li>Approve or decline a pending booking request.</li>
                                        <li>Use Messages to contact the customer.</li>
                                    </ul>
                                </div>
                            </details>
                        @else
                            <details class="support-subitem">
                                <summary>How to Rent Equipment</summary>
                                <div class="guide-content">
                                    <strong>Search and choose equipment</strong>
                                    <ul>
                                        <li>Go to Explore and select the equipment you need.</li>
                                        <li>Use the search bar and location filter to find available machines.</li>
                                        <li>Check the equipment details, location, and daily rate before booking.</li>
                                    </ul>
                                    <strong>Book the equipment</strong>
                                    <ul>
                                        <li>Select Book Now and choose your rental dates.</li>
                                        <li>Wait for confirmation and check the status in Bookings.</li>
                                    </ul>
                                </div>
                            </details>
                        @endif
                        <details class="support-subitem">
                            <summary>Manage Bookings</summary>
                            <div class="guide-content">
                                <ul>
                                    <li>Open Bookings to view current and previous requests.</li>
                                    <li>Review the booking dates, equipment, provider, and status.</li>
                                    <li>Open Messages to contact the other participant.</li>
                                </ul>
                            </div>
                        </details>
                    </div>
                </details>
                <details class="support-item">
                    <summary>Report a Problem</summary>
                    <div class="guide-content">
                        @if (in_array($user->role, ['user', 'provider'], true))
                            <p>Send a report to the AgriHub admin team. Include relevant booking or equipment details.</p>
                            <button class="btn btn-primary" type="button" data-open-modal="support-report-modal">Report a Problem</button>
                            <div class="modal hidden" id="support-report-modal" role="dialog" aria-modal="true" aria-labelledby="support-report-title">
                                <div class="modal-backdrop" data-close-modal="support-report-modal" aria-hidden="true"></div>
                                <section class="modal-dialog">
                                    <div class="modal-header">
                                        <h3 id="support-report-title">Report a Problem</h3>
                                        <button class="modal-close" type="button" data-close-modal="support-report-modal" aria-label="Close report form">×</button>
                                    </div>
                                    <form class="settings-form modal-form" method="POST" action="{{ route('complaints.store') }}" data-ajax-modal>
                                        @csrf
                                        <div class="field">
                                            <label for="complaint-subject">Subject</label>
                                            <input id="complaint-subject" type="text" name="subject" maxlength="160" required>
                                        </div>
                                        <div class="field">
                                            <label for="complaint-message">Message</label>
                                            <textarea id="complaint-message" class="support-report-message-input" name="message" rows="4" maxlength="5000" required></textarea>
                                        </div>
                                        <p class="modal-form-feedback" data-form-feedback role="status" aria-live="polite"></p>
                                        <div class="modal-actions">
                                            <button class="btn btn-outline" type="button" data-close-modal="support-report-modal">Cancel</button>
                                            <button class="btn btn-primary" type="submit">Submit Report</button>
                                        </div>
                                    </form>
                                </section>
                            </div>
                            @if ($complaints->isNotEmpty())
                                <h4>Your recent reports</h4>
                                <div class="table-wrapper">
                                    <table class="admin-table">
                                        <thead><tr><th>Subject</th><th>Status</th><th>Submitted</th></tr></thead>
                                        <tbody>
                                            @foreach ($complaints as $complaint)
                                                <tr>
                                                    <td>{{ $complaint->subject }}</td>
                                                    <td>{{ ucfirst(str_replace('_', ' ', $complaint->status)) }}</td>
                                                    <td>{{ $complaint->created_at->format('M j, Y') }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        @else
                            <p>For help, review your bookings or contact the other participant through Messages.</p>
                            <a class="btn btn-outline btn-sm" href="{{ route('messages.index') }}">Open Messages</a>
                        @endif
                    </div>
                </details>
                <details class="support-item">
                    <summary>Contact Support</summary>
                    <div class="guide-content">
                        <p>For help with bookings or equipment, review your bookings or contact the other participant through Messages.</p>
                        <div class="equipment-management-actions">
                            <a class="btn btn-outline btn-sm" href="{{ route('bookings.index') }}">View Bookings</a>
                            <a class="btn btn-outline btn-sm" href="{{ route('messages.index') }}">Open Messages</a>
                        </div>
                    </div>
                </details>
                <details class="support-item">
                    <summary>FAQs</summary>
                    <div class="guide-content faq-content">
                        <p><strong>What is AgriHub?</strong><br>AgriHub connects farmers and local equipment providers.</p>
                        <p><strong>How do I rent equipment?</strong><br>Choose an available listing, select your dates, and send a booking request.</p>
                        <p><strong>How do I know if my booking is accepted?</strong><br>Check the status in Bookings.</p>
                        <p><strong>How can I contact the other participant?</strong><br>Open Messages from the navigation or a booking.</p>
                    </div>
                </details>
            </div>
            </details>
        @endunless
    </div>
@endsection

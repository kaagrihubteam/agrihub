@extends('layouts.dashboard')

@section('title', 'Listings')

@section('content')
    @php
        $equipmentImages = [
            'Corn Planter' => 'Corn Planter.jpg',
            'Disc Plow' => 'DiscPlow.jpg',
            'Field Sprayer' => 'FieldSprayer.jpg',
            'Grain Dryer' => 'Grain Dryer.jpg',
            'Harvester' => 'Harvester.jpg',
            'Rice Harvester' => 'Harvester.jpg',
            'Rotary Tiller' => 'Rotary Tiller.jpg',
            'Tractor' => 'Tractor.jpg',
            'Utility Tractor' => 'Utility Tractor.jpeg',
            'Water Pump' => 'Water Pump.jpg',
        ];
    @endphp
    <div class="toolbar owner-listings-toolbar">
        <form class="search-box owner-listing-search" method="GET" action="{{ route('provider.equipment.index') }}" onsubmit="return false">
            <label class="sr-only" for="listing-search">Search listings</label>
            <input id="listing-search" type="search" name="q" placeholder="Search Listings">
        </form>
        <button type="button" class="btn btn-primary btn-sm" data-open-modal="add-machinery-modal">+ Add Machinery Equipment</button>
        <button type="button" class="btn btn-outline btn-sm" data-open-modal="add-transportation-modal">+ Add Transportation Service</button>
    </div>

    @include('provider.partials.add-listing-modals')

    <div class="owner-listing-summary">
        <div class="owner-listing-summary-card">
            <span class="owner-listing-summary-icon" aria-hidden="true">
                <svg viewBox="0 0 40 40">
                    <path fill="#146c43" d="M12 7h11l3 11H10l2-11Z"></path>
                    <path fill="#8fc9a2" d="M14 9h7l2 7h-10l1-7Z"></path>
                    <path fill="#198754" d="m21 18 2-5h8l5 4v8H18v-6l3-1Z"></path>
                    <path fill="#146c43" d="M9 18h10v8H7v-5l2-3Z"></path>
                    <path fill="#263a30" d="M7 25h5v2H7zm11 0h9v2h-9z"></path>
                    <circle cx="12" cy="27" r="6" fill="#263a30"></circle>
                    <circle cx="12" cy="27" r="2.5" fill="#f0f8f2"></circle>
                    <circle cx="31" cy="27" r="4" fill="#263a30"></circle>
                    <circle cx="31" cy="27" r="1.7" fill="#f0f8f2"></circle>
                    <path fill="#d9a441" d="M32 17h2l2 3h-4z"></path>
                </svg>
            </span>
            <span><small>Owned Machinery</small><strong>{{ $ownedCount }}</strong></span>
        </div>
        <div class="owner-listing-summary-card">
            <span class="owner-listing-summary-icon" aria-hidden="true">🚚</span>
            <span><small>Owned Transportation</small><strong>{{ $transportationCount }}</strong></span>
        </div>
        <div class="owner-listing-summary-card">
            <span class="owner-listing-summary-icon maintenance"><img src="{{ asset('images/agrihub/summary-machinery-icon.png') }}" alt=""></span>
            <span><small>Under Maintenance</small><strong>{{ $unavailableCount }}</strong></span>
        </div>
    </div>

    <div class="panel">
        <div class="owner-listings-heading">
            <h3>My Listings</h3>
            <span>{{ $listingCount }} listed</span>
        </div>
        <div class="owner-listing-grid">
            @forelse ($equipment as $item)
                @php($image = $item->image ?: ($equipmentImages[$item->name] ?? null))
                <article class="owner-listing-card owner-listing-search-card">
                    <div class="owner-listing-thumb">
                        @if ($image)
                            <img src="{{ asset('images/agrihub/'.$image) }}" alt="{{ $item->name }}">
                        @endif
                    </div>
                    <div class="owner-listing-info">
                        <h4>{{ $item->name }}</h4>
                        <span class="owner-listing-meta"><strong>Added:</strong> {{ $item->created_at->format('Y') }}</span>
                        <span class="owner-listing-meta"><strong>Rental Rate:</strong> ₱{{ number_format((float) $item->daily_rate, 2) }} / {{ $item->price_type }}</span>
                        <span class="owner-listing-meta">Status: {{ $item->is_available ? 'Available' : 'Unavailable' }}</span>
                        <div class="owner-listing-actions">
                            <button type="button" class="btn btn-success btn-sm" data-open-modal="manage-equipment-{{ $item->id }}">Manage Info</button>
                            <button type="button" class="btn btn-outline btn-sm" data-open-modal="equipment-details-{{ $item->id }}">View Details</button>
                            <button type="button" class="btn btn-danger btn-sm" data-open-modal="delete-equipment-{{ $item->id }}">Delete</button>
                        </div>
                    </div>
                </article>
                <div class="modal hidden" id="manage-equipment-{{ $item->id }}" role="dialog" aria-modal="true" aria-labelledby="manage-equipment-title-{{ $item->id }}">
                    <div class="modal-backdrop" data-close-modal="manage-equipment-{{ $item->id }}" aria-hidden="true"></div>
                    <section class="modal-dialog">
                        <div class="modal-header">
                            <h3 id="manage-equipment-title-{{ $item->id }}">Manage {{ $item->name }}</h3>
                            <button class="modal-close" type="button" data-close-modal="manage-equipment-{{ $item->id }}" aria-label="Close equipment editor">×</button>
                        </div>
                        <form class="listing-form modal-form" method="POST" action="{{ route('provider.equipment.update', $item) }}" enctype="multipart/form-data" data-ajax-modal>
                            @csrf
                            @method('PUT')
                            <div class="form-grid">
                                <div class="field full equipment-manage-image-field">
                                    <label for="equipment-image-menu-toggle-{{ $item->id }}">Equipment Image</label>
                                    <div class="equipment-image-picker" data-equipment-image-picker>
                                        <img class="equipment-manage-image-preview" data-equipment-image-preview src="{{ $image ? asset('images/agrihub/'.$image) : '' }}" alt="{{ $item->name }} image preview" @if (!$image) hidden @endif>
                                        <span class="equipment-manage-image-placeholder" data-equipment-image-placeholder @if ($image) hidden @endif aria-hidden="true">📷</span>
                                        <button id="equipment-image-menu-toggle-{{ $item->id }}" class="equipment-image-picker-toggle" type="button" data-equipment-image-menu-toggle aria-label="Choose equipment image" aria-expanded="false">📷</button>
                                        <div class="equipment-image-menu" data-equipment-image-menu hidden>
                                            <button type="button" data-equipment-image-source="upload">Upload image</button>
                                            <button type="button" data-equipment-image-source="camera">Take photo</button>
                                        </div>
                                    </div>
                                    <input id="equipment-image-upload-{{ $item->id }}" class="equipment-image-input" type="file" name="image_upload" accept="image/jpeg,image/png,image/webp">
                                    <input id="equipment-image-camera-{{ $item->id }}" class="equipment-image-input" type="file" name="camera_upload" accept="image/jpeg,image/png,image/webp" capture="environment">
                                </div>
                                <div class="field">
                                    <label for="equipment-name-{{ $item->id }}">Machinery Equipment Name *</label>
                                    <input id="equipment-name-{{ $item->id }}" type="text" name="name" value="{{ $item->name }}" maxlength="120" required>
                                </div>
                                <div class="field">
                                    <label for="equipment-category-{{ $item->id }}">Category *</label>
                                    <select id="equipment-category-{{ $item->id }}" name="category" required>
                                        @foreach ($categories as $categoryOption)
                                            <option value="{{ $categoryOption }}" @selected($item->category === $categoryOption)>{{ $categoryOption }}</option>
                                        @endforeach
                                        @if (! in_array($item->category, $categories, true))
                                            <option value="{{ $item->category }}" selected>{{ $item->category }} (Current)</option>
                                        @endif
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="equipment-purchase-date-{{ $item->id }}">Purchase Date (optional)</label>
                                    <input id="equipment-purchase-date-{{ $item->id }}" type="date" name="purchase_date" value="{{ $item->purchase_date?->format('Y-m-d') }}" max="{{ now()->toDateString() }}">
                                </div>
                                <div class="field">
                                    <label for="equipment-location-{{ $item->id }}">Location *</label>
                                    <input id="equipment-location-{{ $item->id }}" type="text" name="location" value="{{ $item->location }}" list="equipment-location-options-{{ $item->id }}" maxlength="160" required>
                                    <datalist id="equipment-location-options-{{ $item->id }}">
                                        @foreach ($locations as $location)
                                            <option value="{{ $location }}">
                                        @endforeach
                                    </datalist>
                                </div>
                                <div class="field">
                                    <label for="equipment-price-type-{{ $item->id }}">Price Type *</label>
                                    <select id="equipment-price-type-{{ $item->id }}" name="price_type" data-price-type-select data-rate-unit-target="equipment-rate-unit-{{ $item->id }}" required>
                                        <option value="hc" @selected($item->price_type === 'hc')>hc</option>
                                        <option value="hr" @selected($item->price_type === 'hr')>hr</option>
                                        <option value="day" @selected($item->price_type === 'day')>Day</option>
                                        <option value="trip" @selected($item->price_type === 'trip')>Trip</option>
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="equipment-rate-{{ $item->id }}">Rental Rate (₱ per <span id="equipment-rate-unit-{{ $item->id }}">{{ $item->price_type }}</span>) *</label>
                                    <input id="equipment-rate-{{ $item->id }}" type="number" name="daily_rate" value="{{ $item->daily_rate }}" min="0.01" max="999999" step="0.01" required>
                                </div>
                                <div class="field">
                                    <label for="equipment-operator-{{ $item->id }}">Operator (Optional)</label>
                                    <input id="equipment-operator-{{ $item->id }}" type="text" name="operator_name" value="{{ $item->operator_name }}" maxlength="255" placeholder="Assigned operator name">
                                </div>
                                <div class="field">
                                    <label for="equipment-status-{{ $item->id }}">Status</label>
                                    <select id="equipment-status-{{ $item->id }}" name="is_available" required>
                                        <option value="1" @selected($item->is_available)>Available</option>
                                        <option value="0" @selected(! $item->is_available)>Unavailable</option>
                                    </select>
                                </div>
                                <div class="field listing-description">
                                    <label for="equipment-description-{{ $item->id }}">Description *</label>
                                    <textarea id="equipment-description-{{ $item->id }}" name="description" rows="4" maxlength="2000" required>{{ $item->description }}</textarea>
                                </div>
                            </div>
                            <p class="modal-form-feedback" data-form-feedback role="status" aria-live="polite"></p>
                            <div class="modal-actions">
                                <button class="btn btn-outline" type="button" data-close-modal="manage-equipment-{{ $item->id }}">Cancel</button>
                                <button class="btn btn-primary" type="submit">Save Changes</button>
                            </div>
                        </form>
                    </section>
                </div>
                <div class="modal hidden" id="equipment-details-{{ $item->id }}" role="dialog" aria-modal="true" aria-labelledby="equipment-details-title-{{ $item->id }}">
                    <div class="modal-backdrop" data-close-modal="equipment-details-{{ $item->id }}" aria-hidden="true"></div>
                    <section class="modal-dialog equipment-details-dialog">
                        <button class="modal-close equipment-details-close" type="button" data-close-modal="equipment-details-{{ $item->id }}" aria-label="Close equipment details">×</button>
                        <div class="equipment-details-hero">
                            @if ($image)
                                <img src="{{ asset('images/agrihub/'.$image) }}" alt="{{ $item->name }}">
                            @else
                                <div class="equipment-detail-placeholder" aria-hidden="true">🚜</div>
                            @endif
                        </div>
                        <div class="equipment-details-body">
                            <div class="modal-header">
                                <h3 id="equipment-details-title-{{ $item->id }}">{{ $item->name }}</h3>
                            </div>
                            <dl class="equipment-detail-list">
                                <div><dt>Category</dt><dd>{{ $item->category }}</dd></div>
                                <div><dt>Location</dt><dd>{{ $item->location }}</dd></div>
                                <div><dt>Rental Rate</dt><dd>₱{{ number_format((float) $item->daily_rate, 2) }} / {{ $item->price_type }}</dd></div>
                                <div><dt>Purchase Date</dt><dd>{{ $item->purchase_date?->format('M j, Y') ?? 'Not provided' }}</dd></div>
                                <div><dt>Status</dt><dd>{{ $item->is_available ? 'Available' : 'Unavailable' }}</dd></div>
                                <div><dt>Description</dt><dd>{{ $item->description }}</dd></div>
                            </dl>
                            <div class="modal-actions">
                                <button class="btn btn-primary" type="button" data-close-modal="equipment-details-{{ $item->id }}" data-open-modal="manage-equipment-{{ $item->id }}">Manage Info</button>
                            </div>
                        </div>
                    </section>
                </div>
                <div class="modal hidden" id="delete-equipment-{{ $item->id }}" role="dialog" aria-modal="true" aria-labelledby="delete-equipment-title-{{ $item->id }}">
                    <div class="modal-backdrop" data-close-modal="delete-equipment-{{ $item->id }}" aria-hidden="true"></div>
                    <section class="modal-dialog">
                        <div class="modal-header">
                            <h3 id="delete-equipment-title-{{ $item->id }}">Delete listing permanently?</h3>
                            <button class="modal-close" type="button" data-close-modal="delete-equipment-{{ $item->id }}" aria-label="Close delete confirmation">×</button>
                        </div>
                        <p>{{ $item->name }} will be permanently deleted and removed from all listings. Existing bookings will remain in history without this listing. This cannot be undone.</p>
                        <form method="POST" action="{{ route('provider.equipment.destroy', $item) }}" data-ajax-modal>
                            @csrf
                            @method('DELETE')
                            <p class="modal-form-feedback" data-form-feedback role="status" aria-live="polite"></p>
                            <div class="modal-actions">
                                <button class="btn btn-outline" type="button" data-close-modal="delete-equipment-{{ $item->id }}">Cancel</button>
                                <button class="btn btn-danger" type="submit">Delete Listing</button>
                            </div>
                        </form>
                    </section>
                </div>
            @empty
                @unless ($transportationServices->isNotEmpty())
                    <div class="empty-state owner-listing-empty">No listings found.</div>
                @endunless
            @endforelse
            @foreach ($transportationServices as $service)
                @php($image = $service->image ?: ($transportationImages[$service->vehicle_type] ?? null))
                <article class="owner-listing-card owner-listing-search-card">
                    <div class="owner-listing-thumb">
                        @if ($image)
                            <img src="{{ asset('images/agrihub/'.$image) }}" alt="{{ $service->vehicle_type }}">
                        @else
                            <span aria-hidden="true">🚚</span>
                        @endif
                    </div>
                    <div class="owner-listing-info">
                        <h4>{{ $service->name }}</h4>
                        <span class="owner-listing-meta"><strong>Added:</strong> {{ $service->created_at->format('Y') }}</span>
                        <span class="owner-listing-meta"><strong>Rental Rate:</strong> ₱{{ number_format((float) $service->rate_per_day, 2) }} / {{ $service->price_type }}</span>
                        <span class="owner-listing-meta">Status: {{ $service->is_available ? 'Available' : 'Under Maintenance' }}</span>
                        <div class="owner-listing-actions">
                            <button type="button" class="btn btn-success btn-sm" data-open-modal="manage-transportation-{{ $service->id }}">Manage Info</button>
                            <button type="button" class="btn btn-outline btn-sm" data-open-modal="transportation-details-{{ $service->id }}">View Details</button>
                            <button type="button" class="btn btn-danger btn-sm" data-open-modal="delete-transportation-{{ $service->id }}">Delete</button>
                        </div>
                    </div>
                </article>
                <div class="modal hidden" id="transportation-details-{{ $service->id }}" role="dialog" aria-modal="true" aria-labelledby="transportation-details-title-{{ $service->id }}">
                    <div class="modal-backdrop" data-close-modal="transportation-details-{{ $service->id }}" aria-hidden="true"></div>
                    <section class="modal-dialog equipment-details-dialog">
                        <div class="equipment-details-hero">
                            @if ($image)
                                <img src="{{ asset('images/agrihub/'.$image) }}" alt="{{ $service->name }}">
                            @else
                                <div class="equipment-detail-placeholder" aria-hidden="true">🚚</div>
                            @endif
                        </div>
                        <div class="modal-header">
                            <h3 id="transportation-details-title-{{ $service->id }}">{{ $service->name }}</h3>
                            <button class="modal-close" type="button" data-close-modal="transportation-details-{{ $service->id }}" aria-label="Close transportation details">×</button>
                        </div>
                        <dl class="equipment-detail-list">
                            <div><dt>Vehicle Type</dt><dd>{{ $service->vehicle_type }}</dd></div>
                            <div><dt>Capacity</dt><dd>{{ $service->capacity }}</dd></div>
                            <div><dt>Vehicle Location</dt><dd>{{ $service->service_area }}</dd></div>
                            <div><dt>Operator/Driver</dt><dd>{{ $service->operator_name ?: 'Not provided' }}</dd></div>
                            <div><dt>Rate</dt><dd>₱{{ number_format((float) $service->rate_per_day, 2) }} / {{ $service->price_type }}</dd></div>
                            <div><dt>Status</dt><dd>{{ $service->is_available ? 'Available' : 'Under Maintenance' }}</dd></div>
                            <div><dt>Description</dt><dd>{{ $service->description }}</dd></div>
                        </dl>
                        <div class="modal-actions">
                            <button class="btn btn-primary" type="button" data-close-modal="transportation-details-{{ $service->id }}" data-open-modal="manage-transportation-{{ $service->id }}">Manage Info</button>
                        </div>
                    </section>
                </div>
                <div class="modal hidden" id="manage-transportation-{{ $service->id }}" role="dialog" aria-modal="true" aria-labelledby="manage-transportation-title-{{ $service->id }}">
                    <div class="modal-backdrop" data-close-modal="manage-transportation-{{ $service->id }}" aria-hidden="true"></div>
                    <section class="modal-dialog">
                        <div class="modal-header">
                            <h3 id="manage-transportation-title-{{ $service->id }}">Manage Transportation Service</h3>
                            <button class="modal-close" type="button" data-close-modal="manage-transportation-{{ $service->id }}" aria-label="Close transportation editor">×</button>
                        </div>
                        <form class="settings-form modal-form" method="POST" action="{{ route('provider.transportation.update', $service) }}?form=edit" enctype="multipart/form-data" data-ajax-modal>
                            @csrf
                            @method('PUT')
                            <div class="form-grid">
                                <div class="field full equipment-manage-image-field">
                                    <label for="service-image-menu-toggle-{{ $service->id }}">Vehicle Image</label>
                                    <div class="equipment-image-picker" data-equipment-image-picker>
                                        <img class="equipment-manage-image-preview" data-equipment-image-preview src="{{ $service->image ? asset('images/agrihub/'.$service->image) : '' }}" alt="{{ $service->name }} image preview" @if (!$service->image) hidden @endif>
                                        <span class="equipment-manage-image-placeholder" data-equipment-image-placeholder @if ($service->image) hidden @endif aria-hidden="true">📷</span>
                                        <button id="service-image-menu-toggle-{{ $service->id }}" class="equipment-image-picker-toggle" type="button" data-equipment-image-menu-toggle aria-label="Choose vehicle image" aria-expanded="false">📷</button>
                                        <div class="equipment-image-menu" data-equipment-image-menu hidden>
                                            <button type="button" data-equipment-image-source="upload">Upload image</button>
                                            <button type="button" data-equipment-image-source="camera">Take photo</button>
                                        </div>
                                    </div>
                                    <input id="service-image-upload-{{ $service->id }}" class="equipment-image-input" type="file" name="image_upload" accept="image/jpeg,image/png,image/webp">
                                    <input id="service-image-camera-{{ $service->id }}" class="equipment-image-input" type="file" name="camera_upload" accept="image/jpeg,image/png,image/webp" capture="environment">
                                </div>
                                <div class="field">
                                    <label for="service-name-{{ $service->id }}">Vehicle Name *</label>
                                    <input id="service-name-{{ $service->id }}" type="text" name="name" value="{{ $service->name }}" maxlength="120" required>
                                </div>
                                <div class="field">
                                    <label for="service-type-{{ $service->id }}">Vehicle Type *</label>
                                    <select id="service-type-{{ $service->id }}" name="vehicle_type" required>
                                        @foreach ($vehicleTypeOptions as $vehicleType)
                                            <option value="{{ $vehicleType }}" @selected($service->vehicle_type === $vehicleType)>{{ $vehicleType }}</option>
                                        @endforeach
                                        @if (! in_array($service->vehicle_type, $vehicleTypeOptions, true))
                                            <option value="{{ $service->vehicle_type }}" selected>{{ $service->vehicle_type }} (Current)</option>
                                        @endif
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="service-capacity-{{ $service->id }}">Capacity *</label>
                                    <input id="service-capacity-{{ $service->id }}" type="text" name="capacity" value="{{ $service->capacity }}" maxlength="120" required>
                                </div>
                                <div class="field">
                                    <label for="service-operator-{{ $service->id }}">Operator/Driver (optional)</label>
                                    <input id="service-operator-{{ $service->id }}" type="text" name="operator_name" value="{{ $service->operator_name }}" maxlength="255">
                                </div>
                                <div class="field">
                                    <label for="service-area-{{ $service->id }}">Vehicle Location *</label>
                                    <input id="service-area-{{ $service->id }}" type="text" name="service_area" value="{{ $service->service_area }}" maxlength="255" required>
                                </div>
                                <div class="field">
                                    <label for="service-rate-{{ $service->id }}">Rental Rate (₱ per <span id="service-rate-unit-{{ $service->id }}">{{ $service->price_type }}</span>) *</label>
                                    <input id="service-rate-{{ $service->id }}" type="number" name="rate_per_day" value="{{ $service->rate_per_day }}" min="0.01" max="999999" step="0.01" required>
                                </div>
                                <div class="field">
                                    <label for="service-price-type-{{ $service->id }}">Price Type *</label>
                                    <select id="service-price-type-{{ $service->id }}" name="price_type" data-price-type-select data-rate-unit-target="service-rate-unit-{{ $service->id }}" required>
                                        <option value="hr" @selected($service->price_type === 'hr')>hr</option>
                                        <option value="day" @selected($service->price_type === 'day')>day</option>
                                        <option value="trip" @selected($service->price_type === 'trip')>trip</option>
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="service-status-{{ $service->id }}">Status</label>
                                    <select id="service-status-{{ $service->id }}" name="is_available" required>
                                        <option value="1" @selected($service->is_available)>Available</option>
                                        <option value="0" @selected(! $service->is_available)>Under Maintenance</option>
                                    </select>
                                </div>
                                <div class="field listing-description">
                                    <label for="service-description-{{ $service->id }}">Description *</label>
                                    <textarea id="service-description-{{ $service->id }}" name="description" rows="4" maxlength="2000" required>{{ $service->description }}</textarea>
                                </div>
                            </div>
                            <p class="modal-form-feedback" data-form-feedback role="status" aria-live="polite"></p>
                            <div class="modal-actions">
                                <button class="btn btn-outline" type="button" data-close-modal="manage-transportation-{{ $service->id }}">Cancel</button>
                                <button class="btn btn-primary" type="submit">Save Changes</button>
                            </div>
                        </form>
                    </section>
                </div>
                <div class="modal hidden" id="delete-transportation-{{ $service->id }}" role="dialog" aria-modal="true" aria-labelledby="delete-transportation-title-{{ $service->id }}">
                    <div class="modal-backdrop" data-close-modal="delete-transportation-{{ $service->id }}" aria-hidden="true"></div>
                    <section class="modal-dialog">
                        <div class="modal-header">
                            <h3 id="delete-transportation-title-{{ $service->id }}">Delete service permanently?</h3>
                            <button class="modal-close" type="button" data-close-modal="delete-transportation-{{ $service->id }}" aria-label="Close delete confirmation">×</button>
                        </div>
                        <p>{{ $service->name }} will be permanently deleted and removed from all listings. Existing bookings will remain in history without this service. This cannot be undone.</p>
                        <form method="POST" action="{{ route('provider.transportation.destroy', $service) }}" data-ajax-modal>
                            @csrf
                            @method('DELETE')
                            <p class="modal-form-feedback" data-form-feedback role="status" aria-live="polite"></p>
                            <div class="modal-actions">
                                <button class="btn btn-outline" type="button" data-close-modal="delete-transportation-{{ $service->id }}">Cancel</button>
                                <button class="btn btn-danger" type="submit">Delete Service</button>
                            </div>
                        </form>
                    </section>
                </div>
            @endforeach
            <div class="empty-state owner-listing-empty owner-listing-search-empty" hidden>No result, try another.</div>
        </div>
        <div class="pagination-wrap">{{ $equipment->links() }}</div>
    </div>
@endsection

@push('scripts')
    <script>
        const listingSearch = document.getElementById('listing-search');
        const listingCards = [...document.querySelectorAll('.owner-listing-search-card')];
        const listingCount = document.querySelector('.owner-listings-heading span');
        const noSearchResults = document.querySelector('.owner-listing-search-empty');
        listingSearch?.addEventListener('input', () => {
            const query = listingSearch.value.trim().toLowerCase();
            let visibleCount = 0;

            listingCards.forEach((card) => {
                const isVisible = card.textContent.toLowerCase().includes(query);
                card.hidden = !isVisible;
                visibleCount += Number(isVisible);
            });

            if (listingCount) {
                listingCount.textContent = `${visibleCount} listed`;
            }

            if (noSearchResults) {
                noSearchResults.hidden = query.length === 0 || visibleCount !== 0;
            }
        });
    </script>
@endpush

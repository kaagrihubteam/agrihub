@php
    $isModal = (bool) ($isModal ?? false);
    $isAdminPage = (bool) ($isAdminPage ?? false);
    $selectedCategory = $selectedCategory ?? old('category', $formEquipment->category);
    $selectedAvailability = (string) old(
        'is_available',
        $formEquipment->exists ? (int) $formEquipment->is_available : '1',
    );
@endphp

<div class="{{ $isModal ? 'add-equipment-panel add-equipment-modal-content' : 'panel add-equipment-panel' }}">
    <form class="listing-form{{ $isModal ? ' modal-form' : '' }}" method="POST" action="{{ $formAction }}" enctype="multipart/form-data" @if ($isModal) data-ajax-modal @endif>
        @csrf
        @if ($formEquipment->exists)
            @method('PUT')
        @endif
        @unless ($isAdminPage)
            <div class="field full equipment-manage-image-field">
                <label for="equipment-image-menu-toggle">Equipment Image</label>
                <div class="equipment-image-picker" data-equipment-image-picker>
                    <img class="equipment-manage-image-preview" data-equipment-image-preview src="{{ $formEquipment->image ? asset('images/agrihub/'.$formEquipment->image) : '' }}" alt="{{ $formEquipment->name ?: 'Equipment' }} image preview" @if (!$formEquipment->image) hidden @endif>
                    <span class="equipment-manage-image-placeholder" data-equipment-image-placeholder @if ($formEquipment->image) hidden @endif aria-hidden="true">📷</span>
                    <button id="equipment-image-menu-toggle" class="equipment-image-picker-toggle" type="button" data-equipment-image-menu-toggle aria-label="Choose equipment image" aria-expanded="false">📷</button>
                    <div class="equipment-image-menu" data-equipment-image-menu hidden>
                        <button type="button" data-equipment-image-source="upload">Upload image</button>
                        <button type="button" data-equipment-image-source="camera">Take photo</button>
                    </div>
                </div>
                <input id="equipment-image-upload" class="equipment-image-input" type="file" name="image_upload" accept="image/jpeg,image/png,image/webp">
                <input id="equipment-image-camera" class="equipment-image-input" type="file" name="camera_upload" accept="image/jpeg,image/png,image/webp" capture="environment">
            </div>
        @endunless
        @if ($isAdminPage)
            <div class="add-equipment-icon-wrap">
                <div class="add-equipment-icon" aria-hidden="true">📷</div>
            </div>
        @endif
        @unless ($isModal)
            <h3>{{ $formEquipment->exists ? 'Edit Machinery Equipment' : 'Add New Machinery' }}</h3>
        @endunless
        <div class="form-grid">
            @if ($isAdminPage)
                <div class="field">
                    <label for="equipment-provider">Provider *</label>
                    <select id="equipment-provider" name="provider_id" required>
                        <option value="">Select provider</option>
                        @foreach ($providers as $provider)
                            <option value="{{ $provider->id }}" @selected(old('provider_id', $formEquipment->provider_id) == $provider->id)>{{ $provider->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="field">
                <label for="equipment-name">Machinery Equipment Name *</label>
                <input id="equipment-name" type="text" name="name" value="{{ old('name', $formEquipment->name) }}" maxlength="120" required>
            </div>
            <div class="field">
                <label for="equipment-category">Category *</label>
                <select id="equipment-category" name="category" required>
                    <option value="">Select machinery category</option>
                    @foreach ($categories as $categoryOption)
                        <option value="{{ $categoryOption }}" @selected($selectedCategory === $categoryOption)>{{ $categoryOption }}</option>
                    @endforeach
                    @if ($selectedCategory && ! in_array($selectedCategory, $categories, true))
                        <option value="{{ $selectedCategory }}" selected>{{ $selectedCategory }} (Current)</option>
                    @endif
                </select>
            </div>
            <div class="field">
                <label for="equipment-purchase-date">Purchase Date (Optional)</label>
                <input id="equipment-purchase-date" type="date" name="purchase_date" value="{{ old('purchase_date', $formEquipment->purchase_date?->format('Y-m-d')) }}" max="{{ now()->toDateString() }}">
            </div>
            <div class="field">
                <label for="equipment-location">Location *</label>
                <input id="equipment-location" type="text" name="location" value="{{ old('location', $formEquipment->location) }}" list="equipment-location-options" maxlength="160" required>
                <datalist id="equipment-location-options">
                    @foreach ($locations as $location)
                        <option value="{{ $location }}">
                    @endforeach
                </datalist>
            </div>
            <div class="field">
                <label for="equipment-price-type">Price Type *</label>
                <select id="equipment-price-type" name="price_type" data-price-type-select data-rate-unit-target="equipment-rate-unit" required>
                    <option value="hc" @selected(old('price_type', $formEquipment->price_type ?: 'day') === 'hc')>hc</option>
                    <option value="hr" @selected(old('price_type', $formEquipment->price_type ?: 'day') === 'hr')>hr</option>
                    <option value="day" @selected(old('price_type', $formEquipment->price_type ?: 'day') === 'day')>Day</option>
                    <option value="trip" @selected(old('price_type', $formEquipment->price_type ?: 'day') === 'trip')>Trip</option>
                </select>
            </div>
            <div class="field">
                <label for="equipment-rate">Rental Rate (₱ per <span id="equipment-rate-unit">{{ old('price_type', $formEquipment->price_type ?: 'day') }}</span>) *</label>
                <input id="equipment-rate" type="number" name="daily_rate" value="{{ old('daily_rate', $formEquipment->daily_rate) }}" min="0.01" max="999999" step="0.01" required>
            </div>
            <div class="field">
                <label for="equipment-operator">Operator (Optional)</label>
                <input id="equipment-operator" type="text" name="operator_name" value="{{ old('operator_name', $formEquipment->operator_name) }}" maxlength="255" placeholder="Assigned operator name">
            </div>
            <div class="field">
                <label for="equipment-status">Status</label>
                <select id="equipment-status" name="is_available" required>
                    <option value="1" @selected($selectedAvailability === '1')>Available</option>
                    <option value="0" @selected($selectedAvailability === '0')>Unavailable</option>
                </select>
            </div>
            <div class="field listing-description">
                <label for="equipment-description">Description *</label>
                <textarea id="equipment-description" name="description" rows="4" maxlength="2000" required>{{ old('description', $formEquipment->description) }}</textarea>
            </div>
        </div>
        @if ($isModal)
            <p class="modal-form-feedback" data-form-feedback role="status" aria-live="polite"></p>
            <div class="modal-actions">
                <button class="btn btn-outline" type="button" data-close-modal="add-machinery-modal">Cancel</button>
                <button class="btn btn-primary" type="submit">Save Machinery</button>
            </div>
        @else
            <div class="add-equipment-actions">
                <button class="btn btn-primary" type="submit">{{ $formEquipment->exists ? 'Update Machinery Equipment' : 'Add' }}</button>
                @unless ($formEquipment->exists)
                    <button class="btn btn-warning" type="reset">Clear</button>
                @endunless
                <a class="btn btn-secondary" href="{{ $cancelRoute }}">Cancel</a>
            </div>
        @endif
    </form>
</div>
@unless ($isModal)
<script>
    (() => {
        const picker = document.querySelector('[data-equipment-image-picker]');

        if (picker) {
            const form = picker.closest('form');
            const menuToggle = picker.querySelector('[data-equipment-image-menu-toggle]');
            const menu = picker.querySelector('[data-equipment-image-menu]');
            const preview = picker.querySelector('[data-equipment-image-preview]');
            const placeholder = picker.querySelector('[data-equipment-image-placeholder]');
            const uploadInput = form?.querySelector('input[name="image_upload"]');
            const cameraInput = form?.querySelector('input[name="camera_upload"]');
            let previewUrl = null;

            if (menuToggle && menu && preview && placeholder && uploadInput && cameraInput) {
                const closeMenu = () => {
                    menu.hidden = true;
                    menuToggle.setAttribute('aria-expanded', 'false');
                };

                const showPreview = (input, otherInput) => {
                    const imageFile = input.files[0];

                    if (!imageFile) {
                        return;
                    }

                    otherInput.value = '';
                    if (previewUrl) {
                        URL.revokeObjectURL(previewUrl);
                    }

                    previewUrl = URL.createObjectURL(imageFile);
                    preview.src = previewUrl;
                    preview.hidden = false;
                    placeholder.hidden = true;
                };

                menuToggle.addEventListener('click', () => {
                    menu.hidden = !menu.hidden;
                    menuToggle.setAttribute('aria-expanded', String(!menu.hidden));
                });

                menu.addEventListener('click', (event) => {
                    const sourceButton = event.target instanceof Element
                        ? event.target.closest('[data-equipment-image-source]')
                        : null;

                    if (!sourceButton) {
                        return;
                    }

                    const input = sourceButton.dataset.equipmentImageSource === 'camera'
                        ? cameraInput
                        : uploadInput;
                    input.click();
                    closeMenu();
                });

                uploadInput.addEventListener('change', () => showPreview(uploadInput, cameraInput));
                cameraInput.addEventListener('change', () => showPreview(cameraInput, uploadInput));

                document.addEventListener('click', (event) => {
                    if (!picker.contains(event.target)) {
                        closeMenu();
                    }
                });
            }
        }

        document.querySelectorAll('[data-price-type-select]').forEach((select) => {
            const unit = document.getElementById(select.dataset.rateUnitTarget);

            select.addEventListener('change', () => {
                if (unit) {
                    unit.textContent = select.value;
                }
            });
        });
    })();
</script>
@endunless

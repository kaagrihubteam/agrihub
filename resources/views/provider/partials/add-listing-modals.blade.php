@php
    $transportationImages = [
        'Enclosed Cargo Truck' => 'enclosed-cargo-truck.png',
        'Farm Flatbed Truck' => 'farm-flatbed-truck.png',
        'Heavy Flatbed Truck' => 'heavy-flatbed-truck.png',
    ];
    $vehicleTypeOptions = $vehicleTypeOptions ?? array_keys($transportationImages);
@endphp

<div class="modal hidden" id="add-transportation-modal" role="dialog" aria-modal="true" aria-labelledby="add-transportation-title">
    <div class="modal-backdrop" data-close-modal="add-transportation-modal" aria-hidden="true"></div>
    <section class="modal-dialog">
        <div class="modal-header">
            <h3 id="add-transportation-title">Add Transportation Service</h3>
            <button class="modal-close" type="button" data-close-modal="add-transportation-modal" aria-label="Close Add Transportation Service">×</button>
        </div>
        <form class="settings-form modal-form" method="POST" action="{{ route('provider.transportation.store') }}" enctype="multipart/form-data" data-ajax-modal>
            @csrf
            <div class="form-grid">
                <div class="field full equipment-manage-image-field">
                    <label for="new-transport-image-menu-toggle">Vehicle Image</label>
                    <div class="equipment-image-picker" data-equipment-image-picker>
                        <img class="equipment-manage-image-preview" data-equipment-image-preview src="" alt="Vehicle image preview" hidden>
                        <span class="equipment-manage-image-placeholder" data-equipment-image-placeholder aria-hidden="true">📷</span>
                        <button id="new-transport-image-menu-toggle" class="equipment-image-picker-toggle" type="button" data-equipment-image-menu-toggle aria-label="Choose vehicle image" aria-expanded="false">📷</button>
                        <div class="equipment-image-menu" data-equipment-image-menu hidden>
                            <button type="button" data-equipment-image-source="upload">Upload image</button>
                            <button type="button" data-equipment-image-source="camera">Take photo</button>
                        </div>
                    </div>
                    <input id="new-transport-image-upload" class="equipment-image-input" type="file" name="image_upload" accept="image/jpeg,image/png,image/webp">
                    <input id="new-transport-image-camera" class="equipment-image-input" type="file" name="camera_upload" accept="image/jpeg,image/png,image/webp" capture="environment">
                </div>
                <div class="field">
                    <label for="new-transport-name">Vehicle Name *</label>
                    <input id="new-transport-name" type="text" name="name" maxlength="120" required>
                </div>
                <div class="field">
                    <label for="new-transport-type">Vehicle Type *</label>
                    <select id="new-transport-type" name="vehicle_type" required>
                        <option value="">Select vehicle type</option>
                        @foreach ($vehicleTypeOptions as $vehicleType)
                            <option value="{{ $vehicleType }}" data-image="{{ $transportationImages[$vehicleType] ?? '' }}">{{ $vehicleType }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="new-transport-capacity">Capacity *</label>
                    <input id="new-transport-capacity" type="text" name="capacity" maxlength="120" placeholder="e.g. 2 tons" required>
                </div>
                <div class="field">
                    <label for="new-transport-operator">Operator/Driver (optional)</label>
                    <input id="new-transport-operator" type="text" name="operator_name" maxlength="255">
                </div>
                <div class="field">
                    <label for="new-transport-price-type">Price Type *</label>
                    <select id="new-transport-price-type" name="price_type" data-price-type-select data-rate-unit-target="new-transport-rate-unit" required>
                        <option value="hr">hr</option>
                        <option value="day" selected>day</option>
                        <option value="trip">trip</option>
                    </select>
                </div>
                <div class="field">
                    <label for="new-transport-rate">Rental Rate (₱ per <span id="new-transport-rate-unit">day</span>) *</label>
                    <input id="new-transport-rate" type="number" name="rate_per_day" value="" min="0.01" max="999999" step="0.01" required>
                </div>
                <div class="field">
                    <label for="new-transport-area">Vehicle Location *</label>
                    <input id="new-transport-area" type="text" name="service_area" maxlength="255" required>
                </div>
                <input id="new-transport-image" type="hidden" name="image" value="">
                <div class="field">
                    <label for="new-transport-status">Status *</label>
                    <select id="new-transport-status" name="is_available" required>
                        <option value="1" selected>Available</option>
                        <option value="0">Under Maintenance</option>
                    </select>
                </div>
                <div class="field listing-description">
                    <label for="new-transport-description">Description *</label>
                    <textarea id="new-transport-description" name="description" rows="4" maxlength="2000" required></textarea>
                </div>
            </div>
            <p class="modal-form-feedback" data-form-feedback role="status" aria-live="polite"></p>
            <div class="modal-actions">
                <button class="btn btn-outline" type="button" data-close-modal="add-transportation-modal">Cancel</button>
                <button class="btn btn-primary" type="submit">Save Service</button>
            </div>
        </form>
    </section>
</div>

<div class="modal hidden" id="add-machinery-modal" role="dialog" aria-modal="true" aria-labelledby="add-machinery-title">
    <div class="modal-backdrop" data-close-modal="add-machinery-modal" aria-hidden="true"></div>
    <section class="modal-dialog">
        <div class="modal-header">
            <h3 id="add-machinery-title">Add Machinery Equipment</h3>
            <button class="modal-close" type="button" data-close-modal="add-machinery-modal" aria-label="Close Add Machinery Equipment">×</button>
        </div>
        @include('provider.partials.equipment-form-content', [
            'formEquipment' => $newEquipment,
            'formAction' => route('provider.equipment.store'),
            'cancelRoute' => route('provider.equipment.index'),
            'isAdminPage' => false,
            'isModal' => true,
            'categories' => $categories,
            'locations' => $locations,
            'selectedCategory' => old('category', $newEquipment->category),
        ])
    </section>
</div>

@pushOnce('scripts', 'provider-add-listing-modal-scripts')
    <script>
        const newTransportType = document.getElementById('new-transport-type');
        const newTransportImage = document.getElementById('new-transport-image');

        if (newTransportType && newTransportImage) {
            newTransportType.addEventListener('change', () => {
                newTransportImage.value = newTransportType.selectedOptions[0]?.dataset.image || '';
            });
        }

        document.querySelectorAll('[data-equipment-image-picker]').forEach((picker) => {
            const form = picker.closest('form');
            const menuToggle = picker.querySelector('[data-equipment-image-menu-toggle]');
            const menu = picker.querySelector('[data-equipment-image-menu]');
            const preview = picker.querySelector('[data-equipment-image-preview]');
            const placeholder = picker.querySelector('[data-equipment-image-placeholder]');
            const uploadInput = form?.querySelector('input[name="image_upload"]');
            const cameraInput = form?.querySelector('input[name="camera_upload"]');
            let previewUrl = null;

            if (!menuToggle || !menu || !preview || !placeholder || !uploadInput || !cameraInput) {
                return;
            }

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
        });

        document.querySelectorAll('[data-price-type-select]').forEach((select) => {
            const unit = document.getElementById(select.dataset.rateUnitTarget);

            select.addEventListener('change', () => {
                if (unit) {
                    unit.textContent = select.value;
                }
            });
        });
    </script>
@endPushOnce

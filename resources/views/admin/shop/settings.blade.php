@extends('admin.layout.app')

@section('content')
    @php
        $shopRouteValue = \App\AdminShopRouteId::encode($shop, auth()->user());
    @endphp
    <section class="section">
        <div class="wrapper p-4">
            <div class="container">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">App Setting</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ $formAction }}" method="post" enctype="multipart/form-data" class="row">
                            @csrf
                            <div class="col-lg-12 col-md-12">
                                <div class="box-bg">
                                    <div class="bg_color row">
                                        <div class="col-lg-12 p-0">
                                            <div class="row col-sm-12 col-lg-12 col-md-12">
                                                <div class="col-12">
                                                    <div class="shop-settings-section mb-4">
                                                        <h6 class="shop-settings-section__title">Banner Settings</h6>
                                                        <div class="row">
                                                            <div class="col-sm-12 col-lg-6 col-md-6">
                                                                <div class="form-group">
                                                                    <label for="hero_heading" class="form-label">Banner Heading</label>
                                                                    <input type="text" class="form-control" id="hero_heading" name="hero_heading" value="{{ old('hero_heading', $shop->hero_heading) }}" placeholder="Enter banner heading">
                                                                    @error('hero_heading')<span class="error">{{ $message }}</span>@enderror
                                                                </div>
                                                            </div>

                                                            <div class="col-sm-12 col-lg-6 col-md-6">
                                                                <div class="form-group">
                                                                    <label for="hero_description" class="form-label">Banner Description</label>
                                                                    <textarea class="form-control" id="hero_description" name="hero_description" rows="3" placeholder="Enter banner description">{{ old('hero_description', $shop->hero_description) }}</textarea>
                                                                    @error('hero_description')<span class="error">{{ $message }}</span>@enderror
                                                                </div>
                                                            </div>

                                                            <div class="col-12">
                                                                <div class="form-group mb-0" id="image">
                                                                    <label for="hero_banner" class="form-label">
                                                                        <b>Banner Image</b>&nbsp;<small>(Accepts JPG, PNG, JPEG, WEBP. Max file size 20 MB.)</small>
                                                                    </label>
                                                                    <div class="img_box mb-2">
                                                                        <img id="imagePreview_thumb" src="{{ $shop->hero_banner_url ?: asset('/assets/images/image_placeholder.png') }}"
                                                                            onerror="this.onerror=null;this.src='{{ asset('assets/images/image_placeholder.png') }}';"
                                                                            alt="" style="height:100px">
                                                                    </div>
                                                                    <input type="file" class="file_bor_none mt-1" id="hero_banner" name="hero_banner" accept="image/*" onchange="previewImage('hero_banner','imagePreview_thumb')">
                                                                    @error('hero_banner')<div class="error">{{ $message }}</div>@enderror
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <div class="shop-settings-section mb-3">
                                                        <h6 class="shop-settings-section__title">App Settings</h6>
                                                        <div class="row">
                                                            <div class="col-sm-12 col-lg-6 col-md-6">
                                                                <div class="form-group">
                                                                    <label for="email" class="form-label">Order / Contact Email</label>
                                                                    <input type="email"
                                                                        class="form-control"
                                                                        id="email"
                                                                        name="email"
                                                                        value="{{ old('email', $shop->email) }}"
                                                                        placeholder="Enter email where orders/contact should go">
                                                                    @error('email')<span class="error">{{ $message }}</span>@enderror
                                                                </div>
                                                            </div>

                                                            <div class="col-sm-12 col-lg-6 col-md-6">
                                                                <div class="form-group">
                                                                    <label for="phone" class="form-label">Contact Phone</label>
                                                                    <input type="text"
                                                                        class="form-control"
                                                                        id="phone"
                                                                        name="phone"
                                                                        value="{{ old('phone', $shop->phone) }}"
                                                                        placeholder="Enter contact phone">
                                                                    @error('phone')<span class="error">{{ $message }}</span>@enderror
                                                                </div>
                                                            </div>

                                                            <div class="col-sm-12 col-lg-12 col-md-12">
                                                                <div class="form-group">
                                                                    <label for="address" class="form-label">Address</label>
                                                                    <textarea class="form-control"
                                                                        id="address"
                                                                        name="address"
                                                                        rows="3"
                                                                        placeholder="Enter shop address">{{ old('address', $shop->address) }}</textarea>
                                                                    @error('address')<span class="error">{{ $message }}</span>@enderror
                                                                </div>
                                                            </div>

                                                            <div class="col-sm-12 col-lg-6 col-md-6">
                                                                <div class="form-group">
                                                                    <label for="pickup_lead_days" class="form-label">Minimum Days Before Pickup</label>
                                                                    <input type="number"
                                                                        min="0"
                                                                        max="60"
                                                                        class="form-control"
                                                                        id="pickup_lead_days"
                                                                        name="pickup_lead_days"
                                                                        value="{{ old('pickup_lead_days', $pickupLeadDays) }}"
                                                                        placeholder="Enter number of days">
                                                                    <small class="form-text text-muted">Dates before today + this value will be disabled.</small>
                                                                    @error('pickup_lead_days')<span class="error">{{ $message }}</span>@enderror
                                                                </div>
                                                            </div>

                                                            <div class="col-sm-12 col-lg-6 col-md-6">
                                                                <div class="form-group">
                                                                    <label for="accent_color" class="form-label">Accent Color</label>
                                                                    <div class="d-flex align-items-center">
                                                                        <input type="color"
                                                                            class="form-control p-1 mr-2"
                                                                            style="max-width: 64px;"
                                                                            id="accent_color"
                                                                            name="accent_color"
                                                                            value="{{ old('accent_color', $accentColor) }}">
                                                                        <input type="text"
                                                                            class="form-control"
                                                                            id="accent_color_text"
                                                                            value="{{ old('accent_color', $accentColor) }}"
                                                                            maxlength="7"
                                                                            placeholder="#FFC61A">
                                                                        <button type="button"
                                                                            class="btn btn-outline-secondary ml-2"
                                                                            id="accent_color_default_btn">Default</button>
                                                                    </div>
                                                                    <small class="form-text text-muted">This color will be used as the shop primary accent on customer pages. Default: {{ $defaultAccentColor }}</small>
                                                                    @error('accent_color')<span class="error">{{ $message }}</span>@enderror
                                                                </div>
                                                            </div>

                                                            <div class="col-sm-12 col-lg-6 col-md-6">
                                                                <div class="form-group">
                                                                    <label for="shop_access_type" class="form-label">Shop Access</label>
                                                                    <select class="form-control" id="shop_access_type" name="shop_access_type">
                                                                        <option value="public" {{ old('shop_access_type', $shopAccessType) === 'public' ? 'selected' : '' }}>Public</option>
                                                                        <option value="restricted" {{ old('shop_access_type', $shopAccessType) === 'restricted' ? 'selected' : '' }}>Restricted (Pass Protected)</option>
                                                                    </select>
                                                                    @error('shop_access_type')<span class="error">{{ $message }}</span>@enderror
                                                                </div>
                                                            </div>

                                                            <div class="col-sm-12 col-lg-6 col-md-6" id="shop_access_pass_wrap">
                                                                <div class="form-group">
                                                                    <label for="shop_access_pass" class="form-label">Shop Passcode</label>
                                                                    <input type="text"
                                                                        class="form-control"
                                                                        id="shop_access_pass"
                                                                        name="shop_access_pass"
                                                                        value="{{ old('shop_access_pass', $shopAccessPassValue ?? '') }}"
                                                                        inputmode="numeric"
                                                                        pattern="[0-9]{4}"
                                                                        maxlength="4"
                                                                        autocomplete="off"
                                                                        placeholder="Enter 4-digit passcode">
                                                                    @if($hasShopAccessPass)
                                                                        <small class="form-text text-muted" id="shop_access_pass_status">Current pass is saved.</small>
                                                                    @endif
                                                                    @if(!empty($shopAccessPassNeedsReset))
                                                                        <small class="form-text text-warning">Please set a new 4-digit passcode for this shop.</small>
                                                                    @endif
                                                                    <small class="form-text text-muted">Use only a 4-digit number. Leave empty to keep current pass. Required if restricted is enabled for the first time.</small>
                                                                    @error('shop_access_pass')<span class="error">{{ $message }}</span>@enderror
                                                                </div>
                                                            </div>

                                                            @php
                                                                $selectedPaymentModes = old('payment_modes', $paymentModes ?? ['normal']);
                                                                $selectedPaymentModes = is_array($selectedPaymentModes) ? $selectedPaymentModes : ['normal'];
                                                            @endphp
                                                            <div class="col-sm-12 col-lg-6 col-md-6">
                                                                <div class="form-group">
                                                                    <label class="form-label d-block">Payment Modes</label>
                                                                    <div class="payment-mode-group">
                                                                    <div class="form-check mb-2">
                                                                        <input
                                                                            type="checkbox"
                                                                            class="form-check-input payment-mode-checkbox"
                                                                            id="payment_mode_normal"
                                                                            name="payment_modes[]"
                                                                            value="normal"
                                                                            {{ in_array('normal', $selectedPaymentModes, true) ? 'checked' : '' }}>
                                                                        <label class="form-check-label" for="payment_mode_normal">Normal (Order only)</label>
                                                                    </div>
                                                                    <div class="form-check mb-0">
                                                                        <input
                                                                            type="checkbox"
                                                                            class="form-check-input payment-mode-checkbox"
                                                                            id="payment_mode_stripe"
                                                                            name="payment_modes[]"
                                                                            value="stripe"
                                                                            {{ in_array('stripe', $selectedPaymentModes, true) ? 'checked' : '' }}>
                                                                        <label class="form-check-label" for="payment_mode_stripe">Stripe Checkout</label>
                                                                    </div>
                                                                    </div>
                                                                    <small class="form-text text-muted">You can enable one mode or both. If Stripe is enabled, publishable and secret key are required.</small>
                                                                    @error('payment_modes')<span class="error">{{ $message }}</span>@enderror
                                                                    @error('payment_modes.*')<span class="error">{{ $message }}</span>@enderror
                                                                </div>
                                                            </div>

                                                            <div class="col-12 payment-stripe-wrap">
                                                                <div class="shop-settings-section shop-settings-section--sub mb-3">
                                                                    <h6 class="shop-settings-section__title mb-3">Stripe Settings</h6>
                                                                    <div class="row">
                                                                        <div class="col-sm-12 col-lg-12 col-md-12">
                                                                            <div class="form-group mb-0">
                                                                                <label for="stripe_publishable_key" class="form-label">Stripe Publishable Key</label>
                                                                                <input type="text"
                                                                                    class="form-control"
                                                                                    id="stripe_publishable_key"
                                                                                    name="stripe_publishable_key"
                                                                                    value="{{ old('stripe_publishable_key', $stripePublishableKey) }}"
                                                                                    placeholder="pk_live_...">
                                                                                @error('stripe_publishable_key')<span class="error">{{ $message }}</span>@enderror
                                                                            </div>
                                                                        </div>
                                                                        <div class="col-sm-12 col-lg-12 col-md-12">
                                                                            <div class="form-group mb-0">
                                                                                <label for="stripe_secret_key" class="form-label">Stripe Secret Key</label>
                                                                                <input type="text"
                                                                                    class="form-control"
                                                                                    id="stripe_secret_key"
                                                                                    name="stripe_secret_key"
                                                                                    value="{{ old('stripe_secret_key', $stripeSecretKey) }}"
                                                                                    placeholder="sk_live_...">
                                                                                @error('stripe_secret_key')<span class="error">{{ $message }}</span>@enderror
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-lg-12 col-md-6 col-sm-6 mt-2">
                                                    <div class="form-group text-center">
                                                        <a href="{{ route('admin.shop.dashboard', $shopRouteValue) }}" class="btn btn-secondary">Go Back</a>
                                                        <button type="submit" class="btn btn-primary mx-2">Save</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <style>
        .shop-settings-section {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            background: #f8fafc;
        }

        .shop-settings-section__title {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 14px;
            color: #0f172a;
        }

        .shop-settings-section--sub {
            background: #ffffff;
            border-color: #dbe3ee;
            padding: 14px;
        }

        .payment-mode-group .form-check {
            display: flex;
            align-items: center;
            min-height: 1.5rem;
        }

        .payment-mode-group .form-check-input {
            margin-top: 0;
            margin-right: 0.55rem;
            position: static;
            flex-shrink: 0;
        }

        .payment-mode-group .form-check-label {
            margin-bottom: 0;
            line-height: 1.35;
        }
    </style>
    <script>
        function previewImage(inputId, imgId) {
            const input = document.getElementById(inputId);
            const preview = document.getElementById(imgId);
            const file = input.files[0];
            const reader = new FileReader();
            reader.onload = function (e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            };
            if (file) {
                reader.readAsDataURL(file);
            }
        }

        const accentColorInput = document.getElementById('accent_color');
        const accentColorText = document.getElementById('accent_color_text');
        const accentColorDefaultBtn = document.getElementById('accent_color_default_btn');
        const defaultAccentColor = @json($defaultAccentColor);
        const settingsForm = document.querySelector('form[action="{{ $formAction }}"]');
        const accentColorPattern = /^#[0-9A-F]{6}$/;

        function normalizeAccentColor(value) {
            const trimmed = (value || '').trim().toUpperCase();
            if (trimmed === '') {
                return null;
            }

            const withHash = trimmed.startsWith('#') ? trimmed : `#${trimmed}`;

            return accentColorPattern.test(withHash) ? withHash : null;
        }

        if (accentColorInput && accentColorText) {
            accentColorInput.addEventListener('input', function () {
                accentColorText.value = this.value.toUpperCase();
            });

            accentColorText.addEventListener('input', function () {
                const normalized = normalizeAccentColor(this.value);
                if (normalized) {
                    accentColorInput.value = normalized;
                    accentColorText.value = normalized;
                }
            });

            if (settingsForm) {
                settingsForm.addEventListener('submit', function (event) {
                    const normalized = normalizeAccentColor(accentColorText.value);
                    if (!normalized) {
                        event.preventDefault();
                        alert('Please enter a valid accent color in HEX format, for example: #FFC61A');
                        accentColorText.focus();
                        return;
                    }

                    accentColorInput.value = normalized;
                    accentColorText.value = normalized;
                });
            }

            if (accentColorDefaultBtn) {
                accentColorDefaultBtn.addEventListener('click', function () {
                    accentColorInput.value = defaultAccentColor;
                    accentColorText.value = defaultAccentColor;
                });
            }
        }

        const shopAccessTypeInput = document.getElementById('shop_access_type');
        const shopAccessPassWrap = document.getElementById('shop_access_pass_wrap');
        const shopAccessPassStatus = document.getElementById('shop_access_pass_status');
        const paymentModeStripeInput = document.getElementById('payment_mode_stripe');
        const paymentModeCheckboxes = document.querySelectorAll('.payment-mode-checkbox');
        const stripePaymentWrap = document.querySelector('.payment-stripe-wrap');

        function toggleShopPassVisibility() {
            if (!shopAccessTypeInput || !shopAccessPassWrap) {
                return;
            }

            const isRestricted = shopAccessTypeInput.value === 'restricted';
            shopAccessPassWrap.style.display = isRestricted ? '' : 'none';
            if (shopAccessPassStatus) {
                shopAccessPassStatus.style.display = isRestricted ? '' : 'none';
            }
        }

        if (shopAccessTypeInput) {
            shopAccessTypeInput.addEventListener('change', toggleShopPassVisibility);
            toggleShopPassVisibility();
        }

        function toggleStripeFields() {
            if (!paymentModeStripeInput || !stripePaymentWrap) {
                return;
            }

            const isStripe = paymentModeStripeInput.checked;
            stripePaymentWrap.style.display = isStripe ? '' : 'none';
        }

        if (paymentModeStripeInput) {
            paymentModeStripeInput.addEventListener('change', toggleStripeFields);
            toggleStripeFields();
        }

        if (settingsForm) {
            settingsForm.addEventListener('submit', function (event) {
                const hasAnyPaymentModeSelected = Array.from(paymentModeCheckboxes).some((checkbox) => checkbox.checked);
                if (!hasAnyPaymentModeSelected) {
                    event.preventDefault();
                    alert('Please select at least one payment mode.');
                }
            });
        }
    </script>
@endsection

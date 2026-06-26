@extends('admin.layout.app')

@section('content')
    @php
        $shopRouteValue = \App\AdminShopRouteId::encode($shop, auth()->user());
        $hasSeoErrors = $errors->hasAny(['seo_meta_title', 'seo_meta_description', 'seo_meta_keywords', 'seo_favicon', 'seo_og_image']);
        $activeSettingsTab = $hasSeoErrors ? 'seo' : 'general';
        $placeholderImageUrl = "data:image/svg+xml;base64," . base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" width="320" height="220" viewBox="0 0 320 220">'
            . '<rect width="320" height="220" fill="#f3f4f6"/>'
            . '<path d="M105 145l32-38 24 28 22-18 32 28H105z" fill="#cbd5e1"/>'
            . '<circle cx="132" cy="86" r="14" fill="#d1d5db"/>'
            . '<text x="160" y="185" text-anchor="middle" font-family="Arial, sans-serif" font-size="18" fill="#6b7280">No Image</text>'
            . '</svg>'
        );
    @endphp
    <section class="section">
        <div class="wrapper p-4">
            <div class="container-fluid">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">App Setting</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ $formAction }}" method="post" enctype="multipart/form-data" class="row">
                            @csrf
                            <div class="col-12 mb-3">
                                <div class="settings-tabs" role="tablist" aria-label="Shop settings tabs">
                                    <button
                                        type="button"
                                        class="settings-tab-btn {{ $activeSettingsTab === 'general' ? 'active is-active' : '' }}"
                                        id="settings-general-tab-trigger"
                                        data-pane-target="settings-general-tab"
                                        aria-controls="settings-general-tab"
                                        aria-selected="{{ $activeSettingsTab === 'general' ? 'true' : 'false' }}">
                                        General
                                    </button>
                                    <button
                                        type="button"
                                        class="settings-tab-btn {{ $activeSettingsTab === 'seo' ? 'active is-active' : '' }}"
                                        id="settings-seo-tab-trigger"
                                        data-pane-target="settings-seo-tab"
                                        aria-controls="settings-seo-tab"
                                        aria-selected="{{ $activeSettingsTab === 'seo' ? 'true' : 'false' }}">
                                        SEO
                                    </button>
                                </div>
                            </div>
                            <div class="settings-tab-content col-12 p-0">
                                <div class="settings-pane {{ $activeSettingsTab === 'general' ? '' : 'd-none' }}" id="settings-general-tab" role="tabpanel" aria-labelledby="settings-general-tab-trigger">
                                    <div class="box-bg">
                                        <div class="col-lg-12 p-0">
                                            <div class="row col-sm-12 col-lg-12 col-md-12">
                                                <div class="col-12">
                                                    <div class="shop-settings-section mb-4">
                                                        <h6 class="shop-settings-section__title"> Settings</h6>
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

                                                            <div class="col-sm-12 col-lg-6 col-md-6">
                                                                <div class="form-group">
                                                                    <label for="order_button_text" class="form-label">Order Button Text</label>
                                                                    <input type="text" class="form-control" id="order_button_text" name="order_button_text" value="{{ old('order_button_text', $orderButtonText) }}" placeholder="Enter order button text (for example: Place Order)">
                                                                    @error('order_button_text')<span class="error">{{ $message }}</span>@enderror
                                                                </div>
                                                            </div>

                                                            <div class="col-12">
                                                                <div class="form-group mb-0" id="image">
                                                                    <label for="hero_banner" class="form-label">
                                                                        <b>Banner Image</b>&nbsp;<small>(Accepts JPG, PNG, JPEG, WEBP. Max file size 20 MB.  Required ratio: 16:9 – e.g. 1920×1080 or 1280×720)</small>
                                                                    </label>
                                                                    <div class="img_box mb-2">
                                                                        <img id="imagePreview_thumb" src="{{ $shop->hero_banner_url ?: $placeholderImageUrl }}"
                                                                            data-placeholder-image="{{ $placeholderImageUrl }}"
                                                                            onerror="this.onerror=null;this.src=this.dataset.placeholderImage || '{{ $placeholderImageUrl }}';"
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
                                                            <div class="col-sm-12 col-lg-6 col-md-6">
                                                                <div class="form-group">
                                                                    <label for="domain_url" class="form-label">Domain URL <small class="text-sm text-warning">Warning: Changing this URL affects customer access to the website.</small></label>
                                                                    <input type="url"
                                                                        class="form-control"
                                                                        id="domain_url"
                                                                        name="domain_url"
                                                                        value="{{ old('domain_url', $shop->domain_url) }}"
                                                                        placeholder="https://shop.example.com"
                                                                        required>
                                                                    @error('domain_url')<span class="error">{{ $message }}</span>@enderror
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
                                                            <div class="col-sm-12 col-lg-12 col-md-12">
                                                                <div class="row">
                                                                    <div class="col-lg-4">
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
                                                                    <div class="col-lg-4">           
                                                                        <div class="form-group">
                                                                            <label for="shop_access_type" class="form-label">Shop Access</label>
                                                                            <select class="form-control" id="shop_access_type" name="shop_access_type">
                                                                                <option value="public" {{ old('shop_access_type', $shopAccessType) === 'public' ? 'selected' : '' }}>Public</option>
                                                                                <option value="restricted" {{ old('shop_access_type', $shopAccessType) === 'restricted' ? 'selected' : '' }}>Restricted (Pass Protected)</option>
                                                                            </select>
                                                                            @error('shop_access_type')<span class="error">{{ $message }}</span>@enderror
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-lg-4" id="shop_access_pass_wrap">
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
                                                                    <label for="button_font_color" class="form-label">Button Font Color</label>
                                                                    <div class="d-flex align-items-center">
                                                                        <input type="color"
                                                                            class="form-control p-1 mr-2"
                                                                            style="max-width: 64px;"
                                                                            id="button_font_color"
                                                                            name="button_font_color"
                                                                            value="{{ old('button_font_color', $buttonFontColor) }}">
                                                                        <input type="text"
                                                                            class="form-control"
                                                                            id="button_font_color_text"
                                                                            value="{{ old('button_font_color', $buttonFontColor) }}"
                                                                            maxlength="7"
                                                                            placeholder="#000000">
                                                                        <button type="button"
                                                                            class="btn btn-outline-secondary ml-2"
                                                                            id="button_font_color_default_btn">Default</button>
                                                                    </div>
                                                                    <small class="form-text text-muted">This color will be used as the shop primary font color on customer pages. Default: {{ $defaultButtonFontColor }}</small>
                                                                    @error('button_font_color')<span class="error">{{ $message }}</span>@enderror
                                                                </div>
                                                            </div>
                                                            <div class="col-sm-12 col-lg-6 col-md-6">
                                                                <div class="shop-setting-toggle-card">
                                                                    <div>
                                                                        <label for="shop_add_to_cart_enabled" class="form-label mb-1">Add to Cart Functionality</label>
                                                                        <small class="form-text text-muted mb-0">Enable this to show add buttons, cart, and checkout on the customer shop.</small>
                                                                    </div>
                                                                    <input type="hidden" name="shop_add_to_cart_enabled" value="0">
                                                                    <label class="shop-setting-switch mb-0" for="shop_add_to_cart_enabled">
                                                                        <input
                                                                            type="checkbox"
                                                                            id="shop_add_to_cart_enabled"
                                                                            name="shop_add_to_cart_enabled"
                                                                            value="1"
                                                                            {{ old('shop_add_to_cart_enabled', $isAddToCartEnabled ? '1' : '0') ? 'checked' : '' }}>
                                                                        <span class="shop-setting-switch__slider"></span>
                                                                        <span class="sr-only">Enable add to cart functionality</span>
                                                                    </label>
                                                                    @error('shop_add_to_cart_enabled')<span class="error d-block w-100">{{ $message }}</span>@enderror
                                                                </div>
                                                            </div>
                                                            <div class="col-sm-12 col-lg-6 col-md-6">
                                                                <div class="form-group mb-0">
                                                                    <label for="product_placeholder_image" class="form-label">
                                                                        <b>Product Placeholder Image</b>&nbsp;<small>(JPG, PNG, JPEG, WEBP, SVG. Max 10 MB)</small>
                                                                    </label>
                                                                    <div class="img_box mb-2">
                                                                        <img
                                                                            id="product_placeholder_image_preview"
                                                                            src="{{ old('product_placeholder_image') ? $placeholderImageUrl : ($productPlaceholderImageUrl ?: $placeholderImageUrl) }}"
                                                                            data-placeholder-image="{{ $placeholderImageUrl }}"
                                                                            onerror="this.onerror=null;this.src=this.dataset.placeholderImage || '{{ $placeholderImageUrl }}';"
                                                                            alt="Product placeholder preview"
                                                                            style="height:100px">
                                                                    </div>
                                                                    <input
                                                                        type="file"
                                                                        class="file_bor_none mt-1"
                                                                        id="product_placeholder_image"
                                                                        name="product_placeholder_image"
                                                                        accept=".png,.jpg,.jpeg,.webp,.svg,image/*"
                                                                        onchange="previewImage('product_placeholder_image','product_placeholder_image_preview')">
                                                                    @error('product_placeholder_image')<div class="error">{{ $message }}</div>@enderror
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
                                                                    <small class="form-text text-muted">You can enable one mode or both. If Stripe is enabled, publishable key, secret key, and webhook secret are required.</small>
                                                                    @error('payment_modes')<span class="error">{{ $message }}</span>@enderror
                                                                    @error('payment_modes.*')<span class="error">{{ $message }}</span>@enderror
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>            
                                                </div>
                                                <div class=col-12>
                                                    <div class="payment-stripe-wrap mt-2">
                                                        <div class="shop-settings-section shop-settings-section--sub mb-3">
                                                            <h6 class="shop-settings-section__title mb-3">Stripe Settings</h6>
                                                            <div class="row">
                                                                @php
                                                                    $preferLogoChecked = old('stripe_prefer_logo_over_icon', ($stripePreferLogoOverIcon ?? false) ? 1 : 0);
                                                                @endphp
                                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                                    <div class="form-group mb-0" id="stripe_icon_image">
                                                                        <label for="stripe_icon" class="form-label">
                                                                            <b>Icon</b>&nbsp;<small>(JPG, PNG, JPEG, WEBP, SVG. Max 10 MB)</small>
                                                                        </label>
                                                                        <div class="img_box mb-2">
                                                                            <img id="stripe_icon_preview"
                                                                                src="{{ $stripeIconUrl ?: $placeholderImageUrl }}"
                                                                                data-placeholder-image="{{ $placeholderImageUrl }}"
                                                                                onerror="this.onerror=null;this.src=this.dataset.placeholderImage || '{{ $placeholderImageUrl }}';"
                                                                                alt="Stripe icon preview"
                                                                                style="height:100px">
                                                                        </div>
                                                                        <input type="file"
                                                                            class="file_bor_none mt-1"
                                                                            id="stripe_icon"
                                                                            name="stripe_icon"
                                                                            accept="image/*"
                                                                            onchange="previewImage('stripe_icon','stripe_icon_preview')">
                                                                        @error('stripe_icon')<div class="error">{{ $message }}</div>@enderror
                                                                    </div>
                                                                </div>

                                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                                    <div class="form-group mb-0" id="stripe_logo_image">
                                                                        <label for="stripe_logo" class="form-label">
                                                                            <b>Logo</b>&nbsp;<small>(JPG, PNG, JPEG, WEBP, SVG. Max 10 MB)</small>
                                                                        </label>
                                                                        <div class="img_box mb-2">
                                                                            <img id="stripe_logo_preview"
                                                                                src="{{ $stripeLogoUrl ?: $placeholderImageUrl }}"
                                                                                data-placeholder-image="{{ $placeholderImageUrl }}"
                                                                                onerror="this.onerror=null;this.src=this.dataset.placeholderImage || '{{ $placeholderImageUrl }}';"
                                                                                alt="Stripe logo preview"
                                                                                style="height:100px">
                                                                        </div>
                                                                        <input type="file"
                                                                            class="file_bor_none mt-1"
                                                                            id="stripe_logo"
                                                                            name="stripe_logo"
                                                                            accept="image/*"
                                                                            onchange="previewImage('stripe_logo','stripe_logo_preview')">
                                                                        @error('stripe_logo')<div class="error">{{ $message }}</div>@enderror
                                                                    </div>
                                                                </div>

                                                                <div class="col-sm-12 col-lg-12 col-md-12">
                                                                    <div class="form-group">
                                                                        <div class="form-check  d-flex align-items-center">
                                                                            <input type="checkbox"
                                                                                class="form-check-input mr-2"
                                                                                id="stripe_prefer_logo_over_icon"
                                                                                name="stripe_prefer_logo_over_icon"
                                                                                value="1"
                                                                                {{ (int) $preferLogoChecked === 1 ? 'checked' : '' }}>
                                                                            <label class="form-check-label mb-0" for="stripe_prefer_logo_over_icon">
                                                                                Prefer logo over icon
                                                                            </label>
                                                                        </div>
                                                                        @error('stripe_prefer_logo_over_icon')<span class="error">{{ $message }}</span>@enderror
                                                                    </div>
                                                                </div>

                                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                                    <div class="form-group">
                                                                        <label for="stripe_background_color" class="form-label">Stripe Checkout Background Color</label>
                                                                        <div class="d-flex align-items-center">
                                                                            <input type="color"
                                                                                class="form-control p-1 mr-2"
                                                                                style="max-width: 64px;"
                                                                                id="stripe_background_color"
                                                                                name="stripe_background_color"
                                                                                value="{{ old('stripe_background_color', $stripeBackgroundColor) }}">
                                                                            <input type="text"
                                                                                class="form-control"
                                                                                id="stripe_background_color_text"
                                                                                value="{{ old('stripe_background_color', $stripeBackgroundColor) }}"
                                                                                maxlength="7"
                                                                                placeholder="#FFFFFF">
                                                                            <button type="button"
                                                                                class="btn btn-outline-secondary ml-2"
                                                                                id="stripe_background_color_default_btn">Default</button>
                                                                        </div>
                                                                        <small class="form-text text-muted">Default: {{ $defaultStripeBackgroundColor }}</small>
                                                                        @error('stripe_background_color')<span class="error">{{ $message }}</span>@enderror
                                                                    </div>
                                                                </div>

                                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                                    <div class="form-group">
                                                                        <label for="stripe_button_color" class="form-label">Stripe Checkout Button Color</label>
                                                                        <div class="d-flex align-items-center">
                                                                            <input type="color"
                                                                                class="form-control p-1 mr-2"
                                                                                style="max-width: 64px;"
                                                                                id="stripe_button_color"
                                                                                name="stripe_button_color"
                                                                                value="{{ old('stripe_button_color', $stripeButtonColor) }}">
                                                                            <input type="text"
                                                                                class="form-control"
                                                                                id="stripe_button_color_text"
                                                                                value="{{ old('stripe_button_color', $stripeButtonColor) }}"
                                                                                maxlength="7"
                                                                                placeholder="{{ $accentColor }}">
                                                                            <button type="button"
                                                                                class="btn btn-outline-secondary ml-2"
                                                                                id="stripe_button_color_default_btn">Default</button>
                                                                        </div>
                                                                        <small class="form-text text-muted">Default: shop accent color ({{ $accentColor }})</small>
                                                                        @error('stripe_button_color')<span class="error">{{ $message }}</span>@enderror
                                                                    </div>
                                                                </div>

                                                                <div class="col-sm-12 col-lg-12 col-md-12">
                                                                    <div class="form-group">
                                                                        <label for="stripe_display_name" class="form-label">Stripe Display Name</label>
                                                                        <input type="text"
                                                                            class="form-control"
                                                                            id="stripe_display_name"
                                                                            name="stripe_display_name"
                                                                            value="{{ old('stripe_display_name', $stripeDisplayName) }}"
                                                                            placeholder="{{ $shop->name }}">
                                                                        <small class="form-text text-muted">Shown on Stripe Checkout. Leave empty to use shop name.</small>
                                                                        @error('stripe_display_name')<span class="error">{{ $message }}</span>@enderror
                                                                    </div>
                                                                </div>

                                                                <div class="col-sm-12 col-lg-12 col-md-12">
                                                                    <div class="form-group">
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
                                                                        <div class="input-group">
                                                                            <input type="password"
                                                                                class="form-control"
                                                                                id="stripe_secret_key"
                                                                                name="stripe_secret_key"
                                                                                value=""
                                                                                autocomplete="new-password"
                                                                                placeholder="sk_live_...">
                                                                            <div class="input-group-append">
                                                                                <button
                                                                                    type="button"
                                                                                    class="btn btn-outline-secondary ml-2 rounded"
                                                                                    id="stripe_secret_reveal_btn"
                                                                                    data-reveal-url="{{ route('admin.shop.settings.stripe-secret.reveal', $shopRouteValue) }}"
                                                                                    title="Reveal Stripe Secret Key">
                                                                                    <i class="fas fa-eye"></i>
                                                                                </button>
                                                                            </div>
                                                                        </div>
                                                                        @if($hasStripeSecretKey)
                                                                            <small class="form-text text-muted mb-2">Current key: {{ $stripeSecretKeyMasked }}</small>
                                                                        @else
                                                                            <small class="form-text text-muted">No Stripe secret key configured yet.</small>
                                                                        @endif
                                                                        <small class="form-text text-muted d-block mt-2">Leave empty to keep current key unchanged.</small>
                                                                        @error('stripe_secret_key')<span class="error">{{ $message }}</span>@enderror
                                                                    </div>

                                                                    <div class="row">
                                                                        <div class="col-sm-12 col-lg-6 col-md-6">
                                                                            <div class="form-group">
                                                                                <label for="stripe_checkout_expires_minutes" class="form-label">Stripe Checkout Expiry (Minutes)</label>
                                                                                <input type="number"
                                                                                    min="30"
                                                                                    max="1440"
                                                                                    class="form-control"
                                                                                    id="stripe_checkout_expires_minutes"
                                                                                    name="stripe_checkout_expires_minutes"
                                                                                    value="{{ old('stripe_checkout_expires_minutes', $stripeCheckoutExpiresMinutes) }}"
                                                                                    placeholder="30">
                                                                                <small class="form-text text-muted">Allowed range: 30 to 1440 minutes.</small>
                                                                                @error('stripe_checkout_expires_minutes')<span class="error">{{ $message }}</span>@enderror
                                                                            </div>
                                                                        </div>

                                                                        <div class="col-sm-12 col-lg-6 col-md-6">
                                                                            <div class="form-group mb-0">
                                                                                <label for="stripe_webhook_secret" class="form-label">Stripe Webhook Secret</label>
                                                                                <div class="input-group">
                                                                                    <input type="password"
                                                                                        class="form-control"
                                                                                        id="stripe_webhook_secret"
                                                                                        name="stripe_webhook_secret"
                                                                                        value=""
                                                                                        autocomplete="new-password"
                                                                                        placeholder="whsec_...">
                                                                                    <div class="input-group-append">
                                                                                        <button
                                                                                            type="button"
                                                                                            class="btn btn-outline-secondary ml-2 rounded"
                                                                                            id="stripe_webhook_secret_reveal_btn"
                                                                                            data-reveal-url="{{ route('admin.shop.settings.stripe-webhook-secret.reveal', $shopRouteValue) }}"
                                                                                            title="Reveal Stripe Webhook Secret">
                                                                                            <i class="fas fa-eye"></i>
                                                                                        </button>
                                                                                    </div>
                                                                                </div>
                                                                                @if($hasStripeWebhookSecret)
                                                                                    <small class="form-text text-muted mb-2">Current secret: {{ $stripeWebhookSecretMasked }}</small>
                                                                                @else
                                                                                    <small class="form-text text-muted">No Stripe webhook secret configured yet.</small>
                                                                                @endif
                                                                                <small class="form-text text-muted d-block mt-2">Leave empty to keep current webhook secret unchanged.</small>
                                                                                @error('stripe_webhook_secret')<span class="error">{{ $message }}</span>@enderror
                                                                            </div>
                                                                        </div>
                                                                    </div>

                                                                    <div class="modal fade" id="stripeSecretPasswordModal" tabindex="-1" role="dialog" aria-labelledby="stripeSecretPasswordModalLabel" aria-hidden="true">
                                                                        <div class="modal-dialog" role="document">
                                                                            <div class="modal-content">
                                                                                <div class="modal-header">
                                                                                    <h5 class="modal-title" id="stripeSecretPasswordModalLabel">Verify Password</h5>
                                                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                                        <span aria-hidden="true">&times;</span>
                                                                                    </button>
                                                                                </div>
                                                                                <div class="modal-body">
                                                                                    <p class="mb-2">Please verify your password to reveal the Stripe secret value.</p>
                                                                                    <input
                                                                                        type="password"
                                                                                        class="form-control"
                                                                                        id="stripe_secret_verify_password"
                                                                                        placeholder="Enter your password"
                                                                                        autocomplete="current-password">
                                                                                    <small class="text-danger d-none mt-2" id="stripe_secret_verify_error"></small>
                                                                                </div>
                                                                                <div class="modal-footer">
                                                                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                                                    <button type="button" class="btn btn-primary" id="stripe_secret_verify_submit_btn">Verify</button>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="settings-pane {{ $activeSettingsTab === 'seo' ? '' : 'd-none' }}" id="settings-seo-tab" role="tabpanel" aria-labelledby="settings-seo-tab-trigger">
                                        <div class="box-bg">
                                            <div class="col-lg-12 p-0">
                                                <div class="row col-sm-12 col-lg-12 col-md-12">
                                                    <div class="col-12">
                                                        <div class="shop-settings-section mb-3">
                                                            <h6 class="shop-settings-section__title">SEO Settings</h6>
                                                            <div class="row">
                                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                                    <div class="form-group">
                                                                        <label for="seo_meta_title" class="form-label">Meta Title</label>
                                                                        <input
                                                                            type="text"
                                                                            class="form-control"
                                                                            id="seo_meta_title"
                                                                            name="seo_meta_title"
                                                                            value="{{ old('seo_meta_title', $seoMetaTitle) }}"
                                                                            placeholder="Enter SEO meta title">
                                                                        @error('seo_meta_title')<span class="error">{{ $message }}</span>@enderror
                                                                    </div>
                                                                </div>
                                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                                    <div class="form-group">
                                                                        <label for="seo_meta_keywords" class="form-label">Meta Keywords</label>
                                                                        <input
                                                                            type="text"
                                                                            class="form-control"
                                                                            id="seo_meta_keywords"
                                                                            name="seo_meta_keywords"
                                                                            value="{{ old('seo_meta_keywords', $seoMetaKeywords) }}"
                                                                            placeholder="keyword1, keyword2, keyword3">
                                                                        @error('seo_meta_keywords')<span class="error">{{ $message }}</span>@enderror
                                                                    </div>
                                                                </div>
                                                                <div class="col-12">
                                                                    <div class="form-group">
                                                                        <label for="seo_meta_description" class="form-label">Meta Description</label>
                                                                        <textarea
                                                                            class="form-control"
                                                                            id="seo_meta_description"
                                                                            name="seo_meta_description"
                                                                            rows="3"
                                                                            placeholder="Enter SEO meta description">{{ old('seo_meta_description', $seoMetaDescription) }}</textarea>
                                                                        @error('seo_meta_description')<span class="error">{{ $message }}</span>@enderror
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-12">
                                                        <div class="shop-settings-section mb-3">
                                                            <h6 class="shop-settings-section__title">SEO Images</h6>
                                                            <div class="row">
                                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                                    <div class="form-group mb-0">
                                                                        <label for="seo_favicon" class="form-label">
                                                                            <b>Favicon</b>&nbsp;<small>(JPG, PNG, JPEG, WEBP, SVG, ICO. Max 5 MB)</small>
                                                                        </label>
                                                                        <div class="img_box mb-2">
                                                                            <img
                                                                                id="seo_favicon_preview"
                                                                                src="{{ old('seo_favicon') ? $placeholderImageUrl : ($seoFaviconUrl ?: $placeholderImageUrl) }}"
                                                                                data-placeholder-image="{{ $placeholderImageUrl }}"
                                                                                onerror="this.onerror=null;this.src=this.dataset.placeholderImage || '{{ $placeholderImageUrl }}';"
                                                                                alt="SEO favicon preview"
                                                                                style="height:100px">
                                                                        </div>
                                                                        <input
                                                                            type="file"
                                                                            class="file_bor_none mt-1"
                                                                            id="seo_favicon"
                                                                            name="seo_favicon"
                                                                            accept=".ico,.png,.jpg,.jpeg,.webp,.svg,image/*"
                                                                            onchange="previewImage('seo_favicon','seo_favicon_preview')">
                                                                        @error('seo_favicon')<div class="error">{{ $message }}</div>@enderror
                                                                    </div>
                                                                </div>

                                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                                    <div class="form-group mb-0">
                                                                        <label for="seo_og_image" class="form-label">
                                                                            <b>Open Graph Image</b>&nbsp;<small>(JPG, PNG, JPEG, WEBP, SVG. Max 10 MB)</small>
                                                                        </label>
                                                                        <div class="img_box mb-2">
                                                                            <img
                                                                                id="seo_og_image_preview"
                                                                                src="{{ old('seo_og_image') ? $placeholderImageUrl : ($seoOgImageUrl ?: $placeholderImageUrl) }}"
                                                                                data-placeholder-image="{{ $placeholderImageUrl }}"
                                                                                onerror="this.onerror=null;this.src=this.dataset.placeholderImage || '{{ $placeholderImageUrl }}';"
                                                                                alt="SEO Open Graph preview"
                                                                                style="height:100px">
                                                                        </div>
                                                                        <input
                                                                            type="file"
                                                                            class="file_bor_none mt-1"
                                                                            id="seo_og_image"
                                                                            name="seo_og_image"
                                                                            accept=".png,.jpg,.jpeg,.webp,.svg,image/*"
                                                                            onchange="previewImage('seo_og_image','seo_og_image_preview')">
                                                                        @error('seo_og_image')<div class="error">{{ $message }}</div>@enderror
                                                                    </div>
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
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('page-styles')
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

        .shop-setting-toggle-card {
            min-height: 116px;
            border: 1px solid #dbe3ee;
            border-radius: 10px;
            background: #ffffff;
            padding: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .shop-setting-switch {
            position: relative;
            display: inline-block;
            width: 58px;
            height: 32px;
            flex-shrink: 0;
        }

        .shop-setting-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .shop-setting-switch__slider {
            position: absolute;
            cursor: pointer;
            inset: 0;
            background-color: #cbd5e1;
            border-radius: 999px;
            transition: background-color 0.2s ease;
        }

        .shop-setting-switch__slider::before {
            content: "";
            position: absolute;
            width: 24px;
            height: 24px;
            left: 4px;
            top: 4px;
            background-color: #ffffff;
            border-radius: 50%;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.24);
            transition: transform 0.2s ease;
        }

        .shop-setting-switch input:checked + .shop-setting-switch__slider {
            background-color: #16a34a;
        }

        .shop-setting-switch input:checked + .shop-setting-switch__slider::before {
            transform: translateX(26px);
        }

        .settings-tabs {
            display: inline-flex;
            border-bottom: 0;
            gap: 6px;
        }

        .settings-tab-btn {
            border: 1px solid #d1d5db !important;
            border-radius: 8px;
            background: #e5e7eb;
            color: #475569;
            font-weight: 600;
            font-size: 0.9rem;
            padding: 8px 14px;
            line-height: 1;
            transition: all 0.2s ease;
            cursor: pointer;
            margin-bottom: 0 !important;
        }

        .settings-tab-btn.is-active {
            background: #ffffff;
            color: #0f172a;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.16);
        }

        .settings-tab-btn.active {
            background: #ffffff !important;
            color: #0f172a !important;
            border-color: #cbd5e1 !important;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.16);
        }

        .settings-pane {
            display: block;
        }

        .settings-pane.d-none {
            display: none !important;
        }

        .settings-tab-content {
            display: block;
            width: 100%;
        }
    </style>
@endpush

@section('scripts')
    <script>
        function previewImage(inputId, imgId) {
            const input = document.getElementById(inputId);
            const preview = document.getElementById(imgId);
            if (!input || !preview) {
                return;
            }

            const file = input.files[0];
            const reader = new FileReader();
            const fallbackImage = preview.dataset.placeholderImage || '';

            reader.onload = function (e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            };

            reader.onerror = function () {
                if (fallbackImage) {
                    preview.src = fallbackImage;
                    preview.style.display = 'block';
                }
            };

            if (file) {
                reader.readAsDataURL(file);
                return;
            }

            if (fallbackImage) {
                preview.src = fallbackImage;
                preview.style.display = 'block';
            }
        }

        const accentColorInput = document.getElementById('accent_color');
        const accentColorText = document.getElementById('accent_color_text');
        const accentColorDefaultBtn = document.getElementById('accent_color_default_btn');
        const defaultAccentColor = @json($defaultAccentColor);
        const buttonFontColorInput = document.getElementById('button_font_color');
        const buttonFontColorText = document.getElementById('button_font_color_text');
        const buttonFontColorDefaultBtn = document.getElementById('button_font_color_default_btn');
        const defaultButtonFontColor = @json($defaultButtonFontColor);
        const stripeBackgroundColorInput = document.getElementById('stripe_background_color');
        const stripeBackgroundColorText = document.getElementById('stripe_background_color_text');
        const stripeBackgroundColorDefaultBtn = document.getElementById('stripe_background_color_default_btn');
        const defaultStripeBackgroundColor = @json($defaultStripeBackgroundColor);
        const stripeButtonColorInput = document.getElementById('stripe_button_color');
        const stripeButtonColorText = document.getElementById('stripe_button_color_text');
        const stripeButtonColorDefaultBtn = document.getElementById('stripe_button_color_default_btn');
        const defaultStripeButtonColor = @json($accentColor);
        const settingsForm = document.querySelector('form[action="{{ $formAction }}"]');
        const settingsTabButtons = document.querySelectorAll('.settings-tabs .settings-tab-btn');
        const settingsGeneralPane = document.getElementById('settings-general-tab');
        const settingsSeoPane = document.getElementById('settings-seo-tab');
        const defaultSettingsPaneId = @json($activeSettingsTab === 'seo' ? 'settings-seo-tab' : 'settings-general-tab');
        const accentColorPattern = /^#[0-9A-F]{6}$/;

        function activateSettingsPane(targetPaneId) {
            const panes = [settingsGeneralPane, settingsSeoPane].filter(Boolean);
            if (panes.length === 0) {
                return;
            }

            settingsTabButtons.forEach((button) => {
                const paneTarget = button.getAttribute('data-pane-target') || '';
                const isActive = paneTarget === targetPaneId;
                button.classList.toggle('active', isActive);
                button.classList.toggle('is-active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            panes.forEach((pane) => {
                const isActive = pane.id === targetPaneId;
                pane.classList.toggle('d-none', !isActive);
            });
        }

        settingsTabButtons.forEach((button) => {
            button.addEventListener('click', function (event) {
                event.preventDefault();
                const targetPaneId = button.getAttribute('data-pane-target') || '';
                if (!targetPaneId) {
                    return;
                }

                activateSettingsPane(targetPaneId);
            });
        });

        activateSettingsPane(defaultSettingsPaneId);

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

        function initHexColorField(colorInput, colorTextInput, defaultButton, defaultValue) {
            if (!colorInput || !colorTextInput) {
                return;
            }

            colorInput.addEventListener('input', function () {
                colorTextInput.value = this.value.toUpperCase();
            });

            colorTextInput.addEventListener('input', function () {
                const normalized = normalizeAccentColor(this.value);
                if (normalized) {
                    colorInput.value = normalized;
                    colorTextInput.value = normalized;
                }
            });

            if (defaultButton) {
                defaultButton.addEventListener('click', function () {
                    colorInput.value = defaultValue;
                    colorTextInput.value = defaultValue;
                });
            }
        }

        initHexColorField(stripeBackgroundColorInput, stripeBackgroundColorText, stripeBackgroundColorDefaultBtn, defaultStripeBackgroundColor);
        initHexColorField(stripeButtonColorInput, stripeButtonColorText, stripeButtonColorDefaultBtn, defaultStripeButtonColor);
        initHexColorField(buttonFontColorInput, buttonFontColorText, buttonFontColorDefaultBtn, defaultButtonFontColor);

        const shopAccessTypeInput = document.getElementById('shop_access_type');
        const shopAccessPassWrap = document.getElementById('shop_access_pass_wrap');
        const shopAccessPassStatus = document.getElementById('shop_access_pass_status');
        const paymentModeStripeInput = document.getElementById('payment_mode_stripe');
        const paymentModeCheckboxes = document.querySelectorAll('.payment-mode-checkbox');
        const stripePaymentWrap = document.querySelector('.payment-stripe-wrap');
        const stripeSecretInput = document.getElementById('stripe_secret_key');
        const stripeSecretRevealBtn = document.getElementById('stripe_secret_reveal_btn');
        const stripeWebhookSecretInput = document.getElementById('stripe_webhook_secret');
        const stripeWebhookSecretRevealBtn = document.getElementById('stripe_webhook_secret_reveal_btn');
        const stripeSecretVerifyPasswordInput = document.getElementById('stripe_secret_verify_password');
        const stripeSecretVerifyError = document.getElementById('stripe_secret_verify_error');
        const stripeSecretVerifySubmitBtn = document.getElementById('stripe_secret_verify_submit_btn');
        const csrfMetaToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const csrfFormToken = settingsForm?.querySelector('input[name="_token"]')?.value || '';
        const csrfToken = csrfMetaToken || csrfFormToken;
        let activeRevealInput = null;
        let activeRevealButton = null;
        let activeRevealEmptyMessage = 'Stripe secret value is not configured.';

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

        function setVerifyError(message) {
            if (!stripeSecretVerifyError) {
                return;
            }

            stripeSecretVerifyError.textContent = message;
            stripeSecretVerifyError.classList.toggle('d-none', message.trim() === '');
        }

        function bindRevealButton(button, input, emptyMessage) {
            if (!button || !input) {
                return;
            }

            button.addEventListener('click', function () {
                const isCurrentlyVisible = input.type === 'text' && input.dataset.revealed === '1';
                if (isCurrentlyVisible) {
                    input.type = 'password';
                    input.dataset.revealed = '0';
                    button.innerHTML = '<i class="fas fa-eye"></i>';
                    return;
                }

                activeRevealInput = input;
                activeRevealButton = button;
                activeRevealEmptyMessage = emptyMessage;

                if (stripeSecretVerifyPasswordInput) {
                    stripeSecretVerifyPasswordInput.value = '';
                }
                setVerifyError('');
                $('#stripeSecretPasswordModal').modal('show');
            });
        }

        bindRevealButton(stripeSecretRevealBtn, stripeSecretInput, 'Stripe secret key is not configured.');
        bindRevealButton(stripeWebhookSecretRevealBtn, stripeWebhookSecretInput, 'Stripe webhook secret is not configured.');

        if (stripeSecretVerifySubmitBtn) {
            stripeSecretVerifySubmitBtn.addEventListener('click', async function () {
                const revealUrl = activeRevealButton?.getAttribute('data-reveal-url') || '';
                const password = stripeSecretVerifyPasswordInput?.value || '';

                if (!revealUrl) {
                    setVerifyError('Missing reveal URL.');
                    return;
                }
                if (!activeRevealInput || !activeRevealButton) {
                    setVerifyError('Please select which secret you want to reveal.');
                    return;
                }

                if (password.trim() === '') {
                    setVerifyError('Please enter your password.');
                    return;
                }

                if (!csrfToken) {
                    setVerifyError('Missing CSRF token. Please refresh page and try again.');
                    return;
                }

                stripeSecretVerifySubmitBtn.disabled = true;
                const originalLabel = stripeSecretVerifySubmitBtn.textContent;
                stripeSecretVerifySubmitBtn.textContent = 'Verifying...';
                setVerifyError('');

                try {
                    const response = await fetch(revealUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({ password }),
                    });

                    const data = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        const message = typeof data?.message === 'string' && data.message.trim() !== ''
                            ? data.message
                            : 'Password verification failed.';
                        setVerifyError(message);
                        return;
                    }

                    const secretKey = typeof data?.secret_key === 'string' ? data.secret_key.trim() : '';
                    if (!secretKey) {
                        setVerifyError(activeRevealEmptyMessage);
                        return;
                    }

                    activeRevealInput.value = secretKey;
                    activeRevealInput.type = 'text';
                    activeRevealInput.dataset.revealed = '1';
                    activeRevealButton.innerHTML = '<i class="fas fa-eye-slash"></i>';
                    $('#stripeSecretPasswordModal').modal('hide');
                } catch (error) {
                    setVerifyError('Unable to verify password right now. Please try again.');
                } finally {
                    stripeSecretVerifySubmitBtn.disabled = false;
                    stripeSecretVerifySubmitBtn.textContent = originalLabel;
                }
            });
        }

        if (settingsForm) {
            settingsForm.addEventListener('submit', function (event) {
                const hasAnyPaymentModeSelected = Array.from(paymentModeCheckboxes).some((checkbox) => checkbox.checked);
                if (!hasAnyPaymentModeSelected) {
                    event.preventDefault();
                    alert('Please select at least one payment mode.');
                    return;
                }

                const stripeBgNormalized = normalizeAccentColor(stripeBackgroundColorText ? stripeBackgroundColorText.value : '');
                if (stripeBackgroundColorInput && stripeBackgroundColorText && !stripeBgNormalized) {
                    event.preventDefault();
                    alert('Please enter a valid Stripe background color in HEX format, for example: #FFFFFF');
                    stripeBackgroundColorText.focus();
                    return;
                }

                if (stripeBackgroundColorInput && stripeBackgroundColorText && stripeBgNormalized) {
                    stripeBackgroundColorInput.value = stripeBgNormalized;
                    stripeBackgroundColorText.value = stripeBgNormalized;
                }

                const stripeButtonNormalized = normalizeAccentColor(stripeButtonColorText ? stripeButtonColorText.value : '');
                if (stripeButtonColorInput && stripeButtonColorText && !stripeButtonNormalized) {
                    event.preventDefault();
                    alert('Please enter a valid Stripe button color in HEX format, for example: #FFC61A');
                    stripeButtonColorText.focus();
                    return;
                }

                if (stripeButtonColorInput && stripeButtonColorText && stripeButtonNormalized) {
                    stripeButtonColorInput.value = stripeButtonNormalized;
                    stripeButtonColorText.value = stripeButtonNormalized;
                }

                const buttonFontNormalized = normalizeAccentColor(buttonFontColorText ? buttonFontColorText.value : '');
                if (buttonFontColorInput && buttonFontColorText && !buttonFontNormalized) {
                    event.preventDefault();
                    alert('Please enter a valid font color in HEX format, for example: #000000');
                    buttonFontColorText.focus();
                    return;
                }

                if (buttonFontColorInput && buttonFontColorText && buttonFontNormalized) {
                    buttonFontColorInput.value = buttonFontNormalized;
                    buttonFontColorText.value = buttonFontNormalized;
                }
            });
        }

    </script>
@endsection

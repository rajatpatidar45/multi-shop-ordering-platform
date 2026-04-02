@extends('admin.layout.app')
@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/mail.css') }}">
@php
use App\Models\Prize;
use App\Utils\Constants;
$placeholders = Constants::PLACEHOLDERS;
@endphp
@if(empty($shops) || count($shops) == 0)
 <div class="alert mb-0 mx-2 p-0">
    <span class="alert-danger form-control text-center">
        Before adding prizes, please select a shop in the event.
    </span>
</div>
@endif
<section class="section">
   <div class="row justify-content-around">
        <div class="col-lg-11 col-md-11 col-sm-11">
            <div class="card">
                <form  id="editPrizeForm" action="{{ route('prize.store', ['campaign' => request()->campaign->slug]) }}" method="post"
                    enctype="multipart/form-data">
                        @csrf
                        <div class="card-header">
                            <h5 class="card-title">Add Prize</h5>
                            <div class="row">
                                <div class="col-sm-12 col-md-12 col-lg-12 text-center mb-3" id="activeSwitch">
                                    <div class="row d-flex justify-content-end">
                                        <div class="form-group d-flex justify-content-center align-items-center">
                                            <label class="mb-0 mr-2" for="customSwitch3">Active</label>
                                            <div class="custom-control custom-switch">
                                                <input type="hidden" name="is_active" value="0">
                                                <input type="checkbox" class="custom-control-input" id="customSwitch3" name="is_active" value="1"
                                                {{ old('is_active') == '1' ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="customSwitch3"></label>
                                            </div>
                                        </div>
                                        <div class="form-group justify-content-center align-items-center ml-2" id="stickySwitch">
                                            <div class="d-flex">
                                                <label class="mb-0 mr-2" for="customSwitch3">Sticky Prize</label>
                                                <div class="custom-control custom-switch">
                                                    <input type="hidden" name="is_sticky_prize" value="0">
                                                    <input type="checkbox"
                                                    class="custom-control-input"
                                                    id="customSwitch4" name="is_sticky_prize"
                                                    value="1"
                                                    {{ old('is_sticky_prize') == '1' ? 'checked' : '' }}>
                                                    <label class="custom-control-label"
                                                        for="customSwitch4"></label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-lg-6 col-md-6">
                                <div class=" box-bg">
                                    <div class="bg_color row">
                                        <div class="col-lg-6 p-0">
                                            <div class="col-sm-12 col-md-12 col-lg-12">
                                                <div class="form-group">
                                                    <label for="title" class="form-label">Short label <span class="text-muted" style="font-size:90%;">(max 12 characters)</span></label>
                                                    <input type="text" class="form-control" id="title" name="short_label"
                                                        placeholder="Enter short label" value="{{ old('short_label') }}" maxlength="12">
                                                    @error('short_label')
                                                    <span class="error">{{ $message }}</span>
                                                    @enderror
                                                </div>
                                            </div>
                                            <div class="col-sm-12 col-md-12 col-lg-12">
                                                <div class="form-group">
                                                    <label for="subTitle" class="form-label">Title</label>
                                                    <input type="text" class="form-control" id="subTitle"
                                                        name="title" placeholder="Enter title"
                                                        value="{{ old('title') }}">
                                                    @error('title')
                                                    <span class="error">{{ $message }}</span>
                                                    @enderror
                                                </div>
                                            </div>
                                            
                                            <div  class="col-sm-12 col-md-12 col-lg-12" id="price_field">
                                                <div class="form-group" >
                                                    <label for="inputPrice" class="form-label">Cost</label>
                                                    <input type="text" class="form-control"
                                                        id="inputPrice"  name="cost"
                                                        placeholder="Enter Cost" value="{{ old('cost') }}">
                                                    @error('cost')
                                                    <span class="error">{{ $message }}</span>
                                                    @enderror
                                                </div>
                                            </div>

                                            <div class="col-sm-12 col-md-12 col-lg-12" id="totalQuantityField" style="display: none;">
                                                <div class="form-group" id="quantityfield">
                                                    <label for="inputQuantity" class="form-label">Total Quantity</label>
                                                    <input type="number" class="form-control" id="inputTotalQuantity"
                                                        min="0" name="quantity" placeholder="Enter quantity"
                                                        value="{{ old('quantity') }}">
                                                    @error('quantity')
                                                    <span class="error">{{ $message }}</span>
                                                    @enderror
                                                </div>
                                            </div>
                                            <div class="col-sm-12 col-md-12 col-lg-12">
                                                <div>
                                                    <label class="form-label font-weight-bold mb-4">Layout Type</label>
                                                    <div class="d-flex flex-wrap gap-3">
                                                        @foreach(['white_layout' => 'White Layout', 'gold_layout' => 'Gold Layout'] as $value => $label)
                                                            <div class="custom-control custom-radio mr-4 mb-3">
                                                                <input class="custom-control-input" type="radio" name="layout_type" id="layout{{ ucfirst($value) }}" value="{{ $value }}"
                                                                    {{ old('layout_type', 'white_layout') == $value ? 'checked' : '' }}>
                                                                <label class="custom-control-label" for="layout{{ ucfirst($value) }}">
                                                                    <span class="badge badge-{{ $value == 'white_layout' ? 'light text-dark border' : 'warning text-dark border' }} px-3 py-2">{{ $label }}</span>
                                                                </label>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-lg-6 p-0">
                                            <div class="col-sm-12 col-md-12 col-lg-12">
                                                <div class="form-group">
                                                    <label for="exampleSelectBorder">Select Prize Type</label>
                                                    <select class="custom-select form-control prize_type" id="exampleSelectBorder"
                                                        name="type" style="width:100%;">
                                                        <option value="">Choose Prize</option>
                                                        <option value="{{ PRIZE::STANDARD_PRIZE }}" {{ old('type') ==  PRIZE::STANDARD_PRIZE ? 'selected': ''}}>Standard</option>
                                                        <option value="{{ PRIZE::PREMIUM_PRIZE }}" {{ old('type') ==  PRIZE::PREMIUM_PRIZE ? 'selected': ''}}>Premium</option>
                                                        <option value="{{ PRIZE::SPECIAL_PRIZE }}" {{ old('type') ==  PRIZE::SPECIAL_PRIZE ? 'selected': ''}}>Special</option>
                                                        <option value="{{ PRIZE::CONSOLATION_PRIZE }}" {{ old('type') ==  PRIZE::CONSOLATION_PRIZE ? 'selected': ''}}>Consolation prize</option>
                                                    </select>
                                                    @error('type')
                                                    <span class="error">{{ $message }}</span>
                                                    @enderror
                                                </div>
                                            </div>

                                            {{-- for  premium --}}
                                            <div class="col-sm-12 col-md-12 col-lg-12" id="store_scope" style="display: none;">
                                                <div class="form-group">
                                                    <label for="exampleSelectBorder1">Select Distribution Scope</label>
                                                    <select class="custom-select form-control" id="exampleSelectBorder1"
                                                        name="store_scope_premium" style="width:100%;">
                                                        <option value="">Choose Prize</option>
                                                        <option value="{{ PRIZE::STORE_SCOPE_PREMIUM_PER_STORE }}" {{ old('store_scope_premium') ==  PRIZE::STORE_SCOPE_PREMIUM_PER_STORE ? 'selected': ''}}>Per Store</option>
                                                        <option value="{{ PRIZE::STORE_SCOPE_PREMIUM_TOTAL_STORE }}" {{ old('store_scope_premium') ==  PRIZE::STORE_SCOPE_PREMIUM_TOTAL_STORE ? 'selected': ''}}>All Store</option>
                                                    </select>
                                                    @error('store_scope_premium')
                                                    <span class="error">{{ $message }}</span>
                                                    @enderror
                                                </div>
                                            </div>

                                            {{-- for  premium  --}}
                                            <div class="col-sm-12 col-md-12 col-lg-12" id="select_timing" style="display: none;">
                                                <div class="form-group">
                                                    <label for="exampleSelectBorder2">Select Distribution Timing</label>
                                                    <select class="custom-select form-control" id="exampleSelectBorder2"
                                                        name="timing" style="width:100%;">
                                                        <option value="">Choose Prize</option>
                                                        <option value="{{ PRIZE::TIMING_PER_DAY }}" {{ old('timing') ==  PRIZE::TIMING_PER_DAY ? 'selected': ''}}>Per Day</option>
                                                        <option value="{{ PRIZE::TIMING_PER_WEEK }}" {{ old('timing') ==  PRIZE::TIMING_PER_WEEK ? 'selected': ''}}>Per Week</option> 
                                                    </select>
                                                    @error('timing')
                                                    <span class="error">{{ $message }}</span>
                                                    @enderror
                                                </div>
                                            </div>

                                            {{-- for both premium and standrad --}}
                                            <div class="col-sm-12 col-md-12 col-lg-12" id="select_priority" style="display: none;">
                                                <div class="form-group">
                                                    <label for="exampleSelectBorder3">Select Priority</label>
                                                    <select class="custom-select form-control" id="exampleSelectBorder3"
                                                        name="priority" style="width:100%;">
                                                        <option value="">Choose Prize</option>
                                                        <option value="{{ PRIZE::PRIORITY_1 }}" {{ old('priority') ==  PRIZE::PRIORITY_1 ? 'selected': ''}}>{{ PRIZE::PRIORITY_1}}</option>
                                                        <option value="{{ PRIZE::PRIORITY_2 }}" {{ old('priority') ==  PRIZE::PRIORITY_2 ? 'selected': ''}}>{{ PRIZE::PRIORITY_2}}</option>
                                                        <option value="{{ PRIZE::PRIORITY_3 }}" {{ old('priority') ==  PRIZE::PRIORITY_3 ? 'selected': ''}}>{{ PRIZE::PRIORITY_3}}</option>
                                                    </select>
                                                    @error('priority')
                                                    <span class="error">{{ $message }}</span>
                                                    @enderror
                                                </div>
                                            </div>

                                            {{-- for special Prize Distribution Factor --}}
                                            <div  class="col-sm-12 col-md-12 col-lg-12" id="prize_distribution_factor" style="display: none;">
                                                <div class="form-group" >
                                                    <label for="prize_distribution_factor_fields" class="form-label">Prize Distribution Factor</label>
                                                    <input type="number" class="form-control"
                                                        id="prize_distribution_factor_fields"  name="prize_distribution_factor"
                                                        placeholder="Enter distribution factor" value="{{ old('prize_distribution_factor') }}" min=1 step="any">
                                                    @error('prize_distribution_factor')
                                                    <span class="error">{{ $message }}</span>
                                                    @enderror
                                                </div>
                                            </div>

                                            <div class="col-sm-12 col-md-12 col-lg-12" id="special_prize_subcampaign" style="display: none;">
                                                <div class="form-group">
                                                    <label for="exampleSelectBorder">Select Base</label>
                                                    <select class="custom-select form-control" id="exampleSelectBorder"
                                                        name="base_id" style="width:100%;">
                                                        <option value="">Choose Base</option>
                                                        @if ($sub_campaigns->count() > 0)
                                                            @foreach ($sub_campaigns as $value)
                                                                @if ($value->id  != $active_sub_campaign_id)
                                                                    <option value="{{ $value->id }}">{{ $value->title }}</option>
                                                                @endif
                                                            @endforeach
                                                        @else
                                                        <option value="">No Campaign Found</option>
                                                        @endif
                                                    </select>
                                                    @error('base_id')
                                                    <span class="error">{{ $message }}</span>
                                                    @enderror
                                                </div>
                                            </div>
                                            
                                            <div class="col-sm-12 col-md-12 col-lg-12" id="selectPremiumPrizeType" style="display: none;">
                                                <div class="form-group">
                                                    <label for="premiumPrizeType">Select Code Type</label>
                                                    <select class="custom-select form-control" id="premiumPrizeType"
                                                        name="premium_prize_type" style="width:100%;">
                                                        <option value="{{ Prize::PREMIUM_PRIZE_TYPE_UNIQUE_CODE }}" {{ (old('premium_prize_type') === null || old('premium_prize_type') == Prize::PREMIUM_PRIZE_TYPE_UNIQUE_CODE) ? 'selected' : '' }}>Unique Code</option>
                                                        <option value="{{ Prize::PREMIUM_PRIZE_TYPE_EAN_CODE }}" {{ old('premium_prize_type') == Prize::PREMIUM_PRIZE_TYPE_EAN_CODE ? 'selected' : '' }}>EAN Code</option>
                                                    </select>
                                                    @error('premium_prize_type')
                                                    <span class="error">{{ $message }}</span>
                                                    @enderror
                                                </div>
                                            </div>

                                            <div  class="col-sm-12 col-md-12 col-lg-12" id="prize_expiry_days" style="display: none;">
                                                <div class="form-group" >
                                                    <label for="prize-expiry-input" class="form-label">Expiry Period(In Days)</label>
                                                    <input type="number" class="form-control"
                                                        id="prize-expiry-input"  name="expiry_period"
                                                        placeholder="Enter prize expiry in days" value="{{ old('expiry_period') }}" min=0>
                                                    @error('expiry_period')
                                                    <span class="error">{{ $message }}</span>
                                                    @enderror
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </div>
                            {{-- ------- Right DIV -------- --}}
                            <div class="col-lg-6 col-md-6">
                                <div class="row box-bg ">
                                    <div class="bg_color width100">
                                        <div class="col-lg-12">
                                            <div class="row">
                                                <div class="col-sm-12 col-md-6 col-lg-6" id="prizeImage">
                                                    <label for="inputNamedImage"
                                                        class="form-label"><b>Image</b>&nbsp;<small>(Accepts
                                                    JPG,PNG,JPEG Format. Max file size 20 MB.)</small></label>
                                                    <div class="img_box">
                                                        <img id="imagePreview_thumb"
                                                        src="/assets/images/image_placeholder.png" alt=""
                                                        style="height: 100px;" class="img-fluid"
                                                        style="display:block">
                                                    </div>
                                                    <div class="form-group" id="image">
                                                        <input type="file" class=" file_bor_none mt-1"
                                                        id="inputNamedImage" name="image" accept="image/*"
                                                        onchange="previewImage('inputNamedImage','imagePreview_thumb')">
                                                    </div>
                                                    @error('image')
                                                       <span class="error">{{ $message }}</span>
                                                    @enderror
                                                </div>
                                                <div class="col-sm-12 col-md-6 col-lg-6" id="eanCode">
                                                    <div class="form-group">
                                                            <label for="inputeanCode">Ean code</label>
                                                        
                                                            <input type="text" class="form-control" id="inputeanCode" name="ean_code"
                                                                placeholder="Enter EAN code" value="{{ old('ean_code') }}">
                                                                 <div class="img_box mt-2" id="eanBarcodePreview">
                                                                    {{-- Barcode preview will be loaded here --}}
                                                                    @if(old('ean_code'))
                                                                        {!! DNS1D::getBarcodeSVG(old('ean_code'), 'EAN13', 2, 60) !!}
                                                                    @endif
                                                                </div>
                                                            <button type="button" class="btn btn-secondary d-block mx-auto" id="previewEanBtn">Preview</button>
                                                        
                                                        @error('ean_code')
                                                            <span class="error">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                   
                                                </div>    
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="box-bg width100" >
                                <div class="col-lg-12">
                                    <div class="bg_color row">
                                        <div class="col-sm-12 col-md-12 col-lg-12" id="shopSelection">
                                            <div class="form-group">
                                                <label class="form-label">Selected Shop</label>
                                                {{-- <div class="form-check mb-2">
                                                    <input class="form-check-input" type="checkbox" id="toggleAllSubShops">
                                                    <label class="form-check-label" for="toggleAllSubShops">Select All</label>
                                                </div> --}}
                                                {{-- <div class="row"> --}}
                                                    {{-- @foreach ($shops as $shop) --}}
                                                            {{-- <div class="col-12"> --}}
                                                                <div class="form-check">
                                                                    <input 
                                                                        class="form-check-input shop-required select-shop" 
                                                                        type="checkbox" 
                                                                        name="shop_ids[]" 
                                                                        id="shop{{ $shops[0]['id'] }}" 
                                                                        value="{{ $shops[0]['id']}}"
                                                                        {{ 'checked' }}
                                                                    >
                                                                    <label class="form-check-label" for="shop{{ $shops[0]['id'] }}">
                                                                        {{ $shops[0]['name'] }}
                                                                    </label>
                                                                </div>
                                                            {{-- </div> --}}
                                                    {{-- @endforeach --}}
                                                {{-- </div> --}}
                                                @error('shop_ids')
                                                    <span class="error">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>                        
                                        <div class="row">
                                            <div class="col-lg-6" id="categorySelection">
                                                <div class="bg_color p-3">
                                                    <div class="form-group">
                                                        <label class="form-label">Select Category <span id="categorySelectedCount" class="text-primary">(0 selected)</span></label>
                                                        <div class="form-check mb-2">
                                                            <input class="form-check-input" type="checkbox" id="toggleAllCategory">
                                                            <label class="form-check-label" for="toggleAllCategory">Select All</label>
                                                        </div>
                                                        <div class="row">
                                                            @foreach ($categories as $category)
                                                                <div class="col-12">
                                                                    <div class="form-check">
                                                                        <input 
                                                                            class="form-check-input category-required select-category" 
                                                                            type="checkbox" 
                                                                            name="category_ids[]" 
                                                                            id="category{{ $category->id }}" 
                                                                            value="{{ $category->id }}"
                                                                            {{ (is_array(old('category_ids')) && in_array($category->id, old('category_ids'))) ? 'checked' : '' }}
                                                                           
                                                                        >
                                                                        <label class="form-check-label" for="category{{ $category->id }}"
                                                                            @if($category->is_active == 0)
                                                                                style="color: #aaa;"
                                                                            @endif
                                                                        >
                                                                            {{ $category->name }}
                                                                        </label>
                                                                    </div>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                        @error('category_ids')
                                                        <span class="error">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-lg-6">
                                                <div class="bg_color p-3">
                                                    <div class="form-group">
                                                        <label class="form-label">
                                                        Select Campaign
                                                        <span id="selectedSubCampaignCount" class="text-primary">(0
                                                        selected)</span>
                                                        </label>
                                                        <!-- Toggle checkbox -->
                                                        <div class="form-check mb-2">
                                                            <input class="form-check-input" type="checkbox"
                                                            id="toggleAllSubCampaigns">
                                                            <label class="form-check-label" for="toggleAllSubCampaigns">Select
                                                            All</label>
                                                        </div>
                                                        <div class="row">
                                                            @foreach ($sub_campaigns as $value)
                                                            <div class="col-12">
                                                            <div class="form-check">
                                                                <input class="form-check-input select-sub-campaign"
                                                                type="checkbox" name="sub_campaign_id[]"
                                                                id="subCampaign{{ $value->id }}"
                                                                value="{{ $value->id }}"
                                                                {{ is_array(old('sub_campaign_id')) && in_array($value->id, old('sub_campaign_id')) ? 'checked' : '' }}>
                                                                <label class="form-check-label"
                                                                    for="subCampaign{{ $value->id }}">
                                                                {{ $value->title }}
                                                                </label>
                                                            </div>
                                                            </div>
                                                            @endforeach
                                                        </div>
                                                        @error('sub_campaign_id')
                                                        <span class="error">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                                <div class="col-sm-12 col-md-6 col-lg-6">
                                    <div class="bg_color">
                                        <div class=" box-bg">
                                            <div class="row">
                                                <div class="col-sm-12 col-md-12 col-lg-12" id="mailDesc">
                                                    <div class="form-group" id="mail_desc">
                                                        <label for="mailDescription" class="form-label">Mail
                                                        Description</label>
                                                        <textarea id="mailDescription" name="mail_desc" class="form-control" rows="4"
                                                        placeholder="Enter the mail description here...">{{ old('mail_desc') }}</textarea>
                                                        @error('mail_desc')
                                                        <div class="error">{{ $message }}</div>
                                                        @enderror
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                 <div class="col-sm-12 col-md-6 col-lg-6">
                                    <div class="bg_color">
                                        <div class=" box-bg">
                                            <div class="row">
                                                <div class="col-sm-12 col-md-12 col-lg-12" id="mailDesc">
                                                    <div class="form-group" id="mail_desc">
                                                           <label for="prize_claim_instructions" class="form-label">Prize Claim Instructions</label>
                                                        <textarea id="prize_claim_instructions" name="prize_claim_instructions" class="form-control" rows="4"
                                                        placeholder="Enter the mail description here...">{{ old('prize_claim_instructions') }}</textarea>
                                                        @error('prize_claim_instructions')
                                                        <div class="error">{{ $message }}</div>
                                                        @enderror
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <!-- Button Section Card -->
                                <div class="col-sm-12 col-md-12 col-lg-12 h-100">
                                    <div class="bg_color box-bg p-4 d-flex align-items-center justify-content-center ">
                                        <a href="{{ route('prize.index', ['campaign' => request()->campaign->slug]) }}"
                                            class="btn btn-secondary btn_submit mb-1 mt-1">Go Back</a>
                                        <button type="submit" class="btn btn-primary btn_submit theme-color mx-2 mb-1 mt-1">Submit</button>
                                    </div>
                                </div>
                            </div>
                    </div>
                </form>
            </div>
        </div>
   </div>
</section>
@endsection
@section('scripts')
<script src="{{asset('assets/admin/js/summernote-bs4.min.js')}}"></script>
<script src="{{ asset('assets/admin/js/summernoteeditor.js?v=1.0.0') }}"></script>
<script>
 function toggleSubCampaignInputs(prizeType) {
        var $inputs = $('.select-sub-campaign');
        
        // Reset all inputs
        $inputs.prop('checked', false).prop('disabled', false);

        if (prizeType === '{{ PRIZE::CONSOLATION_PRIZE }}') {
            $inputs.attr('type', 'radio').attr('name', 'sub_campaign_id');
            $('#toggleAllSubCampaigns').prop('disabled', true); // disable "select all"
        } else {
            $inputs.attr('type', 'checkbox').attr('name', 'sub_campaign_id[]');
            $('#toggleAllSubCampaigns').prop('disabled', false); // enable "select all"
        }
    }

        // Initialize on page load
        var initialType = $('.prize_type').val();
        toggleSubCampaignInputs(initialType);

        // Change sub-campaign inputs on prize type change
        $('.prize_type').on('change', function() {
            var selectedType = $(this).val();
            toggleSubCampaignInputs(selectedType);
            $('#toggleAllSubCampaigns').prop('checked', false); // uncheck "select all"
        });

        // Handle "Select All" checkbox
        $('#toggleAllSubCampaigns').on('change', function() {
            var checked = $(this).is(':checked');
            $('.select-sub-campaign').prop('checked', checked);
        });


        document.addEventListener('DOMContentLoaded', function() {
        const typeSelect = document.getElementById('exampleSelectBorder');
        const categoryCheckboxes = document.querySelectorAll('.select-category');
        const toggleAllCategory = document.getElementById('toggleAllCategory');
        const categorySelectedCount = document.getElementById('categorySelectedCount');

        function updateCategoryCount() {
            const checkedCount = Array.from(categoryCheckboxes).filter(cb => cb.checked).length;
            categorySelectedCount.textContent = `(${checkedCount} selected)`;

            if (toggleAllCategory) {
                if (typeSelect.value === "{{ PRIZE::SPECIAL_PRIZE }}") {
                    toggleAllCategory.checked = true;
                    toggleAllCategory.disabled = true;
                } else {
                    const enabledCheckboxes = Array.from(categoryCheckboxes).filter(cb => !cb.disabled);
                    const enabledCheckedCount = enabledCheckboxes.filter(cb => cb.checked).length;
                    toggleAllCategory.checked = enabledCheckboxes.length > 0 && enabledCheckedCount === enabledCheckboxes.length;
                    toggleAllCategory.disabled = false;
                }
            }
        }

        function setCategories() {
            if (typeSelect.value === "{{ PRIZE::SPECIAL_PRIZE }}") {
                categoryCheckboxes.forEach(function (checkbox) {
                    checkbox.checked = true;
                    checkbox.disabled = true;
                });
                if (toggleAllCategory) {
                    toggleAllCategory.checked = true;
                    toggleAllCategory.disabled = true;
                }
            } else {
                categoryCheckboxes.forEach(function (checkbox) {
                    checkbox.checked = false;   // Uncheck all when not special
                    checkbox.disabled = false;
                });
                if (toggleAllCategory) {
                    toggleAllCategory.checked = false;
                    toggleAllCategory.disabled = false;
                }
            }
            updateCategoryCount();
        }

        // Initial state
        setCategories();

        // Update on prize type change
        typeSelect.addEventListener('change', setCategories);
        typeSelect.addEventListener('click', setCategories);

        // Update count on manual change (if not special)
        categoryCheckboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                if (typeSelect.value !== "{{ PRIZE::SPECIAL_PRIZE }}") {
                    updateCategoryCount();
                }
            });
        });

        // "Select All" logic for categories
        if (toggleAllCategory) {
            toggleAllCategory.addEventListener('change', function() {
                if (!toggleAllCategory.disabled) {
                    const checked = this.checked;
                    categoryCheckboxes.forEach(cb => {
                        if (!cb.disabled) cb.checked = checked;
                    });
                    updateCategoryCount();
                }
            });
        }
    });
    const placeholders =  {!! json_encode(Constants::PLACEHOLDERS) !!};
    const summernoteOptions = {
            height: 150,
            fontNames: ['Arial', 'Arial Black', 'Comic Sans MS', 'Courier New', 'Times New Roman', 'Roboto', 'JumboIntroHead-Bold', 'JumboIntroHead-Regular','JumboIntroHead-Heavy'],
            fontNamesIgnoreCheck: ['Arial', 'Arial Black', 'JumboIntroHead-Bold', 'JumboIntroHead-Regular','JumboIntroHead-Heavy'],
        };
                const campaignData = {
                prize_instruction_ean_code_prizes: @json($campaigns->prize_instruction_ean_code_prizes),
                prize_instruction_unique_code_prizes: @json($campaigns->prize_instruction_unique_code_prizes)
            };

            const PRIZE_TYPE_STANDARD = "{{ PRIZE::STANDARD_PRIZE }}";
            const PRIZE_TYPE_PREMIUM = "{{ PRIZE::PREMIUM_PRIZE }}";
            const PREMIUM_TYPE_EAN = "{{ Prize::PREMIUM_PRIZE_TYPE_EAN_CODE }}";

            // ---------------- STATE ----------------
            let currentDefaultText = '';
            let isUsingDefault = false;

            // ---------------- HELPERS ----------------
            function getDefaultPrizeText(prizeType, premiumType) {
                const useEanCode = 
                    prizeType === PRIZE_TYPE_STANDARD || 
                    (prizeType === PRIZE_TYPE_PREMIUM && premiumType === PREMIUM_TYPE_EAN);

                return useEanCode
                    ? campaignData.prize_instruction_ean_code_prizes || ''
                    : campaignData.prize_instruction_unique_code_prizes || '';
            }

            function setEditorContent(html, color, usingDefault) {
                $('#prize_claim_instructions').summernote('code', html);
                $('#prize_claim_instructions').next('.note-editor')
                    .find('.note-editable').css('color', color);
                isUsingDefault = usingDefault;
            }
            $('#prize_claim_instructions').summernote({
                ...summernoteOptions,
               toolbar: [
                    ...$.summernote.options.toolbar,
                    ['reload', ['reloadDefault']],
                    ['custom', ['pastePlainTextButton']]
                ],
                buttons: {
                    reloadDefault: function () {
                        let ui = $.summernote.ui;
                        return ui.button({
                            contents: '<i class="note-icon-refresh"></i> Reload Default',
                            tooltip: false,
                            click: function () {
                                const prizeType = $('#exampleSelectBorder').val();
                                if(!prizeType){
                                    Swal.fire({
                                        icon: 'warning',
                                        title: 'Prize Type Required',
                                        text: 'Please select prize type first.'
                                    });
                                    return;
                                }
                                const premiumType = $('#premiumPrizeType').val();
                                const defaultText = getDefaultPrizeText(prizeType, premiumType);
                                currentDefaultText = $('<div>').html(defaultText).text().trim();
                                setEditorContent(defaultText, '#aaa', true);
                            }
                        }).render();
                    },
                    // copyPlainText: function () {
                    //     let ui = $.summernote.ui;
                    //     return ui.button({
                    //         contents: '<i class="fa fa-copy"></i> Copy Plain Text',
                    //         tooltip: false,
                    //         click: function () {
                    //             const html = $('#prize_claim_instructions').summernote('code');
                    //             const plain = $('<div>').html(html).text();
                    //             // Copy to clipboard
                    //             if (navigator.clipboard) {
                    //                 navigator.clipboard.writeText(plain).then(function() {
                    //                     // Optionally show a message
                    //                     // Swal.fire('Copied!', 'Plain text copied to clipboard.', 'success');
                    //                 });
                    //             } else {
                    //                 // Fallback for older browsers
                    //                 const temp = document.createElement('textarea');
                    //                 temp.value = plain;
                    //                 document.body.appendChild(temp);
                    //                 temp.select();
                    //                 document.execCommand('copy');
                    //                 document.body.removeChild(temp);
                    //                 // Swal.fire('Copied!', 'Plain text copied to clipboard.', 'success');
                    //             }
                    //         }
                    //     }).render();
                    // }


                    
                    // --- NEW: Paste Plain Text button --- 
                    pastePlainTextButton: function (context) { 
                        const ui = $.summernote.ui; 
                        const button = ui.button({ 
                            contents: '<i class="fa fa-paste"></i> Paste Plain Text', 
                            click: async function () { 
                                try {
                                    let plainText = ''; 
                                    if (navigator.clipboard && navigator.clipboard.readText) {
                                        plainText = await navigator.clipboard.readText(); 
                                    } else { 
                                        alert('Your browser does not support clipboard paste via JS. Please use Ctrl+V.'); 
                                        return; 
                                    }
                                    // Ensure plain text (strip any stray HTML) 
                                    plainText = htmlToPlainText(plainText);

                                    // Restore saved range before inserting 
                                    context.invoke('editor.restoreRange'); 

                                    // Insert as plain text at cursor 
                                    context.invoke('editor.insertText', plainText); 

                                    // Save range again after insert 
                                    context.invoke('editor.saveRange'); 
                                } catch (err) { 
                                    console.error('Failed to paste: ', err); 
                                }
                            }
                        });
                        return button.render();
                    }
                }
            });
            renderPlaceholderDropdown('prize_claim_instructions');

                    // ---------------- LOAD LOGIC ----------------
            function loadPrizeInstructions() {
                const prizeType = $('#exampleSelectBorder').val();
                if (!prizeType) {
                    // Do not update the editor or show anything
                    return;
                }
                const premiumType = $('#premiumPrizeType').val();
                const defaultText = getDefaultPrizeText(prizeType, premiumType);
                currentDefaultText = $('<div>').html(defaultText).text().trim();

                // Only set if editor is empty or using default
                const currentHtml = $('#prize_claim_instructions').summernote('code');
                const currentPlain = $('<div>').html(currentHtml).text().trim();
                if (!currentPlain || isUsingDefault) {
                    setEditorContent(defaultText, '#aaa', true);
                }
            }

            // ---------------- EVENTS ----------------
            // Switch to black if they modify the default
            $('#prize_claim_instructions').on('summernote.change', function (we, contents) {
                const plainText = $('<div>').html(contents).text().trim();
                if (isUsingDefault && plainText && plainText !== currentDefaultText) {
                    $('#prize_claim_instructions').next('.note-editor')
                        .find('.note-editable').css('color', '#000');
                    isUsingDefault = false;
                }
            });

            // Reload defaults when prize type changes, only if empty
            $('.prize_type, #premiumPrizeType').on('change', loadPrizeInstructions);

            // Save handling
            $('form').on('submit', function () {
                const content = $('#prize_claim_instructions').summernote('code');
                const plainText = $('<div>').html(content).text().trim();

                if (isUsingDefault && plainText === currentDefaultText) {
                    $('#prize_claim_instructions').val(''); // Save as empty → backend can treat as default
                } else {
                    $('#prize_claim_instructions').val(content);
                }
            });

            // ---------------- INIT CALL ----------------
            loadPrizeInstructions();

        document.addEventListener('DOMContentLoaded', function() {
        $('.select2').select2();
        const premiumPrizeTypeSelect = document.getElementById('premiumPrizeType');
        const eanCodeField = document.getElementById('eanCode');
        function toggleEanCodeField() {
            if (premiumPrizeTypeSelect.value === '{{ Prize::PREMIUM_PRIZE_TYPE_EAN_CODE }}') {
                eanCodeField.style.display = 'block';
            } else {
                eanCodeField.style.display = 'none';
            }
        }
        premiumPrizeTypeSelect.addEventListener('change', toggleEanCodeField);
        premiumPrizeTypeSelect.addEventListener('click', toggleEanCodeField);
        toggleEanCodeField();
    });
    document.addEventListener('DOMContentLoaded', function() {
        const typeSelect = document.getElementById('exampleSelectBorder');
        const selectPremiumPrizeType = document.getElementById('selectPremiumPrizeType');
        function togglePremiumPrizeType() {
            if (typeSelect.value === 'premium') {
                selectPremiumPrizeType.style.display = '';
            } else {
                selectPremiumPrizeType.style.display = 'none';
            }
        }
        typeSelect.addEventListener('change', togglePremiumPrizeType);
        typeSelect.addEventListener('click', togglePremiumPrizeType);
        togglePremiumPrizeType();
    });
    document.addEventListener('DOMContentLoaded', function() {
        // --- Shop Count ---
        function updateShopCount() {
            const checkboxes = document.querySelectorAll('.select-shop');
            const checkedCount = document.querySelectorAll('.select-shop:checked').length;
            // document.getElementById('shopSelectedCount').textContent = `(${checkedCount} selected)`;
            const shopSelectedCount = document.getElementById('shopSelectedCount');
            if (shopSelectedCount) {
                shopSelectedCount.textContent = `(${checkedCount} selected)`;
            }

            const selectAll = document.getElementById('toggleAllSubShops');
            if (selectAll) {
                const enabledCheckboxes = Array.from(checkboxes).filter(cb => !cb.disabled);
                if (checkedCount === enabledCheckboxes.length && enabledCheckboxes.length > 0) {
                    selectAll.checked = true;
                } else {
                    selectAll.checked = false;
                }
            }
        }
        // document.querySelectorAll('.select-shop').forEach(cb => {
        //     cb.addEventListener('change', updateShopCount);
        // });
        // updateShopCount();
        
        function lockShopSelection() {
            const shopCheckboxes = document.querySelectorAll('.select-shop');
            const lockedShopIds = new Set(
                Array.from(shopCheckboxes)
                    .filter(cb => cb.checked)
                    .map(cb => cb.id)
            );

            shopCheckboxes.forEach(cb => {
                cb.addEventListener('click', function(event) {
                    if (lockedShopIds.has(this.id) && this.checked) {
                        event.preventDefault();
                        this.checked = true;
                    }
                });
                cb.addEventListener('change', function() {
                    if (lockedShopIds.has(this.id) && !this.checked) {
                        this.checked = true;
                    }
                    updateShopCount();
                });
            });
        }

        document.querySelectorAll('.select-shop').forEach(cb => {
            cb.addEventListener('change', updateShopCount);
        });
        lockShopSelection();
        updateShopCount();

        // --- Category Count ---
            function updateCategoryCount() {
            const checkboxes = document.querySelectorAll('.select-category');
            const checkedCount = document.querySelectorAll('.select-category:checked').length;
            document.getElementById('categorySelectedCount').textContent = `(${checkedCount} selected)`;

            // Auto-check/uncheck "Select All"
            const selectAll = document.getElementById('toggleAllCategory');
            if (selectAll) {
                // Only count enabled checkboxes
                const enabledCheckboxes = Array.from(checkboxes).filter(cb => !cb.disabled);
                if (checkedCount === enabledCheckboxes.length && enabledCheckboxes.length > 0) {
                    selectAll.checked = true;
                } else {
                    selectAll.checked = false;
                }
            }
        }
        document.querySelectorAll('.select-category').forEach(cb => {
            cb.addEventListener('change', updateCategoryCount);
        });
        updateCategoryCount();

        // --- Campaign/SubCampaign Count ---
    const subCampaignCheckboxes = document.querySelectorAll('.select-sub-campaign');
    function updateSubCampaignCount() {
            const selectedCount = Array.from(subCampaignCheckboxes).filter(function (checkbox) {
                return checkbox.checked; // Count ALL checked, including disabled
            }).length;
            selectedSubCampaignCount.textContent = `(${selectedCount} selected)`;

            // Update "Select All" checkbox state
            if (toggleAllSubCampaigns) {
                const enabledCheckboxes = Array.from(subCampaignCheckboxes).filter(cb => !cb.disabled);
                const enabledCheckedCount = enabledCheckboxes.filter(cb => cb.checked).length;
                toggleAllSubCampaigns.checked = enabledCheckboxes.length > 0 && enabledCheckedCount === enabledCheckboxes.length;
            }
        }
        document.querySelectorAll('.select-sub-campaign').forEach(cb => {
            cb.addEventListener('change', updateSubCampaignCount);
        });
        updateSubCampaignCount();


        
        // --- "Select All" for Shops ---
        const shopSelectAll = document.getElementById('toggleAllSubShops');
        if (shopSelectAll) {
            shopSelectAll.addEventListener('change', function() {
                const checked = this.checked;
                document.querySelectorAll('.select-shop').forEach(cb => {
                    if (!cb.disabled) cb.checked = checked;
                });
                updateShopCount();
            });
        }

        // --- "Select All" for Categories ---
        const categorySelectAll = document.getElementById('toggleAllCategory');
        if (categorySelectAll) {
            categorySelectAll.addEventListener('change', function() {
                const checked = this.checked;
                document.querySelectorAll('.select-category').forEach(cb => {
                    if (!cb.disabled) cb.checked = checked;
                });
                updateCategoryCount();
            });
        }

        // --- "Select All" for SubCampaigns ---
        const subCampaignSelectAll = document.getElementById('toggleAllSubCampaigns');
        if (subCampaignSelectAll) {
            subCampaignSelectAll.addEventListener('change', function() {
                const checked = this.checked;
                document.querySelectorAll('.select-sub-campaign').forEach(cb => {
                    if (!cb.disabled) cb.checked = checked;
                });
                updateSubCampaignCount();
            });
        }
    });

        function previewImage(inputId, imgId) {
            const input = document.getElementById(inputId);
            const preview = document.getElementById(imgId);
            const file = input.files[0];
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            };
            if (file) {
                reader.readAsDataURL(file);
            } else {
                preview.src = "";
                preview.style.display = 'none';
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const typeSelect = document.getElementById('exampleSelectBorder');
            // const uniqueCode = document.getElementById('uniqueCode');
            const eanCode = document.getElementById('eanCode');
            const prizeImage = document.getElementById('prizeImage');
            const maximumQuantity = document.getElementById('maximumQuantity');
            const ImagePreviewStyle = document.getElementById('imagePreview_thumb');

            const storeScope = document.getElementById('store_scope');
            const selectTiming = document.getElementById('select_timing');
            const selectPriority = document.getElementById('select_priority');
            const prizeDistributionFactor = document.getElementById('prize_distribution_factor');
            const specialPrizeSubCampaign = document.getElementById('special_prize_subcampaign');
            // const minimumQuantity = document.getElementById('minimumQuantityField');
            const totalQuantity = document.getElementById('totalQuantityField');
            const inputTotalQuantity = document.getElementById('inputTotalQuantity');
            const subCampaignCheckboxes = document.querySelectorAll('.select-sub-campaign');
            const toggleAllSubCampaigns = document.getElementById('toggleAllSubCampaigns');
            const selectedSubCampaignCount = document.getElementById('selectedSubCampaignCount');
            const prizeExpiryDuration = document.getElementById('prize_expiry_days');
            const stickySwitch = document.getElementById('stickySwitch');
            const shop = document.getElementById('shopSelection');
            const category = document.getElementById('categorySelection');

            function setTotalQuantityField() {
                if (typeSelect.value === "{{ PRIZE::SPECIAL_PRIZE }}") {
                    inputTotalQuantity.value = 1;
                    inputTotalQuantity.setAttribute('readonly', true);
                } else {
                    inputTotalQuantity.removeAttribute('readonly');
                    // Only clear if there is no old value
                    if (!inputTotalQuantity.value) {
                        inputTotalQuantity.value = '';
                    }
                }
            }
            // Handle the initial state when page loads
            setTotalQuantityField(); 

             // Function to update the selected sub-campaign count
            function updateSubCampaignCount() {
                // Count ALL checked checkboxes, including disabled
                const selectedCount = Array.from(subCampaignCheckboxes).filter(cb => cb.checked).length;
                selectedSubCampaignCount.textContent = `(${selectedCount} selected)`;

                if (toggleAllSubCampaigns) {
                    if (typeSelect.value === "{{ PRIZE::SPECIAL_PRIZE }}") {
                        toggleAllSubCampaigns.checked = true;
                        toggleAllSubCampaigns.disabled = true;
                    } else {
                        const enabledCheckboxes = Array.from(subCampaignCheckboxes).filter(cb => !cb.disabled);
                        const enabledCheckedCount = enabledCheckboxes.filter(cb => cb.checked).length;
                        toggleAllSubCampaigns.checked = enabledCheckboxes.length > 0 && enabledCheckedCount === enabledCheckboxes.length;
                        toggleAllSubCampaigns.disabled = false;
                    }
                }
            }

            // Set the sub-campaign checkboxes based on the prize type
            function setSubCampaigns() {
                const oldSubCampaigns = @json(old('sub_campaign_id'));
                if (typeSelect.value === "{{ PRIZE::SPECIAL_PRIZE }}") {
                    subCampaignCheckboxes.forEach(function (checkbox) {
                        if (!oldSubCampaigns || oldSubCampaigns.length === 0) {
                            checkbox.checked = true;
                        }
                        checkbox.disabled = true;
                    });
                    if (toggleAllSubCampaigns) {
                        toggleAllSubCampaigns.checked = true;
                        toggleAllSubCampaigns.disabled = true;
                    }
                } else {
                    subCampaignCheckboxes.forEach(function (checkbox) {
                        if (!oldSubCampaigns || oldSubCampaigns.length === 0) {
                            checkbox.checked = false;
                        }
                        checkbox.disabled = false;
                    });
                    if (toggleAllSubCampaigns) {
                        toggleAllSubCampaigns.checked = false;
                        toggleAllSubCampaigns.disabled = false;
                    }
                }
                updateSubCampaignCount();
            }

            // Function to handle both change and click events
            function handleTypeChange() {
                if (typeSelect.value === 'premium') {
                    eanCode.style.display = 'none';
                    stickySwitch.style.display = 'block';
                    ImagePreviewStyle.style.display = 'block';
                    prizeDistributionFactor.style.display = 'none';
                    selectPriority.style.display = 'none';
                    selectTiming.style.display = 'block';
                    storeScope.style.display = 'block';
                    totalQuantity.style.display = 'block';
                    specialPrizeSubCampaign.style.display = 'none';
                    prizeExpiryDuration.style.display = 'block';
                    shop.style.display = 'block';
                    category.style.display = 'block';
                } else if(typeSelect.value === 'special') {
                    eanCode.style.display = 'none';
                    stickySwitch.style.display = 'block';
                    ImagePreviewStyle.style.display = 'block';
                    prizeDistributionFactor.style.display = 'block';
                    selectPriority.style.display = 'none';
                    selectTiming.style.display = 'none';
                    storeScope.style.display = 'none';
                    specialPrizeSubCampaign.style.display = 'block';
                    totalQuantity.style.display = 'block';
                    prizeExpiryDuration.style.display = 'block';
                    shop.style.display = 'block';
                    category.style.display = 'block';
                }
                else if(typeSelect.value === 'consolation') {
                    eanCode.style.display = 'block';
                    stickySwitch.style.display = 'none';
                    ImagePreviewStyle.style.display = 'block';
                    prizeDistributionFactor.style.display = 'none';
                    selectPriority.style.display = 'none';
                    selectTiming.style.display = 'none';
                    storeScope.style.display = 'none';
                    specialPrizeSubCampaign.style.display = 'none';
                    totalQuantity.style.display = 'none';
                    prizeExpiryDuration.style.display = 'none';
                    shop.style.display = 'none';
                    category.style.display = 'none';
                }
                else{
                    stickySwitch.style.display = 'block';
                    eanCode.style.display = 'block';
                    ImagePreviewStyle.style.display = 'block';
                    prizeDistributionFactor.style.display = 'none';
                    selectPriority.style.display = 'block';
                    selectTiming.style.display = 'none';
                    storeScope.style.display = 'none';
                    specialPrizeSubCampaign.style.display = 'none';
                    totalQuantity.style.display = 'none';
                    prizeExpiryDuration.style.display = 'none';
                    shop.style.display = 'block';
                    category.style.display = 'block';

                }
                // Set Total Quantity to 1 and make it read-only if Special is selected
                setTotalQuantityField();
                setSubCampaigns();

            }

            // Event listeners for both `change` and `click`
            typeSelect.addEventListener('change', handleTypeChange);
            typeSelect.addEventListener('click', handleTypeChange); // Added click event
            handleTypeChange();
            updateSubCampaignCount();

            toggleAllSubCampaigns.addEventListener('change', function () {
                if (!toggleAllSubCampaigns.disabled) {
                    const isChecked = toggleAllSubCampaigns.checked;
                    subCampaignCheckboxes.forEach(function (checkbox) {
                        if (!checkbox.disabled) { // Ensure the checkbox is enabled before changing its state
                            checkbox.checked = isChecked;
                        }
                    });
                    updateSubCampaignCount(); // Update the count after "Select All" change
                }
            });
        });   
         document.getElementById('editPrizeForm').addEventListener('submit', function() {
            document.querySelectorAll('.select-sub-campaign:disabled').forEach(function(cb) {
                cb.disabled = false;
            });
        document.querySelectorAll('.select-category:disabled').forEach(function(cb) {
            cb.disabled = false;
        });
        });

        function isValidEan13(ean) {
            if (!/^\d{13}$/.test(ean)) return false;
            let sum = 0;
            for (let i = 0; i < 12; i++) {
                sum += parseInt(ean[i]) * (i % 2 === 0 ? 1 : 3);
            }
            let checkDigit = (10 - (sum % 10)) % 10;
            return checkDigit === parseInt(ean[12]);
        }

        document.addEventListener('DOMContentLoaded', function() {
        function isValidEan13(ean) {
            if (!/^\d{13}$/.test(ean)) return false;
            let sum = 0;
            for (let i = 0; i < 12; i++) {
                sum += parseInt(ean[i]) * (i % 2 === 0 ? 1 : 3);
            }
            let checkDigit = (10 - (sum % 10)) % 10;
            return checkDigit === parseInt(ean[12]);
        }

        document.getElementById('previewEanBtn').addEventListener('click', function () {
            let ean = document.getElementById('inputeanCode').value.trim();
            let preview = document.getElementById('eanBarcodePreview');

            if (isValidEan13(ean)) {
                fetch("{{ route('prize.barcode.preview', ['campaign' => request()->campaign->slug]) }}", {
                    method: "POST",
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ ean_code: ean })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.image) {
                        preview.innerHTML = `
                            <div class="text-center">
                                <img src="${data.image}" alt="Barcode Preview" style="max-width: 100%; height: auto;" />
                            </div>
                        `;
                    } else {
                        preview.innerHTML = '<span class="text-danger">Barcode afbeelding kon niet worden geladen.</span>';
                    }
                });
            } else {
                preview.innerHTML = '<span class="text-danger">Voer een geldige EAN-13 code in.</span>';
            }
        });

        });
    </script>
@endsection

@extends('admin.layout.app')
@section('content')
    @if(session('error') && session('campaign_names'))
        <div class="alert alert-danger">
            <p class="mb-2 text-center">It’s currently linked to the following event, so you’ll need to remove those connections first:</p>
            <p class="mb-2 text-center">{{ implode(', ', session('campaign_names')) }}</p>
            @if(session('type') == 'edit')
            <p class="mb-0 text-center">Once these are unlinked, you’ll be able to inactive the shop.</p>
            @endif
             @if(session('type') == 'delete')
            <p class="mb-0 text-center">Once these are unlinked, you’ll be able to delete the shop.</p>
            @endif
        </div>
    @endif
    <section class="section">
        <div class="wrapper p-4">
            <div class="container">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Edit Shop</h5>
                    </div>
                    <div class="card-body">
                        <form action={{ route('shop.update',['id'=>$shop->id]) }} method="post"
                            enctype="multipart/form-data" class="row">
                            @csrf
                            <div class="col-lg-12 col-md-12">
                                <div class=" box-bg">
                                    <div class="bg_color row">
                                        <div class="col-lg-12 p-0">
                                            <div class="row col-sm-12 col-lg-12 col-md-12">
                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                    <div class="form-group">
                                                        <label for="name" class="form-label"> Name</label>
                                                        <input type="text" class="form-control" id="name"
                                                            placeholder="Enter shop name" name="name"
                                                            value="{{ $shop->name }}">
                                                        @error('name')
                                                            <span class="error">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                </div>
                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                        <div class="form-group">
                                                        <label for="address" class="form-label">Address</label>
                                                        <input type="text" class="form-control" id="address"
                                                            placeholder="Enter shop address" name="address"
                                                            value="{{ $shop->address }}">
                                                        @error('address')
                                                            <span class="error">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                </div>
                                                    
                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                     <div class="form-group">
                                                        <label for="sap_number" class="form-label">SAP Number</label>
                                                        <input type="text" class="form-control" id="sap_number"
                                                            placeholder="Enter sap number" name="sap_number"
                                                            value="{{ $shop->sap_number  }}">
                                                        @error('sap_number')
                                                            <span class="error">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                </div>

                                                <div class="col-lg-6 mb-2 m-auto" id="image" >
                                                    <label for="inputNamedImage" class="form-label"><b>Image</b>&nbsp;<small>(Accepts
                                                            JPG,PNG,JPEG Format. Max file size 4 MB.)</small>
                                                    </label>
                                                    <div class="img_box">
                                                        <img id="imagePreview_thumb" src="{{ asset('/storage/' . $shop->image) }}"
                                                            onerror="this.onerror=null;this.src='{{ asset('assets/images/image_placeholder.png') }}';"
                                                            alt="" style="height:100px" style="display:block">
                                                    </div>
                                                    <div class="form-group" id="image">
                                                        <input type="file" class="file_bor_none  mt-1" id="inputNamedImage" name="image"
                                                            accept="image/*" onchange="previewImage('inputNamedImage','imagePreview_thumb')">
                                                    </div>
                                                    @error('image')
                                                        <div class="error">{{ $message }}</div>
                                                     @enderror
                                                </div>

                                                <div class="col-sm-12 col-md-12 col-lg-12 mt-2">
                                                    <div class="form-group d-flex justify-content-center align-items-center">
                                                        <label class="mb-0 mr-2" for="customSwitch3">Active</label>
                                                        <div class="custom-control custom-switch">
                                                            <input type="hidden" name="is_active" value="0">
                                                            <input type="checkbox" class="custom-control-input inactive-shop"
                                                                id="customSwitch3" name="is_active" value="1"
                                                                {{ $shop->is_active  == '1' ? 'checked' : '' }}>
                                                            <label class="custom-control-label"
                                                                for="customSwitch3"></label>
                                                        </div>
                                                    </div>
                                                    @if($shop->campaigns->isNotEmpty())
                                                        <div class="alert alert-warning mt-2 text-center">
                                                            This shop is linked with an event, so it cannot be made inactive.
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="col-lg-12 col-md-6 col-sm-6 mt-2">
                                                    <div class="form-group text-center">
                                                        <a href="{{ route('shop.index') }}"
                                                            class="btn btn-secondary">Go Back</a>
                                                        <button type="submit"
                                                            class="btn btn-primary mx-2">Submit</button>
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
<script src="{{ asset('assets/admin/js/action.js') }}"></script>
    <script>
            inactiveCheckboxHandler('.inactive-shop', {
                warningTitle: 'Inactivate Shop',
                warningText: 'Are you sure you want to inactive this shop?',
                adminErrorTitle: 'Permission Denied',
                adminErrorText: 'Only Super Admin can inactivate this shop.',
                confirmButtonText: 'Yes, inactivate shop!'
            });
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
                } else {
                    preview.src = "";
                    preview.style.display = 'none';
                }
            }

    </script>
    @endsection

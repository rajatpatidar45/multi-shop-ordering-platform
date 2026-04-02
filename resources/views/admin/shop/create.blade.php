@extends('admin.layout.app')
@section('content')
    <section class="section">
        <div class="wrapper p-4">
            <div class="container">
                <div class="card">
                    <div class="card-header">
                         <h5 class="card-title">Add Shop</h5>
                    </div>
                    <div class="card-body">
                        <form action={{ route('shop.store') }} method="post"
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
                                                            value="{{ old('name') }}">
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
                                                            value="{{ old('address') }}">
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
                                                            value="{{ old('sap_number') }}">
                                                        @error('sap_number')
                                                            <span class="error">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                </div>

                                                <div class="col-lg-6 mb-2 m-auto" id="image" >
                                                    <label for="inputNamedImage" class="form-label"><b>Logo</b>&nbsp;<small>(Accepts
                                                            JPG,PNG,JPEG Format. Max file size 20 MB.)</small>
                                                    </label>
                                                    <div class="img_box">
                                                        <img id="imagePreview_thumb" src="/assets/images/image_placeholder.png"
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
                                                            <input type="checkbox" class="custom-control-input"
                                                                id="customSwitch3" name="is_active" value="1"
                                                                {{ old('is_active') == '1' ? 'checked' : '' }}>
                                                            <label class="custom-control-label"
                                                                for="customSwitch3"></label>
                                                        </div>
                                                    </div>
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
                } else {
                    preview.src = "";
                    preview.style.display = 'none';
                }
            }

    </script>
    @endsection

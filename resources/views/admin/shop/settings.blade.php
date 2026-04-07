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

                                                <div class="col-lg-6 mb-2 m-auto" id="image">
                                                    <label for="hero_banner" class="form-label"><b>Banner Image</b>&nbsp;<small>(Accepts JPG, PNG, JPEG, WEBP. Max file size 20 MB.)</small></label>
                                                    <div class="img_box">
                                                        <img id="imagePreview_thumb" src="{{ $shop->hero_banner_url ?: asset('/assets/images/image_placeholder.png') }}"
                                                            onerror="this.onerror=null;this.src='{{ asset('assets/images/image_placeholder.png') }}';"
                                                            alt="" style="height:100px">
                                                    </div>
                                                    <div class="form-group">
                                                        <input type="file" class="file_bor_none mt-1" id="hero_banner" name="hero_banner" accept="image/*" onchange="previewImage('hero_banner','imagePreview_thumb')">
                                                    </div>
                                                    @error('hero_banner')<div class="error">{{ $message }}</div>@enderror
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
    </script>
@endsection

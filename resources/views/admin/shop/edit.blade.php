@extends('admin.layout.app')

@section('content')
    <section class="section">
        <div class="wrapper p-4">
            <div class="container-fluid">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Edit Shop</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('shop.update', $shop) }}" method="post" enctype="multipart/form-data" class="row">
                            @csrf
                            <div class="col-lg-12 col-md-12">
                                <div class="box-bg">
                                    <div class="bg_color row">
                                        <div class="col-lg-12 p-0">
                                            <div class="row col-sm-12 col-lg-12 col-md-12">
                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                    <div class="form-group">
                                                        <label for="name" class="form-label">Name</label>
                                                        <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $shop->name) }}" placeholder="Enter shop name">
                                                        @error('name')<span class="error">{{ $message }}</span>@enderror
                                                    </div>
                                                </div>

                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                    <div class="form-group">
                                                        <label for="email" class="form-label">Order / Contact Email</label>
                                                        <input type="email" class="form-control" id="email" name="email" value="{{ old('email', $shop->email) }}" placeholder="Enter email where orders/contact should go">
                                                        @error('email')<span class="error">{{ $message }}</span>@enderror
                                                    </div>
                                                </div>

                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                    <div class="form-group">
                                                        <label for="domain_url" class="form-label">Domain URL</label>
                                                        <input type="url" class="form-control" id="domain_url" name="domain_url" value="{{ old('domain_url', $shop->domain_url) }}" placeholder="https://shop.example.com" required>
                                                        <small class="form-text text-muted">Paste full URL. Routing is matched by host only.</small>
                                                        <small class="form-text text-warning">Warning: Changing this URL affects customer access to the website. Update carefully (DNS/SSL) before saving.</small>
                                                        @error('domain_url')<span class="error">{{ $message }}</span>@enderror
                                                    </div>
                                                </div>

                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                    <div class="form-group">
                                                        <label for="phone" class="form-label">Contact Phone</label>
                                                        <input type="text" class="form-control" id="phone" name="phone" value="{{ old('phone', $shop->phone) }}" placeholder="Enter contact phone">
                                                        @error('phone')<span class="error">{{ $message }}</span>@enderror
                                                    </div>
                                                </div>

                                                <div class="col-sm-12 col-lg-6 col-md-6">
                                                    <div class="form-group">
                                                        <label for="hero_button_text" class="form-label">Banner Button Text</label>
                                                        <input type="text" class="form-control" id="hero_button_text" name="hero_button_text" value="{{ old('hero_button_text', $shop->hero_button_text) }}" placeholder="Enter button text (for example: Order Now)">
                                                        @error('hero_button_text')<span class="error">{{ $message }}</span>@enderror
                                                    </div>
                                                </div>
                                                <div class="col-sm-12 col-lg-12 col-md-6">
                                                    <div class="form-group">
                                                        <label for="hero_heading" class="form-label">Banner Heading</label>
                                                        <input type="text" class="form-control" id="hero_heading" name="hero_heading" value="{{ old('hero_heading', $shop->hero_heading) }}" placeholder="Enter banner heading">
                                                        @error('hero_heading')<span class="error">{{ $message }}</span>@enderror
                                                    </div>
                                                </div>
                                                <div class="col-sm-12 col-lg-6 col-md-12">
                                                    <div class="form-group">
                                                        <label for="hero_description" class="form-label">Banner Description</label>
                                                        <textarea class="form-control" id="hero_description" name="hero_description" rows="3" placeholder="Enter banner description">{{ old('hero_description', $shop->hero_description) }}</textarea>
                                                        @error('hero_description')<span class="error">{{ $message }}</span>@enderror
                                                    </div>
                                                </div>
                                                
                                                <div class="col-sm-12 col-lg-6 col-md-12">
                                                    <div class="form-group">
                                                        <label for="address" class="form-label">Address</label>
                                                        <textarea class="form-control" id="address" name="address" rows="3" placeholder="Enter shop address">{{ old('address', $shop->address) }}</textarea>
                                                        @error('address')<span class="error">{{ $message }}</span>@enderror
                                                    </div>
                                                </div>


                                                <div class="col-lg-12 mb-2 m-auto" id="image">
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

                                                @can('create', \App\Models\Shop::class)
                                                    <div class="col-sm-12 col-md-12 col-lg-12 mt-2">
                                                        <div class="form-group d-flex justify-content-center align-items-center">
                                                            <label class="mb-0 mr-2" for="customSwitch3">Active</label>
                                                            <div class="custom-control custom-switch">
                                                                <input type="hidden" name="is_active" value="0">
                                                                <input type="checkbox" class="custom-control-input" id="customSwitch3" name="is_active" value="1" {{ old('is_active', $shop->is_active) ? 'checked' : '' }}>
                                                                <label class="custom-control-label" for="customSwitch3"></label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @else
                                                    <input type="hidden" name="is_active" value="{{ $shop->is_active ? 1 : 0 }}">
                                                @endcan

                                                <div class="col-lg-12 col-md-6 col-sm-6 mt-2">
                                                    <div class="form-group text-center">
                                                        <a href="{{ route('shop.index') }}" class="btn btn-secondary">Go Back</a>
                                                        <button type="submit" class="btn btn-primary mx-2">Submit</button>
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

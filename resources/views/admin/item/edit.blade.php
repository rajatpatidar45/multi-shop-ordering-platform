@extends('admin.layout.app')
@section('content')
     @php
    use App\Utils\Constants;
    @endphp
    <section class="section">
        <div class="row justify-content-around">
            <div class="col-lg-11">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Edit App Module</h5>
                    </div>
                    <div class="card-body mt-4">
                        <form action="{{ route('item.update', ['campaign' =>request()->campaign->slug, 'id' => $item->id]) }}" method="post" id="item-add-form"
                            enctype="multipart/form-data">
                            @csrf
                             <input type="hidden" name="campaign_id" value="{{ $item->campaign_id }}">
                            <div class="row g-3 d-flex justify-content-center">
                                <div class="col-md-6 mb-2">
                                    <label for="inputName5" class="form-label">Title</label>
                                    <input type="text" class="form-control" id="inputName5" name="title" value="{{ $item->name }}">
                                    @error('title')
                                        <span class="error">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="col-md-6 mb-2">
                                    <div class="form-group">
                                        <label for="exampleSelectBorder">Type</label>
                                        <select class="custom-select form-control select2" id="exampleSelectBorder"
                                            name="type">
                                            <option value="choose">Choose</option>
                                            <option value="{{ Constants::TYPE_DEFAULT }}" {{ $item->type == Constants::TYPE_DEFAULT ? 'selected': '' }}>Default</option>
                                            <option value="{{ Constants::TYPE_CUSTOM }}" {{ $item->type == Constants::TYPE_CUSTOM  ? 'selected': '' }}>Custom</option>
                                        </select>
                                    </div>
                                    @error('type')
                                        <span class="error">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="col-md-6 mb-2" id="websiteUrl" style="display:none;">
                                    <label for="inputName5" class="form-label">Website Url</label>
                                    <input type="text" class="form-control" id="inputName5" name="website_url" value="{{ $item->url }}">
                                    @error('website_url')
                                        <span class="error">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="col-sm-12 col-md-6 col-lg-6" id="image" >
                                    <label for="inputNamedImage" class="form-label"><b>Image</b>&nbsp;<small>(Accepts
                                            JPG,PNG,JPEG Format. Max file size 20 MB.)</small></label>
                                    <div class="img_box">
                                        {{-- <img id="imagePreview_thumb" src="{{ asset('/storage/' . $item->image) }}" alt=""
                                        style="height:100px" onerror="this.onerror=null;this.src='{{ asset('assets/images/image_placeholder.png') }}';"> --}}
                                        <img id="imagePreview_thumb" src="{{  $item->image }}" alt=""
                                        style="height:100px" onerror="this.onerror=null;this.src='{{ asset('assets/images/image_placeholder.png') }}';">
                                    </div>
                                    <div class="form-group" id="image">
                                        <input type="file" class="file_bor_none mt-1" id="inputNamedImage" name="image"
                                            accept="image/*" onchange="previewImage('inputNamedImage','imagePreview_thumb')">
                                        @error('image')
                                            <div
                                                class="error
                                                ">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="col-sm-12 col-md-6 col-lg-6 m-auto" id="image" >                                    
                                    <div class="form-group d-flex justify-content-center align-items-center">
                                      <label class="mb-0 mr-2" for="customSwitch3">Active</label>
                                      <div class="custom-control custom-switch">
                                        <input type="hidden" name="is_active" value="0">
                                        <input type="checkbox" class="custom-control-input" id="customSwitch3"  name="is_active"  value="1" {{ $item->is_active == '1' ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="customSwitch3"></label>
                                      </div>
                                    </div>

                                    <div class="form-group text-center">
                                        <a href="{{route('item.index', ['campaign' => request()->campaign->slug])}}" class="btn btn-secondary">Go Back</a>
                                        <button type="submit" class="btn btn-primary mx-2">Submit</button>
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
            document.addEventListener('DOMContentLoaded', function() {
            const typeSelect = document.getElementById('exampleSelectBorder');
            const websiteUrl = document.getElementById('websiteUrl');
            const customType = '{{ Constants::TYPE_CUSTOM }}'; 


            // Function to handle both change and click events
            function handleTypeChange() {          
                if (typeSelect.value == customType) {
                    websiteUrl.style.display = 'block';
                } 
                else{
                    websiteUrl.style.display = 'none';
                }
            }

            // Event listeners for both `change` and `click`
            typeSelect.addEventListener('change', handleTypeChange);
            typeSelect.addEventListener('click', handleTypeChange); // Added click event
            handleTypeChange();

        });
    </script>
    @endsection

@extends('admin.layout.app')
@section('content')
@php 
use App\Utils\Constants;
@endphp
   @if(session('error') && session('prize_names'))
        <div class="container-fluid">
            <div class="alert alert-danger" style="border-radius: 6px; padding: 18px 14px;">
                <p class="mb-2" style="font-weight: 600;">
                    It’s currently linked to the following prizes, so you’ll need to remove those connections first:
                </p>
                <div class="mb-2 text-center" style="max-height: 120px; overflow-y: auto; border: 1px solid #ffe69c; border-radius: 4px; background: #fffbe6; padding: 8px;">
                    <ul class="list-unstyled mb-0" style="display: flex; flex-wrap: wrap; gap: 6px;">
                        @foreach(session('prize_names') as $prize)
                            <li>
                                <span class="badge badge-warning" style="background: #ffe69c; color: #856404; font-size: 1rem;">
                                    {{ $prize }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                @if(session('type') == 'edit')
                    <p class="mb-0" style="color: #856404;">
                        Once these are unlinked, you’ll be able to inactivate the category.
                    </p>
                @endif
                @if(session('type') == 'delete')
                    <p class="mb-0" style="color: #856404;">
                        Once these are unlinked, you’ll be able to delete the category.
                    </p>
                @endif
            </div>
        </div>
    @endif
    <section class="section">
        <div class="row justify-content-around">
            <div class="col-lg-10 col-md-10 col-sm-10">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Edit Category</h5>
                    </div>
                    <div class="card-body">
                        <form action={{route('category.update',['campaign'=>request()->campaign->slug,'id' => $category->id])}} method="post" enctype="multipart/form-data"
                        class="row">
                            @csrf
                            <input type="hidden" class="form-control" id="campaign_id" 
                            name="campaign_id" value="{{ request()->campaign->id }}">

                            <div class="col-lg-12 col-md-12">
                                <div class=" box-bg">
                                    <div class="bg_color row">
                                        <div class="col-lg-12 p-0">
                                        

                            <div class="row col-sm-12 col-lg-12 col-md-12">       
                                <div class="col-sm-12 col-lg-6 col-md-6">
                                    <div class="form-group">
                                        <label for="name" class="form-label d-flex align-items-center justify-content-between"><span>Title</span>
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="is_title_hidden" value="0">
                                            <input class="form-check-input" type="checkbox" 
                                                id="is_title_hidden" name="is_title_hidden" 
                                                value="1" {{ $category->is_title_hidden ? 'checked' : '' }}>
                                            <label class="form-check-label" for="is_title_hidden">Hide</label>
                                        </div>
                                        </label>
                                        <input type="text" class="form-control" id="name" placeholder="Enter title"
                                            name="name" value="{{ $category->name }}">
                                        @error('name')
                                            <span class="error">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                                

                                {{-- <div class="col-sm-12 col-lg-4 col-md-4">
                                    <div class="form-group">
                                        <label for="button_text" class="form-label">Button text</label>
                                        <input type="text" class="form-control" id="button_text" placeholder="Enter button text"
                                            name="button_text"  value="{{ $category->button_text }}">
                                        @error('button_text')
                                            <span class="error">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div> --}}

                                <div class="col-sm-12 col-md-6 col-lg-6">
                                    <div class="form-group">
                                        <label for="inputNanme4" class="form-label">Select Content Type</label>
                                        <select class="custom-select form-control select-media-type" id="exampleSelectBorder"
                                           data-placeholder="Select Media Type" style="width: 100%;"
                                            name="content_type" >
                                                   <option value="">Select Content Type</option>
                                                    <option value="text" {{ $category->content_type == 'text' ? 'selected': 
                                                    '' }}>Text</option>
                                                    <option value="image" {{ $category->content_type == 'image' ? 'selected': 
                                                    '' }}>Image</option>
                                                    <option value="video" {{ $category->content_type == 'video' ? 'selected': 
                                                    '' }}>Video</option>
                                        </select>
                                        @error('content_type')
                                            <span class="error">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-sm-12 col-md-6 col-lg-6">
                                    <div class="form-group">
                                        <label for="kioskDescription" class="form-label">Bottom Title</label>
                                        <textarea id="kioskDescription" name="bottom_title" class="form-control" rows="3" 
                                            placeholder="Enter the text here...">{{ $category->text }}</textarea>
                                        @error('bottom_title')
                                            <div class="error mt-2">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                             <div class="col-sm-12 col-md-6 col-lg-6" id="image" style="display:none">
                                <label for="inputNamedImage1" class="form-label"><b>Image</b>&nbsp;<small>(Accepts JPG,PNG,JPEG Format. Max file size 20 MB.)</small></label>
                                    <div class="img_box">
                                        <img id="imagePreview_thumb1" src="{{ $category->image }}" alt=""
                                        style="height:100px" onerror="this.onerror=null;this.src='{{ asset('assets/images/image_placeholder.png') }}';">
                                    </div>
                                <div class="form-group"  id="image">
                                        <input type="file" class=" mt-1" id="inputNamedImage1" name="image" accept="image/*" onchange="previewImage('inputNamedImage1','imagePreview_thumb1')">
                                </div>
                                @error('image')
                                        <span class="error
                                        ">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="col-sm-12 col-md-6 col-lg-6" id="video"   style="display:none">
                                <label for="inputNamedImage2" class="form-label"><b>Video</b>&nbsp;<small>(Accepts MP4. Max file size 150 MB.)</small></label>
                                <div class="img_box">
                                    <!-- Video preview element -->
                                    <video id="videoPreview_thumb2" width="200px"  height="100px" controls>
                                        <source src="{{  $category->video }}" type="video/mp4">
                                        Your browser does not support the video tag.
                                    </video>
                                </div>
                                <div class="form-group" id="video">
                                    <input type="file" class=" file_bor_none mt-1" id="inputNamedImage2" name="video" accept="video/*" onchange="previewVideo('inputNamedImage2','videoPreview_thumb2')">
                                </div>
                                @error('video')
                                    <span class="error">{{ $message }}</span>
                                @enderror
                            </div> 
               
                            <div class="col-sm-12 col-md-6 col-lg-6" id="content-text" style="display:none"> 
                                <div class="form-group">
                                    <label for="kioskDescription1" class="form-label">Description</label>
                                    <textarea id="kioskDescription1" name="description" class="form-control" rows="3"
                                        placeholder="Enter the text here...">{{ $category->description }}</textarea>
                                    @error('description')
                                        <div class="error mt-2">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>


                            <div class="col-sm-12 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label for="videoTitle" class="form-label">Video Title</label>
                                    <textarea id="videoTitle" name="video_title" class="form-control" rows="3"
                                        placeholder="Enter the video title">{{ $category->video_title }}</textarea>
                                    @error('video_title')
                                        <div class="error mt-2">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>


                            <div class="col-sm-12 col-md-6 col-lg-6">
                                <div class="form-group">
                                    <label for="videoTagLine" class="form-label">Video Tagline</label>
                                    <textarea id="videoTagLine" name="video_tagline" class="form-control" rows="3"
                                        placeholder="Enter the video tagline">{{ $category->video_tagline }}</textarea>
                                    @error('video_tagline')
                                        <div class="error mt-2">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>


                            <div class="col-sm-12 col-md-6 col-lg-6 m-auto">
                                <label for="inputNamedImage3" class="form-label"><b>Category Video</b>&nbsp;<small>(Accepts MP4.
                                        Max file size 150 MB.)</small></label>
                                <div class="img_box">
                                    <!-- Video preview element -->
                                    <video id="videoPreview_thumb3" width="200px" height="100px" controls>
                                        <source src="{{ $category->category_video }}" type="video/mp4">
                                        Your browser does not support the video tag.
                                    </video>
                                </div>
                                <div class="form-group" id="video">
                                    <input type="file" class=" file_bor_none mt-1" id="inputNamedImage3" name="category_video"
                                        accept="video/*"
                                        onchange="previewVideo('inputNamedImage3','videoPreview_thumb3')">
                                </div>
                                @error('category_video')
                                    <span class="error">{{ $message }}</span>
                                @enderror
                            </div>


                            <div class="col-sm-12 col-md-12 col-lg-12 mt-2">
                                <div class="form-group d-flex justify-content-center align-items-center">
                                  <label class="mb-0 mr-2" for="customSwitch3">Active</label>
                                  <div class="custom-control custom-switch">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" class="custom-control-input inactive-category" id="customSwitch3"  name="is_active"  value="1" {{ $category->is_active == '1' ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="customSwitch3"></label>
                                  </div>
                                </div>
                            </div>
                           
                            
                            <div class="col-lg-12 col-md-6 col-sm-6 mt-2">
                                <div class="form-group text-center">
                                    <a href="{{route('category.index',['campaign'=>request()->campaign->slug])}}" class="btn btn_submit btn-secondary">Go Back</a>
                                    <button type="submit" class="btn btn-primary btn_submit theme-color mx-2">Submit</button>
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
        inactiveCheckboxHandler('.inactive-category', {
            warningTitle: 'Inactivate Category',
            warningText: 'Are you sure you want to inactive this category?',
            adminErrorTitle: 'Permission Denied',
            adminErrorText: 'Only Super Admin can inactivate this category.',
            confirmButtonText: 'Yes, inactivate category!'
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

        function previewVideo(inputId, previewId) {
        var file = document.getElementById(inputId).files[0];  // Get the selected file
        var videoElement = document.getElementById(previewId);  // Get the video element

        if (file) {
            var fileURL = URL.createObjectURL(file);  // Create an object URL for the video file
            videoElement.src = fileURL;  // Set the source of the video element to the file URL
            videoElement.style.display = 'block';  // Display the video preview
        } else {
            videoElement.style.display = 'none';  // Hide the video preview if no file is selected
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
            const typeSelect = document.getElementById('exampleSelectBorder');
            const image = document.getElementById('image');
            const video = document.getElementById('video');
            const content_text = document.getElementById('content-text');


            // Function to handle both change and click events
            function handleTypeChange() {          
                if (typeSelect.value === 'text') {
                    image.style.display = 'none';
                    video.style.display = 'none';
                    content_text.style.display = 'block';
                } else if(typeSelect.value === 'image') {
                    image.style.display = 'block';
                    video.style.display = 'none';
                    content_text.style.display = 'none';
                } else if(typeSelect.value === 'video') {
                    image.style.display = 'none';
                    video.style.display = 'block';
                    content_text.style.display = 'none';
                }
                else{
                    image.style.display = 'none';
                    video.style.display = 'none';
                    content_text.style.display = 'none';
                }
            }
            handleTypeChange();
            // Event listeners for both `change` and `click`
            typeSelect.addEventListener('change', handleTypeChange);
            typeSelect.addEventListener('click', handleTypeChange); // Added click event

        });
</script>
@endsection
@extends('admin.layout.app')
@section('content')
    @php
        use App\Utils\Constants;
    @endphp
        <section class="section">
            <div class="row justify-content-around">
                <div class="col-lg-11 col-md-11 col-sm-11">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title">Event Settings</h5>
                        </div>
                        <div class="card-body mt-5">
                            <form method="POST" action="{{ route('developer-section.update', ['campaign' => $campaign->slug]) }}"
                                enctype="multipart/form-data">
                                @csrf
                                <div class="row">
                                    <div class="col-lg-12 mb-4">
                                        <div class="card">
                                            <div class="card-header  text-center">
                                                <h5 class="mb-0" style="text-decoration: none;">Favicon Section</h5>
                                            </div>
                                            <div class="row mt-4 px-4">
                                                {{-- Select Campaign --}}
                                                {{-- < class="row box-bg">
                                                <div class="col-sm-6 col-md-6 col-lg-6 mt-2">
                                                    <div class="form-group">
                                                        <label for="inputNanme4" class="form-label">Select Event</label>
                                                        <select class="custom-select form-control  select-shop"
                                                            style="width: 100%;"
                                                            name="campaign_id">
                                                            <option value="">Choose Event</option>
                                                            @foreach ($campaigns as $campaign)
                                                                    <option value="{{ $campaign->id }}">{{ $campaign->name }}</option>
                                                            @endforeach
                                                        </select>
                                                        @error('campaign_id')
                                                            <span class="error">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                </div> --}}
                                                {{-- SVG Favicon --}}
                                                <input type="hidden" name="campaign_id" value="{{ $campaign->id }}">
                                                <input type="hidden" name="campaign_slug" value="{{ $campaign->slug }}">
                                                <div class="col-lg-4 col-sm-4 col-md-4 fevicon_card_bot_padd">
                                                    <label><b>Favicon (SVG)</b> <small>(SVG only)</small></label>
                                                    <div class="img_box">
                                                        <img id="preview_svg"
                                                            src="{{ isset($settings[Constants::FAVICON_SVG]) ? $settings[Constants::FAVICON_SVG] : '/assets/images/image_placeholder.png' }}"
                                                            style="height:100px">
                                                    </div>
                                                    <input type="file" class="file_bor_none" name="{{ Constants::FAVICON_SVG }}" id="favicon_svg"
                                                        accept="image/svg+xml"
                                                        onchange="previewImage('favicon_svg', 'preview_svg')">
                                                    @error(Constants::FAVICON_SVG)
                                                        <div class="error">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                                {{-- Apple Touch Icon --}}
                                                <div class="col-lg-4 col-sm-4 col-md-4 fevicon_card_bot_padd">
                                                    <label><b>Apple Touch Icon</b> <small>(PNG only)</small></label>
                                                    <div class="img_box">
                                                        <img id="preview_apple"
                                                            src="{{ isset($settings[Constants::FAVICON_APPLE_TOUCH_ICON]) ? $settings[Constants::FAVICON_APPLE_TOUCH_ICON] : '/assets/images/image_placeholder.png' }}"
                                                            style="height:100px">
                                                    </div>
                                                    <input type="file" class="file_bor_none" name="{{ Constants::FAVICON_APPLE_TOUCH_ICON }}"
                                                        id="apple_icon_input" accept="image/png"
                                                        onchange="previewImage('apple_icon_input', 'preview_apple')">
                                                    @error(Constants::FAVICON_APPLE_TOUCH_ICON)
                                                        <div class="error">{{ $message }}</div>
                                                    @enderror
                                                </div>

                                                {{-- PNG 96x96 --}}
                                                <div class="col-lg-4 col-sm-4 col-md-4 fevicon_card_bot_padd">
                                                    <label><b>Web App Icon (96x96)</b> <small>(PNG,  Recommended Dimensions: 96X96 pixels)</small></label>
                                                    <div class="img_box">
                                                        <img id="preview_96"
                                                            src="{{ isset($settings[Constants::FAVICON_96]) ? $settings[Constants::FAVICON_96] : '/assets/images/image_placeholder.png' }}"
                                                            style="height:100px">
                                                    </div>
                                                    <input type="file" class="file_bor_none" name="{{ Constants::FAVICON_96 }}"
                                                        id="favicon_96_input" accept="image/png"
                                                        onchange="previewImage('favicon_96_input', 'preview_96')">
                                                    @error(Constants::FAVICON_96)
                                                        <div class="error">{{ $message }}</div>
                                                    @enderror
                                                </div>

                                                {{-- Web App Icon 192x192 --}}
                                                <div class="col-lg-4 col-sm-4 col-md-4 fevicon_card_bot_padd">
                                                    <label><b>Web App Icon (192x192)</b> <small>(PNG, Recommended Dimensions: 192X192 pixels)</small></label>
                                                    <div class="img_box">
                                                        <img id="preview_192"
                                                            src="{{ isset($settings[Constants::FAVICON_192]) ? $settings[Constants::FAVICON_192] : '/assets/images/image_placeholder.png' }}"
                                                            style="height:100px">
                                                    </div>
                                                    <input type="file" class="file_bor_none" name="{{ Constants::FAVICON_192 }}"
                                                        id="web_192_input" accept="image/png"
                                                        onchange="previewImage('web_192_input', 'preview_192')">
                                                    @error(Constants::FAVICON_192)
                                                        <div class="error">{{ $message }}</div>
                                                    @enderror
                                                </div>

                                                {{-- Web App Icon 512x512 --}}
                                                <div class="col-lg-4 col-sm-4 col-md-4 fevicon_card_bot_padd">
                                                    <label><b>Web App Icon (512x512)</b> <small>(PNG, Recommended Dimensions: 512X512 pixels)</small></label>
                                                    <div class="img_box">
                                                        <img id="preview_512"
                                                            src="{{ isset($settings[Constants::FAVICON_512]) ? $settings[Constants::FAVICON_512] : '/assets/images/image_placeholder.png' }}"
                                                            style="height:100px">
                                                    </div>
                                                    <input type="file" class="file_bor_none" name="{{ Constants::FAVICON_512 }}"
                                                        id="web_512_input" accept="image/png"
                                                        onchange="previewImage('web_512_input', 'preview_512')">
                                                    @error(Constants::FAVICON_512)
                                                        <div class="error">{{ $message }}</div>
                                                    @enderror
                                                </div>

                                                {{-- Web App Icon 512x512 --}}
                                                <div class="col-lg-4 col-sm-4 col-md-4 fevicon_card_bot_padd">
                                                    <label for="favicon_ico"><b>Favicon (ICO)</b> <small>(Max
                                                            15KB)</small></label>
                                                    <div class="img_box">
                                                        <img id="preview_favicon_ico"
                                                            src="{{ isset($settings[Constants::FAVICON_ICO]) ? $settings[Constants::FAVICON_ICO] : '/assets/images/image_placeholder.png' }}"
                                                            style="height:100px">
                                                    </div>
                                                    <input type="file" class="file_bor_none" name="{{ Constants::FAVICON_ICO }}"
                                                        id="favicon_ico_input" accept=".ico,image/x-icon"
                                                        onchange="previewImage('favicon_ico_input', 'preview_favicon_ico')">
                                                    @error(Constants::FAVICON_ICO)
                                                        <div class="error">{{ $message }}</div>
                                                    @enderror
                                                </div>


                                                {{-- Web Manifest JSON file
                                                <div class="col-lg-6 col-sm-6 col-md-6 mt-4">
                                                    <!-- Site Manifest Upload -->
                                                    <div class="col-lg-5">
                                                        <label for="site_manifest"><b>Site Manifest File</b> <small>(JSON, Max
                                                                45KB)</small></label>
                                                        <div class="img_box">
                                                        <img id="preview_favicon_ico" src="{{ isset($settings[Constants::FAVICON_SITE_MANIFEST]) ? $settings[Constants::FAVICON_SITE_MANIFEST] : '/assets/images/image_placeholder.png' }}"
                                                            style="height:100px">
                                                        </div>
                                                        <input type="file" name="{{ Constants::FAVICON_SITE_MANIFEST }}"
                                                            id="site_manifest" accept=".webmanifest">
                                                        @error(Constants::FAVICON_SITE_MANIFEST)
                                                            <span class="error">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                </div> --}}
                                                {{-- Web Manifest JSON file --}}
                                                <div class="col-lg-4 col-sm-4 col-md-4 mt-4 fevicon_card_bot_padd">
                                                    <!-- Site Manifest Upload -->
                                                    <div class="col-lg-5 mb-4">
                                                        <label for="site_manifest">
                                                            <b>Site Manifest File</b> <small>(JSON)</small>
                                                        </label>

                                                        <div class="file-box mt-2">
                                                            @if (isset($settings[Constants::FAVICON_SITE_MANIFEST]))
                                                                <p>
                                                                    <a href="{{ $settings[Constants::FAVICON_SITE_MANIFEST] }}"
                                                                        target="_blank" class="d-flex align-items-center">
                                                                        <i class="fa fa-file-code-o fa-2x me-2"
                                                                            aria-hidden="true"></i>
                                                                        View Manifest File
                                                                    </a>
                                                                </p>
                                                            @else
                                                                <p class="text-muted d-flex align-items-center">
                                                                    <i class="fa fa-file-o fa-2x me-2" aria-hidden="true"></i>
                                                                    No manifest uploaded
                                                                </p>
                                                            @endif
                                                        </div>

                                                        <input type="file" class="file_bor_none" name="{{ Constants::FAVICON_SITE_MANIFEST }}"
                                                            id="site_manifest" accept=".webmanifest,application/json"
                                                            class="mt-2">

                                                        @error(Constants::FAVICON_SITE_MANIFEST)
                                                            <div class="text-danger">{{ $message }}</div>
                                                        @enderror
                                                    </div>
                                                </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-12 mb-4">
                                    <div class="card">
                                        <div class="card-header text-center">
                                            <h5 class="mb-0" style="text-decoration: none;">SEO Section</h5>
                                        </div>
                                        <div class="card-body mb-4">
                                            <div class="row">

                                                <div class="col-lg-6 col-md-6 col-sm-6 mt-2">
                                                    <label for="inputTitle" class="form-label">SEO Title</label>
                                                    <input type="text"
                                                        value="{{ isset($settings[Constants::SEO_TITLE]) ? $settings[Constants::SEO_TITLE] : '' }}"
                                                        class="form-control" id="inputTitle"
                                                        name="{{ Constants::SEO_TITLE }}">
                                                    @error(Constants::SEO_TITLE)
                                                        <span class="error">{{ $message }}</span>
                                                    @enderror
                                                </div>

                                                <div class="col-lg-6 col-md-6 col-sm-6 mt-2">
                                                    <label for="inputTitle" class="form-label">SEO Key</label>
                                                    <input type="text"
                                                        value="{{ isset($settings[Constants::SEO_KEY]) ? $settings[Constants::SEO_KEY] : '' }}"
                                                        class="form-control" id="inputTitle"
                                                        name="{{ Constants::SEO_KEY }}">
                                                    @error(Constants::SEO_KEY)
                                                        <span class="error">{{ $message }}</span>
                                                    @enderror
                                                </div>

                                                <div class="col-lg-6 col-md-6 col-sm-6 mt-2">
                                                    <label for="inputTitle" class="form-label">SEO Description</label>
                                                    {{-- <input type="text" value="{{ isset($settings['seo_description']) ? $settings['seo_description'] : '' }}" class="form-control" id="inputTitle" name="settings[seo_description]" value=""> --}}
                                                    <textarea id="inputTitle" class="form-control" name="{{ Constants::SEO_DESCRIPTION }}" rows="7"
                                                        cols="50">{{ isset($settings[Constants::SEO_DESCRIPTION]) ? $settings[Constants::SEO_DESCRIPTION] : '' }}</textarea>
                                                    @error(Constants::SEO_DESCRIPTION)
                                                        <span class="error">{{ $message }}</span>
                                                    @enderror
                                                </div>

                                                <div class="col-lg-6 col-sm-6 col-md-6 mt-2">
                                                    <label for="preview_seo_image"><b>SEO Image</b> <small>(PNG,Dimensions:630X1200 pixels,Max:2MB)</small></label>
                                                    <div class="img_box">
                                                        <img id="preview_seo_image"
                                                            src="{{ isset($settings[Constants::SEO_IMAGE]) ? $settings[Constants::SEO_IMAGE] : '/assets/images/image_placeholder.png' }}"
                                                            style="height:100px">
                                                    </div>
                                                    <input type="file" name="{{ Constants::SEO_IMAGE }}"
                                                        id="seo_image_input" accept="image/*"
                                                        onchange="previewImage('seo_image_input','preview_seo_image')">
                                                    @error(Constants::SEO_IMAGE)
                                                        <div class="error">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-12">
                                    <div class="form-group text-center">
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
            const websiteUrl = document.getElementById('websiteUrl');
            const customType = '{{ Constants::TYPE_CUSTOM }}';


            // Function to handle both change and click events
            function handleTypeChange() {
                if (typeSelect.value == customType) {
                    websiteUrl.style.display = 'block';
                } else {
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

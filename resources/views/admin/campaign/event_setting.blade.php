@extends('admin.layout.app')
@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/mail.css') }}">
    @php
        use App\Utils\Constants;
        $placeholders = Constants::PLACEHOLDERS;
        $activeTab = request()->active_tab;
        $user_type = Auth::user()->user_type;
    @endphp
            <div class="row justify-content-center">
                <div class="col-lg-11 col-md-11 col-sm-12 px-0">
                    <div class="card">
                        <div class="card-header d-flex p-0">
                            <h3 class="card-title p-3">Event Settings</h3>
                            <ul class="nav nav-pills ml-auto p-2">
                                <li class="nav-item">
                                    <a class="nav-link {{ $activeTab == 'tab_1' ? 'show active' : ($activeTab == '' ? 'show active' :'') }}" data-toggle="pill" href="#tab_1">Events</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ $activeTab == 'tab_2' ? 'show active' : '' }}" data-toggle="pill" href="#tab_2"> Connections</a>
                                </li>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="tab-content">
                                <!-- /.tab-pane -->
                                <div class="tab-pane fade {{ $activeTab == 'tab_1' ? 'show active' : ($activeTab == '' ? 'show active' :'') }}" id="tab_1">
                                    <div class="col-lg-12">
                                        <div class="card-body">
                                            <form action="{{ route('event.setting.update',['campaign'=>$campaign->slug]) }}" method="post" enctype="multipart/form-data"class="row">
                                                @csrf
                                                <input type="hidden" name="id" value="{{ $campaign->id }}">
                                                <input type="hidden" name="active_tab" id="active_tab_1" value="tab_1">
                                                <div class="col-lg-6 col-md-6">
                                                    <div class=" box-bg">
                                                        <div class="bg_color row">
                                                            <div class="col-lg-12 p-0">
                                                                <div class="col-sm-12 col-md-12 col-lg-12">
                                                                    <div class="row">
                                                                        <div class="col-md-12 col-lg-12">
                                                                            <div class="form-group">
                                                                                <label for="exampleInputName1">Name</label>
                                                                                <input type="text" class="form-control" id="campaign_name" placeholder="Enter name"
                                                                                    name="name" value="{{$campaign->name}}">
                                                                            </div>
                                                                            @error('name')
                                                                                <span class="error">{{ $message }}</span>
                                                                            @enderror
                                                                        </div>
                                                                        <div class="col-md-12 col-lg-12">
                                                                            <div class="form-group">
                                                                                <label for="event-url">Url</label>
                                                                                <input type="url" class="form-control" id="event-url-show"
                                                                                    placeholder="Enter Event Url" name="url" value="{{ $campaign->event_url}}" readonly>
                                                                            </div>
                                                                            @error('url')
                                                                                <span class="error">{{ $message }}</span>
                                                                            @enderror
                                                                        </div>
                                                                        <div class="col-md-12 col-lg-12">
                                                                            <div class="form-group">
                                                                                <label for="start_date">Start Date</label>
                                                                                <input type="datetime-local" class="form-control" id="start_date" placeholder="Select start date"
                                                                                    name="start_date" value="{{$campaign->start_date}}">
                                                                            </div>
                                                                            @error('start_date')
                                                                                <span class="error">{{ $message }}</span>
                                                                            @enderror
                                                                        </div>
                                                                        <div class="col-md-12 col-lg-12">
                                                                            <div class="form-group">
                                                                                <label for="end_date">End Date</label>
                                                                                <input type="datetime-local" class="form-control" id="end_date" placeholder="Select End date "
                                                                                    name="end_date" value="{{$campaign->end_date}}">
                                                                            </div>
                                                                            @error('end_date')
                                                                                <span class="error">{{ $message }}</span>
                                                                            @enderror
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="row">
                                                        <div class="col-lg-12 col-md-12">
                                                            <div class=" box-bg">
                                                                <div class="bg_color row">
                                                                    <div class="col-lg-12 p-0">
                                                                        <div class="col-sm-12 col-md-12 col-lg-12">
                                                                            <div class="form-group">
                                                                                <label for="kioskDescription" class="form-label">Description</label>
                                                                                <textarea id="event_description" name="description"   placeholder="Enter the text here...">
                                                                                    {{ $campaign->intro_text }}
                                                                                </textarea>
                                                                                @error('description')
                                                                                    <div class="error mt-2">{{ $message }}</div>
                                                                                @enderror
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="row">
                                                        <div class="col-lg-12 col-md-12">
                                                            <div class=" box-bg">
                                                                <div class="bg_color row">
                                                                    <div class="col-lg-12 p-0">
                                                                        <div class="col-sm-12 col-md-12 col-lg-12">
                                                                            <div class="form-group">
                                                                                <label for="ean_code_instructions" class="form-label">EAN Code Prize Claim Instructions(<small class="text-muted"><i>Replace variable: <b>**Shop**</b></i></small>)</label>
                                                                                <textarea id="ean_code_instructions" name="ean_code_prize_claim_instructions" placeholder="Enter the text here...">{{ $campaign->prize_instruction_ean_code_prizes }}</textarea>
                                                                                @error('ean_code_prize_claim_instructions')
                                                                                    <div class="error mt-2">{{ $message }}</div>
                                                                                @enderror
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="row">
                                                        <div class="col-lg-12 col-md-12">
                                                            <div class=" box-bg">
                                                                <div class="bg_color row">
                                                                    <div class="col-lg-12 p-0">
                                                                        <div class="col-sm-12 col-md-12 col-lg-12">
                                                                            <div class="form-group">
                                                                               <label for="unique_code_instructions" class="form-label">Unique Code Prize Claim Instructions(<small class="text-muted"><i>Replace variable: <b>**Shop**</b></i></small>)</label>
                                                                                <textarea id="unique_code_instructions" name="unique_code_prize_claim_instructions" placeholder="Enter the text here...">{{ $campaign->prize_instruction_unique_code_prizes }}</textarea>
                                                                                @error('unique_code_prize_claim_instructions')
                                                                                    <div class="error mt-2">{{ $message }}</div>
                                                                                @enderror
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>


                                                    <div class="row">
                                                        <div class="col-sm-12 col-md-12 col-lg-12">
                                                            <div class=" box-bg">
                                                                <div class="bg_color row">
                                                                    <div class="col-lg-12 p-0">
                                                                        <div class="col-sm-12 col-md-12 col-lg-12">
                                                                            <div class="form-group">
                                                                                <label for="name" class="form-label d-flex align-items-center justify-content-between"><span>Promotions Checkbox Label</span>
                                                                                    <div class="form-check form-switch">
                                                                                        <input type="hidden" name="is_show_promotions_checkbox" value="0">
                                                                                        <input class="form-check-input" type="checkbox" 
                                                                                            id="show_promotions_checkbox_label" name="is_show_promotions_checkbox" 
                                                                                            value="1"  {{ $campaign->is_show_promotions_checkbox ? 'checked' : '' }}>
                                                                                        <label class="form-check-label" for="show_promotions_checkbox_label">Hide</label>
                                                                                    </div>
                                                                                    </label>
                                                                                <textarea id="promotions_checkbox_label" name="promotions_checkbox_label" class="form-control privacy-label" rows="1"
                                                                                    placeholder="Enter the text here...">{{ $campaign->promotions_checkbox_label }}</textarea>
                                                                                @error('promotions_checkbox_label')
                                                                                    <span class="error">{{ $message }}</span>
                                                                                @enderror
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                {{--------- Right DIV ----------}}

                                                <div class="col-lg-6 col-md-6">
                                                    <div class="row">
                                                        <div class="col-lg-12 col-md-12">
                                                            <div class=" box-bg">
                                                                <div class="bg_color row">
                                                                    <div class="col-lg-12 p-0">
                                                                        <div class="row">
                                                                            <div class="col-sm-12 col-md-12 col-lg-12">
                                                                                <div class="form-group">
                                                                                    <label for="exampleSelectBorder">Select Logo Type</label>
                                                                                    <select class="custom-select form-control" id="exampleSelectBorder" name="logo_type"
                                                                                        style="width:100%;">
                                                                                        <option value="{{ Constants::IMAGE }}" {{ $campaign->logo_type == Constants::IMAGE ? 'selected' : '' }}>
                                                                                        Image
                                                                                        </option>
                                                                                        <option value="{{ Constants::VIDEO }}" {{ $campaign->logo_type == Constants::VIDEO ? 'selected' : '' }}>
                                                                                        Video
                                                                                        </option>
                                                                                    </select>
                                                                                    @error('logo_type')
                                                                                        <span class="error">{{ $message }}</span>
                                                                                    @enderror
                                                                                </div>
                                                                            </div>

                                                                            <div class="col-sm-12 col-md-6 col-lg-6" id="eventLogo">
                                                                                <label for="inputNamedImage3" class="form-label"><b>Logo</b><small class="text-muted">(Minimum Resolution: <strong>600×600 px</strong>)</small></label>
                                                                                <div class="img_box">
                                                                                    {{-- <img id="imagePreview_thumb3" src="{{ asset('/storage/' . $campaign->header_logo) }}" alt=""
                                                                                        style="height:100px"> --}}
                                                                                    <img id="imagePreview_thumb3" src="{{ $campaign->header_logo }}" alt=""
                                                                                        style="height:100px" onerror="this.onerror=null;this.src='{{ asset('assets/images/image_placeholder.png') }}';">
                                                                                </div>
                                                                                <div class="form-group" id="campaign_logo">
                                                                                    <input type="file" class=" file_bor_none mt-1" id="inputNamedImage3" name="logo"
                                                                                        accept="image/*"
                                                                                        onchange="previewImage('inputNamedImage3','imagePreview_thumb3')">
                                                                                </div>
                                                                                @error('logo')
                                                                                    <span class="error">{{ $message }}</span>
                                                                                @enderror
                                                                            </div>



                                                                            <div class="col-sm-12 col-md-6 col-lg-6" id="eventVideo" style="display: none;">
                                                                                <label for="inputNamedImage2" class="form-label"><b>Video</b>&nbsp;<small>(Accepts MP4.
                                                                                        Max file size 4 MB.)</small></label>
                                                                                <div class="img_box">
                                                                                    <!-- Video preview element -->
                                                                                    <video id="videoPreview_thumb2" width="200px" height="100px" controls>
                                                                                        {{-- <source src="{{ asset('/storage/' . $campaign->header_video) }}" type="video/mp4"> --}}
                                                                                        <source src="{{ $campaign->header_video }}" type="video/mp4">
                                                                                        Your browser does not support the video tag.
                                                                                    </video>
                                                                                </div>
                                                                                <div class="form-group" id="video">
                                                                                    <input type="file" class="file_bor_none mt-1" id="inputNamedImage2" name="video"
                                                                                        accept="video/*"
                                                                                        onchange="previewVideo('inputNamedImage2','videoPreview_thumb2')">
                                                                                </div>
                                                                                @error('video')
                                                                                    <span class="error">{{ $message }}</span>
                                                                                @enderror
                                                                            </div>



                                                                            <div class="col-sm-12 col-md-6 col-lg-6" id="eventPdf">
                                                                                <label for="inputNamedImagePdf" class="form-label">
                                                                                    <b> Privacy Policy</b>&nbsp;
                                                                                    <small><i class="text-info">(PDF only)</i></small>
                                                                                </label>
                                                                                <div class="img_box">
                                                                                    @if(!empty($campaign->privacy_policy))
                                                                                        <a href="{{ asset('/storage/' . $campaign->privacy_policy) }}" target="_blank" download>
                                                                                            <img id="imagePreview_pdf"
                                                                                                src="{{ asset('assets/images/pdf_placeholder.png') }}"
                                                                                                alt="Download PDF"
                                                                                                style="height:100px; cursor:pointer;"
                                                                                                onerror="this.onerror=null;this.src='{{ asset('assets/images/image_placeholder.png') }}';">
                                                                                        </a>
                                                                                    @else
                                                                                        <img id="imagePreview_pdf"
                                                                                            src="{{ asset('assets/images/image_placeholder.png') }}"
                                                                                            alt=""
                                                                                            style="height:100px">
                                                                                    @endif
                                                                                </div>
                                                                                <div class="form-group" id="campaign_logo">
                                                                                    <input type="file" class="file_bor_none mt-1" id="inputNamedImagePdf" name="event_privacy_policy"
                                                                                        accept="application/pdf"
                                                                                        onchange="previewPdf('inputNamedImagePdf','imagePreview_pdf')">
                                                                                        @if(!empty($campaign->privacy_policy))
                                                                                            <a href="{{ asset('/storage/' . $campaign->privacy_policy) }}"
                                                                                            class="btn btn-sm btn-outline-primary event-privacy-policy"
                                                                                            target="_blank">
                                                                                            Preview PDF
                                                                                            </a>
                                                                                        @endif
                                                                                    @error('event_privacy_policy')
                                                                                        <span class="error">{{ $message }}</span>
                                                                                    @enderror
                                                                                </div>
                                                                            </div>

                                                                            <div class="col-sm-12 col-md-12 col-lg-12">
                                                                                <div class="form-group">
                                                                                    <label for="exampleSelectBorder1">Select TagLine Type</label>
                                                                                    <select class="custom-select form-control" id="exampleSelectBorder1" name="tagline_type"
                                                                                        style="width:100%;">
                                                                                    <option value="{{ Constants::IMAGE }}" {{  $campaign->tagline_type == Constants::IMAGE ? 'selected' : '' }}>
                                                                                            Image
                                                                                    </option>
                                                                                    <option value="{{ Constants::VIDEO }}" {{ $campaign->tagline_type == Constants::VIDEO ? 'selected' : '' }}>
                                                                                        Video
                                                                                        </option>
                                                                                    </select>
                                                                                    @error('tagline_type')
                                                                                        <span class="error">{{ $message }}</span>
                                                                                    @enderror
                                                                                </div>
                                                                            </div>


                                                                            <div class="col-sm-12 col-md-6 col-lg-6" id="taglineImage">
                                                                                <label for="inputNamedImage4" class="form-label"><b>TagLine Image</b><small class="text-muted">(Minimum Resolution: <strong>600×600 px</strong>)</small></label>
                                                                                <div class="img_box">
                                                                                    {{-- <img id="imagePreview_thumb4" src="{{ asset('/storage/' . $campaign->tagline_image) }}" alt=""
                                                                                        style="height:100px"> --}}
                                                                                    <img id="imagePreview_thumb4" src="{{ $campaign->tagline_image }}" alt=""
                                                                                    style="height:100px" onerror="this.onerror=null;this.src='{{ asset('assets/images/image_placeholder.png') }}';">
                                                                                </div>
                                                                                <div class="form-group" id="campaign_logo">
                                                                                    <input type="file" class=" file_bor_none mt-1" id="inputNamedImage4" name="tagline_image"
                                                                                        accept="image/*"
                                                                                        onchange="previewImage('inputNamedImage4','imagePreview_thumb4')">
                                                                                </div>
                                                                                @error('tagline_image')
                                                                                    <span class="error">{{ $message }}</span>
                                                                                @enderror

                                                                            </div>

                                                                            <div class="col-sm-12 col-md-6 col-lg-6" id="taglineVideo" style="display: none;">
                                                                                <label for="inputNamedImage5" class="form-label"><b>TagLine Video</b>&nbsp;<small>(Accepts MP4.
                                                                                        Max file size 4 MB.)</small></label>
                                                                                <div class="img_box video_padd_top">
                                                                                    <!-- Video preview element -->
                                                                                    <video id="videoPreview_thumb5" width="200px" height="100px" controls>
                                                                                        {{-- <source src="{{ asset('/storage/' . $campaign->tagline_video) }}" type="video/mp4"> --}}
                                                                                        <source src="{{ $campaign->tagline_video }}" type="video/mp4">
                                                                                        Your browser does not support the video tag.
                                                                                    </video>
                                                                                </div>
                                                                                <div class="form-group" id="video">
                                                                                    <input type="file" class="file_bor_none mt-1" id="inputNamedImage5" name="tagline_video"
                                                                                        accept="video/*"
                                                                                        onchange="previewVideo('inputNamedImage5','videoPreview_thumb5')">
                                                                                </div>
                                                                                @error('tagline_video')
                                                                                    <span class="error">{{ $message }}</span>
                                                                                @enderror
                                                                            </div>

                                                                            <div class="col-sm-12 col-md-6 col-lg-6">
                                                                                <label for="inputNamedImage1" class="form-label"><b>Second Logo</b>&nbsp;<small>(Accepts
                                                                                        JPG,PNG,JPEG Format. Max file size 20 MB.)</small></label>
                                                                                <div class="img_box">
                                                                                    {{-- <img id="imagePreview_thumb1" src="{{ asset('/storage/' . $campaign->footer_logo) }}" alt=""
                                                                                        style="height:100px"  onerror="this.onerror=null;this.src='{{ asset('assets/images/image_placeholder.png') }}';"> --}}
                                                                                    <img id="imagePreview_thumb1" src="{{ $campaign->footer_logo }}" alt=""
                                                                                        style="height:100px"  onerror="this.onerror=null;this.src='{{ asset('assets/images/image_placeholder.png') }}';">
                                                                                </div>
                                                                                <div class="form-group" id="image">
                                                                                    <input type="file" class=" file_bor_none mt-1" id="inputNamedImage1" name="second_logo"
                                                                                        accept="image/*"
                                                                                        onchange="previewImage('inputNamedImage1','imagePreview_thumb1')">
                                                                                </div>
                                                                                @error('second_logo')
                                                                                    <span class="error">{{ $message }}</span>
                                                                                @enderror
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-lg-12 col-md-12">
                                                                        <div class=" box-bg">
                                                                            <div class="bg_color row">
                                                                                <div class="col-lg-12 p-0">
                                                                                    <div class="col-sm-12 col-md-12 col-lg-12">
                                                                                        <div class="form-group">
                                                                                            <label for="spinFlowDescription" class="form-label">Spin Flow Title</label>
                                                                                            <textarea id="spinFlowDescription" name="spin_flow_title" class="form-control" rows="2"
                                                                                                placeholder="Enter the text here...">{{ $campaign->spin_flow_title }}</textarea>
                                                                                            @error('spin_flow_title')
                                                                                                <div class="error mt-2">{{ $message }}</div>
                                                                                            @enderror
                                                                                        </div>
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-lg-12 col-md-12">
                                                                        <div class=" box-bg">
                                                                            <div class="bg_color row">
                                                                                <div class="col-lg-12 p-0">
                                                                                    <div class="col-sm-12 col-md-12 col-lg-12">
                                                                                        <div class="form-group">
                                                                                            <label for="generalFlowDescription" class="form-label">General Flow Title</label>
                                                                                            <textarea id="generalFlowDescription" name="general_flow_title" class="form-control" rows="2"
                                                                                                placeholder="Enter the text here...">{{ $campaign->general_flow_title }}</textarea>
                                                                                            @error('general_flow_title')
                                                                                                <div class="error mt-2">{{ $message }}</div>
                                                                                            @enderror
                                                                                        </div>
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>

                                                                    <div class="col-lg-12 col-md-12">
                                                                        <div class=" box-bg">
                                                                            <div class="bg_color row">
                                                                                <div class="col-lg-12 p-0">
                                                                                    <div class="col-sm-12 col-md-12 col-lg-12">
                                                                                        <div class="form-group">
                                                                                            <label for="name" class="form-label d-flex align-items-center justify-content-between"><span>Privacy Policy Checkbox Label</span>
                                                                                                <div class="form-check form-switch">
                                                                                                    <input type="hidden" name="is_show_privacy_policy_checkbox" value="0">
                                                                                                    <input class="form-check-input" type="checkbox" 
                                                                                                        id="show_privacy_policy_checkbox_label" name="is_show_privacy_policy_checkbox" 
                                                                                                        value="1"  {{ $campaign->is_show_privacy_policy_checkbox ? 'checked' : '' }}>
                                                                                                    <label class="form-check-label" for="show_privacy_policy_checkbox_label">Hide</label>
                                                                                                </div>
                                                                                                </label>
                                                                                            <textarea id="privacy_policy_checkbox_label" name="privacy_policy_checkbox_label" class="form-control privacy-label" rows="1"
                                                                                                placeholder="Enter the text here...">{{ $campaign->privacy_policy_checkbox_label }}</textarea>
                                                                                            @error('privacy_policy_checkbox_label')
                                                                                                <span class="error">{{ $message }}</span>
                                                                                            @enderror
                                                                                        </div>
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>

                                                                    {{-- <div class="col-sm-12 col-md-12 col-lg-12" id="image">
                                                                        <div class="card p-4 justify-content-center">
                                                                            <div class="form-group">
                                                                                <label class="form-label" for="standard_ratio">Standard Prize Distribution Ratio</label>
                                                                                <input id="standard_ratio" class="form-control" type="text"
                                                                                    placeholder="Enter Standard Prize Ratio" name="standard_prize_distribution_ratio"
                                                                                    value="{{ $campaign->standard_prize_ratio }}">
                                                                                    @error('standard_prize_distribution_ratio')
                                                                                    <span class="error">{{ $message }}</span>
                                                                                @enderror
                                                                            </div>
                                                                            <div class="form-group">
                                                                                <label for="premium_ratio" class="form-label">Premium Prize Distribution Ratio</label>
                                                                                <input id="premium_ratio" class="form-control" type="text"
                                                                                    placeholder="Enter Premium Prize Ratio" name="premium_prize_distribution_ratio"
                                                                                    value="{{ $campaign->premium_prize_ratio }}">
                                                                                    @error('premium_prize_distribution_ratio')
                                                                                    <span class="error">{{ $message }}</span>
                                                                                @enderror
                                                                            </div>
                                                                            <div id="ratio-error" class="text-danger" style="display:none;"></div>
                                                                        </div>
                                                                    </div> --}}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-lg-12 col-md-12" id="select-shop-div">
                                                    <div class=" box-bg">
                                                        <div class="bg_color row">
                                                            <div class="col-lg-12 p-0">
                                                                <div class="col-sm-12 col-md-12 col-lg-12 mt-2">
                                                                    <div class="form-group">
                                                                        <label class="form-label">Select Shop <span id="selectedCount" class="text-primary">(0 selected)</span></label>
                                                                        {{-- Select/Deselect All Buttons --}}
                                                                        {{-- <div class="form-check mb-2">
                                                                            <input class="form-check-input" type="checkbox" id="toggleAllSubCampaigns">
                                                                            <label class="form-check-label" for="toggleAllSubCampaigns">Select All</label>
                                                                        </div> --}}
                                                                    <div>
                                                                    <div class="row">
                                                                        @foreach($shops as $shop)
                                                                                <div class="col-12 col-md-4">
                                                                                    <div class="form-check">
                                                                                        <input
                                                                                            class="form-check-input shop-required select-shop"
                                                                                            type="radio"
                                                                                            name="shop[]"
                                                                                            id="shop{{ $shop->id }}"
                                                                                            value="{{ $shop->id }}"
                                                                                            {{
                                                                                            $campaign->shops->contains('id', $shop->id) ? 'checked' : ''
                                                                                            }}
                                                                                            {{ $shop->is_active == 0 ? 'disabled' : '' }}
                                                                                        >
                                                                                        <label class="form-check-label" for="shop{{ $shop->id }}">
                                                                                            {{ $shop->name }}
                                                                                        </label>
                                                                                    </div>
                                                                                </div>
                                                                        @endforeach
                                                                    </div>
                                                                        @error('shop')
                                                                            <span class="error">{{ $message }}</span>
                                                                        @enderror
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="row card mt-3">
                                                    <div class="card-header">
                                                        <h5 class="">End Event Content</h5>
                                                        <div class="card-tools">
                                                        </div>
                                                    </div>
                                                    <div class="card-body my-3">
                                                        <div class="row">
                                                            <div class="form-group col-md-12">
                                                                <label for="end_event_title">Title</label>
                                                                <div class="d-flex align-items-center">
                                                                    <input type="text" class="form-control" id="end_event_title" name="end_event_title"
                                                                        value="{{ $campaign->end_event_title ?? '' }}" placeholder="Enter title">
                                                                </div>

                                                                @error('end_event_title')
                                                                    <span class="error">{{ $message }}</span>
                                                                @enderror
                                                            </div>
                                                            <div class="form-group col-md-12">
                                                                <label for="end_event_description">Description</label>
                                                                <div class="d-flex align-items-center">
                                                                    <textarea class="form-control" id="end_event_description" name="end_event_description" placeholder="Enter description">{{ $campaign->end_event_description ?? '' }}</textarea>
                                                                </div>

                                                                @error('end_event_description')
                                                                    <span class="error">{{ $message }}</span>
                                                                @enderror
                                                            </div>
                                                            <div class="form-group col-md-6">
                                                                <label for="end_event_instagram_url" class="form-label">Instagram url</label>
                                                                <div class="d-flex align-items-center">
                                                                    <input type="text" class="form-control" id="end_event_instagram_url" name="end_event_instagram_url"
                                                                        value="{{ $campaign->end_event_instagram_url ?? '' }}" placeholder="Enter URL"">
                                                                </div>

                                                                @error('end_event_instagram_url')
                                                                    <span class="error">{{ $message }}</span>
                                                                @enderror
                                                            </div>
                                                            <div class="form-group col-md-6">
                                                                <label for="end_event_facebook_url" class="form-label">Facebook url</label>
                                                                <div class="d-flex align-items-center">
                                                                    <input type="text" class="form-control" id="end_event_facebook_url" name="end_event_facebook_url"
                                                                        value="{{ $campaign->end_event_facebook_url ?? '' }}" placeholder="Enter URL">
                                                                </div>

                                                                @error('end_event_facebook_url')
                                                                    <span class="error">{{ $message }}</span>
                                                                @enderror
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="row">
                                                    <div class="col-lg-6 col-md-8 col-sm-12">
                                                        <div class="row box-bg">
                                                            <div class="bg_color width100 m-0">
                                                                <div class="col-lg-12">
                                                                    <div class="row">
                                                                        <!-- Test Mode Toggle Section -->
                                                                        <div class="col-12 mt-2">
                                                                            <div class="form-group d-flex align-items-center justify-content-between">
                                                                                <label class="mb-0 mr-2" for="testModeSwitch">Test Mode</label>
                                                                                <div class="custom-control custom-switch">
                                                                                    <input type="hidden" name="test_mode" value="0">
                                                                                    <input type="checkbox" class="custom-control-input" id="testModeSwitch" name="test_mode" value="1" {{$campaign->is_test_mode == 1 ? 'checked' : '' }}>
                                                                                    <label class="custom-control-label" for="testModeSwitch"></label>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                        <!-- Test Mode Password Section -->
                                                                        <div class="col-12 mt-3" id="testModePasswordSection" >
                                                                            <div class="form-group d-flex align-items-center justify-content-between">
                                                                                <label for="testModePassword" class="mb-0">Test Mode Password</label>
                                                                            <div class="form-group mt-4">
                                                                                <input type="text" class="form-control" id="testModePassword" name="test_mode_password" placeholder="Enter test mode password" value="{{ $campaign->test_mode_password }}">
                                                                            </div>
                                                                        </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-lg-6 col-md-6 m-auto">
                                                        <div class=" box-bg">
                                                            <div class="bg_color row">
                                                                <div class="col-lg-12 p-0">
                                                                    <div class="row">
                                                                        <div class="col-sm-12 col-md-12 col-lg-12 mt-2">
                                                                            <div class="form-group d-flex justify-content-center align-items-center">
                                                                                <label class="mb-0 mr-2" for="customSwitch3">Active</label>
                                                                                <div class="custom-control custom-switch">
                                                                                    <input type="hidden" name="is_active" value="0">
                                                                                    <input type="checkbox" class="custom-control-input" id="customSwitch3"  name="is_active"  value="1" {{ $campaign->is_active == '1' ? 'checked' : '' }}>
                                                                                    <label class="custom-control-label" for="customSwitch3"></label>
                                                                                </div>
                                                                            </div>
                                                                        </div>

                                                                        <div class="col-12 m-auto justify-content-center d-flex mb-2">
                                                                            <button type="submit" class="btn btn-primary btn_submit theme-color ">Submit</button>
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

                                <!-- /.tab-pane -->
                                <div class="tab-pane fade {{ $activeTab == 'tab_2' ? 'show active' : '' }}" id="tab_2">
                                    <div class="card">
                                        <div class="col-lg-12">
                                            <div class="card-body">
                                                <div class="col-lg-12 ">
                                                    <form action="{{ route('event.setting.update',['campaign' => $campaign->slug]) }}" method="post" id="item-add-form"
                                                        enctype="multipart/form-data">
                                                        @csrf
                                                        <input type="hidden" name="id" value="{{ $campaign->id }}">
                                                        <input type="hidden" name="campaign_id" value="{{ request()->campaign->id }}">
                                                        <input type="hidden" name="active_tab" id="active_tab_2" value="tab_2">
                                                        <div class="row g-3 d-flex justify-content-center">
                                                            <div class="col-lg-12 mb-2">
                                                                <div class=" box-bg">
                                                                    <div class="row">
                                                                        <div class="col-lg-12 p-0">
                                                                            <div class="row">
                                                                                <div class="col-md-6 col-lg-6">
                                                                                    <div class="form-group">
                                                                                            <label for="event-url"> Url</label>
                                                                                            <input type="url" class="form-control" id="event-url"
                                                                                                placeholder="Enter Event Url" name="url" value="{{ $campaign->event_url}}">
                                                                                    </div>
                                                                                    @error('url')
                                                                                        <span class="error">{{ $message }}</span>
                                                                                    @enderror
                                                                                </div>


                                                                                <div class="col-md-6 col-lg-6">
                                                                                    <div class="form-group">
                                                                                            <label for="shop-url"> Shop Url</label>
                                                                                            <input type="url" class="form-control" id="shop-url"
                                                                                                placeholder="Enter Shop Url" name="shop_url" value="{{ $campaign->shop_url }}">
                                                                                    </div>
                                                                                    @error('shop_url')
                                                                                        <span class="error">{{ $message }}</span>
                                                                                    @enderror
                                                                                </div>

                                                                                @if($user_type == Constants::USER_TYPE_SUPER_ADMIN)
                                                                                    <div class="col-md-6 col-lg-6">
                                                                                        <div class="form-group">
                                                                                            <label for="ip_address">IP Address</label>
                                                                                            <input type="text" class="form-control" id="ip_address" placeholder="Enter IP address"
                                                                                                name="ip_address" value="{{ old('ip_address', $campaign->ip_address ?? '') }}">
                                                                                        </div>
                                                                                        @error('ip_address')
                                                                                            <span class="error">{{ $message }}</span>
                                                                                        @enderror
                                                                                    </div>

                                                                                    <div class="col-md-6 col-lg-6  col-sm-12">
                                                                                        <div class="form-group">
                                                                                            <label for="sender-email">Sender Email</label>
                                                                                            <input type="email" class="form-control" id="sender-email"
                                                                                                placeholder="Enter sender email" name="sender_email" value="{{  $campaign->sender_email }}">
                                                                                        </div>
                                                                                        @error('sender_email')
                                                                                            <span class="error">{{ $message }}</span>
                                                                                        @enderror
                                                                                    </div>


                                                                                    <div class="col-md-6 col-lg-6  col-sm-12">
                                                                                        <div class="form-group">
                                                                                            <label for="sender-name">Sender Name</label>
                                                                                            <input type="text" class="form-control" id="sender-name"
                                                                                                placeholder="Enter sender name" name="sender_name" value="{{  $campaign->sender_name }}">
                                                                                        </div>
                                                                                        @error('sender_name')
                                                                                            <span class="error">{{ $message }}</span>
                                                                                        @enderror
                                                                                    </div>


                                                                                    <div class="col-md-6 col-lg-6  col-sm-12">
                                                                                        <div class="form-group">
                                                                                            <label for="sender-api-key">Sendgrid Api Key</label>
                                                                                            <input type="text" class="form-control" id="sender-api-key"
                                                                                                placeholder="Enter sendgrid api key" name="sendgrid_api_key" value="{{  $campaign->sendgrid_api_key }}">
                                                                                        </div>
                                                                                        @error('sendgrid_api_key')
                                                                                            <span class="error">{{ $message }}</span>
                                                                                        @enderror
                                                                                    </div>

                                                                                    <div class="col-md-6 col-lg-6  col-sm-12">
                                                                                        <div class="form-group">
                                                                                            <label for="google-tag-manager-key">Google Tag Manager Key</label>
                                                                                            <input type="text" class="form-control" id="google-tag-manager-key"
                                                                                                placeholder="Enter Google Tag Manager key" name="google_tag_manager_key" value="{{  $campaign->tag_manager_key }}">
                                                                                        </div>
                                                                                        @error('google_tag_manager_key')
                                                                                            <span class="error">{{ $message }}</span>
                                                                                        @enderror
                                                                                    </div>


                                                                                @endif
                                                                                <div class="col-12 m-auto justify-content-center d-flex mb-2">
                                                                                    <button type="submit" class="btn btn-primary btn_submit theme-color ">Submit</button>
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
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

@endsection
@section('scripts')
<script src="{{asset('assets/admin/js/summernote-bs4.min.js')}}"></script>
<script src="{{ asset('assets/admin/js/summernoteeditor.js?v=1.0.0') }}"></script>
<script>
            const toggleAll = document.getElementById('toggleAllSubCampaigns');
            const shopInputs = document.querySelectorAll('input[name="shop[]"]');
            const selectedCount = document.getElementById('selectedCount');
            const placeholders =  {!! json_encode(Constants::PLACEHOLDERS) !!};


            // Update the selected count
            function updateShopCount() {
                const selected = document.querySelectorAll('input[name="shop[]"]:checked').length;
                selectedCount.textContent = `(${selected} selected)`;
            }

            // Check/uncheck all based on "Select All" toggle
            if (toggleAll) {
                toggleAll.addEventListener('change', function () {
                    shopInputs.forEach(input => {
                        if (!input.disabled) {
                            input.checked = this.checked;
                        }
                    });
                    updateShopCount();
                });
            }

            // On individual checkbox change
            shopInputs.forEach(input => {
                input.addEventListener('change', () => {
                    updateShopCount();

                    if (toggleAll) {
                        // If all non-disabled inputs are checked, check toggleAll
                        const allChecked = [...shopInputs]
                            .filter(chk => !chk.disabled)
                            .every(chk => chk.checked);
                        toggleAll.checked = allChecked;
                    }
                });
            });
            // Initial state
            updateShopCount();
            if (toggleAll) {
                toggleAll.checked = [...shopInputs]
                    .filter(chk => !chk.disabled)
                    .every(chk => chk.checked); // Set toggle state on load
            }
              $('a[data-toggle="pill"]').on('shown.bs.tab', function (e) {
                const target = $(e.target).attr("href").replace("#", "");
                $('#active_tab').val(target); // Update hidden input
            });
                selectAllFunction('.select-shop', 'select_all', 'deselect_all');
                function selectAllFunction(selectClass, selectAllValue = 'select_all', deselectAllValue = 'deselect_all') {
                    $(document).on('change', selectClass, function () {
                        const select = $(this);
                        const values = select.val() || [];

                        if (values.includes(selectAllValue)) {
                            // Select all real options (excluding control options)
                            select.find('option').each(function () {
                                const val = $(this).val();
                                if (val !== selectAllValue && val !== deselectAllValue) {
                                    $(this).prop('selected', true);
                                } else {
                                    $(this).prop('selected', false);
                                }
                            });
                            select.trigger('change');
                        }

                        if (values.includes(deselectAllValue)) {
                            // Deselect all
                            select.find('option').prop('selected', false);
                            select.trigger('change');
                        }
                    });
                }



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
        function previewPdf(inputId, imgId) {
            const input = document.getElementById(inputId);
            const preview = document.getElementById(imgId);
            const file = input.files[0];
            if (file) {
                if (file.type === "application/pdf") {
                    // Show PDF placeholder
                    preview.src = "/assets/images/pdf_placeholder.png"; // Use your PDF icon path
                    preview.style.display = 'block';
                } else if (file.type.startsWith("image/")) {
                    // Show image preview
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        preview.src = e.target.result;
                        preview.style.display = 'block';
                    };
                    reader.readAsDataURL(file);
                } else {
                    // Unsupported file type
                    preview.src = "/assets/images/image_placeholder.png";
                    preview.style.display = 'block';
                }
            } else {
                preview.src = "/assets/images/image_placeholder.png";
                preview.style.display = 'block';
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

        document.addEventListener('DOMContentLoaded', function () {
        function setupToggle(selectId, imageId, videoId, imageConst, videoConst) {
            const typeSelect = document.getElementById(selectId);
            const image = document.getElementById(imageId);
            const video = document.getElementById(videoId);
            function handleTypeChange() {
                if (typeSelect.value === videoConst) {
                    image.style.display = 'none';
                    video.style.display = 'block';
                } else {
                    image.style.display = 'block';
                    video.style.display = 'none';
                }
            }
            typeSelect.addEventListener('change', handleTypeChange);
            typeSelect.addEventListener('click', handleTypeChange);
            handleTypeChange();
        }

        const imageConstant = '{{ Constants::IMAGE }}';
        const videoConstant = '{{ Constants::VIDEO }}';

        setupToggle('exampleSelectBorder', 'eventLogo', 'eventVideo', imageConstant, videoConstant);
        setupToggle('exampleSelectBorder1', 'taglineImage', 'taglineVideo', imageConstant, videoConstant);
    });
    @if(request('show_shop'))
    <script>
        window.onload = function() {
            var el = document.getElementById('select-shop-div');
            if (el) {
                el.scrollIntoView({ behavior: 'smooth' });
            }
        }
    </script>
    @endif
        document.addEventListener('DOMContentLoaded', function () {
    // Show error on change of standard or premium ratio
    function validateRatio() {
        const standardInput = document.getElementById('standard_ratio');
        const premiumInput = document.getElementById('premium_ratio');
        const errorDiv = document.getElementById('ratio-error');
        if (!standardInput || !premiumInput || !errorDiv) return;

        const standard = parseInt(standardInput.value) || 0;
        const premium = parseInt(premiumInput.value) || 0;
        if ((standard + premium) > 100) {
            errorDiv.textContent = 'Sum of Standard and Premium Prize Distribution Ratio should not be greater than 100.';
            errorDiv.style.display = 'block';
        } else {
            errorDiv.textContent = '';
            errorDiv.style.display = 'none';
        }
    }

    // Defensive: only add listeners if elements exist
    const standardInput = document.getElementById('standard_ratio');
    const premiumInput = document.getElementById('premium_ratio');
    if (standardInput) standardInput.addEventListener('input', validateRatio);
    if (premiumInput) premiumInput.addEventListener('input', validateRatio);

    // Use a more robust selector for the form
    const form = document.querySelector('form[action*="event.setting.update"]');
    if (form) {
        form.addEventListener('submit', function(e) {
            validateRatio();
            const errorDiv = document.getElementById('ratio-error');
            if (errorDiv && errorDiv.style.display === 'block') {
                e.preventDefault();
            }
        });
    }
});
</script>
@endsection

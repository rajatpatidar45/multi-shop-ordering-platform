@extends('admin.layout.app')
@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/mail.css') }}">
@php
    use Carbon\Carbon;
    use App\Utils\Constants;
    use App\Models\Prize;
    $campaignStartFormatted = $campaignStart ? \Carbon\Carbon::parse($campaignStart)->format('Y-m-d\TH:i') : '';
    $campaignEndFormatted = $campaignEnd ? \Carbon\Carbon::parse($campaignEnd)->format('Y-m-d\TH:i') : '';
    $user_type = Auth::user()->user_type;
    $placeholders = Constants::PLACEHOLDERS;
    $activeTab = old('tab', 'campaign'); 
    $priorityInfoIcon = $is_past_or_current_subcampaign ? '<i class="fa fa-info-circle ml-2"
        tabindex="0"
        style="cursor:pointer;color: #ffc107;"
        data-toggle="popover"
        data-placement="top"
        data-content="<span style=\'color: #dc3545;\'><strong>Caution:</strong>Current and past campaigns cannot be updated, as modifying these affects the application flow.</span>"></i>' : '';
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
                        Once these are unlinked, you’ll be able to inactivate the campaign.
                    </p>
                @endif
                @if(session('type') == 'delete')
                    <p class="mb-0" style="color: #856404;">
                        Once these are unlinked, you’ll be able to delete the campaign.
                    </p>
                @endif
            </div>
        </div>
    @endif

<section class="section">
    <div class="wrapper p-4">
        <div class="container">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Edit Campaign</h5>
                    <div class="row">
                        <div class="col-sm-12 col-md-12 col-lg-12 text-center mb-3" id="activeSwitch">
                            <div class="row d-flex justify-content-end">
                                <div class="form-group d-flex  align-items-center ml-2">
                                    <form action="{{ route('campaign.destroy', ['campaign' => request()->campaign->slug, 'id' => $sub_campaign->id]) }}"
                                        method="post">
                                        @method('DELETE')
                                        @csrf
                                        <button type="button"
                                            class="btn btn-danger ml-2   {{ $is_past_or_current_subcampaign == 1 ? 'disabled' : 'delete-campaign' }}"><i
                                                class="fa fa-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    @component('admin.utils.sub_campaign_nav')@endcomponent
                    {{-- Tabs Content --}}
                        <div class="tab-content" id="campaignTabsContent">
                            {{-- ========================= CAMPAIGN TAB ========================= --}}
                       
                            <div class="tab-pane fade {{ $activeTab == 'campaign' ? 'show active' : '' }}" id="campaign" role="tabpanel" aria-labelledby="campaign-tab">
                                <form
                                action={{ route('campaign.update', ['campaign' => request()->campaign->slug, 'id' => $sub_campaign->id]) }}
                                method="post" enctype="multipart/form-data" class="row">
                                @csrf
                                <input type="hidden" name="campaign_id" value="{{ request()->campaign->id }}">
                                <input type="hidden" name="tab" value="campaign">
                                <div class="col-lg-12 col-md-12">
                                    <div class="box-bg">
                                        <div class="bg_color row">
                                            <div class="col-lg-12 p-0">

                                                <!-- Title, Dates, Weights, Ratios -->
                                                <div class="row">
                                                    <!-- Title and Dates -->
                                                    <div class="col-3">
                                                        <div class="row">
                                                            <!-- Title -->
                                                            <div class="col-sm-12 col-lg-12 col-md-8">
                                                                <div class="form-group">
                                                                    <label for="title" class="form-label">Title</label>
                                                                    <input type="text" class="form-control" id="title"
                                                                        placeholder="Enter title" name="title"
                                                                        value="{{ $sub_campaign->title }}">
                                                                    @error('title')
                                                                        <span class="error">{{ $message }}</span>
                                                                    @enderror
                                                                </div>
                                                            </div>

                                                            <!-- Start Date -->
                                                            <div class="col-sm-12 col-lg-12 col-md-8">
                                                                <div class="form-group">
                                                                    <label for="start_date">Start Date {!! $priorityInfoIcon !!}</label>
                                                                    <input type="datetime-local" class="form-control" id="start_date"
                                                                        placeholder="Select start date" name="start_date"
                                                                        value="{{ $sub_campaign->start_date }}"
                                                                        min="{{ $campaignStartFormatted }}" max="{{ $campaignEndFormatted }}" {{ $is_past_or_current_subcampaign == 1 ? 'disabled' : '' }}>
                                                                </div>
                                                                @error('start_date')
                                                                    <span class="error">{{ $message }}</span>
                                                                @enderror
                                                            </div>

                                                            <!-- End Date -->
                                                            <div class="col-sm-12 col-lg-12 col-md-8">
                                                                <div class="form-group">
                                                                    <label for="end_date">End Date {!! $priorityInfoIcon !!}</label>
                                                                    <input type="datetime-local" class="form-control" id="end_date"
                                                                        placeholder="Select End date" name="end_date"
                                                                        value="{{ $sub_campaign->end_date }}"
                                                                        min="{{ $campaignStartFormatted }}" max="{{ $campaignEndFormatted }}"   {{ $is_past_or_current_subcampaign == 1 ? 'disabled' : '' }}>
                                                                </div>
                                                                @error('end_date')
                                                                    <span class="error">{{ $message }}</span>
                                                                @enderror
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Standard Prize Priority Weights -->
                                                    <div class="col-4">
                                                        <label class="form-label font-weight-bold mb-2">
                                                            Standard Prize Priority Weights
                                                            {!! $is_past_or_current_subcampaign
                                                                ? $priorityInfoIcon
                                                                : '<i class="fa fa-info-circle ml-2"
                                                                    tabindex="0"
                                                                    style="cursor:pointer;color: #ffc107;"
                                                                    data-toggle="popover"
                                                                    data-placement="top"
                                                                    data-content="<span style=\'color: #dc3545;\'><strong>Caution:</strong> Modifying the priority weight settings will directly impact the distribution logic for standard prizes. Please proceed with care, as changes here may lead to unintended behavior in prize allocation.</span>"></i>'
                                                            !!}
                                                        </label>

                                                        <div class="row">
                                                            <!-- Priority 1 -->
                                                            <div class="col-sm-12 col-lg-12 col-md-8">
                                                                <div class="form-group">
                                                                    <div class="input-group input-border">
                                                                        <div class="input-group-prepend">
                                                                            <label class="input-group-text" for="priority1_weight"><b>Priority 1</b></label>
                                                                        </div>
                                                                        <input type="number"
                                                                            class="form-control {{ $user_type == Constants::USER_TYPE_ADMIN ? 'readonly-input' : '' }}"
                                                                            id="priority1_weight"
                                                                            placeholder="Enter Priority 1 Weight" name="priority1_weight"
                                                                            value="{{ $sub_campaign_priority_weights->where('priority', 1)->first()->weight ?? '' }}"
                                                                            min="1" step="1"
                                                                            {{ $user_type == Constants::USER_TYPE_ADMIN ? 'readonly' : '' }}  {{ $is_past_or_current_subcampaign == 1 ? 'disabled' : '' }}>
                                                                    </div>
                                                                    @error('priority1_weight')
                                                                        <span class="error">{{ $message }}</span>
                                                                    @enderror
                                                                </div>
                                                            </div>

                                                            <!-- Priority 2 -->
                                                            <div class="col-sm-12 col-lg-12 col-md-8 mt-2">
                                                                <div class="form-group">
                                                                    <div class="input-group input-border">
                                                                        <div class="input-group-prepend">
                                                                            <label class="input-group-text" for="priority2_weight"><b>Priority 2</b></label>
                                                                        </div>
                                                                        <input type="number"
                                                                            class="form-control {{ $user_type == Constants::USER_TYPE_ADMIN ? 'readonly-input' : '' }}"
                                                                            id="priority2_weight"
                                                                            placeholder="Enter Priority 2 Weight" name="priority2_weight"
                                                                            value="{{ $sub_campaign_priority_weights->where('priority', 2)->first()->weight ?? '' }}"
                                                                            min="1" step="1"
                                                                            {{ $user_type == Constants::USER_TYPE_ADMIN ? 'readonly' : '' }}  {{ $is_past_or_current_subcampaign == 1 ? 'disabled' : '' }}>
                                                                    </div>
                                                                    @error('priority2_weight')
                                                                        <span class="error">{{ $message }}</span>
                                                                    @enderror
                                                                </div>
                                                            </div>

                                                            <!-- Priority 3 -->
                                                            <div class="col-sm-12 col-lg-12 col-md-8 mt-2">
                                                                <div class="form-group">
                                                                    <div class="input-group input-border">
                                                                        <div class="input-group-prepend">
                                                                            <label class="input-group-text" for="priority3_weight"><b>Priority 3</b></label>
                                                                        </div>
                                                                        <input type="number"
                                                                            class="form-control {{ $user_type == Constants::USER_TYPE_ADMIN ? 'readonly-input' : '' }}"
                                                                            id="priority3_weight"
                                                                            placeholder="Enter Priority 3 Weight" name="priority3_weight"
                                                                            value="{{ $sub_campaign_priority_weights->where('priority', 3)->first()->weight ?? '' }}"
                                                                            min="1" step="1"
                                                                            {{ $user_type == Constants::USER_TYPE_ADMIN ? 'readonly' : '' }}  {{ $is_past_or_current_subcampaign == 1 ? 'disabled' : '' }}>
                                                                    </div>
                                                                    @error('priority3_weight')
                                                                        <span class="error">{{ $message }}</span>
                                                                    @enderror
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Prize Distribution Ratio -->
                                                    <div class="col-5">
                                                        <div class="justify-content-center">
                                                            <label class="form-label" for="standard_ratio">Prize Distribution Ratio</label>
                                                            <div class="row standard-prize">
                                                                <div class="col-6 px-2">
                                                                    <div class="input-group input-border">
                                                                        <div class="input-group-prepend">
                                                                            <label class="input-group-text" for="standard_ratio"><b>Standard</b></label>
                                                                        </div>
                                                                        <input id="standard_ratio"
                                                                            class="form-control {{ $user_type == Constants::USER_TYPE_ADMIN ? 'readonly-input' : '' }}"
                                                                            type="number" placeholder="Enter Standard Prize Ratio"
                                                                            name="standard_prize_distribution_ratio" min="1" max="100"
                                                                            value="{{ $sub_campaign->standard_prize_ratio }}"
                                                                            {{ $user_type == Constants::USER_TYPE_ADMIN ? 'readonly' : '' }}   {{ $is_past_or_current_subcampaign == 1 ? 'disabled' : '' }} required>
                                                                    </div>
                                                                </div>

                                                                <div class="col-6 px-2">
                                                                    <div class="input-group input-border">
                                                                        <div class="input-group-prepend">
                                                                            <label class="input-group-text" for="premium_ratio"><b>Premium</b></label>
                                                                        </div>
                                                                        <input id="premium_ratio"
                                                                            class="form-control {{ $user_type == Constants::USER_TYPE_ADMIN ? 'readonly-input' : '' }}"
                                                                            type="number" placeholder="Enter Premium Prize Ratio"
                                                                            name="premium_prize_distribution_ratio" min="1" max="100"
                                                                            value="{{ $sub_campaign->premium_prize_ratio }}"
                                                                            {{ $user_type == Constants::USER_TYPE_ADMIN ? 'readonly' : '' }}  {{ $is_past_or_current_subcampaign == 1 ? 'disabled' : '' }} required>
                                                                    </div>
                                                                </div>

                                                                @error('premium_prize_distribution_ratio')
                                                                    <span class="error">{{ $message }}</span>
                                                                @enderror
                                                            </div>

                                                            <div id="ratio-error" class="text-danger" style="display:none;"></div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Active Switch -->
                                                <div class="row">
                                                    <div class="col-sm-12 col-md-12 col-lg-12">
                                                        <div class="form-group d-flex justify-content-center align-items-center">
                                                            <label class="mb-0 mr-2" for="switchActive">Active</label>
                                                            <div class="custom-control custom-switch">
                                                                <input type="hidden" name="is_active" value="0">
                                                                <input type="checkbox" class="custom-control-input"
                                                                    id="switchActive" name="is_active" value="1"
                                                                    {{ $sub_campaign->is_active == '1' ? 'checked' : '' }}>
                                                                <label class="custom-control-label" for="switchActive"></label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Buttons -->
                                                <div class="col-lg-12 col-md-6 col-sm-6 mt-2">
                                                    <div class="form-group text-center">
                                                        <a href="{{ route('campaign.index', ['campaign' => request()->campaign->slug]) }}"
                                                            class="btn btn_submit btn-secondary">Go Back</a>
                                                        <button type="submit" class="btn btn-primary btn_submit theme-color mx-2">Submit</button>
                                                    </div>
                                                </div>

                                            </div>
                                        </div>
                                    </div>
                                </div>
                                </form>
                            </div>
                            {{-- ========================= CONSOLATION TAB ========================= --}}
                            <div class="tab-pane fade {{ $activeTab == 'consolation' ? 'show active' : '' }}" id="consolation" role="tabpanel" aria-labelledby="consolation-tab">
                                 <form action={{ route('campaign.update', ['campaign' => request()->campaign->slug, 'id' => $sub_campaign->id]) }}
                                    method="post" enctype="multipart/form-data" class="row">
                                @csrf
                                <input type="hidden" name="tab" value="consolation">
                                <input type="hidden" name="campaign_id" value="{{ request()->campaign->id }}">
                                <div class="col-sm-12 col-lg-12 col-md-12">
                                    <div class="box-bg">
                                    <div class="bg_color row">
                                        <div class="col-lg-12">
                                            <div class='row'>
                                                <div class="col-12">
                                                    <input type="hidden" name="question_id" value="{{ $question->id ?? '' }}">
                                                    <!-- Question Input -->
                                                    <div class="form-group">
                                                        <label for="question" class="form-label">Add Question</label>
                                                        <input type="text" class="form-control" id="question" name="question"
                                                            placeholder="Enter question" value="{{ $question->title ?? old('question') }}">
                                                        @error('question')
                                                            <span class="error text-danger">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                </div>                                        
                                                
                                                <div class="col-12">
                                                    <!-- Options Inputs with Radio Buttons -->
                                                    <div class="form-group">
                                                        <label class="form-label">Options</label>
                                                        <div class="row">
                                                            @for ($i = 0; $i < 3; $i++)
                                                                <input type="hidden" name="answer_id[]" value="{{ $answers[$i]->id ?? '' }}">
                                                                <div class="col-md-4 col-sm-6 mb-2">
                                                                    <div class="input-group">
                                                                        <div class="input-group-prepend">
                                                                            <div class="input-group-text">
                                                                                <input type="radio" 
                                                                                    name="correct_option" 
                                                                                    value="{{ $i + 1 }}"
                                                                                    {{ (old('correct_option') == $i + 1) || (!old('correct_option') && isset($answers[$i]) && $answers[$i]->is_correct) ? 'checked' : '' }}>
                                                                            </div>
                                                                        </div>
                                                                        <input type="text" 
                                                                            class="form-control campaignborder" 
                                                                            name="options[{{ $i + 1 }}]" 
                                                                            placeholder="Option {{ $i + 1 }}" 
                                                                            value="{{ old('options.'.($i + 1), $answers[$i]->title ?? '') }}">
                                                                    </div>
                                                                    @error('options.'.($i+1))
                                                                        <span class="error text-danger">{{ $message }}</span>
                                                                    @enderror
                                                                </div>
                                                            @endfor
                                                        </div>

                                                        {{-- Show correct_option error only once for the group --}}
                                                        @error('correct_option')
                                                            <span class="error text-danger">{{ $message }}</span>
                                                        @enderror
                                                    </div>
                                                </div>

                                                
                                                <div class="col-lg-12 col-md-12 col-sm-12">
                                                    <div class="box-bg">
                                                        <div class="bg_color row">
                                                            <div class="col-lg-12 p-0">
                                                            <div class="form-group">
                                                                <label for="QnaDescription" class="form-label">QNA Title</label>
                                                                <textarea id="QnaDescription" name="qna_title" class="form-control" rows="2"
                                                                    placeholder="Enter the text here...">{{ $sub_campaign->qna_title ?? old('qna_title') }}</textarea>
                                                                @error('qna_title')
                                                                    <div class="error mt-2">{{ $message }}</div>
                                                                @enderror
                                                            </div>
                                                        </div>
                                                    </div>    
                                                </div> 
                                                
                                                 @if(!empty($get_consolation_prizes) && $sub_campaign->is_qna_enabled == 1)
                                                    <div class="card mt-4" id="consolationPrizeSections">
                                                        <div class="card-body py-2">
                                                            <label  class="form-label">Consolation Prize</label>
                                                            <div class="col-lg-12 col-md-12">
                                                                <div class="box-bg">
                                                                    <div class="row">
                                                                        <div class="col-lg-12 p-0">
                                                                            <div class="table-responsive">
                                                                                <table id="winnersTable12" class="table table-striped table-bordered text-center">
                                                                                    <thead>
                                                                                        <tr>
                                                                                            <th>#</th>
                                                                                            <th class="sticky-short-label">Short Label</th>
                                                                                            <th>Type</th>
                                                                                            <th>Status</th>
                                                                                            <th># Shops</th>
                                                                                            <th># Categories</th>
                                                                                            <th># Campaigns</th>
                                                                                            <th>Ean Code </th>
                                                                                            <th>Barcode</th>
                                                                                            <th>Image</th>
                                                                                            <th>Total Quantity</th>
                                                                                            <th>Cost</th>
                                                                                        </tr>
                                                                                    </thead>
                                                                                    <tbody>
                                                                                            <tr>
                                                                                                <td>{{ 1 }}</td>
                                                                                                <td  class="sticky-short-label">
                                                                                                    {{ $get_consolation_prizes->title }}
                                                                                                    @if($get_consolation_prizes->is_sticky_prize)
                                                                                                        <span class="badge badge-warning" title="Sticky Prize">Sticky</span>
                                                                                                        @if($get_consolation_prizes->sticky_week)
                                                                                                            <span class="badge badge-info ml-1" title="Sticky Week">Week {{ $get_consolation_prizes->sticky_week }}</span>
                                                                                                        @endif
                                                                                                    @endif
                                                                                                </td>
                                                                                                <td>{{ $get_consolation_prizes->type == Prize::STANDARD_PRIZE ? 'Standard' : ($get_consolation_prizes->type == Prize::PREMIUM_PRIZE ? 'Premium' : ($get_consolation_prizes->type == Prize::SPECIAL_PRIZE ? 'Special' :'Consolation')) }}</td>
                                                                                                <td class="text-center">
                                                                                                    <span class="{{ $get_consolation_prizes->is_active == 0 ? 'badge bg-danger' : 'badge bg-success' }}">
                                                                                                        {{ $get_consolation_prizes->is_active == 0 ? 'Inactive' : 'Active' }}
                                                                                                    </span>
                                                                                                </td>
                                                                                                <td>{{ count($get_consolation_prizes->shops) }}</td>
                                                                                                <td>{{ count($get_consolation_prizes->categories) }}</td>
                                                                                                @php
                                                                                                    $titles = $get_consolation_prizes->subCampaigns->pluck('title')->filter()->all();
                                                                                                    sort($titles, SORT_NATURAL | SORT_FLAG_CASE); // Sort alphabetically, case-insensitive
                                                                                                    $chunks = array_chunk($titles, 4);
                                                                                                    $popover = implode('<br>', array_map(function($chunk) {
                                                                                                        return implode(', ', $chunk);
                                                                                                    }, $chunks));
                                                                                                @endphp
                                                                                                <td>
                                                                                                    <span
                                                                                                        tabindex="0"
                                                                                                        style="cursor:pointer;"
                                                                                                        data-toggle="popover"
                                                                                                        data-html="true"
                                                                                                        data-trigger="hover"
                                                                                                        title="Campaigns"
                                                                                                        data-content="{!! $popover !!}">
                                                                                                        {{ count($get_consolation_prizes->subCampaigns) }}
                                                                                                    </span>
                                                                                                </td>
                                                                                                <td>{{ $get_consolation_prizes->ean_code }}</td>
                                                                                                <td>
                                                                                                    @if ($get_consolation_prizes->type == Prize::STANDARD_PRIZE || $get_consolation_prizes->type == Prize::CONSOLATION_PRIZE || ($get_consolation_prizes->type == Prize::PREMIUM_PRIZE && $get_consolation_prizes->premium_prize_type == Prize::PREMIUM_PRIZE_TYPE_EAN_CODE ))
                                                                                                        <img src="{{ $get_consolation_prizes->barcode_url }}"
                                                                                                        class="{{ $get_consolation_prizes->barcode_url ? '' : 'img-fluid edit-qr-image' }}"
                                                                                                        onerror="this.onerror=null; this.src='{{ asset('/assets/images/image_placeholder.png') }}';"
                                                                                                        alt="Prize barcode">
                                                                                                    @else
                                                                                                        {{'Unique Code'}}
                                                                                                    @endif
                                                                                                </td>
                                                                                                <td>
                                                                                                    <img src="{{ $get_consolation_prizes->image }}"
                                                                                                        class="img-fluid  edit-qr-image"
                                                                                                        onerror="this.onerror=null; this.src='{{ asset('/assets/images/image_placeholder.png') }}';"
                                                                                                        alt="media">
                                                                                                </td>
                                                                                                <td>{{ $get_consolation_prizes->quantity }}</td>
                                                                                                <td>{{ $get_consolation_prizes->price }}</td>
                                                                                            </tr>
                                                                                        </tbody>
                                                                                </table>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endif


                                            <!-- Active Switch -->
                                                <div class="row">
                                                    <div class="col-sm-12 col-md-12 col-lg-12">
                                                        <div class="form-group d-flex justify-content-center align-items-center">
                                                            <label class="mb-0 mr-2" for="switchActive1">Consolation Active</label>
                                                            <div class="custom-control custom-switch">
                                                                <input type="hidden" name="is_qna_enabled" value="0">
                                                                <input type="checkbox" class="custom-control-input"
                                                                    id="switchActive1" name="is_qna_enabled" value="1"
                                                                    {{ $sub_campaign->is_qna_enabled == '1' ? 'checked' : '' }}>
                                                                <label class="custom-control-label" for="switchActive1"></label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Buttons -->
                                                <div class="col-lg-12 col-md-6 col-sm-6 mt-2">
                                                    <div class="form-group text-center">
                                                        <a href="{{ route('campaign.index', ['campaign' => request()->campaign->slug]) }}"
                                                            class="btn btn_submit btn-secondary">Go Back</a>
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
        </div>
    </div>
</section>
@endsection
@section('scripts')
<script src="{{asset('assets/admin/js/summernote-bs4.min.js')}}"></script>
<script src="{{ asset('assets/admin/js/summernoteeditor.js?v=1.0.0') }}"></script>
<script src="{{ asset('assets/admin/js/action.js') }}"></script>
<script>
   
    $(document).ready(function() {
        $('#QnaDescription_placeholder_dropdown').hide();
    });
    $('#switchActive1').on('change', function() {
        var checkedValue  = $(this).is(':checked')
        if (checkedValue) {
            $('#consolationPrizeSections').show();
        } else {
            $('#consolationPrizeSections').hide();
        }
    });
    const placeholders =  {!! json_encode(Constants::PLACEHOLDERS) !!};
    inactiveCheckboxHandler('.inactive-subcampaign', {
        warningTitle: 'Inactivate Campaign',
        warningText: 'Are you sure you want to inactive this campaign?',
        adminErrorTitle: 'Permission Denied',
        adminErrorText: 'Only Super Admin can inactivate this campaign.',
        confirmButtonText: 'Yes, inactivate campaign!'
    });

    deleteActionHandler('.delete-campaign', {
        confirmTitle: 'Delete Campaign',
        confirmText: 'Are you sure you want to delete this campaign?',
        adminuserText: 'Only Super Admin can delete this campaign.',
        confirmButtonText: 'Yes, delete campaign!'
    });
    function initPopovers() {
                $('[data-toggle="popover"]').popover({
                    trigger: 'hover',
                    placement: 'top',
                    container: 'body',
                    html: true
                });
            }
            // Initialize popover for campaign count on hover
    initPopovers();

    // add pop for priority weights changes

    let priorityWeightsOriginal = {
        1: $('input[name="priority1_weight"]').val(),
        2: $('input[name="priority2_weight"]').val(),
        3: $('input[name="priority3_weight"]').val()
    };

    let priorityWeightsChanged = false;

    $('input[name="priority1_weight"], input[name="priority2_weight"], input[name="priority3_weight"]').on('input', function() {
        const p1 = $('input[name="priority1_weight"]').val();
        const p2 = $('input[name="priority2_weight"]').val();
        const p3 = $('input[name="priority3_weight"]').val();
        priorityWeightsChanged = (
            p1 != priorityWeightsOriginal[1] ||
            p2 != priorityWeightsOriginal[2] ||
            p3 != priorityWeightsOriginal[3]
        );
    });

    $('form').on('submit', function(e) {
        if (priorityWeightsChanged) {
            e.preventDefault();
            swal.fire({
                title: 'Are you sure?',
                text: "You have changed priority weights. This will affect standard prize allocation logic. Do you want to continue?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, update'
            }).then((result) => {
                if (result.isConfirmed) {
                    priorityWeightsChanged = false;
                    $(this).submit();
                }
            });
        }
    });

    $(document).on('click', '.delete-prize', function(event) {
        console.log('clicked delete-prize');
        event.preventDefault();
        let form = $(this).closest('form');
        swal.fire({
            title: 'Are you sure?',
            text: "Do you want to delete this Campaign?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, delete Campaign!'
        }).then((response) => {
            if (response.isConfirmed) {
                form.submit();
            }
        })
    });
    </script>
@endsection

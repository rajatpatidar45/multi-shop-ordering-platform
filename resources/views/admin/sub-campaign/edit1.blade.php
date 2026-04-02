@extends('admin.layout.app')
@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/mail.css') }}">
@php
    use Carbon\Carbon;
    use App\Utils\Constants;
    $campaignStartFormatted = $campaignStart ? \Carbon\Carbon::parse($campaignStart)->format('Y-m-d\TH:i') : '';
    $campaignEndFormatted = $campaignEnd ? \Carbon\Carbon::parse($campaignEnd)->format('Y-m-d\TH:i') : '';
    $user_type = Auth::user()->user_type;
     $placeholders = Constants::PLACEHOLDERS;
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
        <div class="row justify-content-around">
            <div class="container">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Edit Campaign</h5>
                        @component('admin.utils.sub_campaign_nav')
                        @endcomponent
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
                        <form
                            action={{ route('campaign.update', ['campaign' => request()->campaign->slug, 'id' => $sub_campaign->id]) }}
                            method="post" enctype="multipart/form-data" class="row">
                            @csrf
                            <input type="hidden" class="form-control" id="campaign_id" name="campaign_id"
                                value="{{ request()->campaign->id }}">

                            <div class="col-lg-12 col-md-12">
                                <div class=" box-bg">
                                    <div class="bg_color row">
                                        <div class="col-lg-12 p-0">
                                            <div class="row">
                                                <div class="col-3">
                                                        <div class="row ">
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
                                                            <div class="col-sm-12 col-lg-12 col-md-8">
                                                                <div class="form-group">
                                                                    <label for="start_date">Start Date {!! $priorityInfoIcon !!}</label>
                                                                    <input type="datetime-local" class="form-control " id="start_date"
                                                                        placeholder="Select start date" name="start_date"
                                                                        value="{{ $sub_campaign->start_date }}" min="{{ $campaignStartFormatted }}" max="{{ $campaignEndFormatted }}" >
                                                                </div>
                                                                @error('start_date')
                                                                    <span class="error">{{ $message }}</span>
                                                                @enderror
                                                            </div>
                                                            <div class="col-sm-12 col-lg-12 col-md-8">
                                                                <div class="form-group">
                                                                    <label for="end_date">End Date {!! $priorityInfoIcon !!}</label>
                                                                    <input type="datetime-local" class="form-control " id="end_date"
                                                                        placeholder="Select End date " name="end_date"
                                                                        value="{{ $sub_campaign->end_date }}" min="{{ $campaignStartFormatted }}" max="{{ $campaignEndFormatted }}">
                                                                </div>
                                                                @error('end_date')
                                                                    <span class="error">{{ $message }}</span>
                                                                @enderror
                                                            </div>
                                                        </div>
                                                </div>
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
                                                    <!-- Priority Weights Row -->
                                                    <div class="row">
                                                        <div class="col-sm-12 col-lg-12 col-md-8">
                                                            <div class="form-group">
                                                                <div class="input-group input-border">
                                                                    <div class="input-group-prepend">
                                                                        <label class="input-group-text" for="priority1_weight"><b>Priority 1</b></label>
                                                                    </div>
                                                                    <input type="number" class="form-control {{$user_type == Constants::USER_TYPE_ADMIN ? 'readonly-input' : ''}} " id="priority1_weight"
                                                                        placeholder="Enter Priority 1 Weight" name="priority1_weight"
                                                                        value="{{ $sub_campaign_priority_weights->where('priority', 1)->first()->weight ?? '' }}" min="1" step="1"  {{$user_type == Constants::USER_TYPE_ADMIN ? 'readonly' : ''}}>
                                                                </div>
                                                                @error('priority1_weight')
                                                                    <span class="error">{{ $message }}</span>
                                                                @enderror
                                                            </div>
                                                        </div>
                                                        <div class="col-sm-12 col-lg-12 col-md-8 mt-2">
                                                            <div class="form-group">
                                                                <label></label>
                                                                <div class="input-group input-border">
                                                                    <div class="input-group-prepend">
                                                                        <label class="input-group-text" for="priority2_weight"><b>Priority 2</b></label>
                                                                    </div>
                                                                    <input type="number" class="form-control {{$user_type == Constants::USER_TYPE_ADMIN ? 'readonly-input' : ''}} " id="priority2_weight"
                                                                        placeholder="Enter Priority 2 Weight" id="priority2_weight" name="priority2_weight" 
                                                                        value="{{ $sub_campaign_priority_weights->where('priority', 2)->first()->weight ?? ''  }}" min="1" step="1"  {{$user_type == Constants::USER_TYPE_ADMIN ? 'readonly' : ''}}>
                                                                </div>
                                                                @error('priority2_weight')
                                                                    <span class="error">{{ $message }}</span>
                                                                @enderror
                                                            </div>
                                                        </div>
                                                        <div class="col-sm-12 col-lg-12 col-md-8 mt-2">
                                                            <div class="form-group">
                                                                <label></label>
                                                                <div class="input-group input-border">
                                                                    <div class="input-group-prepend">
                                                                        <label class="input-group-text" for="priority3_weight"><b>Priority 3</b></label>
                                                                    </div>
                                                                    <input type="number" class="form-control  {{$user_type == Constants::USER_TYPE_ADMIN ? 'readonly-input' : ''}} " id="priority3_weight"
                                                                        placeholder="Enter Priority 3 Weight" id="priority3_weight" name="priority3_weight" 
                                                                        value="{{ $sub_campaign_priority_weights->where('priority', 3)->first()->weight ?? '' }}" min="1" step="1"  {{$user_type == Constants::USER_TYPE_ADMIN ? 'readonly' : ''}}>
                                                                </div>
                                                                @error('priority3_weight')
                                                                    <span class="error">{{ $message }}</span>
                                                                @enderror
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-5">
                                                    <div class="justify-content-center">
                                                            <label class="form-label" for="standard_ratio">Prize Distribution Ratio</label>
                                                        <div class="row standard-prize ">
                                                            <div class="col-6 px-2">
                                                                <div class="input-group input-border">
                                                                    <div class="input-group-prepend">
                                                                        <label class="input-group-text" for="standard_ratio"><b>Standard</b></label>
                                                                    </div>
                                                                    <input id="standard_ratio" class="form-control {{$user_type == Constants::USER_TYPE_ADMIN ? 'readonly-input' : ''}} "
                                                                    type="number" placeholder="Enter Standard Prize Ratio"
                                                                    name="standard_prize_distribution_ratio" min=1 max=100
                                                                    value="{{ $sub_campaign->standard_prize_ratio }}"  {{$user_type == Constants::USER_TYPE_ADMIN ? 'readonly' : ''}} required>
                                                                </div>
                                                            </div>
                                                            <div class="col-6 px-2">
                                                                <div class="input-group input-border">
                                                                    <div class="input-group-prepend">
                                                                        <label class="input-group-text" for="premium_ratio"><b>Premium</b></label>
                                                                    </div>
                                                                    <input id="premium_ratio" class="form-control {{$user_type == Constants::USER_TYPE_ADMIN ? 'readonly-input' : ''}} " type="number"
                                                                        placeholder="Enter Premium Prize Ratio"
                                                                        name="premium_prize_distribution_ratio" min=1 max=100
                                                                        value="{{ $sub_campaign->premium_prize_ratio }}" {{$user_type == Constants::USER_TYPE_ADMIN ? 'readonly' : ''}} required>
                                                                </div>
                                                            </div>
                                                            @error('premium_prize_distribution_ratio')
                                                                <span class="error">{{ $message }}</span>
                                                            @enderror
                                                        </div>
                                                        <div id="ratio-error" class="text-danger" style="display:none;">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div id="show-consolation-field"  style="display: none;">
                                                <div class="row">
                                                    <div class="col-12">
                                                        <!-- Question Input -->
                                                        <input type="hidden" name="question_id" value="{{ $question->id ?? '' }}">
                                                        <div class="form-group">
                                                            <label for="question" class="form-label">Add Question</label>
                                                            <input type="text" class="form-control" id="question" name="question" placeholder="Enter question" value="{{ $question->title ?? '' }}">
                                                            @error('question')
                                                                <span class="error text-danger">{{ $message }}</span>
                                                            @enderror
                                                        </div>

                                                        <!-- Options Inputs with Radio Buttons -->
                                                        <div class="form-group">
                                                            <label class="form-label">Options</label>
                                                            <div class="row">
                                                                @for ($i = 0; $i < 3; $i++)
                                                                <input type="hidden" name="answer_id[]" value="{{ $answers[$i]->id ?? '' }}">

                                                                    <div class="col-3">
                                                                        <div class="input-group mb-2">
                                                                            <div class="input-group-prepend">
                                                                                <div class="input-group-text">
                                                                                    <input type="radio" 
                                                                                        name="correct_option" 
                                                                                        value="{{$i+1}}"
                                                                                        {{ (old('correct_option') == $i+1) || (!old('correct_option') && isset($answers[$i]) && $answers[$i]->is_correct) ? 'checked' : '' }}>
                                                                                </div>
                                                                            </div>
                                                                            <input type="text" 
                                                                                class="form-control" 
                                                                                name="options[{{ $i+1 }}]" 
                                                                                placeholder="Option {{ $i+1 }}" 
                                                                                value="{{ old('options.'.($i+1), $answers[$i]->title ?? '') }}">
                                                                        </div>
                                                                        @error('options.'.$i+1)
                                                                            <span class="error text-danger">{{ $message }}</span>
                                                                        @enderror
                                                                    </div>
                                                                @endfor
                                                            </div>
                                                        </div>

                                            </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-lg-12 col-md-12 col-sm-12">
                                                        <div class=" box-bg">
                                                            <div class="bg_color row">
                                                                <div class="col-lg-12 p-0">
                                                                    <div class="col-sm-12 col-md-12 col-lg-12">
                                                                        <div class="form-group">
                                                                            <label for="QnaDescription" class="form-label">QNA Title</label>
                                                                            <textarea id="QnaDescription" name="qna_title" class="form-control" rows="2"
                                                                                placeholder="Enter the text here...">{{ $sub_campaign->qna_title }}</textarea>
                                                                            @error('qna_title')
                                                                                <div class="error mt-2">{{ $message }}</div>
                                                                            @enderror
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row"> 
                                                <div class="col-sm-6 col-md-6 col-lg-6">
                                                    <div class="form-group d-flex justify-content-center align-items-center">
                                                        <label class="mb-0 mr-2" for="switchActive">Active</label>
                                                        <div class="custom-control custom-switch">
                                                            <input type="hidden" name="is_active" value="0">
                                                            <input type="checkbox" class="custom-control-input"
                                                                id="switchActive" name="is_active" value="1"
                                                                {{ $sub_campaign->is_active == '1' ? 'checked' : '' }}  >
                                                            <label class="custom-control-label" for="switchActive"></label>
                                                        </div>
                                                    </div>
                                                </div>
                                                          
                                                <div class="col-sm-6 col-md-6 col-lg-6">
                                                    <div class="form-group d-flex ">
                                                        <label class="mb-0 mr-2" for="switchFeatured">Consolation Active</label>
                                                        <div class="custom-control custom-switch">
                                                            <input type="checkbox" class="custom-control-input"
                                                                id="switchFeatured" name="is_qna_enabled" value="{{$sub_campaign->is_qna_enabled}}"
                                                                {{ $sub_campaign->is_qna_enabled == 1 ? 'checked' : '' }}>
                                                            <label class="custom-control-label" for="switchFeatured"></label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-lg-12 col-md-6 col-sm-6 mt-2">
                                                <div class="form-group text-center">
                                                    <a href="{{ route('campaign.index', ['campaign' => request()->campaign->slug]) }}"
                                                        class="btn btn_submit btn-secondary">Go Back</a>
                                                    <button type="submit"
                                                        class="btn btn-primary btn_submit theme-color mx-2">Submit</button>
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
<script src="{{asset('assets/admin/js/summernote-bs4.min.js')}}"></script>
<script src="{{ asset('assets/admin/js/summernoteeditor.js?v=1.0.0') }}"></script>
<script src="{{ asset('assets/admin/js/action.js') }}"></script>
<script>
    $is_qna_enabled = {{ $sub_campaign->is_qna_enabled }};
        $('#switchFeatured').on('change', function() {
        var checkedValue  = $(this).is(':checked')
        console.log("Initial switchFeatured value:", checkedValue);
        if (checkedValue) {
            $(this).val(1);
        } else {
            $(this).val(0); 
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

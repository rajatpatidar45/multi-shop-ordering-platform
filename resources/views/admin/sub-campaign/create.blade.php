@extends('admin.layout.app')
@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/mail.css') }}">
    @php
        use App\Utils\Constants;
        $campaignStartFormatted = $campaignStart ? \Carbon\Carbon::parse($campaignStart)->format('Y-m-d\TH:i') : '';
        $campaignEndFormatted = $campaignEnd ? \Carbon\Carbon::parse($campaignEnd)->format('Y-m-d\TH:i') : '';
        $placeholders = Constants::PLACEHOLDERS;
    @endphp
    <section class="section">
        <div class="wrapper p-4">
            <div class="container">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Add Campaign</h5>
                    </div>
                    <div class="card-body">
                        <form action={{ route('campaign.store', ['campaign' => request()->campaign->slug]) }} method="post"
                            enctype="multipart/form-data" class="row">
                            @csrf
                            <input type="hidden" class="form-control" id="campaign_id" name="campaign_id"
                                value="{{ request()->campaign->id }}">
                            <div class="col-sm-12 col-lg-12 col-md-12">
                                <div class="box-bg">
                                    <div class="bg_color row">
                                        <div class="col-lg-12 p-0">
                                            <div class="row">
                                                <div class="col-3">
                                                    <div class="row">
                                                        <div class="col-sm-12 col-lg-12 col-md-8">
                                                            <div class="form-group">
                                                                <label for="title" class="form-label">Title</label>
                                                                <input type="text" class="form-control" id="title"
                                                                    placeholder="Enter title" name="title"
                                                                    value="{{ old('title') }}">
                                                            </div>
                                                            @error('title')
                                                                <span class="error">{{ $message }}</span>
                                                            @enderror
                                                        </div>
                                                        <div class="col-sm-12 col-lg-12 col-md-8">
                                                            <div class="form-group">
                                                                <label for="start_date">Start Date</label>
                                                                <input type="datetime-local" class="form-control"
                                                                    id="start_date" placeholder="Select start date"
                                                                    name="start_date" value="{{ old('start_date') }}"
                                                                    min="{{ $campaignStartFormatted }}"
                                                                    max="{{ $campaignEndFormatted }}">
                                                            </div>
                                                            @error('start_date')
                                                                <span class="error">{{ $message }}</span>
                                                            @enderror
                                                        </div>
                                                        <div class="col-sm-12 col-lg-12 col-md-8">
                                                            <div class="form-group">
                                                                <label for="end_date">End Date</label>
                                                                <input type="datetime-local" class="form-control"
                                                                    id="end_date" placeholder="Select End date "
                                                                    name="end_date" value="{{ old('end_date') }}"
                                                                    min="{{ $campaignStartFormatted }}"
                                                                    max="{{ $campaignEndFormatted }}">
                                                            </div>
                                                            @error('end_date')
                                                                <span class="error">{{ $message }}</span>
                                                            @enderror
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-4">
                                                    <label class="form-label font-weight-bold">
                                                        Standard Prize Priority Weights
                                                        <i class="fa fa-info-circle ml-2" tabindex="0"
                                                            style="cursor:pointer; color: #ffc107;" data-toggle="popover"
                                                            data-placement="top"
                                                            data-content="<span style='color: #dc3545;'><strong>Caution:</strong> Modifying the priority weight settings will directly impact the distribution logic for standard prizes. Please proceed with care, as changes here may lead to unintended behavior in prize allocation.</span>">
                                                        </i>
                                                    </label>
                                                    <!-- Priority Weights Row -->
                                                    <div class="row">
                                                        <div class="col-sm-12 col-lg-12 col-md-8">
                                                            <div class="form-group">
                                                                <div class="input-group input-border">
                                                                    <div class="input-group-prepend">
                                                                        <label class="input-group-text" for="priority1_weight">Priority 1</label>
                                                                    </div>
                                                                    <input type="number" class="form-control"
                                                                        id="priority1_weight"
                                                                        placeholder="Enter Priority 1 Weight"
                                                                        name="priority1_weight"
                                                                        value="{{ old('priority1_weight') }}"
                                                                        min="1" step="1">
                                                                </div>
                                                                @error('priority1_weight')
                                                                    <span class="error">{{ $message }}</span>
                                                                @enderror
                                                            </div>
                                                        </div>

                                                        <div class="col-sm-12 col-lg-12 col-md-8 mt-2">
                                                            <div class="form-group">
                                                                <label for="priority2_weight"></label>
                                                                <div class="input-group input-border">
                                                                    <div class="input-group-prepend">
                                                                        <label class="input-group-text" for="priority2_weight">Priority 2</label>
                                                                    </div>
                                                                    <input type="number" class="form-control"
                                                                        id="priority2_weight"
                                                                        placeholder="Enter Priority 2 Weight"
                                                                        name="priority2_weight"
                                                                        value="{{ old('priority2_weight') }}"
                                                                        min="1" step="1">
                                                                </div>
                                                                @error('priority2_weight')
                                                                    <span class="error">{{ $message }}</span>
                                                                @enderror
                                                            </div>
                                                        </div>

                                                        <div class="col-sm-12 col-lg-12 col-md-8 mt-2">
                                                            <div class="form-group">
                                                                <label for="priority3_weight"></label>
                                                                <div class="input-group input-border">
                                                                    <div class="input-group-prepend">
                                                                        <label class="input-group-text" for="priority3_weight">Priority 3</label>
                                                                    </div>
                                                                    <input type="number" class="form-control"
                                                                        id="priority3_weight"
                                                                        placeholder="Enter Priority 3 Weight"
                                                                        name="priority3_weight"
                                                                        value="{{ old('priority3_weight') }}"
                                                                        min="1" step="1">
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
                                                                    <input id="standard_ratio" class="form-control"
                                                                    type="number" 
                                                                    name="standard_prize_distribution_ratio" min=1 max=100
                                                                    value="{{ old('standard_prize_distribution_ratio') }}"  required>
                                                                </div>
                                                            </div>
                                                            <div class="col-6 px-2">
                                                                <div class="input-group input-border">
                                                                    <div class="input-group-prepend">
                                                                        <label class="input-group-text" for="premium_ratio"><b>Premium</b></label>
                                                                    </div>
                                                                    <input id="premium_ratio" class="form-control" type="number"
                                                                        name="premium_prize_distribution_ratio" min=1 max=100
                                                                        value="{{ old('premium_prize_distribution_ratio') }}" required>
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
                                           
                                            <div class="row">
                                                <div class="col-sm-12 col-md-12 col-lg-12">
                                                    <div class="form-group d-flex justify-content-center align-items-center">
                                                        <label class="mb-0 mr-2" for="switchActive">Active</label>
                                                        <div class="custom-control custom-switch">
                                                            <input type="hidden" name="is_active" value="0">
                                                            <input type="checkbox" class="custom-control-input"
                                                                id="switchActive" name="is_active" value="1"
                                                                {{ old('is_active') == '1' ? 'checked' : '' }}>
                                                            <label class="custom-control-label" for="switchActive"></label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                 <div class="col-lg-12 col-md-12 col-sm-12">
                                                     <div class="form-group text-center">
                                                         <a href="{{ route('campaign.index', ['campaign' => request()->campaign->slug]) }}"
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
<script src="{{asset('assets/admin/js/summernote-bs4.min.js')}}"></script>
<script src="{{ asset('assets/admin/js/summernoteeditor.js?v=1.0.0') }}"></script>
    <script>
        $(document).ready(function() {
            $('#QnaDescription_placeholder_dropdown').hide();
        });
        const placeholders =  {!! json_encode(Constants::PLACEHOLDERS) !!};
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
    </script>
@endsection

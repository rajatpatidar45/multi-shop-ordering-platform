@extends('admin.layout.app')
@section('content')
    @php
        use App\Models\Prize;
        $campaign = request()->campaign->slug ?? null;
    @endphp
        @if ($campaign)
        <div class="content-header" style="margin-top:-20px;">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-left">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('event.index') }}">{{ request()->campaign->name }}</a></li>
                            <li class="breadcrumb-item"><a href="">Prize</a></li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    @endif
      <div class="container-fluid">
        <div class="row justify-content-around">
            <div class="col-lg-11 col-md-11 col-sm-11 px-0">
                <div class="box-bg">
                    <div class="bg_color row">
                        <div class="col-lg-12 ">
                            <form id="filter-form">
                                <div class="row mb-3 d-flex">
                                    <!--  filter by campaign -->
                                    <div class="col-lg-3 col-md-3 col-sm-12">
                                        <label for="exampleSelectBorder4" class="form-label fw-bold mb-2">Filter By Campaign</label>
                                        <select class="custom-select form-control select-subcampaign"
                                                id="exampleSelectBorder4"
                                                data-placeholder="Select Campaign"
                                                name="subcampaign_id"
                                                style="width: 100%;">
                                                <option value="">Select Campaign</option>
                                            @foreach ($sub_campaign as $value)
                                                <option value="{{ $value->id }}" {{ request()->subcampaign_id == $value->id ? 'selected' : '' }}>
                                                    {{ $value->title }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- filter by shop  -->
                                    <div class="col-lg-3 col-md-3 col-sm-12">
                                        <label for="exampleSelectBorder5" class="form-label fw-bold mb-2">Filter By Shop</label>
                                        <select class="custom-select form-control select-shop"
                                                id="exampleSelectBorder5"
                                                data-placeholder="Select Shop"
                                                name="shop_id"
                                                style="width: 100%;">
                                                <option value="">Select Shop</option>
                                            @foreach ($shops as $value)
                                                <option value="{{ $value->id }}" {{ request()->shop_id == $value->id ? 'selected' : '' }}>
                                                    {{ $value->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- filter by category  -->
                                    <div class="col-lg-3 col-md-3 col-sm-12">
                                        <label for="exampleSelectBorder6" class="form-label fw-bold mb-2">Filter By Category</label>
                                        <select class="custom-select form-control select-category"
                                                id="exampleSelectBorder6"
                                                data-placeholder="Select Category"
                                                name="category_id"
                                                style="width: 100%;">
                                                <option value="">Select Category</option>
                                            @foreach ($categories as $value)
                                                <option value="{{ $value->id }}" {{ request()->category_id == $value->id ? 'selected' : '' }}>
                                                    {{ $value->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-lg-3 col-md-3 col-sm-12 d-flex align-items-end">
                                            <button type="submit" class="btn btn_submit btn-primary">Submit</button>
                                            <button type="reset" id="reset-form" class="btn btn_submit btn-secondary mx-2">Reset</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="container-fluid">
        <div class="row justify-content-around">
            <div class="col-sm-11 col-md-11 col-lg-11 px-0">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Prize</h3>
                            <div class="card-tools">
                                <a href="{{ route('prize.create',['campaign'=>request()->campaign->slug]) }}" class="btn btn-primary">
                                    Add
                                </a>
                                <a href="{{ route('prize.spin.wheel',['campaign'=>request()->campaign->slug]) }}" class="btn btn-primary mx-2">
                                   Spin Wheel Simulation
                                </a>
                                <a href="{{ route('prize.analysis',['campaign'=>request()->campaign->slug]) }}" class="btn btn-primary">
                                   Prize Availability
                                </a>
                            </div>
                    </div>
                    <div class="card-body">
                        <div class="col-lg-12 col-md-12">
                            <div class="box-bg">
                                <div class="row">
                                    <div class="col-lg-12 p-0">
                                        <div class="table-responsive">
                                            <table id="winnersTable1" class="table table-striped table-bordered text-center">
                                                <thead>
                                                    <tr>
                                                        <th>#</th>
                                                        <th class="sticky-short-label">Short Label</th>
                                                        <th>Type</th>
{{--                                                        <th>Distribution Factor</th>--}}
                                                        <th>Status</th>
                                                        <th># Shops</th>
                                                        <th># Categories</th>
                                                        <th># Campaigns</th>
                                                        <th>Ean Code </th>
                                                        <th>Barcode</th>
                                                        <th>Image</th>
                                                        <th>Total Quantity</th>
                                                        <th>Cost</th>
                                                        <th>Priority</th>
                                                        <th>Distribution Timing</th>
                                                        <th>Distribution Scope</th>
                                                        <th style="display: none;">Subtitle</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($prizes as $value)
                                                        <tr>
                                                            <td>{{ $loop->iteration }}</td>
                                                            <td  class="sticky-short-label">
                                                                {{ $value->title }}
                                                                @if($value->is_sticky_prize)
                                                                    <span class="badge badge-warning" title="Sticky Prize">Sticky</span>
                                                                    @if($value->sticky_week)
                                                                        <span class="badge badge-info ml-1" title="Sticky Week">Week {{ $value->sticky_week }}</span>
                                                                    @endif
                                                                @endif
                                                            </td>
                                                            <td>{{ $value->type == Prize::STANDARD_PRIZE ? 'Standard' : ($value->type == Prize::PREMIUM_PRIZE ? 'Premium' : ($value->type == Prize::SPECIAL_PRIZE ? 'Special' :'Consolation')) }}</td>
{{--                                                            <td>{{ $value->type == Prize::SPECIAL_PRIZE ? $value->special_prize_distribution_factor :'0.00'}}</td>--}}
                                                            <td class="text-center">
                                                                <span class="{{ $value->is_active == 0 ? 'badge bg-danger' : 'badge bg-success' }}">
                                                                    {{ $value->is_active == 0 ? 'Inactive' : 'Active' }}
                                                                </span>
                                                            </td>
                                                            <td>{{ count($value->shops) }}</td>
                                                            <td>{{ count($value->categories) }}</td>
                                                            @php
                                                                $titles = $value->subCampaigns->pluck('title')->filter()->all();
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
                                                                    {{ count($value->subCampaigns) }}
                                                                </span>
                                                            </td>
                                                            <td>{{ $value->ean_code }}</td>
                                                            <td>
                                                                @if ($value->type == Prize::STANDARD_PRIZE || $value->type == Prize::CONSOLATION_PRIZE || ($value->type == Prize::PREMIUM_PRIZE && $value->premium_prize_type == Prize::PREMIUM_PRIZE_TYPE_EAN_CODE ))
                                                                    <img src="{{ $value->barcode_url }}"
                                                                    class="{{ $value->barcode_url ? '' : 'img-fluid edit-qr-image' }}"
                                                                    onerror="this.onerror=null; this.src='{{ asset('/assets/images/image_placeholder.png') }}';"
                                                                    alt="Prize barcode">
                                                                @else
                                                                    {{'Unique Code'}}
                                                                @endif
                                                            </td>
                                                            <td>
                                                                <img src="{{ $value->image }}"
                                                                    class="img-fluid  edit-qr-image"
                                                                    onerror="this.onerror=null; this.src='{{ asset('/assets/images/image_placeholder.png') }}';"
                                                                    alt="media">
                                                            </td>
                                                            <td>{{ $value->quantity }}</td>
                                                            <td>{{ $value->price }}</td>
                                                            <td>{{ $value->type == Prize::STANDARD_PRIZE ? $value->priority : '' }}</td>
                                                            <td>{{ $value->type == Prize::PREMIUM_PRIZE ? ($value->timing == Prize::TIMING_PER_DAY ? 'Per Day' : ($value->timing == Prize::TIMING_PER_WEEK ? 'Per Week' : '' )): '' }}</td>
                                                            <td>{{ $value->type == Prize::PREMIUM_PRIZE ? ($value->store_scope_premium == Prize::STORE_SCOPE_PREMIUM_PER_STORE ? 'Per Store' : ($value->store_scope_premium == Prize::STORE_SCOPE_PREMIUM_TOTAL_STORE ? 'All Store': '')):''}}</td>
                                                            <td style="display: none;">{{ $value->subtitle }}</td>
                                                            <td>
                                                                <div class="d-flex">
                                                                    <form action="{{ route('prize.edit', ['campaign'=>request()->campaign->slug,'id' => $value->id]) }}">
                                                                        <button type="submit"
                                                                            class="btn btn-outline-primary  mx-2 update_media_form prize-btn-height">
                                                                            <i class="fa fa-pencil"></i>
                                                                        </button>
                                                                    </form>
                                                                    <form action="{{ route('prize.copy', ['campaign'=>request()->campaign->slug,'id' => $value->id]) }}" method="POST" class="copy-prize-form">
                                                                        @csrf
                                                                        <button type="button" class="btn btn-outline-success mx-2 copy-prize prize-btn-height" title="Copy Prize">
                                                                            <i class="fa fa-copy"></i>
                                                                        </button>
                                                                    </form>
                                                                {{-- @if($value->type != Prize::CONSOLATION_PRIZE) --}}
                                                                    <form action="{{ route('prize.toggleStatus', ['campaign' => request()->route('campaign'), 'id' => $value->id]) }}" method="POST" class="toggle-status-form" style="display:inline;">
                                                                        @csrf
                                                                        <div class="form-group d-flex align-items-center mb-0">
                                                                            <div class="custom-control custom-switch" style="margin-top:5px;">
                                                                                <input type="hidden" name="is_active" value="0">
                                                                                <input type="checkbox" class="custom-control-input" id="customSwitch{{ $value->id }}" name="is_active" value="1" {{ $value->is_active == '1' ? 'checked' : '' }}>
                                                                                <label class="custom-control-label" for="customSwitch{{ $value->id }}"></label>
                                                                            </div>
                                                                        </div>
                                                                    </form>
                                                                {{-- @endif --}}
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                    @if (count($prizes) <= 0)
                                                        <td colspan="17" class="text-center">No Data Found</td>
                                                    @endif
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                       </div>
                    </div>
                <!-- /.card-body -->
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
    <script>
        $(document).ready(function() {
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

            $('#reset-form').on('click', function() {
                $('#filter-form')[0].reset();
                $('#filter-form select').val('').trigger('change');
                history.replaceState(null, null, window.location.pathname);
                location.reload();
            });

            $('.select2').select2();
            var table = $('#winnersTable1').DataTable({
                searching: true,
                stateSave: true,
                fixedHeader: true,
                scrollX: true, // allow horizontal scroll
                // scrollY: '600px', // optional: vertical scroll
                scrollCollapse: true,
                fixedColumns: {
                    rightColumns: 1  // Stick last column (Actions)
                },
                 columnDefs: [
                    {
                        targets: 15, // Ean Code column index (0-based)
                        visible: false, // hides the column
                        searchable: true // still include it in global search
                    }
                ]
            });
            // Re-initialize popovers on every table draw (pagination, sort, filter)
            table.on('draw', function() {
                initPopovers();
            });

            var url = new URL(window.location.href); // Get current URL
            var duration = url.searchParams.get('duration'); // Get duration from the URL
            var shop_id = url.searchParams.get('shop_id'); // Get duration from the URL
            var campaign_id = url.searchParams.get('campaign_id'); // Get prize_type from the URL

            $(document).on('click', '.copy-prize', function(event) {
                event.preventDefault();
                let form = $(this).closest('form');
                swal.fire({
                    title: 'Are you sure?',
                    text: "Do you want to copy this Prize?",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, copy Prize!'
                }).then((response) => {
                    if (response.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });
    </script>
    <script>
        $(document).on('change', '.toggle-status-form .custom-control-input', function(e) {
            e.preventDefault();
            var $form = $(this).closest('form');
            var formData = $form.serialize();
            var url = $form.attr('action');

            $.ajax({
                url: url,
                method: 'POST',
                data: formData,
                headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
                success: function(response) {
                    if(response.status === 'true') {
                        var delay = 2000; // 2 seconds delay
                            Swal.fire({
                                    icon: 'success',
                                    title: response.msg,
                                    timer: delay,
                                    toast: true,
                                    position: 'top-end',
                                    showConfirmButton: false,
                                    timerProgressBar: true,
                                    background: '#6C757D', // Green background for success
                                    color: '#fff', // White text color
                                }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: response.msg,
                                timer: delay,
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timerProgressBar: true,
                                background: '#6C757D', // Red background for error
                                color: '#fff', // White text color
                            }).then(() => {
                                location.reload();
                            });
                        }
                },
                error: function(xhr) {
                    // Optionally handle error, revert checkbox if needed
                   Swal.fire({
                        icon: 'error',
                        title: response.msg,
                        timer: delay,
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timerProgressBar: true,
                        background: '#6C757D', // Red background for error
                        color: '#fff', // White text color
                    }).then(() => {
                    location.reload();
                });
                }
            });
        });
        </script>
@endsection

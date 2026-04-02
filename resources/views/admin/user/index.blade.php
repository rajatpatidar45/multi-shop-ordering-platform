@extends('admin.layout.app')
@section('content')
    @php
        use App\Utils\Constants;
        use Illuminate\Support\Facades\Auth;
        $user_type = Auth::user()->user_type ?? null;
        Log::info('User type: ' . $user_type);
        $campaign_view = request()->campaign->slug ?? null;
        $campaign_view_id = request()->campaign->id ?? null;
        $mask_email = config('services.mask_email');
        $show_unmask_email = $mask_email && $user_type == Constants::USER_TYPE_SUPER_ADMIN;
        Log::info( 'mask_email: ' . $mask_email);
        Log::info( 'show_unmask_email: ' . $show_unmask_email);
    @endphp
    @if ($campaign_view)
        <div class="content-header" style="margin-top:-20px;">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-left">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">Home</a></li>
                            <li class="breadcrumb-item"><a
                                    href="{{ route('event.index') }}">{{ request()->campaign->name }}</a></li>
                            <li class="breadcrumb-item"><a href="">Unique User</a></li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    @endif
    
    <div class="row justify-content-around">
        <div class="col-lg-11 col-md-11" style="margin-bottom: 20px;">
            <div class=" box-bg">
                <div class="bg_color row">
                    <div class="col-lg-12 p-0">
                    <form id="filter-form">
                        <ul class="nav mb-4 d-flex align-items-end">

                            <li class="nav-item col-lg-2 pb-3 {{ $campaign_view != '' ? 'd-none' : 'd-block' }}">
                                <div class="row">
                                    <div class="col">
                                        <label for="exampleSelectBorder">Filter By Event</label>
                                        <select class="custom-select form-control select2 campaign-filter" id="exampleSelectBorder"
                                            name="campaign_id">
                                            <option value="">Select Event</option>
                                            @foreach ($campaigns as $campaign)
                                            <option {{ (request()->query('campaign_id') == $campaign->id || $campaign->id == $campaign_view_id) ? 'selected' : '' }}
                                                value="{{ $campaign->id }}">
                                                {{ $campaign->name }}
                                            </option>

                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </li>

                            <li class="nav-item col-lg-2 pb-3" style="">
                                <div class="row">
                                    <div class="col">
                                        <label for="exampleSelectBorder">Filter By Shop</label>
                                        <select class="custom-select form-control select2 shop-filter" id="exampleSelectBorder"
                                            name="shop_id">
                                            <option value="">Select Shop</option>
                                            @foreach ($shops as $shop)
                                                <option {{ request()->query('shop_id') == $shop->id ? 'selected' : '' }}
                                                    value="{{ $shop->id }}">{{ $shop->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </li>

                            <li class="nav-item col-lg-2 pb-3" style="">
                                <div class="row">
                                    <div class="col-12 col-sm-12 mobile-padd">
                                        <label for="exampleSelectBorder">Filter User By</label>
                                        <select class="custom-select form-control select2 user-period-filter filterBy" id="exampleSelectBorder"
                                            name="filter_by">
                                            <option value="by_period">Period</option>
                                            <option value="by_campaign" {{ request()->query('filter_by') == 'by_campaign' ? 'selected' : '' }}>Campaign
                                            </option>
                                        </select>
                                    </div>
                                </div>
                            </li>

                            <li class="nav-item col-lg-2 pb-3 filterByPeriod">
                                <div class="row">
                                    <div class="col-12 col-sm-12 mobile-padd">
                                        <label for="exampleSelectBorder">Filter By Period</label>
                                        <select class="custom-select form-control select2 time-period-filter " id="exampleSelectBorder"
                                            name="duration">
                                            <option value="">All</option>
                                            <option value="hours" {{ request()->query('duration') == 'hours' ? 'selected' : '' }}>Last
                                                24
                                                Hour
                                            </option>
                                            <option @if (request()->query('duration') == 'week') selected @endif value="week">Last 7 Day
                                            </option>
                                            <option {{ request()->query('duration') == 'month' ? 'selected' : '' }} value="month">Last
                                                Month
                                            </option>
                                        </select>
                                    </div>
                                </div>
                            </li>

                            <li class="nav-item col-lg-2 pb-3 filterBySubCampaign" style="display: none;">
                                <div class="row">
                                    <div class="col-12 col-sm-12 mobile-pad">
                                        <label for="exampleSelectBorder">Filter By Campaign</label>
                                        <select class="custom-select form-control select2 subcampaign-equired select-subcampaign" id="exampleSelectBorder"
                                                multiple="multiple" data-placeholder="Select Campaign" style="width: 100%;"
                                                name="subcampaign_id[]">
                                            @foreach ($sub_campaign as $value)
                                                <option 
                                                    value="{{ $value->id }}"  
                                                    {{ collect(request('subcampaign_id'))->map(fn($id) => (int)$id)->contains((int) $value->id) ? 'selected' : '' }}>
                                                    {{ $value->title }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </li>

                             <li class="nav-item col-lg-2 pb-3" style="">
                                <div class="row">
                                    <div class="col">
                                        <label for="exampleSelectBorder">Email Validation</label>
                                        <select class="custom-select form-control" id="exampleSelectBorder"
                                            name="is_email_validated">
                                            <option value="">All</option>
                                            <option {{ request()->query('is_email_validated') == 'true' ? 'selected' : '' }}
                                                value="true">Validated</option>
                                            <option {{ request()->query('is_email_validated') == 'false' ? 'selected' : '' }}
                                                value="false">Pending</option>
                                            <option {{ request()->query('is_email_validated') == 'not_validated' ? 'selected' : '' }}
                                                value="not_validated">Emails Not Verified</option>
                                        </select>
                                    </div>
                                </div>
                            </li>
                
                            <li class="nav-item col-lg-3 pb-3 ">
                                <button type="submit" class="btn btn_submit btn-primary">Submit</button>
                                <button type="reset" id="reset-form" class="btn btn_submit btn-secondary mx-2">Reset</button>
                            </li>        
                        </ul>
                    </form>
                </div>
            </div>
        </div>
    </div>
{{-- </div> --}}
    





    <div class="container-fluid">
        <div class="row justify-content-around">
        <div class="col-sm-11 col-md-11 col-lg-11 ">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center flex-grow-1">
                        <h3 class="card-title" id="user_count">({{ $user_count > 0 ? $user_count : 0 }}) Unique User</h3>
                    </div>
                    <div class="card-tools">
                        <div class="btn-wrapper">
                            @php
                                $show_delete = config('services.general.show_delete', false);
                                $is_super_admin = auth()->check() && auth()->user()->user_type === Constants::USER_TYPE_SUPER_ADMIN;
                            @endphp
                                {{-- <button id="validateSelected" class="btn btn-success">Validate Selected</button> --}}
                            @if($show_delete && $is_super_admin)
                                <button id="deleteSelected" class="btn btn-danger">Delete Users</button>
                            @endif
                            @if($user_count > 0 && $user_type == Constants::USER_TYPE_SUPER_ADMIN)
                                <button class="btn btn-secondary" id="exportRegisterUserBtn">Export to
                                    Excel
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
                
                <div class="card-body">

                    <div class="col-lg-12 col-md-12">
                        <div class=" box-bg">
                        <div class=" row">
                            <div class="col-lg-12 p-0">

                    <div class="table-responsive">
                        <table id="registerUsersTable" class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th>
                                        @php
                                            $show_delete = config('services.general.show_delete', false);
                                            $is_super_admin = auth()->check() && auth()->user()->user_type === Constants::USER_TYPE_SUPER_ADMIN;
                                        @endphp
                                        @if($show_delete && $is_super_admin)
                                            <input type="checkbox" id="selectAll" class="">
                                        @endif
                                    </th>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>DOB</th>
                                    <th>Shop</th>
                                    <th>Registration On</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Dynamic Content Here -->
                            </tbody>
                        </table>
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
    </div>
    <div id="ajaxLoader" style="display:none; position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); z-index:9999; background:#fff; padding:10px 20px; border-radius:8px; box-shadow:0 0 10px rgba(0,0,0,0.2);">
        <i class="fa fa-spinner fa-spin"></i> Loading...
    </div>
@endsection
@section('scripts')
    <script>
        $(document).on('click mouseenter', '[data-toggle="popover"]', function (e) {
            e.preventDefault();
            e.stopPropagation();
        });
        $(document).ready(function() {
              function toggleFilters() {
                const selectedFilter = $('.filterBy').val();

                if (selectedFilter === 'by_campaign') {
                    $('.filterBySubCampaign').show();
                    $('.filterByPeriod').hide();
                } else {
                    $('.filterBySubCampaign').hide();
                    $('.filterByPeriod').show();
                }
            }

            toggleFilters();

            $('.filterBy').on('change', function () {
                toggleFilters();
            });

            $('#reset-form').on('click', function() {
                $('#filter-form')[0].reset();
                $('#filter-form select').val('').trigger('change');
                history.replaceState(null, null, window.location
                    .pathname);
                location.reload();
            });
            $('.select2').select2();
            //adding datatable with dynamic parameters in url
            var url = new URL(window.location.href); // Get current URL
            var duration = url.searchParams.get('duration'); // Get duration from the URL
            var shop_id = url.searchParams.get('shop_id'); // Get duration from the URL
            var campaign_id = url.searchParams.get('campaign_id'); // Get prize_type from the URL
            // var campaign_id = "{{ $campaign_view_id }}";
            var is_email_validated = url.searchParams.get('is_email_validated'); // Get is_email_validated from the URL

            $('#registerUsersTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ !is_null($campaign_view) ? route('event.user.index', ['campaign' => $campaign_view]) : route('user.index') }}",
                    type: 'GET',
                    data: function(d) {
                        // Append the query parameters (type and duration)
                        if (duration) {
                            d.duration = duration;
                        }
                        if (shop_id) {
                            d.shop_id = shop_id;
                        }
                        if (campaign_id) {
                            d.campaign_id = campaign_id;
                        }
                        if (is_email_validated) {
                            d.is_email_validated = is_email_validated;
                        }
                    }

                },
                columns: [
                    { 
                        data: 'checkbox',
                        name: 'checkbox',
                        orderable: false,
                        searchable: false 
                    }, 
                    {
                        data: 'id',
                        name: 'id',
                        searchable: false,
                        orderable: false,
                        render: function(data, type, row, meta) {
                            return meta.row + 1;
                        }
                    },
                    {
                        data: 'name',
                        name: 'name',
                        searchable: true,
                        orderable: false
                    },
                    {
                        data: 'email',
                        name: 'email',
                    render: function(data, type, row) {
                       @if(!$show_unmask_email)
                            const [name, domain] = data.split('@');
                            const visiblePart = name.slice(0, 2);
                            const maskedName = visiblePart + '*'.repeat(Math.max(0, name.length - 2));
                            return maskedName + '@' + domain;
                        @else
                            return data;
                        @endif
                    },
                        searchable: true,
                        orderable: false
                    },
                    {
                        data: 'dob',
                        name: 'dob',
                        searchable: false,
                        orderable: true
                    },
                    {
                        data: 'shop_name',
                        name: 'shop_name',
                        searchable: true,
                        orderable: false
                    },
                    {
                        data: 'created_at',
                        name: 'created_at',
                        searchable: false,
                        orderable: true
                    },
                     
                    { 
                        data: 'action', 
                        name: 'action', 
                        orderable: false, 
                        searchable: false 
                    }

                ],
                order: [
                    [6, 'desc']
                ],
                language: {
                    emptyTable: "No Data Found"
                },
                drawCallback: function() {
                    $('[data-bs-toggle="popover"], [data-toggle="popover"]').popover();
                }
            });

        });

          //export button
        // function for getting params from currecnt url
        function getQueryParams() {
            const queryParams = new URLSearchParams(window.location.search);

            // Always ensure duration and shop_id are present if available in the DOM
            const duration = $('select[name="duration"]').val();
            const shop_id = $('select[name="shop_id"]').val();

            if (duration) {
                queryParams.set('duration', duration);
            }
            if (shop_id) {
                queryParams.set('shop_id', shop_id);
            }

            return queryParams.toString();
        }
        let queryParams = getQueryParams(); // Get the query parameters from the current URL
        if ("{{ $campaign_view_id }}") {
            queryParams += (queryParams ? '&' : '') + 'campaign_id={{ $campaign_view_id }}';
        }
        $('#exportRegisterUserBtn').on('click', function() {
            console.log('clicked exportStatsBtn');
            console.log(queryParams);
            window.location.href = "{{ route('user.export.excel') }}" + (queryParams ? '?' + queryParams : '');
        });

        //destroy user
        $('#deleteSelected').on('click', function () {
            var ids = [];
            $('.userCheckbox:checked').each(function () {
                ids.push($(this).val());
            });

            if (ids.length === 0) {
                Swal.fire({
                    title: 'No Users Selected',
                    text: "Please select at least one fake user to delete.",
                    icon: 'info',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#3085d6'
                });
                return;
            }

            Swal.fire({
                title: 'Delete Selected Fake Users?',
                text: "This action will remove all selected users and related records (winners). Only continue if you are sure these are FAKE / invalid domains. Real users should NOT be deleted!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete selected users!'
            }).then((response) => {
                if (response.isConfirmed) {
                    console.log('Deleting users with IDs:', ids);
                    $.ajax({
                        url: '{{ route("event.user.destroy", ["campaign" => request()->campaign->slug]) }}',
                        type: 'DELETE',
                        data: {
                            ids: ids,
                            _token: '{{ csrf_token() }}',
                            campaign_id: '{{ request()->campaign->id }}'
                        },
                        success: function (response) {
                            console.log('Users deleted successfully:', response);
                            Swal.fire({
                                title: 'Deleted!',
                                text: response.message,
                                icon: 'success',
                                confirmButtonText: 'OK'
                            });
                            $('#user_count').text('(' + response.data.user_count + ') Unique User');
                            $('#registerUsersTable').DataTable().ajax.reload();
                        },
                        error: function (xhr) {
                            console.log('Error response:', xhr.responseJSON);
                            Swal.fire({
                                title: 'Error',
                                text: xhr.responseJSON?.message || 'Something went wrong.',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                }
            });
        });

        // Validate selected users
        $('#validateSelected').on('click', function () {
            var ids = [];
            $('.userCheckbox:checked').each(function () {
                ids.push($(this).val());
            });

            if (ids.length === 0) {
                Swal.fire({
                    title: 'No Users Selected',
                    text: "Please select at least one user to validate.",
                    icon: 'info',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#3085d6'
                });
                return;
            }

            Swal.fire({
                title: 'Validate Selected Users?',
                text: "This action will validate all selected users. Only continue if you are sure!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, validate selected users!'
            }).then((response) => {
                if (response.isConfirmed) {
                    console.log('Validating users with IDs:', ids);
                    $.ajax({
                        url: '{{ route("event.user.validate", ["campaign" => request()->campaign->slug]) }}',
                        type: 'POST',
                        data: {
                            ids: ids,
                            _token: '{{ csrf_token() }}',
                            campaign_id: '{{ request()->campaign->id }}'
                        },
                        success: function (response) {
                            console.log('Users validated successfully:', response);
                            Swal.fire({
                                title: 'Validated!',
                                text: response.message,
                                icon: 'success',
                                confirmButtonText: 'OK'
                            });
                            $('#registerUsersTable').DataTable().ajax.reload();
                        },
                        error: function (xhr) {
                            console.log('Error response:', xhr.responseJSON);
                            Swal.fire({
                                title: 'Error',
                                text: xhr.responseJSON?.message || 'Something went wrong.',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                }
            });
        });

        //Validate selected users via abstract
        $(document).on('click', '.abstractValidateSelected', function () {
            console.log('Abstract Validate Selected clicked');

            var id = $(this).closest('tr').find('.userCheckbox').val();

            Swal.fire({
                title: 'Validate User?',
                text: "This action will validate the user using Abstract's email validation service.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, validate user!'
            }).then((response) => {
                if (response.isConfirmed) {
                    console.log('Validating user via Abstract with ID:', id);
                    $.ajax({
                        url: '{{ route("event.user.abstract.validate", ["campaign" => request()->campaign->slug]) }}',
                        type: 'POST',
                        data: {
                            id: id,
                            _token: '{{ csrf_token() }}',
                            campaign_id: '{{ request()->campaign->id }}'
                        },
                         beforeSend: function () {
                            $('#ajaxLoader').show();
                        },
                        success: function (response) {
                            console.log(response);
                            if (response.status === 'validation_failed') {
                                    Swal.fire({
                                    title: 'Invalid Email',
                                    text: response.message || 'Something went wrong.',
                                    icon: 'success',
                                    showCancelButton: true,
                                    confirmButtonText: 'Validate Manually',
                                    cancelButtonText: 'Delete User',
                                    reverseButtons: true
                                }).then((result) => {
                                    if (result.isConfirmed) {
                                        console.log("User clicked Validate Manually");
                                        $.ajax({
                                            url: '{{ route("event.single-user.validate", ["campaign" => request()->campaign->slug]) }}',
                                            type: 'POST',
                                            data: {
                                                id: id,
                                                _token: '{{ csrf_token() }}',
                                                campaign_id: '{{ request()->campaign->id }}'
                                            },
                                            success: function (response) {
                                                console.log('User validated successfully:', response);
                                                Swal.fire({
                                                    title: 'Validated!',
                                                    text: response.message,
                                                    icon: 'success',
                                                    confirmButtonText: 'OK'
                                                });
                                                $('#registerUsersTable').DataTable().ajax.reload();
                                            },
                                            error: function (xhr) {
                                                console.log('Error response:', xhr.responseJSON);
                                                Swal.fire({
                                                    title: 'Error',
                                                    text: xhr.responseJSON?.message || 'Something went wrong.',
                                                    icon: 'error',
                                                    confirmButtonText: 'OK'
                                                });
                                            }
                                        });
                                    } else if (result.dismiss === Swal.DismissReason.cancel) {
                                        console.log("User clicked Delete User");
                                        $.ajax({
                                            url: '{{ route("event.single-user.destroy", ["campaign" => request()->campaign->slug]) }}',
                                            type: 'DELETE',
                                            data: {
                                                id: id,
                                                _token: '{{ csrf_token() }}',
                                                campaign_id: '{{ request()->campaign->id }}'
                                            },
                                            success: function (response) {
                                                console.log('User deleted successfully:', response);
                                                Swal.fire({
                                                    title: 'Deleted!',
                                                    text: response.message,
                                                    icon: 'success',
                                                    confirmButtonText: 'OK'
                                                });
                                                $('#registerUsersTable').DataTable().ajax.reload();
                                            },
                                            error: function (xhr) {
                                                console.log('Error response:', xhr.responseJSON);
                                                Swal.fire({
                                                    title: 'Error',
                                                    text: xhr.responseJSON?.message || 'Something went wrong.',
                                                    icon: 'error',
                                                    confirmButtonText: 'OK'
                                                });
                                            }
                                        });
                                    }
                                });
                            }
                            if(response.status === 'validation_success') {
                                Swal.fire({
                                    title: 'Validated!',
                                    text: response.message,
                                    icon: 'success',
                                    confirmButtonText: 'OK'
                                });
                                $('#registerUsersTable').DataTable().ajax.reload();
                            }
                            if(response.status === 'validation_pending') {
                                Swal.fire({
                                    title: 'Connection Refused!',
                                    text: response.message,
                                    icon: 'info',
                                    confirmButtonText: 'OK'
                                });
                                $('#registerUsersTable').DataTable().ajax.reload();
                            }
                        },
                        error: function (xhr) {
                            console.log('Error response:', xhr.responseJSON);
                             Swal.fire({
                                title: 'Try Again Later',
                                text: xhr.responseJSON.message,
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                            // $('#registerUsersTable').DataTable().ajax.reload();
                        },
                         complete: function () {
                            $('#ajaxLoader').hide();
                        }
                    });
                }
            });
        });
        
        // Select/Deselect all on current page
        $('#selectAll').on('click', function() {
            var rows = $('#registerUsersTable').DataTable().rows({ page: 'current' }).nodes();
            $('input.userCheckbox', rows).prop('checked', this.checked);
        });

        // Deselect "Select All" if any row checkbox is unchecked
        $('#registerUsersTable tbody').on('change', 'input.userCheckbox', function() {
            var allChecked = $('#registerUsersTable').DataTable().rows({ page: 'current' }).nodes().to$().find('input.userCheckbox').length === 
                            $('#registerUsersTable').DataTable().rows({ page: 'current' }).nodes().to$().find('input.userCheckbox:checked').length;
            $('#selectAll').prop('checked', allChecked);
        });

    </script>
@endsection

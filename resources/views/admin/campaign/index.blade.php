@extends('admin.layout.app')
@section('content')
    @php
        use  Carbon\Carbon;
        $campaign = request()->campaign->slug ?? null;
    @endphp
    <!-- Small boxes (Stat box) -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <div class="row justify-content-around">
    <div class="col-lg-11 col-md-11 col-sm-11">
        <div class="row">
        <div class="col-lg-3 col-6">
            <!-- small box -->
            <div class="small-box  camp_bg_card_color">
                <div class="inner">
                    <h3>{{ $allCount }}</h3>

                    <p>Events</p>
                </div>
                <div class="icon">
                    <i class="ion-ios-albums cal_del_icon" style=""></i>
                </div>
                <a href="{{ route('event.index', ['filter' => 'all']) }}" class="small-box-footer filter-campaigns" data-status="all">More info <i class="fas fa-arrow-circle-right">
                    </i></a>
            </div>
        </div>
        <!-- ./col -->
        <div class="col-lg-3 col-6">
            <!-- small box -->
            <div class="small-box camp_bg_card_color">
                <div class="inner">
                    <h3>{{ $activeCount }}</h3>

                    <p>Active</p>
                </div>
                <div class="icon">
                    <i class="ion-checkmark-circled cal_del_icon" style=""></i>
                </div>
                <a href="{{ route('event.index', ['filter' => 'active']) }}" class="small-box-footer filter-campaigns" data-status="active">More info <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
        <!-- ./col -->
        <div class="col-lg-3 col-6">
            <!-- small box -->
            <div class="small-box camp_bg_card_color">
                <div class="inner">
                    <h3>{{ $pendingCount }}</h3>

                    <p>Upcoming</p>
                </div>
                <div class="icon">
                    <i class="ion-ios-clock cal_del_icon" style=""></i>
                </div>
                <a href="{{ route('event.index', ['filter' => 'pending']) }}" class="small-box-footer filter-campaigns" data-status="pending">More info <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
        <!-- ./col -->
        <div class="col-lg-3 col-6">
            <!-- small box -->
            <div class="small-box camp_bg_card_color">
                <div class="inner">
                    <h3>{{ $endedCount }}</h3>

                    <p>Ended</p>
                </div>
                <div class="icon">
                    <i class="ion-trash-b cal_del_icon" style=""></i>
                </div>
                <a href="{{ route('event.index', ['filter' => 'ended']) }}" class="small-box-footer filter-campaigns" data-status="ended">More info <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
        <!-- ./col -->
        </div>
    </div>
    </div>
    <div class="row justify-content-around">
        <div class="col-lg-11 col-md-11 col-sm-11">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Event</h3>
                    <div class="card-tools">
                        <a href="{{ route('event.create') }}" class="btn btn-primary">
                            Add
                        </a>
                        {{-- <a href="{{ route('event.setting') }}" class="btn btn-primary mx-2">
                            Event Settings
                        </a> --}}
                    </div>
                </div>
                <div class="card-body">
                    <div class="col-lg-12 col-md-12">
                        <div class=" box-bg">
                            <div class=" row">
                                <div class="col-lg-12 p-0">
                                    <div class="table-responsive">
                                        <table id="winnersTable" class="table table-striped table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Title</th>
                                                    <th>Slug</th>
                                                    <th>Start</th>
                                                    <th>End</th>
                                                    <th># shops</th>
                                                    <th># categories</th>
                                                    <th>Logo</th>
                                                    <th>Second Logo</th>
                                                    <th>Status</th>
                                                    {{-- <th>Manual/Test Mode Status</th> --}}
                                                    {{-- <th style="width:100px">View</th> --}}
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($campaigns as $value)
                                                    <tr>
                                                        <td>{{ $loop->iteration }}</td>
                                                        <td>{{ $value->name }}</td>
                                                        <td>{{ $value->slug }}</td>
                                                        <td>{{ date('d-m-Y H:i:s', strtotime($value->start_date)) }}</td>
                                                        <td>{{ date('d-m-Y H:i:s', strtotime($value->end_date)) }}</td>
                                                        <td>{{ count($value->shops) }}</td>
                                                        <td>{{ count($value->categories) }}</td>
                                                        <td>
                                                            <img src="{{ $value->header_logo }}" class="img-fluid  edit-qr-image"
                                                                onerror="this.onerror=null; this.src='{{ asset('/assets/images/image_placeholder.png') }}';"
                                                                alt="media">
                                                        </td>
                                                        <td>
                                                            <img src="{{ $value->footer_logo }}" class="img-fluid  edit-qr-image"
                                                                onerror="this.onerror=null; this.src='{{ asset('/assets/images/image_placeholder.png') }}';"
                                                                alt="media">
                                                        </td>
                                                        {{-- <td class="text-center">
                                                            @php
                                                                $statusColors = [
                                                                    'active' => 'bg-success',
                                                                    'pending' => 'bg-warning',
                                                                    'ended' => 'bg-danger',
                                                                ];
                                                            @endphp
                        
                                                            <span class="badge {{ $statusColors[$value->status] ?? 'bg-secondary' }}">
                                                                {{ ucfirst($value->status) }}
                                                            </span>
                                                        </td> --}}
                                                       @php
                                                            $now = Carbon::now();
                                                            $isUpcoming = $now->lt($value->start_date);
                                                            $isExpired = $now->gt($value->end_date);
                                                            $isInRange = !$isUpcoming && !$isExpired;
                                                        @endphp

                                                        <td class="text-center">
                                                            @if ($value->is_test_mode && ($isInRange))
                                                                <span class="badge bg-warning">Active (Dev Mode)</span>
                                                            @elseif ($isUpcoming)
                                                                <span class="badge bg-info">Upcoming</span>
                                                            @elseif ($isExpired)
                                                                <span class="badge bg-secondary">Ended</span>
                                                            @elseif ($isInRange)
                                                                <span class="badge bg-success">Active</span>
                                                            @else
                                                                <span class="badge bg-danger">Manual</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <div class="d-flex">
                                                                <a href="{{ $value->event_url }}" target="_blank"
                                                                    class="btn btn-info mr-1"><i class="fa fa-eye"></i>
                                                                </a>
                        
                                                                <a href="{{ route('event.view', ['campaign' => $value->slug,'campaign_id'=>$value->id]) }}"
                                                                    class="btn btn-primary mr-1"><i class="fa fa-pencil"></i>
                                                                </a>
                                                                <form action="{{ route('campaign.copy', ['id' => $value->id]) }}" method="POST" class="copy-prize-form">
                                                                    @csrf
                                                                    <button type="button" class="btn btn-success copy-prize" title="Copy Event">
                                                                        <i class="fa fa-copy"></i>
                                                                    </button>
                                                                </form>

                                                                <form action="{{ route('event.delete', ['id' => $value->id]) }}" method="post">
                                                                    @method('DELETE')
                                                                    @csrf
                                                                    <button type="button"
                                                                        class="btn btn-danger delete-campaign display-inline mx-1"><i
                                                                            class="fa fa-trash"></i></button>
                                                                </form>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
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
@endsection
@section('scripts')
    <script>
        $(document).ready(function() {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

           $(document).on('click', '.copy-prize', function(event) {
                event.preventDefault();
                let form = $(this).closest('form');

                Swal.fire({
                    title: 'Copy Event',
                    html:
                        // '<label for="swal-event-slug" style="float:left;width:100%;text-align:center;">Event Slug</label>' +
                        '<input id="swal-event-slug" class="swal2-input" placeholder="Enter event slug">' +
                        // '<label for="swal-test-password" style="float:left;width:100%;text-align:center;">Test Mode Password (4 digits)</label>' +
                        '<input id="swal-test-password" class="swal2-input" placeholder="Enter test mode password" type="password" maxlength="4">',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Copy Event',
                    preConfirm: () => {
                        const eventSlug = $('#swal-event-slug').val();
                        const testPassword = $('#swal-test-password').val();

                        if (!eventSlug) {
                            Swal.showValidationMessage('Please enter the event slug');
                            return false;
                        }
                        if (!/^\d{4}$/.test(testPassword)) {
                            Swal.showValidationMessage('Test mode password must be a 4-digit number');
                            return false;
                        }

                        // AJAX uniqueness check
                    return $.ajax({
                        url: '{{route('event.checkUniqueSlug')}}',
                        method: 'POST',
                        data: {
                            event_slug: eventSlug,
                            test_mode_password: testPassword,
                            _token: $('meta[name="csrf-token"]').attr('content')
                        }
                    }).then(function(response) {
                        if (!response.success) {
                            Swal.showValidationMessage(response.message);
                            return false;
                        }
                        return { eventSlug, testPassword };
                    }).catch(function(xhr) {
                        // Optional: log xhr.responseText for debugging
                        Swal.showValidationMessage('Server error. Please try again.');
                        return false;
                    });
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Add hidden inputs to the form before submitting
                        $('<input>').attr({
                            type: 'hidden',
                            name: 'event_slug',
                            value: result.value.eventSlug
                        }).appendTo(form);
                        $('<input>').attr({
                            type: 'hidden',
                            name: 'test_mode_password',
                            value: result.value.testPassword
                        }).appendTo(form);

                        form.submit();
                    }
                });
            });

            //destroy shop
            $(document).on('click', '.delete-campaign', function(event) {
                console.log('clicked delete-campaign');
                event.preventDefault();
                let form = $(this).closest('form');
                swal.fire({
                    title: 'Are you sure?',
                    text: "Do you want to delete this Event?",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete Event!'
                }).then((response) => {
                    if (response.isConfirmed) {
                        form.submit();
                    }
                })
            });
        });
    </script>
@endsection

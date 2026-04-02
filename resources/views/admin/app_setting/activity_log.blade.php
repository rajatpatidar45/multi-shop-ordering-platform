@extends('admin.layout.app')
    <style>
        #registerUsersTable_processing {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-0%, -50%);
            z-index: 9999;
        }
        .dropdown-item:hover{
            background-color: #6c757d !important; /* Bootstrap secondary */
            color: #fff !important; /* Bootstrap secondary text */
        }
    </style>
@section('content')
    <div class="row px-4">
        <div class="col-lg-12">
            <div  class="col-lg-12 p-0 d-flex flex-wrap">
                @foreach ($groupedCounts as $model => $events)
                    @php
                        $allEvents = $events->pluck('event')->implode(',');
                    @endphp
                    <div class="cursor-pointer mb-4 mr-3"
                        data-model="{{ $model }}"
                        data-events="{{ $allEvents }}"
                        data-toggle="tooltip"
                        title="{{ $model }} activity summary">
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary dropdown-toggle" id="dropdownMenuButton1" data-toggle="dropdown" aria-expanded="false">
                                {{ $model }}
                            </button>
                            @php
                                $all = 0;
                            @endphp
                             <ul class="dropdown-menu p-0" aria-labelledby="dropdownMenuButton1">
                                @foreach ($events as $event)
                                    <li data-model="{{ $model }}" data-event="{{ $event['event'] }}" class="counter-box-filter"><a class="dropdown-item" href="#"> <span>{{ strtolower($event['event']) }}:</span> 
                                        <span>{{ $event['total'] ?? 0 }}</span></a></li>
                                    @php
                                        $all += $event['total'] ?? 0;
                                    @endphp
                                @endforeach
                                <li data-model="{{ $model }}" data-event="" class="counter-box-filter"><a class="dropdown-item" href="#"><span>Total:</span> <span>{{ $all }}</span></a></li>
                            </ul>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">LogBook</h3>
                    <form id="mainForm" action="{{ route('app_setting.log_activity') }}" class="card-tools d-flex align-items-center gap-15">
                        <input value="{{ $selected_event }}" type="hidden" id="event-input"  name="event" />
                        <input value="{{ $selected_model }}" type="hidden" id="model-input"  name="model" />
                        <div class="mx-2">
                            <select id="selectUser" class="custom-select form-control select2" name="user_email" value="{{ request()->query('user_email') }}">
                                <option value="">All Users</option>
                                @foreach(\App\Models\User::whereIn('user_type', ['admin', 'super_admin'])->pluck('email') as $email)
                                    <option {{ request()->query('user_email') == $email ? 'selected' : '' }} value="{{ $email }}">{{ $email }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="" id="dateRange">
                            <div class="input-group">
                                <button type="button" class="form-control float-right px-5 text-left" id="daterange-btn">
                                    <i class="far fa-calendar-alt "></i>
                                    <span >Select Date</span> <i class="fas fa-caret-down float-right pt-1"></i>
                                </button>
                            </div>
                            <input type="hidden" id="reportrange" name="dateRange" value="{{ request()->query('dateRange') }}"/>
                        </div>
                    </form>
                </div>
                <div class="card-body">
                    <div class="col-lg-12 col-md-12">
                        <div class=" box-bg">
                            <div class=" row">
                                <div class="col-lg-12 p-0">

                                    <div class="table-responsive">
                                        <table id="registerUsersTable"
                                            class="table table-striped table table-bordered sortable">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Model Name</th>
                                                    <th>Description</th>
                                                    <th>User Email</th>
                                                    <th>Action At</th>
                                                    <th>View Changes</th>
                                                </tr>
                                            </thead>
                                            <tbody>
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
        <div class="modal fade" id="viewChangesModal" tabindex="-1" aria-labelledby="viewChangesModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="viewChangesModal">View Changes</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div id="propertiesContent">
                            <!-- Display properties data here -->
                        </div>
                        <div class="form-group text-center">
                            <button type="button" class="btn btn-primary" data-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endsection
    @section('scripts')
        <script>
            $(document).ready(function() {
                let url = new URL(window.location.href);
                let dateRange = url.searchParams.get('dateRange');
                let user_email = url.searchParams.get('user_email');
                let model = url.searchParams.get('model');
                let event = url.searchParams.get('event');

                $('#registerUsersTable').DataTable({
                    processing: true,
                    serverSide: true,
                    searchDelay: 2000,
                    ajax: {
                        url: "{{ route('app_setting.log_activity') }}",
                        type: 'GET',
                        data: function (d) {
                            d.model = model;
                            d.event = event;
                            d.user_email = user_email;
                            if (dateRange && dateRange.includes('to')) {
                                let [start, end] = dateRange.split('to');
                                d.start_date = start.trim();
                                d.end_date = end.trim();
                            }
                        }
                    },
                    columns: [{
                            data: 'id',
                            name: 'id',
                            searchable: false,
                            orderable: false,
                            render: function(data, type, row, meta) {
                                return meta.row + 1;
                            }
                        },
                        {
                            data: 'subject',
                            name: 'subject_type',
                            searchable: true,
                            orderable: false
                        },
                        {
                            data: 'description',
                            name: 'description',
                            searchable: true,
                            orderable: false
                        },
                        {
                            data: 'user_email', // This column will display the old and new text values
                            name: 'causer_id',
                            searchable: true,
                            orderable: false
                        },
                        {
                            data: 'created_at',
                            name: 'created_at',
                            orderable: true,
                            searchable: false
                        },
                        {
                            data: 'properties',
                            name: 'properties',
                            searchable: true,
                            orderable: false,
                            render: function(data, type, row) {
                                var properties = JSON.stringify(data);
                                return '<button class="btn btn-primary view-changes text-center" data-properties="' +
                                    data + '"><i class="fa fa-eye"></i></button>';
                            }
                        }
                    ],
                     search: {
                            "regex": true
                        },
                    order: [
                        [4, 'desc']
                    ],
                    language: {
                        emptyTable: "No Data Found"
                    }
                });

                let form = $('#mainForm');
                $('.counter-box-filter').on('click', function() {
                    const selectedModel = $(this).data('model');
                    const selectedEvent = $(this).data('event');
                    $('#model-input').val(selectedModel);
                    $('#event-input').val(selectedEvent);
                    form.submit();
                });

                $('#selectUser, #reportrange').on('change', function () {
                    form.submit();
                });

                // Show the modal when "View" button is clicked
                $(document).on('click', '.view-changes', function(e) {
                    e.preventDefault();
                    var properties = $(this).data('properties'); // Get the JSON string
                    console.log(properties);
                    // Check if properties is not empty and is a valid JSON string
                    if (properties) {
                        try {
                            var propertiesObj = properties; // Parse the JSON string into an object
                            var changesHtml = '';
                            const fieldLabelMap = @json($logbookLabels);

                            if (propertiesObj && (propertiesObj.attributes || propertiesObj.old)) {
                                if (propertiesObj.attributes && propertiesObj.old) {
                                    // Update scenario
                                    $.each(propertiesObj.attributes, function (key, newValue) {
                                        var oldValue = propertiesObj.old[key] ?? '';
                                        if (oldValue != newValue) {
                                            // const displayKey = fieldLabelMap[key] || key.charAt(0).toUpperCase() + key.slice(1); // changed
                                            const displayKey = fieldLabelMap[key] || key.replace(/_/g, ' ').replace(/\b\w/g, char => char.toUpperCase());
                                            // ✅ unified object handler (for all object types)
                                            if (typeof newValue === 'object' && newValue !== null) {
                                                changesHtml += '<p><strong>' + displayKey + ':</strong><br>Old: <pre>' + JSON.stringify(oldValue, null, 2) + '</pre><br>New: <pre>' + JSON.stringify(newValue, null, 2) + '</pre></p>'; // unified object handler
                                            }
                                            else{
                                                if (key === 'is_active') {
                                                    if (newValue == 1) newValue = 'Active';
                                                    else if (newValue == 0) newValue = 'Inactive';

                                                    if (oldValue == 1) oldValue = 'Active';
                                                    else if (oldValue == 0) oldValue = 'Inactive';
                                                }
                                                if (key === 'barcode_url' || key === 'token') {
                                                    changesHtml += '<p style="width: 80ch; overflow: hidden; white-space: nowrap; text-overflow: ellipsis;">' +
                                                        '<strong>' + displayKey + ':</strong><br>' +
                                                        'Old: ' + (oldValue ?? '-') + '<br>' +
                                                        'New: ' + (newValue ?? '-') + '</p>';
                                                } else {
                                                    changesHtml += '<p><strong>' + displayKey + ':</strong><br>Old: ' + (oldValue ?? '-') +
                                                    '<br>New: ' + (newValue ?? '-') + '</p>'; // changed
                                                }
                                            }
                                        }
                                    });
                                    if (changesHtml === '') {
                                        changesHtml = '<p>No change data available in update.</p>';
                                    }
                                } else if (propertiesObj.attributes && !propertiesObj.old) {
                                    // Create scenario
                                    changesHtml += '<p class="fw-bold">Created with the following attributes:</p>';
                                    $.each(propertiesObj.attributes, function (key, value) {
                                        //   const displayKey = fieldLabelMap[key] || key.charAt(0).toUpperCase() + key.slice(1); // changed
                                          const displayKey = fieldLabelMap[key] || key.replace(/_/g, ' ').replace(/\b\w/g, char => char.toUpperCase());

                                        if (typeof value === 'object' && value !== null) {
                                            // ✅ For object values — render JSON
                                            changesHtml += '<p><strong>' + displayKey + ':</strong> <pre>' + JSON.stringify(value, null, 2) + '</pre></p>';
                                        } else {
                                            if (key === 'is_active') {
                                                if (value == 1) value = 'Active';
                                                else if (value == 0) value = 'Inactive';
                                            }
                                            if (key === 'barcode_url' || key === 'token') {
                                                // changesHtml += '<p style="width: 80ch;overflow: hidden;white-space:nowrap;text-overflow:ellipsis;"><strong>' + key + ':</strong> ' + (value ?? '-') + '</p>';
                                                changesHtml +=  '<p style="width: 80ch;overflow: hidden;white-space:nowrap;text-overflow:ellipsis;"><strong>' + displayKey + ':</strong> ' + (value ?? '-') + '</p>'; // changed
                                            } else {
                                                // changesHtml += '<p><strong>' + key + ':</strong> ' + (value ?? '-') + '</p>';
                                                changesHtml += '<p><strong>' + displayKey + ':</strong> ' + (value ?? '-') + '</p>'; // changed
                                            }
                                        }
                                    });
                                } else if (propertiesObj.old && !propertiesObj.attributes) {
                                    // Delete scenario
                                    changesHtml += '<p class="fw-bold">Deleted with the following previous values:</p>';
                                    $.each(propertiesObj.old, function (key, value) {
                                        // const displayKey = fieldLabelMap[key] || key.charAt(0).toUpperCase() + key.slice(1); // changed
                                        const displayKey = fieldLabelMap[key] || key.replace(/_/g, ' ').replace(/\b\w/g, char => char.toUpperCase());

                                        // ✅ NEW: handle object-type values with <pre> formatting
                                        if (typeof value === 'object' && value !== null) {
                                            changesHtml += '<p><strong>' + displayKey + ':</strong> <pre>' + JSON.stringify(value, null, 2) + '</pre></p>'; // added
                                        } else {
                                            if (key === 'is_active') {
                                            if (value == 1) value = 'Active';
                                            else if (value == 0) value = 'Inactive';
                                        }
                                        // changesHtml += '<p><strong>' + key + ':</strong> ' + (value ?? '-') + '</p>';
                                        changesHtml += '<p><strong>' + displayKey + ':</strong> ' + (value ?? '-') + '</p>'; // changed
                                        }
                                    });
                                }
                            }
                            else if (propertiesObj && typeof propertiesObj === 'object' && Object.keys(propertiesObj).length > 0) {
                                    // ✅ Fallback for custom data (not attributes/old)
                                    changesHtml += '<p class="fw-bold">Additional Information:</p>';
                                    $.each(propertiesObj, function (key, value) {
                                        // const displayKey = fieldLabelMap[key] || key.charAt(0).toUpperCase() + key.slice(1); // changed
                                        const displayKey = fieldLabelMap[key] || key.replace(/_/g, ' ').replace(/\b\w/g, char => char.toUpperCase());
                                        // changesHtml += '<p><strong>' + key + ':</strong> ' + (value ?? '-') + '</p>';
                                        changesHtml += '<p><strong>' + displayKey + ':</strong> ' + (value ?? '-') + '</p>'; // changed
                                    });
                                }
                            else {
                                changesHtml = '<p>No change data available.</p>';
                            }
                            // Insert the changes data into the modal
                            $('#propertiesContent').html(changesHtml);
                            // Open the modal
                            $('#viewChangesModal').modal('show');
                        } catch (e) {
                            console.error('Error parsing JSON:', e);
                            alert('There was an error displaying the changes.');
                        }
                    } else {
                        console.error('Invalid or empty properties data');
                        alert('No change data available.');
                    }
                });
            });

        </script>
    @endsection

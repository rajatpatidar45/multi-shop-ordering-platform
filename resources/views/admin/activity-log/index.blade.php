@extends('admin.layout.app')

@section('content')
    @php
        $isSuperAdmin = auth()->user()->role === \App\Utils\Constants::USER_TYPE_SUPER_ADMIN;
        $isContextShop = $isContextShop ?? false;
        $showShopColumn = $isSuperAdmin && ! $isContextShop;
        $shopRouteValue = $currentShop ? \App\AdminShopRouteId::encode($currentShop, auth()->user()) : null;
        $dataRoute = $currentShop
            ? route('admin.shop.activity-log.data', $shopRouteValue)
            : route('activity-log.data');
        $pageRoute = $currentShop
            ? route('admin.shop.activity-log.index', $shopRouteValue)
            : route('activity-log.index');
        $filters = $filters ?? [
            'model' => '',
            'event' => '',
            'user_email' => '',
            'start_date' => '',
            'end_date' => '',
        ];
        $groupedCounts = $groupedCounts ?? [];
        $userEmails = $userEmails ?? collect();
    @endphp

    <div class="row justify-content-around">
        <div class="col-sm-11 col-md-11 col-lg-11 px-0">
            <!-- <div class="d-flex flex-wrap mb-3">
                @foreach($groupedCounts as $model => $events)
                    @php $all = collect($events)->sum('total'); @endphp
                    <div class="dropdown mr-2 mb-2">
                        <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-toggle="dropdown" aria-expanded="false">
                            {{ $model }}
                        </button>
                        <div class="dropdown-menu">
                            @foreach($events as $event)
                                <a href="#"
                                   class="dropdown-item counter-filter"
                                   data-model="{{ $model }}"
                                   data-event="{{ $event['event_key'] }}">
                                    {{ strtolower($event['event']) }}: {{ $event['total'] }}
                                </a>
                            @endforeach
                            <div class="dropdown-divider"></div>
                            <a href="#"
                               class="dropdown-item counter-filter"
                               data-model="{{ $model }}"
                               data-event="">
                                total: {{ $all }}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div> -->

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Logbook</h3>
                    <form id="activityFilterForm" action="{{ $pageRoute }}" method="GET" class="card-tools d-flex align-items-center" style="gap:10px;">
                        @if(! $isContextShop && $selectedShopId)
                            <input type="hidden" name="shop_id" value="{{ $selectedShopId }}">
                        @endif
                        <input type="hidden" name="model" id="modelFilterInput" value="{{ $filters['model'] }}">
                        <input type="hidden" name="event" id="eventFilterInput" value="{{ $filters['event'] }}">

                        <!-- <select name="user_email" id="userEmailFilter" class="custom-select form-control" style="width:220px;">
                            <option value="">All Users</option>
                            @foreach($userEmails as $email)
                                <option value="{{ $email }}" {{ $filters['user_email'] === $email ? 'selected' : '' }}>{{ $email }}</option>
                            @endforeach
                        </select> -->

                        <input type="date" name="start_date" id="startDateFilter" class="form-control" value="{{ $filters['start_date'] }}">
                        <input type="date" name="end_date" id="endDateFilter" class="form-control" value="{{ $filters['end_date'] }}">

                        <a href="{{ $pageRoute }}" class="btn btn-light border">Reset</a>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive table-responsive--datatable">
                        <table id="activityLogTable" class="table table-striped table-bordered">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>Model</th>
                                @if($showShopColumn)
                                    <th>Shop</th>
                                @endif
                                <th>Event</th>
                                <th>Description</th>
                                <th>By User</th>
                                <th>Created At</th>
                                <th>View Changes</th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="viewChangesModal" tabindex="-1" aria-labelledby="viewChangesModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="viewChangesModalLabel">View Changes</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="propertiesContent"></div>
                    <div class="text-center mt-3">
                        <button type="button" class="btn btn-primary" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function () {
            const dataRoute = @json($dataRoute);
            const showShopColumn = {{ $showShopColumn ? 'true' : 'false' }};
            const filters = @json($filters);
            const selectedShopId = @json($selectedShopId ?? null);
            const form = $('#activityFilterForm');

            const columns = [
                {
                    data: null,
                    name: 'row_number',
                    orderable: false,
                    searchable: false,
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                {data: 'model', name: 'subject_type', orderable: true, searchable: true},
            ];

            if (showShopColumn) {
                columns.push({data: 'shop_name', name: 'shop_id', orderable: true, searchable: false});
            }

            columns.push(
                {data: 'event', name: 'event', orderable: true, searchable: true},
                {data: 'description', name: 'description', orderable: false, searchable: true},
                {data: 'causer', name: 'causer_id', orderable: true, searchable: true},
                {data: 'created_at', name: 'created_at', orderable: true, searchable: false},
                {
                    data: 'properties',
                    name: 'properties',
                    searchable: false,
                    orderable: false,
                    render: function (data, type, row) {
                        const hasData = data && Object.keys(data).length > 0;
                        if (!hasData) {
                            return '<span class="text-muted">-</span>';
                        }
                        const encoded = encodeURIComponent(JSON.stringify(data));
                        const context = row && row.subject_context ? row.subject_context : {};
                        const contextEncoded = encodeURIComponent(JSON.stringify(context));
                        return '<button class="btn btn-sm btn-primary view-changes" data-properties="' + encoded + '" data-context="' + contextEncoded + '"><i class="fa fa-eye"></i></button>';
                    }
                }
            );

            const createdAtColumnIndex = showShopColumn ? 6 : 5;

            const table = $('#activityLogTable').DataTable({
                processing: true,
                serverSide: true,
                responsive: false,
                scrollX: true,
                pageLength: 10,
                autoWidth: false,
                ajax: {
                    url: dataRoute,
                    type: 'GET',
                    data: function (d) {
                        d.shop_id = selectedShopId || '';
                        d.model = filters.model || '';
                        d.event = filters.event || '';
                        d.user_email = filters.user_email || '';
                        d.start_date = filters.start_date || '';
                        d.end_date = filters.end_date || '';
                    }
                },
                columns: columns,
                order: [[createdAtColumnIndex, 'desc']],
                language: {
                    emptyTable: 'No activity logs found'
                }
            });

            $('.counter-filter').on('click', function (e) {
                e.preventDefault();
                $('#modelFilterInput').val($(this).data('model') || '');
                $('#eventFilterInput').val($(this).data('event') || '');
                form.trigger('submit');
            });

            $('#userEmailFilter, #startDateFilter, #endDateFilter').on('change', function () {
                form.trigger('submit');
            });

            $(document).on('click', '.view-changes', function (e) {
                e.preventDefault();
                const encoded = $(this).data('properties');
                const contextEncoded = $(this).data('context');
                let properties = {};
                let subjectContext = {};

                try {
                    properties = JSON.parse(decodeURIComponent(encoded));
                } catch (error) {
                    $('#propertiesContent').html('<p>No change data available.</p>');
                    $('#viewChangesModal').modal('show');
                    return;
                }

                try {
                    subjectContext = contextEncoded ? JSON.parse(decodeURIComponent(contextEncoded)) : {};
                } catch (error) {
                    subjectContext = {};
                }

                const attributes = properties.attributes || null;
                const oldValues = properties.old || null;
                let html = '';

                const keyLabel = function (key) {
                    return key.replace(/_/g, ' ').replace(/\b\w/g, function (char) {
                        return char.toUpperCase();
                    });
                };

                const valueLabel = function (value) {
                    if (value === null || typeof value === 'undefined' || value === '') {
                        return '-';
                    }
                    if (typeof value === 'object') {
                        return '<pre class="mb-0">' + $('<div/>').text(JSON.stringify(value, null, 2)).html() + '</pre>';
                    }
                    return $('<div/>').text(String(value)).html();
                };

                let contextHtml = '';
                const contextLines = [];
                const orderNumber = String(subjectContext.order_number || '').trim();
                const customerEmail = String(subjectContext.customer_email || '').trim();
                const email = String(subjectContext.email || '').trim();
                const model = String(subjectContext.model || '').trim();
                const subjectId = String(subjectContext.subject_id || '').trim();

                if (orderNumber !== '') {
                    contextLines.push('<p><strong>Order Number:</strong> ' + valueLabel(orderNumber) + '</p>');
                }
                if (customerEmail !== '') {
                    contextLines.push('<p><strong>Customer Email:</strong> ' + valueLabel(customerEmail) + '</p>');
                } else if (email !== '') {
                    contextLines.push('<p><strong>Email:</strong> ' + valueLabel(email) + '</p>');
                }
                if (model !== '') {
                    contextLines.push('<p><strong>Model:</strong> ' + valueLabel(model) + '</p>');
                }
                if (subjectId !== '') {
                    contextLines.push('<p><strong>Record ID:</strong> ' + valueLabel(subjectId) + '</p>');
                }

                if (contextLines.length > 0) {
                    contextHtml = '<div class="mb-3">' + contextLines.join('') + '<hr></div>';
                }

                if (attributes && oldValues) {
                    $.each(attributes, function (key, newValue) {
                        const oldValue = Object.prototype.hasOwnProperty.call(oldValues, key) ? oldValues[key] : '';
                        if (JSON.stringify(oldValue) === JSON.stringify(newValue)) {
                            return;
                        }
                        html += '<p><strong>' + keyLabel(key) + ':</strong><br>Old: ' + valueLabel(oldValue) + '<br>New: ' + valueLabel(newValue) + '</p>';
                    });
                } else if (attributes) {
                    html += '<p><strong>Created with:</strong></p>';
                    $.each(attributes, function (key, value) {
                        html += '<p><strong>' + keyLabel(key) + ':</strong> ' + valueLabel(value) + '</p>';
                    });
                } else if (oldValues) {
                    html += '<p><strong>Deleted values:</strong></p>';
                    $.each(oldValues, function (key, value) {
                        html += '<p><strong>' + keyLabel(key) + ':</strong> ' + valueLabel(value) + '</p>';
                    });
                } else if (Object.keys(properties).length > 0) {
                    html += '<p><strong>Additional info:</strong></p>';
                    $.each(properties, function (key, value) {
                        html += '<p><strong>' + keyLabel(key) + ':</strong> ' + valueLabel(value) + '</p>';
                    });
                } else {
                    html = '<p>No change data available.</p>';
                }

                $('#propertiesContent').html(contextHtml + (html || '<p>No change data available.</p>'));
                $('#viewChangesModal').modal('show');
            });
        });
    </script>
@endsection

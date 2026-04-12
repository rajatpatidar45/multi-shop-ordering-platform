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
    @endphp

    <div class="row justify-content-around">
        <div class="col-sm-11 col-md-11 col-lg-11 px-0">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Activity Logs</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="activityLogTable" class="table table-striped table-bordered">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>Event</th>
                                <th>Model</th>
                                <th>Subject ID</th>
                                @if($showShopColumn)
                                    <th>Shop</th>
                                @endif
                                <th>By User</th>
                                <th>IP</th>
                                <th>Created At</th>
                                <th>Description</th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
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
                {data: 'event', name: 'event', orderable: true, searchable: true},
                {data: 'model', name: 'subject_type', orderable: true, searchable: true},
                {data: 'subject_id', name: 'subject_id', orderable: true, searchable: false},
            ];

            if (showShopColumn) {
                columns.push({data: 'shop_name', name: 'shop_id', orderable: true, searchable: false});
            }

            columns.push(
                {data: 'causer', name: 'causer_id', orderable: true, searchable: true},
                {data: 'ip_address', name: 'ip_address', orderable: true, searchable: false},
                {data: 'created_at', name: 'created_at', orderable: true, searchable: false},
                {data: 'description', name: 'description', orderable: false, searchable: true},
            );

            const createdAtColumnIndex = showShopColumn ? 7 : 6;

            $('#activityLogTable').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                pageLength: 10,
                autoWidth: false,
                ajax: {
                    url: dataRoute,
                    type: 'GET'
                },
                columns: columns,
                order: [[createdAtColumnIndex, 'desc']],
                language: {
                    emptyTable: 'No activity logs found'
                }
            });
        });
    </script>
@endsection

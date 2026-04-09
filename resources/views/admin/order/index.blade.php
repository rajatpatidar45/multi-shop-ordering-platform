@extends('admin.layout.app')

@section('content')
    @php
        $isSuperAdmin = auth()->user()->role === \App\Utils\Constants::USER_TYPE_SUPER_ADMIN;
        $isContextShop = $isContextShop ?? false;
        $showShopColumn = $isSuperAdmin && ! $isContextShop;
        $shopRouteValue = $currentShop ? \App\AdminShopRouteId::encode($currentShop, auth()->user()) : null;
        $indexRoute = $currentShop ? route('admin.shop.order.index', $shopRouteValue) : route('order.index');
        $dataRoute = $currentShop ? route('admin.shop.order.data', $shopRouteValue) : route('order.data');
        $dashboardFilter = $dashboardFilter ?? '';
        $selectedStatus = $selectedStatus ?? '';
        $search = $search ?? '';
        $statusOptions = [
            'new' => 'New',
            'pending' => 'Pending',
            'confirmed' => 'Confirmed',
            'processing' => 'Processing',
            'preparing' => 'Preparing',
            'ready' => 'Ready',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];
    @endphp

    <div class="row justify-content-around">
        <div class="col-sm-11 col-md-11 col-lg-11 px-0">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Orders</h3>
                </div>
                <div class="card-body">
                    @if($dashboardFilter === 'orders_today')
                        <div class="alert alert-info">Showing orders placed today.</div>
                    @elseif($dashboardFilter === 'pending_pickup')
                        <div class="alert alert-info">Showing pending pickup orders.</div>
                    @endif
                    <div class="col-lg-12 col-md-12">
                        <div class="box-bg">
                            <div class="row">
                                <div class="col-lg-12 p-0">
                                    <div class="table-responsive">
                                        <table id="registerUsersTable" class="table table-striped table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Order No.</th>
                                                    @if($showShopColumn)
                                                        <th>Shop</th>
                                                    @endif
                                                    <th>Customer</th>
                                                    <th>Email</th>
                                                    <th>Phone</th>
                                                    <th>Items</th>
                                                    <th>Total</th>
                                                    <th>Status</th>
                                                    <th>Ordered At</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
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
@endsection

@section('scripts')
    <script>
        $(document).ready(function () {
            const dataRoute = @json($dataRoute);
            const showShopColumn = {{ $showShopColumn ? 'true' : 'false' }};
            const selectedStatus = @json($selectedStatus);
            const selectedSearch = @json($search);
            const dashboardFilter = @json($dashboardFilter);
            const csrfToken = @json(csrf_token());
            const statusOptions = @json($statusOptions);
            const isDashboardFiltered = dashboardFilter !== '';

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
                { data: 'order_number', name: 'order_number', orderable: true, searchable: false },
            ];

            if (showShopColumn) {
                columns.push({ data: 'shop_name', name: 'shop_name', orderable: false, searchable: false });
            }

            columns.push(
                { data: 'customer_name', name: 'customer_name', orderable: true, searchable: false },
                { data: 'customer_email', name: 'customer_email', orderable: true, searchable: false },
                { data: 'customer_phone', name: 'customer_phone', orderable: true, searchable: false },
                { data: 'items_count', name: 'items_count', orderable: true, searchable: false },
                { data: 'total_price', name: 'total_price', orderable: true, searchable: false },
                {
                    data: 'status',
                    name: 'status',
                    orderable: true,
                    searchable: false,
                    render: function (data) {
                        const status = String(data || '').toLowerCase();
                        let statusClass = 'bg-secondary';

                        if (status === 'completed' || status === 'ready') {
                            statusClass = 'bg-success';
                        } else if (status === 'cancelled') {
                            statusClass = 'bg-danger';
                        } else if (status === 'confirmed' || status === 'preparing') {
                            statusClass = 'bg-warning';
                        }

                        return `<span class="badge ${statusClass}">${data}</span>`;
                    }
                },
                { data: 'created_at', name: 'created_at', orderable: true, searchable: false },
                {
                    data: null,
                    name: 'actions',
                    orderable: false,
                    searchable: false,
                    render: function (data, type, row) {
                        const currentStatus = String(row.status || '').toLowerCase();
                        const statusSelectOptions = Object.entries(statusOptions)
                            .map(([value, label]) => {
                                const selected = currentStatus === value ? 'selected' : '';
                                return `<option value="${value}" ${selected}>${label}</option>`;
                            })
                            .join('');

                        return `
                            <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                                <a href="${row.show_url}" class="btn btn-outline-secondary btn-sm" title="View">
                                    <i class="fa fa-eye"></i>
                                </a>
                                <form action="${row.status_update_url}" method="POST" class="d-flex align-items-center" style="gap: 6px;">
                                    <input type="hidden" name="_token" value="${csrfToken}">
                                    <input type="hidden" name="from_index" value="1">
                                    <select name="status" class="form-control form-control-sm" style="min-width: 120px;">
                                        ${statusSelectOptions}
                                    </select>
                                    <button type="submit" class="btn btn-primary btn-sm">Update</button>
                                </form>
                            </div>
                        `;
                    }
                }
            );

            const createdAtColumnIndex = showShopColumn ? 9 : 8;

            const table = $('#registerUsersTable').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                lengthChange: !isDashboardFiltered,
                autoWidth: false,
                pageLength: 10,
                paging: !isDashboardFiltered,
                searching: true,
                ajax: {
                    url: dataRoute,
                    type: 'GET',
                    data: function (d) {
                        d.shop_id = $('#shop_id').length ? $('#shop_id').val() : '';
                        d.status = $('#status').length ? $('#status').val() : selectedStatus;
                        d.filter_search = $('#search').length ? $('#search').val() : selectedSearch;
                        d.dashboard_filter = dashboardFilter;
                    }
                },
                columns: columns,
                order: [[createdAtColumnIndex, 'desc']],
                language: {
                    emptyTable: 'No Data Found'
                }
            });

            $('#filter-form').on('submit', function (e) {
                e.preventDefault();
                table.search($('#search').val()).draw();
            });

            $('#reset-form').on('click', function () {
                $('#filter-form')[0].reset();
                table.search('').draw();
            });
        });
    </script>
@endsection

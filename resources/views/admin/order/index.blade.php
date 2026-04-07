@extends('admin.layout.app')

@section('content')
    @php
        $isSuperAdmin = auth()->user()->role === \App\Utils\Constants::USER_TYPE_SUPER_ADMIN;
        $isContextShop = $isContextShop ?? false;
        $showShopColumn = $isSuperAdmin && ! $isContextShop;
        $shopRouteValue = $currentShop ? \App\AdminShopRouteId::encode($currentShop, auth()->user()) : null;
        $indexRoute = $currentShop ? route('admin.shop.order.index', $shopRouteValue) : route('order.index');
        $dataRoute = $currentShop ? route('admin.shop.order.data', $shopRouteValue) : route('order.data');
    @endphp

    <div class="row justify-content-around">
        <div class="col-sm-11 col-md-11 col-lg-11 px-0">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Orders</h3>
                </div>
                <div class="card-body">
                    <div class="col-lg-12 col-md-12">
                        <div class="box-bg">
                            <form id="filter-form" method="get" action="{{ $indexRoute }}" class="mb-3">
                                <div class="row align-items-end">
                                    @if($showShopColumn)
                                        <div class="col-sm-12 col-md-3">
                                            <div class="form-group mb-0">
                                                <label for="shop_id" class="form-label">Filter By Shop</label>
                                                <select class="form-control" id="shop_id" name="shop_id">
                                                    <option value="">All shops</option>
                                                    @foreach($shops as $shop)
                                                        <option value="{{ $shop->id }}" {{ (int) $selectedShopId === (int) $shop->id ? 'selected' : '' }}>
                                                            {{ $shop->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    @endif
                                    <div class="col-sm-12 col-md-3">
                                        <div class="form-group mb-0">
                                            <label for="status" class="form-label">Filter By Status</label>
                                            <select class="form-control" id="status" name="status">
                                                <option value="">All statuses</option>
                                                @foreach(['pending', 'confirmed', 'preparing', 'ready', 'completed', 'cancelled'] as $status)
                                                    <option value="{{ $status }}" {{ $selectedStatus === $status ? 'selected' : '' }}>
                                                        {{ ucfirst($status) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-12 col-md-4">
                                        <div class="form-group mb-0">
                                            <label for="search" class="form-label">Search</label>
                                            <input
                                                type="text"
                                                class="form-control"
                                                id="search"
                                                name="search"
                                                value="{{ $search }}"
                                                placeholder="Order #, name, email, phone">
                                        </div>
                                    </div>
                                    <div class="col-sm-12 col-md-2 mt-3 mt-md-0">
                                        <button type="submit" class="btn btn-primary">Apply</button>
                                        <button type="reset" id="reset-form" class="btn btn-secondary">Reset</button>
                                    </div>
                                </div>
                            </form>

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
                    data: 'show_url',
                    name: 'show_url',
                    orderable: false,
                    searchable: false,
                    render: function (data) {
                        return `
                            <a href="${data}" class="btn btn-outline-secondary btn-sm">
                                <i class="fa fa-eye"></i>
                            </a>
                        `;
                    }
                }
            );

            const createdAtColumnIndex = showShopColumn ? 9 : 8;

            const table = $('#registerUsersTable').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                lengthChange: false,
                autoWidth: false,
                pageLength: 20,
                searching: true,
                ajax: {
                    url: dataRoute,
                    type: 'GET',
                    data: function (d) {
                        d.shop_id = $('#shop_id').length ? $('#shop_id').val() : '';
                        d.status = $('#status').val();
                        d.filter_search = $('#search').val();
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

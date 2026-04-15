@extends('admin.layout.app')

@section('content')
    @php
        $isSuperAdmin = auth()->user()->role === \App\Utils\Constants::USER_TYPE_SUPER_ADMIN;
        $isContextShop = $isContextShop ?? false;
        $showShopColumn = $isSuperAdmin && ! $isContextShop;
        $shopRouteValue = $currentShop ? \App\AdminShopRouteId::encode($currentShop, auth()->user()) : null;
        $dataRoute = $currentShop
            ? route('admin.shop.abuse-user-email.data', $shopRouteValue)
            : route('abuse-user-email.data');
        $threshold = $threshold ?? 10;
    @endphp

    <div class="row justify-content-around">
        <div class="col-sm-11 col-md-11 col-lg-11 px-0">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Abuse User Email</h3>
                </div>
                <div class="card-body">
                    <div class="alert alert-warning">
                        Showing emails with more than {{ $threshold }} non-Stripe orders.
                    </div>

                    <div class="table-responsive table-responsive--datatable">
                        <table id="abuseUserEmailTable" class="table table-striped table-bordered">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>Email</th>
                                @if($showShopColumn)
                                    <th>Shop</th>
                                @endif
                                <th>Non-Stripe Orders</th>
                                <th>First Flagged</th>
                                <th>Last Order</th>
                                <th>Block Status</th>
                                <th>Blocked By</th>
                                <th>Last Updated</th>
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
                {data: 'email', name: 'email', orderable: true, searchable: true},
            ];

            if (showShopColumn) {
                columns.push({data: 'shop_name', name: 'shop_name', orderable: false, searchable: false});
            }

            columns.push(
                {data: 'non_stripe_order_count', name: 'non_stripe_order_count', orderable: true, searchable: false},
                {data: 'first_flagged_at', name: 'first_flagged_at', orderable: true, searchable: false},
                {data: 'last_order_at', name: 'last_order_at', orderable: true, searchable: false},
                {
                    data: 'is_blocked',
                    name: 'is_blocked',
                    orderable: true,
                    searchable: false,
                    render: function (data) {
                        const isBlocked = Boolean(data);
                        return isBlocked
                            ? '<span class="badge bg-danger">Blocked</span>'
                            : '<span class="badge bg-success">Active</span>';
                    }
                },
                {data: 'blocked_by', name: 'blocked_by', orderable: false, searchable: false},
                {data: 'updated_at', name: 'updated_at', orderable: true, searchable: false},
                {
                    data: null,
                    name: 'actions',
                    orderable: false,
                    searchable: false,
                    render: function (data, type, row) {
                        const isBlocked = Boolean(row.is_blocked);
                        const buttonClass = isBlocked ? 'btn btn-secondary btn-sm' : 'btn btn-danger btn-sm';
                        const buttonLabel = isBlocked ? 'Unblock' : 'Block';
                        const actionText = isBlocked ? 'unblock' : 'block';

                        return `
                            <form method="POST" action="${row.toggle_url}" class="d-inline js-toggle-block-form" data-action-text="${actionText}" data-email="${row.email}">
                                @csrf
                                <button type="submit" class="${buttonClass}">
                                    ${buttonLabel}
                                </button>
                            </form>
                        `;
                    }
                }
            );

            const updatedAtColumnIndex = showShopColumn ? 8 : 7;

            $('#abuseUserEmailTable').DataTable({
                processing: true,
                serverSide: true,
                responsive: false,
                scrollX: true,
                pageLength: 10,
                autoWidth: false,
                ajax: {
                    url: dataRoute,
                    type: 'GET'
                },
                columns: columns,
                order: [[updatedAtColumnIndex, 'desc']],
                language: {
                    emptyTable: 'No abuse emails found'
                }
            });

            $(document).on('submit', '.js-toggle-block-form', function (event) {
                event.preventDefault();
                const form = this;
                const email = $(this).data('email');
                const actionText = $(this).data('action-text');

                Swal.fire({
                    title: 'Please confirm',
                    text: `Are you sure you want to ${actionText} ${email}?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes',
                    cancelButtonText: 'No'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });
    </script>
@endsection

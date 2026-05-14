@extends('admin.layout.app')

@section('content')
    @php
        use App\Enums\OrderStatus;
        $isSuperAdmin = auth()->user()->role === \App\Utils\Constants::USER_TYPE_SUPER_ADMIN;
        $isContextShop = $isContextShop ?? false;
        $showShopColumn = $isSuperAdmin && ! $isContextShop;
        $shopRouteValue = $currentShop ? \App\AdminShopRouteId::encode($currentShop, auth()->user()) : null;
        $indexRoute = $currentShop ? route('admin.shop.order.index', $shopRouteValue) : route('order.index');
        $dataRoute = $currentShop ? route('admin.shop.order.data', $shopRouteValue) : route('order.data');
        $exportRoute = $currentShop ? route('admin.shop.order.export', $shopRouteValue) : route('order.export');
        $bulkDeleteRoute = $currentShop ? route('admin.shop.order.bulk-destroy', $shopRouteValue) : route('order.bulk-destroy');
        $dashboardFilter = $dashboardFilter ?? '';
        $selectedStatus = $selectedStatus ?? '';
        $search = $search ?? '';
        $selectedFromDate = old('from_date', $selectedFromDate ?? '');
        $selectedToDate = old('to_date', $selectedToDate ?? '');
        $statusOptions = OrderStatus::labels();
    @endphp

    <div class="row justify-content-around">
        <div class="col-sm-11 col-md-11 col-lg-11 px-0">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Orders</h3>
                    <div class="card-tools d-flex align-items-center" style="gap:8px;">
                    <form method="POST" action="{{ $bulkDeleteRoute }}" id="bulkDeleteOrdersForm" class="mb-0 d-flex align-items-center">
                        @csrf
                        <input type="hidden" name="order_ids" id="bulk_delete_order_ids">
                        <button type="button" id="bulkDeleteOrdersBtn" class="btn btn-sm btn-danger" disabled>Delete Selected</button>
                    </form>
                    <form method="POST" action="{{ $exportRoute }}" id="orderExportForm" class="mb-0 d-flex align-items-center" style="gap:8px;">
                        @csrf
                        <input type="hidden" name="shop_id" id="export_shop_id" value="{{ $selectedShopId ?: '' }}">
                        <input type="hidden" name="status" id="export_status" value="{{ $selectedStatus }}">
                        <input type="hidden" name="dashboard_filter" id="export_dashboard_filter" value="{{ $dashboardFilter }}">
                        <input type="hidden" name="search" id="export_search" value="{{ $search }}">
                        <input type="date" name="from_date" id="export_from_date" value="{{ $selectedFromDate }}" class="form-control form-control-sm" title="From date">
                        <input type="date" name="to_date" id="export_to_date" value="{{ $selectedToDate }}" class="form-control form-control-sm" title="To date">
                        <button type="submit" class="btn btn-sm btn-primary w-100">Export Excel</button>
                    </form>
                    </div>
                </div>
                <div class="card-body">
                    @if($dashboardFilter === 'orders_today')
                        <div class="alert alert-info">Showing orders placed today.</div>
                    @elseif($dashboardFilter === 'pending_pickup')
                        <div class="alert alert-info">Showing pending pickup orders.</div>
                    @elseif($dashboardFilter === 'orders_with_notes')
                        <div class="alert alert-info">Showing today's orders with notes.</div>
                    @endif
                    <div class="col-lg-12 col-md-12">
                        <div class="box-bg">
                            <div class="row">
                                <div class="col-lg-12 p-0">
                                    <table id="registerUsersTable" class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th style="width: 35px;">
                                                    <input type="checkbox" id="selectAllOrders">
                                                </th>
                                                <th>#</th>
                                                <th>Order No.</th>
                                                @if($showShopColumn)
                                                    <th>Shop</th>
                                                @endif
                                                <th>Name</th>
                                                <th>Email</th>
                                                <th>Phone</th>
                                                <th>Quantity</th>
                                                <th>Total</th>
                                                <th>Order Type</th>
                                                <th>Payment Status</th>
                                                <th>Order Status</th>
                                                <th>Ordered At</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="modal fade" id="orderStatusModal" tabindex="-1" role="dialog" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <form method="POST" id="orderStatusModalForm">
                                            @csrf
                                            <input type="hidden" name="from_index" value="1">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Update Order Status</h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <p class="mb-2">Order: <strong id="orderStatusModalOrderNumber">-</strong></p>
                                                <p class="mb-1">Name: <strong id="orderStatusModalCustomerName">-</strong></p>
                                                <p class="mb-3">Email: <strong id="orderStatusModalCustomerEmail">-</strong></p>

                                                <div class="form-group mb-0">
                                                    <label for="order_status_modal_select" class="form-label">Status</label>
                                                    <select name="status" id="order_status_modal_select" class="form-control" required>
                                                        @foreach($statusOptions as $value => $label)
                                                            <option value="{{ $value }}">{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-primary">Yes, Update Status</button>
                                            </div>
                                        </form>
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
    <script src="{{ asset('assets/admin/js/action.js') }}?v={{ filemtime(public_path('assets/admin/js/action.js')) }}"></script>
    <script>
        $(document).ready(function () {
            const dataRoute = @json($dataRoute);
            const csrfToken = @json(csrf_token());
            const showShopColumn = {{ $showShopColumn ? 'true' : 'false' }};
            const selectedStatus = @json($selectedStatus);
            const selectedSearch = @json($search);
            const selectedShopId = @json($selectedShopId ?? '');
            const dashboardFilter = @json($dashboardFilter);
            const selectedFromDate = @json($selectedFromDate ?? '');
            const selectedToDate = @json($selectedToDate ?? '');
            const isDashboardFiltered = dashboardFilter !== '';
            const escapeHtml = (value) => $('<div>').text(String(value ?? '')).html();

            deleteActionHandler('.delete-order', {
                confirmTitle: 'Delete Order',
                confirmText: function (button) {
                    const orderNumber = String(button.data('order-number') || '').trim();
                    const customerEmail = String(button.data('customer-email') || '').trim();
                    const orderLabel = orderNumber !== '' ? orderNumber : 'N/A';
                    const emailLabel = customerEmail !== '' ? customerEmail : 'N/A';
                  return `
                        Are you sure you want to delete this order?<br>
                        <strong>Order No:</strong> ${orderLabel}<br>
                        <strong>Email:</strong> ${emailLabel}
                    `;
                },
                adminuserText: 'You are not allowed to delete this order.',
                confirmButtonText: 'Yes, delete order!'
            });

            const columns = [
                {
                    data: null,
                    name: 'select',
                    orderable: false,
                    searchable: false,
                    render: function (data, type, row) {
                        return `<input type="checkbox" class="order-row-checkbox" value="${row.id}">`;
                    }
                },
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
                {
                    data: 'customer_email',
                    name: 'customer_email',
                    orderable: true,
                    searchable: false,
                    render: function (data, type, row) {
                        if (type !== 'display') {
                            return data || '';
                        }

                        const email = escapeHtml(data || '');
                        const isVerificationFailed = Number(row.is_mail_verified_failed || 0) === 1;
                        if (!isVerificationFailed) {
                            return email;
                        }

                        return `<span class="email-verification-failed-dot" title="Email verification was skipped because provider check failed."></span>${email}`;
                    }
                },
                { data: 'customer_phone', name: 'customer_phone', orderable: true, searchable: false },
                { data: 'items_count', name: 'items_count', orderable: true, searchable: false },
                {
                    data: 'total_price',
                    name: 'total_price',
                    orderable: true,
                    searchable: false,
                    className: 'order-total-column',
                    render: function (data, type) {
                        const value = String(data || '');

                        if (type !== 'display') {
                            return value;
                        }

                        return `<span class="order-total-value">${escapeHtml(value)}</span>`;
                    }
                },
                {
                    data: 'payment_mode_label',
                    name: 'payment_provider',
                    orderable: true,
                    searchable: false,
                    render: function (data, type, row) {
                        const paymentType = String(row.payment_type || 'normal').toLowerCase();
                        const paymentTypeClass = paymentType === 'stripe' ? 'bg-primary' : 'bg-secondary';
                        return `<span class="badge ${paymentTypeClass}">${data}</span>`;
                    }
                },
                {
                    data: 'payment_status_label',
                    name: 'payment_status',
                    orderable: true,
                    searchable: false,
                    render: function (data, type, row) {
                        const paymentStatus = String(row.payment_status || '').toLowerCase();
                        let paymentStatusClass = 'bg-secondary';

                        if (paymentStatus === 'paid') {
                            paymentStatusClass = 'bg-success';
                        } else if (paymentStatus === 'unpaid') {
                            paymentStatusClass = 'bg-warning';
                        } else if (paymentStatus === 'failed') {
                            paymentStatusClass = 'bg-danger';
                        }

                        return `<span class="badge ${paymentStatusClass}">${data || ' '}</span>`;
                    }
                },
                {
                    data: 'status',
                    name: 'status',
                    orderable: true,
                    searchable: false,
                    render: function (data) {
                        const status = String(data || '').toLowerCase();
                        let statusClass = 'bg-secondary';

                        if (status === 'completed') {
                            statusClass = 'bg-success';
                        } else if (status === 'cancelled') {
                            statusClass = 'bg-danger';
                        } else if (status === 'confirmed' || status === 'ready') {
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
                        // const isFinalStatus = currentStatus === 'completed' || currentStatus === 'cancelled';
                        const isFinalStatus = false;

                        return `
                            <div class="d-flex flex-nowrap align-items-center justify-content-center" style="gap: 6px; white-space: nowrap;">
                                <a href="${row.show_url}" class="btn btn-outline-secondary btn-sm" title="View">
                                    <i class="fa fa-eye"></i>
                                </a>
                                ${!isFinalStatus ? `
                                    <button type="button"
                                        class="btn btn-primary btn-sm js-open-status-modal"
                                        data-action="${row.status_update_url}"
                                        data-order-number="${row.order_number}"
                                        data-customer-name="${row.customer_name || ''}"
                                        data-customer-email="${row.customer_email || ''}"
                                        data-payment-status="${row.payment_status || ''}"
                                        data-payment-mode="${row.payment_mode_label || ''}"
                                        data-current-status="${currentStatus}">
                                        Update Status
                                    </button>
                                ` : ''}
                                <form action="${row.delete_url}" method="POST" class="d-inline-block m-0 p-0">
                                    <input type="hidden" name="_token" value="${csrfToken}">
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="button"
                                        class="btn btn-danger btn-sm delete-order"
                                        title="Delete"
                                        data-order-number="${escapeHtml(row.order_number || '')}"
                                        data-customer-email="${escapeHtml(row.customer_email || '')}">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        `;
                    }
                }
            );

            const createdAtColumnIndex = showShopColumn ? 12 : 11;

            const table = $('#registerUsersTable').DataTable({
                processing: true,
                serverSide: true,
                responsive: false,
                scrollX: true,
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

            function updateBulkDeleteState() {
                const checked = $('.order-row-checkbox:checked').length;
                $('#bulkDeleteOrdersBtn').prop('disabled', checked === 0);
            }

            $(document).on('change', '#selectAllOrders', function () {
                const checked = $(this).is(':checked');
                $('.order-row-checkbox').prop('checked', checked);
                updateBulkDeleteState();
            });

            $(document).on('change', '.order-row-checkbox', function () {
                const total = $('.order-row-checkbox').length;
                const checked = $('.order-row-checkbox:checked').length;
                $('#selectAllOrders').prop('checked', total > 0 && checked === total);
                updateBulkDeleteState();
            });

            table.on('draw', function () {
                $('#selectAllOrders').prop('checked', false);
                updateBulkDeleteState();
            });

            $('#bulkDeleteOrdersBtn').on('click', function () {
                if (window.current_user_type != window.is_super_admin) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Permission Denied',
                        text: 'You are not allowed to delete orders.'
                    });
                    return;
                }

                const selectedIds = $('.order-row-checkbox:checked').map(function () {
                    return Number($(this).val());
                }).get();

                if (selectedIds.length === 0) {
                    return;
                }

                Swal.fire({
                    title: 'Delete Selected Orders',
                    text: `Are you sure you want to delete ${selectedIds.length} selected order(s)?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete selected orders!'
                }).then((result) => {
                    if (!result.isConfirmed) {
                        return;
                    }

                    const form = $('#bulkDeleteOrdersForm');
                    form.find('input[name="order_ids[]"]').remove();
                    selectedIds.forEach((id) => {
                        form.append(`<input type="hidden" name="order_ids[]" value="${id}">`);
                    });
                    form.submit();
                });
            });

            $('#filter-form').on('submit', function (e) {
                e.preventDefault();
                table.search($('#search').val()).draw();
            });

            $('#reset-form').on('click', function () {
                $('#filter-form')[0].reset();
                table.search('').draw();
            });

            $('#orderExportForm').on('submit', function () {
                const shopId = $('#shop_id').length ? $('#shop_id').val() : selectedShopId;
                const status = $('#status').length ? $('#status').val() : selectedStatus;
                const manualSearch = $('#search').length ? $('#search').val() : '';
                const tableSearch = $('#registerUsersTable_filter input').length ? $('#registerUsersTable_filter input').val() : '';
                const searchValue = manualSearch || tableSearch || selectedSearch;
                const fromDate = $('#from_date').length ? $('#from_date').val() : ($('#export_from_date').val() || selectedFromDate);
                const toDate = $('#to_date').length ? $('#to_date').val() : ($('#export_to_date').val() || selectedToDate);

                $('#export_shop_id').val(shopId || '');
                $('#export_status').val(status || '');
                $('#export_dashboard_filter').val(dashboardFilter || '');
                $('#export_search').val(searchValue || '');
                $('#export_from_date').val(fromDate || '');
                $('#export_to_date').val(toDate || '');
            });

            $(document).on('click', '.js-open-status-modal', function () {
                const actionUrl = $(this).data('action');
                const orderNumber = $(this).data('order-number');
                const customerName = $(this).data('customer-name');
                const customerEmail = $(this).data('customer-email');
                const paymentType = String($(this).data('payment-mode') || '').toLowerCase();
                const paymentStatus = String($(this).data('payment-status') || '').toLowerCase();
                const currentStatus = String($(this).data('current-status') || '').toLowerCase();
                const isShowCancelStatus = paymentType == 'online' && paymentStatus == 'paid';
                console.log('isShowCancelStatus:', isShowCancelStatus, { paymentType, paymentStatus });
                const $statusSelect = $('#order_status_modal_select');
                const $cancelOption = $statusSelect.find('option[value="cancelled"]');

                if (!actionUrl) {
                    return;
                }

                $('#orderStatusModalForm').attr('action', actionUrl);
                $('#orderStatusModalOrderNumber').text(orderNumber || ' ');
                $('#orderStatusModalCustomerName').text(customerName || ' ');
                $('#orderStatusModalCustomerEmail').text(customerEmail || ' ');
                $('#order_status_modal_current_status').val(currentStatus);
                if (!isShowCancelStatus) {
                    $cancelOption.prop('disabled', false).show();
                } else {
                    $cancelOption.prop('disabled', true).hide();
                }
                $statusSelect.val(currentStatus);
                $('.show-cancel-status').val(currentStatus);
                updateOrderStatusConfirmMessage();
                $('#orderStatusModal').modal('show');
            });

            function updateOrderStatusConfirmMessage() {
                const selectedStatus = String($('#order_status_modal_select').val() || '').toLowerCase();
                const currentStatus = String($('#order_status_modal_current_status').val() || '').toLowerCase();
                const $message = $('#orderStatusModalConfirmMessage');

                if ((currentStatus === 'completed' || currentStatus === 'cancelled') && currentStatus === selectedStatus) {
                    $message
                        .removeClass('alert-warning')
                        .addClass('alert-danger')
                        .text(`This order is already "${selectedStatus}". Are you sure you want to submit again?`);
                    return;
                }

                if (selectedStatus === 'completed' || selectedStatus === 'cancelled') {
                    $message
                        .removeClass('alert-warning')
                        .addClass('alert-danger')
                        .text(`Are you sure? "${selectedStatus}" is a final status.`);
                    return;
                }

                $message
                    .removeClass('alert-danger')
                    .addClass('alert-warning')
                    .text('Are you sure you want to update this status?');
            }

            $('#order_status_modal_select').on('change', updateOrderStatusConfirmMessage);

            $('#orderStatusModalForm').on('submit', function (e) {
                e.preventDefault();

                const form = this;
                const $statusModal = $('#orderStatusModal');
                const orderNumber = String($('#orderStatusModalOrderNumber').text() || '').trim();
                const currentStatus = String($('#order_status_modal_current_status').val() || '').toLowerCase();
                const selectedStatus = String($('#order_status_modal_select').val() || '').toLowerCase();

                let confirmTitle = 'Update order status?';
                let confirmText = `Are you sure you want to update status to "${selectedStatus}" for order ${orderNumber}?`;

                if ((currentStatus === 'completed' || currentStatus === 'cancelled') && currentStatus === selectedStatus) {
                    confirmTitle = 'Status already final';
                    confirmText = `This order is already "${selectedStatus}". Do you still want to continue?`;
                } else if (selectedStatus === 'completed' || selectedStatus === 'cancelled') {
                    confirmTitle = 'Final status confirmation';
                    confirmText = `You selected "${selectedStatus}". This is a final status. Are you sure you want to continue?`;
                }

                const showConfirmPopup = function () {
                    Swal.fire({
                        title: confirmTitle,
                        text: confirmText,
                        icon: 'warning',
                        showCancelButton: true,
                        customClass: {
                            container: 'order-status-swal-over-modal'
                        },
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Yes, update status'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                            return;
                        }

                        $statusModal.modal('show');
                    });
                };

                if ($statusModal.hasClass('show')) {
                    $statusModal.modal('hide');
                    // Ensure bootstrap backdrop is fully gone before opening Swal.
                    setTimeout(function () {
                        $('.modal-backdrop').remove();
                        $('body').removeClass('modal-open');
                        showConfirmPopup();
                    }, 260);
                    return;
                }

                showConfirmPopup();
            });
        });
    </script>
    <style>
        .order-status-swal-over-modal {
            z-index: 20000 !important;
        }

        .email-verification-failed-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #dc3545;
            margin-right: 6px;
            vertical-align: middle;
        }

        #registerUsersTable th.order-total-column,
        #registerUsersTable td.order-total-column {
            white-space: nowrap;
            min-width: 110px;
        }

        #registerUsersTable .order-total-value {
            display: inline-block;
            white-space: nowrap;
        }
    </style>
@endsection

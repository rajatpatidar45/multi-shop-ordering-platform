<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Nubestellen') }}</title>

    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
    <link rel="stylesheet" href="{{ asset('assets/admin/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/css/icheck-bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/css/buttons.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/css/summernote-bs4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/css/daterangepicker.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/css/style.css?v=1.0.2') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <link rel="icon" type="image/png" href="/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
    <link rel="shortcut icon" href="/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png" />
    <meta name="apple-mobile-web-app-title" content="Bestemming Jumbo" />
    <link rel="manifest" href="/site.webmanifest" />

    <style>
        #admin-app {
            display: block;
        }
    </style>
    @stack('page-styles')
    <script>
        window.is_super_admin = "{{ App\Utils\Constants::USER_TYPE_SUPER_ADMIN }}";
        window.current_user_type = "{{ Auth::user()->role }}";
    </script>
</head>

<body class="hold-transition sidebar-mini layout-fixed">
    <div id="admin-app" class="wrapper">
        @include('admin.layout.navbar')
        @include('admin.layout.sidebar')

        <div class="content-wrapper">
            <section class="content-header">
                @if (session()->has('success'))
                    <div class="alert mb-0 mx-2 p-0">
                        <span class="alert-success form-control text-center">{{ session('success') }}</span>
                    </div>
                @endif

                @if (session()->has('error'))
                    <div class="alert mb-0 mx-2 p-0">
                        <span class="alert-danger form-control text-center">{{ session('error') }}</span>
                    </div>
                @endif

                @if (session()->has('failures'))
                    <div class="alert mb-0 mx-2 p-0">
                        @foreach (session()->get('failures') as $failure)
                            @foreach ($failure->errors() as $errorMessage)
                                <span class="alert-danger form-control text-center">
                                    {{ $errorMessage }} at row {{ $failure->row() - 1 }}
                                </span>
                            @endforeach
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="content">
                @yield('content')
            </section>
        </div>
    </div>

    <script src="{{ asset('assets/admin/js/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/admin/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/admin/js/adminlte.min.js') }}"></script>
    <script src="{{ asset('assets/admin/js/jquery.bootstrap-duallistbox.min.js') }}"></script>
    <script src="{{ asset('assets/admin/js/moment.min.js') }}"></script>
    <script src="{{ asset('assets/admin/js/tempusdominus-bootstrap-4.min.js') }}"></script>
    <script src="{{ asset('assets/admin/js/daterangepicker.js') }}"></script>
    <script src="{{ asset('assets/admin/js/jquery-ui.min.js') }}"></script>
    <script src="{{ asset('assets/admin/js/select2.full.min.js') }}"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.20.0/jquery.validate.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
    <script src="{{ asset('assets/admin/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/admin/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/admin/js/dataTables.buttons.min.js') }}"></script>

    <script>
        const Toast = Swal.mixin({
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.onmouseenter = Swal.stopTimer;
                toast.onmouseleave = Swal.resumeTimer;
            }
        });

        function applyDataTableScrollFix(tableElement) {
            const $table = $(tableElement);
            if (!$table.length) {
                return;
            }

            const $wrapper = $table.closest('.dataTables_wrapper');
            if (!$wrapper.length || !$wrapper.find('.dataTables_scrollBody').length) {
                return;
            }

            const $tableResponsive = $wrapper.closest('.table-responsive');
            if ($tableResponsive.length) {
                $tableResponsive.addClass('table-responsive--datatable');
                return;
            }

            $wrapper.addClass('table-responsive--datatable');
        }

        $(document).ready(function() {
            $(".alert").delay(3000).slideUp(300);

            $(document).on('init.dt', function(event, settings) {
                if (!settings || !settings.nTable) {
                    return;
                }

                applyDataTableScrollFix(settings.nTable);
            });

            if ($("#winnersTable").length) {
                $("#winnersTable").DataTable({
                    responsive: false,
                    scrollX: true,
                    lengthChange: false,
                    autoWidth: false,
                    pagelength: 20,
                    buttons: ["copy", "csv", "excel", "pdf", "print", "colvis"]
                }).buttons().container().appendTo('#winnersTable_wrapper .col-md-6:eq(0)');
            }

            if ($("#daterange-btn").length && typeof $.fn.daterangepicker === "function" && typeof moment !== "undefined") {
                $('#daterange-btn').daterangepicker({
                    ranges: {
                        'Today': [moment(), moment()],
                        'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                        'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                        'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                        'This Month': [moment().startOf('month'), moment().endOf('month')],
                        'Last Month': [
                            moment().subtract(1, 'month').startOf('month'),
                            moment().subtract(1, 'month').endOf('month')
                        ]
                    }
                }, function(start, end) {
                    $('#reportrange').val(start.format('YYYY-MM-DD') + 'to' + end.format('YYYY-MM-DD'));
                    $('#reportrange').trigger('change');
                });
            }

            $('.dataTable').each(function() {
                applyDataTableScrollFix(this);
            });
        });
    </script>

    @stack('page-scripts')
    @yield('scripts')
</body>

</html>

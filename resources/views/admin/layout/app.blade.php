<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,  initial-scale=1, maximum-scale=1, user-scalable=no">
    <title>Jumbo - Wheel APP V2</title>
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
    <!-- Theme style -->
    <link rel="stylesheet" href="{{asset('assets/admin/css/all.min.css')}}">
    <link rel="stylesheet" href="{{ asset('assets/admin/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{asset('assets/admin/css/icheck-bootstrap.min.css')}}">
    <link rel="stylesheet" href="{{ asset('assets/admin/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/css/style.css?v=1.0.1') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.13/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="{{asset('assets/admin/css/dataTables.bootstrap4.min.css')}}">
    <link rel="stylesheet" href="{{asset('assets/admin/css/buttons.bootstrap4.min.css')}}">
    <link rel="stylesheet" href="{{asset('assets/admin/css/summernote-bs4.min.css')}}">
    <link rel="stylesheet" href="{{asset('assets/admin/css/daterangepicker.css')}}">

    <meta name="viewport" content="width=device-width,  initial-scale=1, maximum-scale=1, user-scalable=no">
    <link rel="icon" type="image/png" href="/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
    <link rel="shortcut icon" href="/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png" />
    <meta name="apple-mobile-web-app-title" content="Bestemming Jumbo" />
    <link rel="manifest" href="/site.webmanifest" />
    <style>
        /* Full Page Wrapper */
        #mobile-block-wrapper {
            font-family: Arial, sans-serif;
            background: #f5f6f8;
            margin: 0;
            padding: 0;
            height: 100%;
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            width: 100vw;
            padding: 20px;
            box-sizing: border-box;
            display: none; /* Hidden by default, shown on mobile via JS */
        }

        #mobile-block-wrapper .content {
            width: 100%;
            text-align: center;
        }

        /* Icon */
        #mobile-block-wrapper .icon {
            width: 30vw;
            max-width: 180px;
            height: 30vw;
            max-height: 180px;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: #fff;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }

        /* Text Styles - Mobile first */
        #mobile-block-wrapper .warning {
            font-size: 5vw !important;
            color: #000;
            margin: 0 0 10px;
            line-height: 1.4;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 0px;
        }

        #mobile-block-wrapper .warning {
            font-size: 40px;
        }

        #mobile-block-wrapper .note {
            font-size: 40px;
            font-weight: bold;
            margin-bottom: 15px;
            margin-top: 0px;
        }
        #admin-app {
            display: none;
        }

    </style>
    <script>
        window.is_super_admin = "{{ App\Utils\Constants::USER_TYPE_SUPER_ADMIN }}";
        window.current_user_type = "{{ Auth::user()->role }}";
    </script>
</head>

<body class="hold-transition sidebar-mini layout-fixed">
<div id="mobile-block-wrapper">
    <div id="mobile-block-wrapper-content" class="content">

        <!-- Icon -->
        <div class="icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="50%" height="50%" viewBox="0 0 64 64">
                <g>
                    <path d="M44 2H20c-2.76 0-5 2.24-5 5v50c0 2.76 2.24 5 5 5h24c2.76 0 5-2.24 5-5V7c0-2.76-2.24-5-5-5zm-6.62 2-.72 1.45c-.17.34-.51.55-.89.55h-7.53c-.38 0-.72-.21-.89-.55L26.63 4h10.76zM47 57c0 1.65-1.35 3-3 3H20c-1.65 0-3-1.35-3-3V7c0-1.65 1.35-3 3-3h4.38l1.17 2.34A2.988 2.988 0 0 0 28.23 8h7.53c1.14 0 2.17-.64 2.68-1.66L39.61 4h4.38c1.65 0 3 1.35 3 3v50z" fill="#767676"></path>
                    <path d="M37 56H27c-.55 0-1 .45-1 1s.45 1 1 1h10c.55 0 1-.45 1-1s-.45-1-1-1z" fill="#767676"></path>
                </g>
            </svg>
        </div>

        <!-- Warning -->
        <p class="warning">
            <span></span>
            <span>Dit dashboard kan je alleen op desktop bekijken.</span>
        </p>
        <p class="note"></p>

        <!-- Contact -->

    </div>
</div>

    <div id="admin-app" class="wrapper">

        @include('admin.layout.navbar')
        @include('admin.layout.sidebar')

        <div class="content-wrapper">
            <section class="content-header">
                @if (session()->has('success'))
                <div class="alert mb-0 mx-2 p-0"><span
                        class="alert-success form-control text-center">{{ session('success') }}</span></div>
                @endif

                @if (session()->has('error'))
                <div class="alert mb-0 mx-2 p-0"><span
                        class="alert-danger form-control text-center">{{ session('error') }}</span></div>
                @endif
                @if (session()->has('failures'))
                <div class="alert mb-0 mx-2 p-0">
                    @foreach (session()->get('failures') as $failure)
                    @foreach ($failure->errors() as $errorMessage)
                    <span class="alert-danger form-control text-center">{{ $errorMessage }} at row
                        {{ $failure->row() - 1 }}</span>
                    @endforeach
                    @endforeach
                </div>
                @endif
            </section>

            <section class="content">
                @yield('content')
            </section>
            {{-- <div class="feedback-wrapper">
                <!-- Feedback Vertical Button -->
                <button id="feedbackButton" class="feedback-button" onclick="openSidebar()">Feedback</button>
                <!-- Sidebar -->
                <div id="rightSidebar" class="sidebar">
                    <button class="close-btn" onclick="closeSidebar()">&times;</button>
                    <div class="sidebar-content">
                        <div class="offcanvas-body">
                            <!-- Feedback prompt text (Dutch translation) -->
                            <div class="mb-3 text-center fedback-text">
                                <h6>We horen graag van je!</h6>
                                <p>Een bug gevonden? Heb je een idee om je ervaring te verbeteren?</p>
                                <p>Gebruik dit formulier om je feedback te delen – groot of klein, het helpt ons om alles beter te maken.</p>
                            </div>
                            <form method="post" action="{{ route('admin.feedback.monday') }}">
                                @csrf
                                <input type="hidden" name="url" value="{{ url()->current() }}">
                                <input type="hidden" name="name" class="form-control" value="{{ auth()->user()->name ?? '' }}" readonly>
                                <input type="hidden" name="email" class="form-control" value="{{ auth()->user()->email ?? ''}}" readonly>

                                <div class="form-group mb-3">
                                    <label class="form-lable">Subject</label>
                                    <input type="text" name="subject" class="form-control" required>
                                </div>
                                <div class="form-group mb-3">
                                    <label class="form-lable">Message</label>
                                    <textarea class="form-control" name="message" row="2" required></textarea>
                                </div>
                                <div class="mb-3 text-center">
                                    <button type="button" class="btn btn-primary send-feedback">Submit</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div> --}}
        </div>
    </div>
    <!-- Jquery -->
    <script src="{{asset('assets/admin/js/jquery.min.js')}}"></script>
    <script src="{{asset('assets/admin/js/bootstrap.bundle.min.js')}}"></script>
    <script src="{{asset('assets/admin/js/adminlte.min.js')}}"></script>
    <script src="{{asset('assets/admin/js/jquery.bootstrap-duallistbox.min.js')}}"></script>
    <script src="{{asset('assets/admin/js/moment.min.js')}}"></script> {{-- also using in date-range picker --}}
    <script src="{{asset('assets/admin/js/tempusdominus-bootstrap-4.min.js')}}"></script>
    <script src="{{asset('assets/admin/js/daterangepicker.js')}}"></script> {{-- also using in date-range picker --}}
    <script src="{{asset('assets/admin/js/adminlte.js')}}"></script>
    <script src="{{asset('assets/admin/js/jquery-ui.min.js')}}"></script>
    <script src="{{ asset('assets/admin/js/select2.full.min.js') }}"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/js/brands.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.20.0/jquery.validate.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
    <script src="{{asset('assets/admin/js/jquery.dataTables.min.js')}}"></script>
    <script src="{{asset('assets/admin/js/dataTables.bootstrap4.min.js')}}"></script>
    <script src="{{asset('assets/admin/js/dataTables.buttons.min.js')}}"></script>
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

        $(document).ready(function() {
        $('.send-feedback').on('click', function(e) {
            e.preventDefault();
            var $form = $(this).closest('form');
            var formData = $form.serialize();
            var $button = $(this);
            $button.prop('disabled', true);
            // Show loader
            Swal.fire({
                title: 'Sending...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                data: formData,
                headers: {
                    'X-CSRF-TOKEN': $('input[name="_token"]').val()
                },
                success: function(response) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Feedback sent!',
                        text: response.message || 'Thank you for your feedback.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    $form[0].reset();
                    closeSidebar();
                    $button.prop('disabled', false);
                },
                error: function(xhr) {
                    let msg = 'Something went wrong!';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: msg
                    });
                      $button.prop('disabled', false);
                }
            });
        });
            $(".alert").delay(10000).slideUp(300);

            if ($("#winnersTable").length) {
                $("#winnersTable").DataTable({
                    "responsive": true,
                    "lengthChange": false,
                    "autoWidth": false,
                    "pagelength": 20,
                    "buttons": ["copy", "csv", "excel", "pdf", "print", "colvis"]
                }).buttons().container().appendTo('#winnersTable_wrapper .col-md-6:eq(0)');
            }
        });

        const wrapper = document.querySelector(".feedback-wrapper");
        function openSidebar() {
        wrapper.classList.add("open");
        }

        function closeSidebar() {
        wrapper.classList.remove("open");
        }
        // Close sidebar when clicking outside
        document.addEventListener("click", function(event) {
            if (wrapper.classList.contains("open") && !wrapper.contains(event.target)) {
                closeSidebar();
            }
        });


    </script>

     <!-- Daterangepicker JS -->
    <script>
        $(document).ready(function() {
            $('#daterange-btn').daterangepicker({
                    ranges: {
                        'Today': [moment(), moment()],
                        'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                        'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                        'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                        'This Month': [moment().startOf('month'), moment().endOf('month')],
                        'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1,
                            'month').endOf('month')]
                    },
                    // startDate: moment().subtract(7, 'days'),
                    // endDate: moment()
                },
                function(start, end) {
                    $('#reportrange').val(start.format('YYYY-MM-DD') + 'to' + end.format('YYYY-MM-DD'));
                    $('#reportrange').trigger('change');
                }
            )
        });
    </script>

    @yield('scripts')
</body>
<script src="https://cdn.jsdelivr.net/npm/bowser@2.11.0/es5.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const mobile_container = document.getElementById("mobile-block-wrapper");
        const admin_container = document.getElementById("admin-app");
        const mobile_block_wrapper_content = document.getElementById("mobile-block-wrapper-content");


        function centerContent() {
            const viewportHeight = window.innerHeight;
            const contentHeight = mobile_block_wrapper_content.offsetHeight;

            // Calculate vertical position
            const top = Math.max((viewportHeight - contentHeight) / 2, 0);

            mobile_block_wrapper_content.style.position = "relative";
            mobile_block_wrapper_content.style.top = top + "px";
        }

        // Parse the current user agent
        const parser = bowser.getParser(window.navigator.userAgent);

        // Get platform info
        const platform = parser.getPlatformType(); // "mobile", "tablet", "desktop", "tv"

        if (platform == "mobile"){
            mobile_container.style.display = "block";
            admin_container.style.display = "none";
        } else {
            mobile_container.style.display = "none";
            admin_container.style.display = "block";
        }

        centerContent();
        window.addEventListener("resize", centerContent);
    });
</script>
</html>

@extends('admin.layout.app')
@section('content')
    @component('admin.utils.app_setting_nav')
    @endcomponent
    <div class="container-fluid">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Restricted Emails</h3>
                <div class="card-tools d-flex align-items-center">
                    <form class="select-form mr-2" method="GET">
                        <select id="selectEmail" class="custom-select form-control shop-filter"
                                name="email_type">
                            <option value="">All</option>
                            <option {{ request()->query('email_type') == '1' ? 'selected' : '' }}
                                    value="1">Whitelisted Emails
                            </option>
                        </select>
                    </form>
                    <button id="validateSelected" class="btn btn-primary">Whitelist Selected</button>
                </div>
            </div>
            <div class="card-body py-2">
                <div class="table-responsive">
                    <table id="winnersTable" class="table table-striped table-bordered">
                        <thead>
                        <tr>
                            <th></th>
                            <th>#</th>
                            <th>Email</th>
                            {{-- <th>Request Count</th> --}}
                            <th>Restricted At</th>
                            <th style="width:100px">Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($restrictedEmails as $email)
                            <tr>
                                <td><input type="checkbox" class="userCheckbox" value="{{ $email->id }}"></td>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $email->email }}
                                    @if($email->is_manually_whitelisted)
                                        <span class="whitelist-icon" title="This email is whitelisted."
                                              style="cursor: pointer;">✔️</span>
                                    @endif
                                </td>
                                {{-- <td>{{ $email->request_count }}</td> --}}
                                <td>{{ $email->updated_at }}</td>
                                <td class="d-flex">
                                    <a data-id="{{ $email->id }}"
                                       class="btn btn-primary mr-2 showEmailModalBtn">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach()
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    @include('admin.utils.show_email_modal')
@endsection
@section('scripts')
    <script>
        $(document).on('click', '.showEmailModalBtn', function (event) {
            event.preventDefault();
            console.log('clicked showEmailModalBtn');
            let id = $(this).attr('data-id');
            console.log('id:', id);
            $.ajax({
                url: "{{ route('app_setting.restricted_emails.show') }}",
                type: 'GET',
                data: {
                    id: id,
                },
                success: function (response) {
                    console.log('Response:', response);

                    // Fill email
                    $('#viewEmail').val(response.email);

                    // Prepare HTML for response object
                    if (response.response) {
                        let r = response.response;
                        let html = `
                                <strong>Message:</strong> ${r.message ?? '-'} <br>
                                <strong>Autocorrect:</strong> ${r.autocorrect ?? '-'} <br>
                                <strong>Deliverability:</strong> ${r.deliverability ?? '-'} <br>
                                <strong>Quality Score:</strong> ${r.quality_score ?? '-'} <br>
                                <strong>Valid Format:</strong> ${r.is_valid_format?.text ?? '-'} <br>
                                <strong>Free Email:</strong> ${r.is_free_email?.text ?? '-'} <br>
                                <strong>Disposable:</strong> ${r.is_disposable_email?.text ?? '-'} <br>
                                <strong>Role Email:</strong> ${r.is_role_email?.text ?? '-'} <br>
                                <strong>Catchall:</strong> ${r.is_catchall_email?.text ?? '-'} <br>
                                <strong>MX Found:</strong> ${r.is_mx_found?.text ?? '-'} <br>
                                <strong>SMTP Valid:</strong> ${r.is_smtp_valid?.text ?? '-'} <br>
                            `;
                        $('#viewResponse').html(html);
                    } else {
                        $('#viewResponse').html(
                            '<span class="text-danger">No response data found</span>');
                    }

                    // Show modal
                    $('#showEmailModal').modal('show');
                },
                error: function (error) {
                    console.log('Error:', error);
                }
            })
        });

        // Validate selected users manually
        $('#validateSelected').on('click', function () {
            var ids = [];
            $('.userCheckbox:checked').each(function () {
                ids.push($(this).val());
            });

            if (ids.length === 0) {
                Swal.fire({
                    title: 'No Users Selected',
                    text: "Please select at least one user to whitelist.",
                    icon: 'info',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#3085d6'
                });
                return;
            }
            console.log('Selected IDs:', ids);
            Swal.fire({
                title: 'Whitelist Selected Users?',
                text: "This action will whitelist all selected users. Only continue if you are sure!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, whitelist selected users!'
            }).then((response) => {
                if (response.isConfirmed) {
                    console.log('Whitelisting users with IDs:', ids);
                    $.ajax({
                        url: '{{ route("app_setting.restricted_emails.whitelist") }}',
                        type: 'POST',
                        data: {
                            ids: ids,
                            _token: '{{ csrf_token() }}'
                        },
                        success: function (response) {
                            console.log('Users whitelisted successfully:', response);
                            Swal.fire({
                                title: 'Whitelisted!',
                                text: response.message,
                                icon: 'success',
                                confirmButtonText: 'OK'
                            });
                            setTimeout(() => {
                                window.location.reload();
                            }, 2000);
                        },
                        error: function (xhr) {
                            console.log('Error response:', xhr.responseJSON);
                            Swal.fire({
                                title: 'Error',
                                text: xhr.responseJSON?.message || 'Something went wrong.',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                }
            });
        });

        const form = $("body").find('.select-form');
        $('#selectEmail').on('change', function () {
            form.submit();
        });
    </script>
@endsection

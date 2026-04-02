@extends('admin.layout.app')
@section('content')
    @component('admin.utils.app_setting_nav')
    @endcomponent
    <div class="container-fluid">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Validation Messages</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-primary" data-toggle="modal"
                            data-target="#createValidationModal">
                        Create Validation
                    </button>
                </div>
            </div>
            <div class="card-body py-2">
                <div class="table-responsive">
                    <table id="validationTable" class="table table-striped table-bordered validationTable">
                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Text</th>
                            <th>Rule</th>
                            <th>Display Message</th>
                            <th>Default Message</th>
                            <th style="width:100px">Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($validations as $value)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                {{-- <td>{{ $value->field }}</td> --}}
                                <td>
                                    {{ $value->field }}
                                </td>
                                <td>{{ $value->rule }}</td>
                                <td>{{ $value->message }}</td>
                                <td>{{ $value->original_message }}</td>
                                <td class="">
                                    <a data-id="{{ $value->id }}" data-toggle="modal"
                                       data-target="#editvalidationModal"
                                       class="btn btn-primary mr-2 editValidationBtn"><i class="fa fa-pencil"></i></a>
                                    <a data-id="{{ $value->id }}" class="mr-2 btn"><i
                                            class="fa fa-eye text-primary ml-2" data-toggle="tooltip"
                                            data-placement="top" title="{{ $value->pages }}">
                                        </i></a>
                                </td>
                            </tr>
                        @endforeach()
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    @include('admin.utils.create_validation_modal')
    @include('admin.utils.edit_validation_modal')
@endsection
@section('scripts')
    <script>
        $(document).ready(function () {
            //creating validation
            $(document).on('click', '.createValidationBtn', function (event) {
                console.log('clicked');
                event.preventDefault();
                let form = $("#createValidationFrom");
                let formData = form.serialize();
                console.log(formData);
                $.ajax({
                    url: "{{ route('app_setting.validation.store') }}",
                    type: 'POST',
                    data: formData,
                    success: function (response) {
                        console.log('Response:', response);
                        const delay = 2000;
                        $('#createValidationModal').modal('hide');
                        if (response.status === 'true') {
                            Swal.fire({
                                icon: 'success',
                                title: response.message,
                                timer: delay,
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timerProgressBar: true,
                                background: '#6C757D', // Green background for success
                                color: '#fff', // White text color
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: response.message,
                                timer: delay,
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timerProgressBar: true,
                                background: '#6C757D', // Red background for error
                                color: '#fff', // White text color
                            }).then(() => {
                                location.reload();
                            });
                        }
                    },
                    error: function (error) {
                        console.log('Error:', error);
                        var errors = error.responseJSON.errors;
                        $('#createAdminFrom').find('.error').text('');
                        $.each(errors, function (field, messages) {
                            var inputField = $('#' + field);
                            if (inputField.length) {
                                inputField.next('.error').text(messages[0]);
                            } else {
                                console.log('No input field found for ID:', field);
                            }
                        });
                    },
                })
            })

            //edit shop (getying data for input fields)
            $(document).on('click', '.editValidationBtn', function (event) {
                event.preventDefault();
                console.log('clicked editValidationBtn');
                let id = $(this).attr('data-id');
                console.log('id:', id);
                $.ajax({
                    url: "{{ route('app_setting.validation.edit') }}",
                    type: 'GET',
                    data: {
                        id: id,
                    },
                    success: function (response) {
                        console.log('Response:', response);
                        if (response.status == 'true') {
                            $('#editId').val(response.data.id);
                            $('#editField').val(response.data.field);
                            $('#editRule').val(response.data.field_rule);
                            $('#editPages').val(response.data.pages);
                            // $('#editFieldRule').val(response.data.field_rule);
                            $('#editMessage').val(response.data.message);
                            $('#editDefaultMessage').val(response.data.original_message);
                            $('#editValidationModal').modal('show');
                        } else {
                            console.log('Error:', response.message);
                        }
                    },
                    error: function (error) {
                        console.log('Error:', error);
                    }
                })
            });

            // update Shop
            $(document).on('click', '.updateValidationBtn', function (event) {
                console.log('clicked updateValidationBtn');
                event.preventDefault();
                let form = $('#editValidationForm');
                let formData = form.serialize();
                console.log({formData});
                $.ajax({
                    url: "{{ route('app_setting.validation.update') }}",
                    type: 'POST',
                    data: formData,
                    success: function (response) {
                        console.log('Response:', response);
                        const delay = 2000;
                        $('#editValidationModal').modal('hide');
                        if (response.status === 'true') {
                            Swal.fire({
                                icon: 'success',
                                title: response.message,
                                timer: delay,
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timerProgressBar: true,
                                background: '#6C757D',
                                color: '#fff',
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: response.message,
                                timer: delay,
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timerProgressBar: true,
                                background: '#6C757D',
                                color: '#fff',
                            }).then(() => {
                                location.reload();
                            });
                        }
                    },
                    error: function (error) {
                        console.log('Error:', error);
                        var errors = error.responseJSON.errors;
                        $('#editValidationFrom').find('.error').text('');
                        $.each(errors, function (field, messages) {
                            var inputField = $('#' + field);
                            if (inputField.length) {
                                inputField.next('.error').text(messages[0]);
                            } else {
                                console.log('No input field found for ID:', field);
                            }
                        });
                    },
                });
            });

            //deleting admin
            $(document).on('click', '.deleteValidationBtn', function () {
                console.log('clicked deleteValidationBtn');
                let form = $(this).closest('form');
                Swal.fire({
                    title: 'Are you sure?',
                    text: "Do you want to delete this Validation?",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete Validation!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                })
            })

            if ($(".validationTable").length) {
                $(".validationTable").DataTable({
                    responsive: true,
                    autoWidth: false,
                    lengthChange: true, // ✅ allow changing rows per page
                    pageLength: 20, // ✅ default rows
                    lengthMenu: [10, 20, 30, 40, 50, 100], // ✅ dropdown options
                    buttons: ["copy", "csv", "excel", "pdf", "print", "colvis"]
                }).buttons().container().appendTo('#validationTable_wrapper .col-md-6:eq(0)');
            }
        })
    </script>
@endsection

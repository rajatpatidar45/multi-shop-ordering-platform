@extends('admin.layout.app')
@section('content')
    <div class="container-fluid">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">App SEO Title</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#createTranslationModal">
                        Create
                    </button>
                </div>
            </div>
            <div class="card-body py-2">
                <div class="table-responsive">
                    <table id="winnersTable" class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Page Name</th>
                                <th>Display Name</th>
                                <th style="width:100px">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pageTranslations as $value)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $value->key }}</td>
                                    <td>{{ $value->value }}</td>
                                    <td class="d-flex">
                                        <a data-id="{{ $value->id }}"
                                            class="btn btn-primary mr-2 editPageTranslationBtn"><i
                                                class="fa fa-pencil"></i></a>
                                        <form
                                            action="{{ route('app_setting.page_translation.destroy', ['id' => $value->id]) }}"
                                            method="post">
                                            @method('DELETE')
                                            @csrf
                                            <button type="button" class="btn btn-danger deleteTranslationBtn"><i
                                                    class="fa fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    @include('admin.utils.create_page_translation_modal')
    @include('admin.utils.edit_page_translation_modal')
@endsection
@section('scripts')
    <script>
        $(document).ready(function() {
            //creating translation
            $(document).on('click', '.createPageTranslationBtn', function(event) {
                console.log('clicked createPageTranslationBtn');
                event.preventDefault();
                let form = $("#createPageTranslationForm");
                let formData = form.serialize();
                console.log(formData);
                $.ajax({
                    url: "{{ route('app_setting.page_translation.store') }}",
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        console.log('Response:', response);
                        const delay = 2000;
                        $('#createPageTranslationModal').modal('hide');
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
                    error: function(error) {
                        console.log('Error:', error);
                        var errors = error.responseJSON.errors;
                        $('#createPageTranslationForm').find('.error').text('');
                        $.each(errors, function(field, messages) {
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

            //edit translation (getting data for input fields)
            $(document).on('click', '.editPageTranslationBtn', function(event) {
                event.preventDefault();
                console.log('clicked editPageTranslationBtn');
                let id = $(this).attr('data-id');
                console.log('id:', id);
                $.ajax({
                    url: "{{ route('app_setting.page_translation.edit') }}",
                    type: 'GET',
                    data: {
                        id: id,
                    },
                    success: function(response) {
                        console.log('Response:', response);
                        if (response.status == 'true') {
                            $('#editId').val(response.data.id);
                            $('#editKey').val(response.data.key).trigger('change');
                            $('#editValue').val(response.data.value);
                            $('#editPageTranslationModal').modal('show');
                        } else {
                            console.log('Error:', response.message);
                        }
                    },
                    error: function(error) {
                        console.log('Error:', error);
                    }
                })
            });

            // update translation
            $(document).on('click', '.updatePageTranslationBtn', function(event) {
                console.log('clicked updatePageTranslationBtn');
                event.preventDefault();
                let form = $('#editPageTranslationForm');
                let formData = form.serialize();
                console.log(formData);
                $.ajax({
                    url: "{{ route('app_setting.page_translation.update') }}",
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        console.log('Response:', response);
                        const delay = 2000;
                        $('#editvalidationModal').modal('hide');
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
                    error: function(error) {
                        console.log('Error:', error);
                        var errors = error.responseJSON.errors;
                        $('#editPageTranslationForm').find('.error').text('');
                        $.each(errors, function(field, messages) {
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

            //deleting translation
            $(document).on('click', '.deleteTranslationBtn', function() {
                console.log('clicked deleteTranslationBtn');
                let form = $(this).closest('form');
                Swal.fire({
                    title: 'Are you sure?',
                    text: "Do you want to delete this translation?",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete translation!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                })
            })
        })
    </script>
@endsection

@extends('admin.layout.app')
@section('content')
    @component('admin.utils.app_setting_nav')
    @endcomponent
    <div class="card mx-3">
        <div class="card-header">
            <h3 class="card-title">Skip Email By Domain</h3>
            <div class="card-tools">

                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#createDomainModal">
                    Add Domain
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="col-lg-12 col-md-12" style="margin-bottom: 20px;">
                <div class=" box-bg">
                    <div class=" row">
                        <div class="col-lg-12 p-0">
                            <div class="table-responsive">
                                <table id="winnersTable" class="table table-striped table-bordered">
                                    <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Domain</th>
                                        <th>Actions</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($skip_mail_domain as $value)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $value->domain }}</td>
                                            <td>
                                                <form
                                                    action="{{route('app_setting.skip-mail-domain.delete',['id'=>$value->id])}}"
                                                    method="post">
                                                    @method('DELETE')
                                                    @csrf
                                                    <button type="button" class="btn btn-danger delete-admin"><i
                                                            class="fa fa-trash"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach()
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


        </div>
        <!-- /.card-body -->
    </div>
    </div>
    </div>

    @include('admin.utils.create_skip_mail_domain_modal')
@endsection
@section('scripts')
    <script>
        $(document).ready(function () {

            $('#create-domain').validate({
                rules: {
                    domain: {
                        required: true,
                    },
                },
                messages: {
                    name: {
                        required: "This field is required",
                    },
                },
                errorPlacement: function (error, element) {
                    if (element.parent(".input-group").length) {
                        // Place error message below input-group
                        error.insertAfter(element.closest(".input-group"));
                    } else {
                        error.insertAfter(element);
                    }
                },

                submitHandler: function (form) {
                    var data = $('#create-domain').serialize();
                    $.ajax({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        type: 'POST',
                        url: "{{route('app_setting.skip-mail-domain.store')}}",
                        data: data,
                        success: function (response) {
                            const delay = 2000;
                            $('#createAdmin').modal('hide');
                            if (response.status === 'true') {

                                Swal.fire({
                                    icon: 'success',
                                    title: response.msg,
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
                                    title: response.msg,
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
                            console.log(error);  // For debugging
                            var errors = error.responseJSON.errors;

                            // Clear previous errors
                            $('#create-domain').find('.error').text('');

                            // Display new errors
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
                }
            });

            $('.save-domain').click(function () {
                $('#create-domain').submit();
            });
        });

        $('body').on('click', '.delete-admin', function (e) {
            e.preventDefault();
            var form = $(this).parents('form');

            Swal.fire({
                title: "Are you sure?",
                text: "Do you want to delete this Domain",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#198754",
                cancelButtonColor: "#d33",
                confirmButtonText: "Yes, Remove Domain!"
            }).then((result) => {
                console.log(result);
                if (result.value === true) {
                    form.submit()

                }
            });
        });
    </script>
@endsection

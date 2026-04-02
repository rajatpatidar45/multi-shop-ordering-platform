@extends('admin.layout.app')
@section('content')
    <section class="content">

        <div class="card">
            <div class="card-header">
                <div class="card-actions float-end">
                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#myModal">
                        Create Template
                    </button>
                </div>
                <h1 class="h3 mb-0">Templates</h1>
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($templates as $template)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    <a href="#" class="template-title" data-id="{{ $template->id }}"
                                        data-subject="{{ $template->getTranslation('subject', 'nl') }}"
                                        data-title="{{ $template->name }}"
                                        data-is_active="{{ $template->is_active ? 'true' : 'false' }}"
                                        data-bs-toggle="modal" data-bs-target="#editTemplate">
                                        {{ $template->name }}
                                    </a>
                                </td>
                                <td>{{ $template->type }}</td>
                                @if ($template->is_active == 1)
                                    <td class="text-success">{{ 'Active' }}</td>
                                @else
                                    <td class="text-danger">{{ 'In-active' }}</td>
                                @endif
                                <td class="table-action">
                                    <div class="d-flex">
                                        <a href="{{ route('event.template.view', ['template_id' => $template->id, 'lang' => 'nl']) }}"
                                            class="btn btn-sm btn-outline-primary">
                                            View
                                        </a>
                                        <a href="{{ route('event.template.edit', ['template_id' => $template->id]) }}"
                                            class="btn btn-sm btn-primary mx-2">
                                            <i class="fas fa-pencil"></i>
                                        </a>
                                        <form
                                            action="{{ route('event.template.delete', ['template_id' => $template->id]) }}"
                                            method="post">
                                            @csrf
                                            <button type="button" class="btn btn-sm btn-danger delete-template">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </form>
                                        <a href="{{ route('event.mail-template.preview-test', ['type' => $template->type, 'template_id' => $template->id]) }}"
                                            class="btn btn-sm btn-primary mx-2">
                                            Mail Preview
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach

                        @if (count($templates) == 0)
                            <tr>
                                <td colspan="5" class="text-center">No data found</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
                <p> {{ $templates->links() }}</p>
            </div>
        </div>
    </section>
    @include('snayvik-tech-labs.mail-page-builder.utils.edit_mail_template_modal')
    @include('snayvik-tech-labs.mail-page-builder.utils.create_placeholder_modal')
    @include('snayvik-tech-labs.mail-page-builder.utils.create_mail_template_modal')
@endsection
@section('scripts')
    <script>
        $(document).ready(function() {
            var campaign_slug = "{{ $campaign->slug ?? '' }}";
            var campaign_id = "{{ $campaign->id ?? '' }}";
            $('#create-template').validate({
                rules: {
                    name: {
                        required: true,
                    },
                    mail_type: {
                        required: true,
                    },

                },
                messages: {
                    name: {
                        required: "This field is required",
                    },
                    mail_type: {
                        required: "This field is required",
                    },
                },
                errorPlacement: function(error, element) {
                    error.insertAfter(element).css('color', 'red');
                },
                submitHandler: function(form) {
                    var name = $('.name').val();
                    var token = $('#token').val();
                    var mail_type = $('.mail-type').val();
                    var is_active = $('#status').prop('checked');

                    var subject = {};
                    @foreach ($languages as $language)
                        subject["{{ $language->locale }}"] = $(
                            "input[name='subject[{{ $language->locale }}]']").val();
                    @endforeach

                    $.ajax({
                        type: 'POST',
                        url: "{{ route('mail-template.store', ['campaign' => '__campaign_slug__']) }}".replace('__campaign_slug__', campaign_slug),
                        data: {
                            _token: token,
                            name: name,
                            subject: subject,
                            type: mail_type,
                            is_active: is_active,
                        },
                        success: function(response) {
                            var delay = 2000;
                            if (response.status === 'true') {
                            $('#myModal').modal('hide');
                            $('.save-template').prop('disabled', false);
                                Swal.fire({
                                    icon: 'success',
                                    title: response.msg,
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
                                    title: response.msg,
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
                            //console.log(error); // For debugging
                            var errors = error.responseJSON.errors;
                             console.log(errors); // For debugging
                            // Clear previous errors
                            $('#create-template').find('.error').text(errors[0]).css('color', 'red');
                            // Display new errors
                            $.each(errors, function(field, messages) {
                                var inputField = $('#' + field);
                                if (inputField.length) {
                                    inputField.next('.error').text(messages[0]).css('color', 'red');
                                } else {
                                    console.log('No input field found for ID:', field);
                                }
                            });
                        },
                    });
                }
            });

            $('.save-template').click(function() {
                var $btn = $(this);
                $('#create-template').submit();
            });


            // edit mail template
            $(document).on('click', '.template-title', function(e) {
                e.preventDefault();

                // Get data from the clicked element
                var id = $(this).data('id');
                var title = $(this).data('title');
                var subject = $(this).attr('data-subject');
                var is_active = $(this).data('is_active');

                // Populate the modal with data
                $('#edit-template-id').val(id);
                $('.edit-title').val(title);
                $('.edit-is-active-checkbox').prop('checked', is_active == true);

                $('#language-subjects-container').empty();

                var languages = @json($languages);
                languages.forEach(function(language, index) {
                    var locale = language.locale;
                    var subjectValue = subject || '';
                    var languageFieldHtml = `
                    <div class="form-group mt-1">
                        <label for="subject_${locale}" class="form-label">Subject</label>
                        <input
                            type="text"
                            name="subject[${locale}]"
                            id="subject_${locale}"
                            class="form-control edit-subject"
                            value="${subjectValue}"
                            placeholder="Enter Subject" required
                        >
                    </div>
                `;
                    $('#language-subjects-container').append(languageFieldHtml);
                });

                // Show the modal
                $('#editTemplate').modal('show');
            });


            $('#edit-template').validate({
                rules: {
                    name: {
                        required: true,
                    },
                },
                messages: {
                    name: {
                        required: "This field is required",
                    },
                },
                errorPlacement: function(error, element) {
                    error.insertAfter(element).css('color', 'red');
                },
                submitHandler: function(form) {
                    var id = $('#edit-template-id').val();
                    var token = $('#token').val();
                    var name = $('.edit-title').val();
                    var is_active = $('#status').prop('checked');

                    var subject = {};
                    @foreach ($languages as $language)
                        subject["{{ $language->locale }}"] = $("input[name='subject[{{ $language->locale }}]']").val();
                    @endforeach
                    console.log('subject update', subject);

                    $.ajax({
                        type: 'POST',
                        url: "{{ route('birthday.template.update') }}",
                        contentType: 'application/json',
                        processData: false,
                        data: JSON.stringify({
                            _token: token,
                            id: id,
                            name: name,
                            subject: subject,
                            is_active: is_active,
                        }),
                        success: function(response) {
                            $('#editTemplate').modal('hide');
                            var delay = 2000;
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
                                    // location.reload();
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
                                    // location.reload();
                                });
                            }
                        },
                        error: function(error) {
                            console.log(error); // For debugging
                            var errors = error.responseJSON.errors;

                            // Clear previous errors
                            $('#edit-template').find('.error').text('').css('color', 'red');

                            // Display new errors
                            $.each(errors, function(field, messages) {
                                var inputField = $('#' + field);
                                if (inputField.length) {
                                    inputField.next('.error').text(messages[0]).css(
                                        'color', 'red');
                                } else {
                                    console.log('No input field found for ID:',
                                        field);
                                }
                            });
                        },
                    });
                }
            });

            $('.submit-edit-template').click(function() {
                $('#edit-template').submit();
            });
        });
    </script>
@endsection

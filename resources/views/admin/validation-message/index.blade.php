@extends('admin.layout.app')

@section('content')
    <div class="container-fluid">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Validation Messages</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#createValidationModal">
                        Create Validation
                    </button>
                </div>
            </div>
            <div class="card-body py-2">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0 pl-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-striped table-bordered mb-0">
                        <thead>
                            <tr>
                                <th style="width: 70px;">#</th>
                                <th>Field</th>
                                <th>Rule</th>
                                <th>Field.Rule</th>
                                <th>Message</th>
                                <th>Default Message</th>
                                <th>Pages</th>
                                <th style="width: 160px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($validations as $validation)
                                <tr>
                                    <td>{{ $validations->firstItem() + $loop->index }}</td>
                                    <td>{{ $validation->field }}</td>
                                    <td>{{ $validation->rule }}</td>
                                    <td>{{ $validation->field_rule }}</td>
                                    <td>{{ $validation->message }}</td>
                                    <td>{{ $validation->original_message ?: '-' }}</td>
                                    <td>{{ $validation->pages ?: '-' }}</td>
                                    <td class="text-nowrap">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-primary js-edit-validation"
                                            data-toggle="modal"
                                            data-target="#editValidationModal"
                                            data-id="{{ $validation->id }}"
                                            data-field="{{ $validation->field }}"
                                            data-rule="{{ $validation->rule }}"
                                            data-message="{{ $validation->message }}"
                                            data-original-message="{{ $validation->original_message }}"
                                            data-pages="{{ $validation->pages }}"
                                        >
                                            Edit
                                        </button>
                                        <form
                                            action="{{ route('validation-message.delete', $validation) }}"
                                            method="post"
                                            class="d-inline js-delete-validation-form"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">No validation messages found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($validations->hasPages())
                    <div class="mt-3">
                        {{ $validations->links('pagination::bootstrap-4') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="modal fade" id="createValidationModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form action="{{ route('validation-message.store') }}" method="post" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Create Validation Message</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="create_field">Field</label>
                        <input type="text" id="create_field" name="field" class="form-control" placeholder="customer_email" required>
                    </div>
                    <div class="form-group">
                        <label for="create_rule">Rule</label>
                        <input type="text" id="create_rule" name="rule" class="form-control" placeholder="required" required>
                    </div>
                    <div class="form-group">
                        <label for="create_message">Message</label>
                        <textarea id="create_message" name="message" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="create_original_message">Default Message (optional)</label>
                        <textarea id="create_original_message" name="original_message" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="form-group mb-0">
                        <label for="create_pages">Pages (optional)</label>
                        <input type="text" id="create_pages" name="pages" class="form-control" placeholder="checkout">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="editValidationModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form id="editValidationForm" method="post" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Edit Validation Message</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_field">Field</label>
                        <input type="text" id="edit_field" name="field" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_rule">Rule</label>
                        <input type="text" id="edit_rule" name="rule" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_message">Message</label>
                        <textarea id="edit_message" name="message" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit_original_message">Default Message (optional)</label>
                        <textarea id="edit_original_message" name="original_message" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="form-group mb-0">
                        <label for="edit_pages">Pages (optional)</label>
                        <input type="text" id="edit_pages" name="pages" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function () {
            $(document).on('click', '.js-edit-validation', function () {
                const button = $(this);
                const id = button.data('id');
                const action = @json(route('validation-message.update', ['validationMessage' => 'VALIDATION_ID']));

                $('#editValidationForm').attr('action', action.replace('VALIDATION_ID', String(id)));
                $('#edit_field').val(button.data('field'));
                $('#edit_rule').val(button.data('rule'));
                $('#edit_message').val(button.data('message'));
                $('#edit_original_message').val(button.data('original-message'));
                $('#edit_pages').val(button.data('pages'));
            });

            $(document).on('submit', '.js-delete-validation-form', function (event) {
                const confirmed = window.confirm('Delete this validation message?');
                if (!confirmed) {
                    event.preventDefault();
                }
            });
        });
    </script>
@endsection

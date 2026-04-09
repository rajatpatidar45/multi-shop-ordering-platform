@extends('admin.layout.app')

@section('content')
    <section class="section">
        <div class="wrapper p-4">
            <div class="container">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Mail Templates</h5>
                        <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#createTemplateModal">
                            Create Template
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>Type</th>
                                    <th>Subject</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($templates as $template)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $template->name }}</td>
                                        <td>{{ strtoupper($template->type) }}</td>
                                        <td>{{ $template->subject ?: '-' }}</td>
                                        <td>
                                            @if($template->is_active)
                                                <span class="badge badge-success">Active</span>
                                            @else
                                                <span class="badge badge-secondary">Inactive</span>
                                            @endif
                                        </td>
                                        <td class="d-flex" style="gap: 8px;">
                                            <a href="{{ route('admin.shop.mail-template.edit', [$shopRouteValue, $template]) }}"
                                               class="btn btn-sm btn-primary">Builder</a>
                                            <a href="{{ route('admin.shop.mail-template.preview', [$shopRouteValue, $template]) }}"
                                               class="btn btn-sm btn-outline-primary" target="_blank">Preview</a>
                                            <button type="button"
                                                    class="btn btn-sm btn-warning edit-template-btn"
                                                    data-toggle="modal"
                                                    data-target="#editTemplateModal"
                                                    data-id="{{ $template->id }}"
                                                    data-name="{{ $template->name }}"
                                                    data-type="{{ $template->type }}"
                                                    data-subject="{{ $template->subject }}"
                                                    data-is-active="{{ $template->is_active ? '1' : '0' }}">
                                                Edit
                                            </button>
                                            <form action="{{ route('admin.shop.mail-template.delete', [$shopRouteValue, $template]) }}"
                                                  method="post"
                                                  onsubmit="return confirm('Delete this template?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center">No templates found.</td>
                                    </tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">
                            <a href="{{ route('admin.shop.dashboard', $shopRouteValue) }}" class="btn btn-secondary">Back</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="modal fade" id="createTemplateModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form action="{{ route('admin.shop.mail-template.store', $shopRouteValue) }}" method="post" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Create Mail Template</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="create_name">Name</label>
                        <input type="text" id="create_name" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="create_type">Type</label>
                        <input type="text" id="create_type" name="type" class="form-control" value="general" required>
                        <small class="text-muted">Example: campaign, event, order_confirmed</small>
                    </div>
                    <div class="form-group">
                        <label for="create_subject">Subject</label>
                        <input type="text" id="create_subject" name="subject" class="form-control">
                    </div>
                    <div class="form-group mb-0">
                        <div class="custom-control custom-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" class="custom-control-input" id="create_is_active" name="is_active" value="1" checked>
                            <label class="custom-control-label" for="create_is_active">Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="editTemplateModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form id="editTemplateForm" method="post" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Edit Mail Template</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_name">Name</label>
                        <input type="text" id="edit_name" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_type">Type</label>
                        <input type="text" id="edit_type" name="type" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_subject">Subject</label>
                        <input type="text" id="edit_subject" name="subject" class="form-control">
                    </div>
                    <div class="form-group mb-0">
                        <div class="custom-control custom-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" class="custom-control-input" id="edit_is_active" name="is_active" value="1">
                            <label class="custom-control-label" for="edit_is_active">Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).on('click', '.edit-template-btn', function () {
            const id = $(this).data('id');
            const name = $(this).data('name');
            const type = $(this).data('type');
            const subject = $(this).data('subject');
            const isActive = String($(this).data('is-active')) === '1';

            $('#edit_name').val(name);
            $('#edit_type').val(type);
            $('#edit_subject').val(subject);
            $('#edit_is_active').prop('checked', isActive);

            const baseUrl = @json(route('admin.shop.mail-template.update', [$shopRouteValue, 'TEMPLATE_ID_PLACEHOLDER']));
            $('#editTemplateForm').attr('action', baseUrl.replace('TEMPLATE_ID_PLACEHOLDER', id));
        });
    </script>
@endsection

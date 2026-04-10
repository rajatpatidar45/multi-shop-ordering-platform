@extends('admin.layout.app')

@section('content')
    @php
        $templateTypeOptions = [
            'general' => 'General',
            'order_placed' => 'Order Placed',
            'order_status_pending' => 'Order Status Pending',
            'order_status_confirmed' => 'Order Status Confirmed',
            'order_status_processing' => 'Order Status Processing',
            'order_status_preparing' => 'Order Status Preparing',
            'order_status_ready' => 'Order Status Ready',
            'order_status_completed' => 'Order Status Completed',
            'order_status_cancelled' => 'Order Status Cancelled',
        ];
    @endphp
    <section class="section">
        <div class="wrapper p-4">
            <div class="container-fluid">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center position-relative">
                        <h5 class="card-title mb-0">Mail Templates</h5>
                        <button type="button" class="btn btn-primary btn-sm position-absolute right-20" data-toggle="modal" data-target="#createTemplateModal">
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
                                        <td>{{ ($templates->firstItem() ?? 1) + $loop->index }}</td>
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
                                            <a href="{{ route('admin.mail-template.edit', [$shopRouteValue, $template]) }}"
                                               class="btn btn-sm btn-primary">Builder</a>
                                            <a href="{{ route('admin.mail-template.preview', [$shopRouteValue, $template]) }}"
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
                                            <form action="{{ route('admin.mail-template.delete', [$shopRouteValue, $template]) }}"
                                                  method="post"
                                                  class="js-mail-template-delete-form"
                                                  data-template-name="{{ $template->name }}">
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

                        @if(method_exists($templates, 'hasPages') && $templates->hasPages())
                            <div class="d-flex justify-content-end mt-3">
                                {{ $templates->links('pagination::bootstrap-4') }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="modal fade template-modal" id="createTemplateModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog template-modal-dialog" role="document">
            <form action="{{ route('admin.mail-template.store', $shopRouteValue) }}" method="post" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Create Mail Template</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="create_name" class="template-field-label">Name</label>
                        <input type="text" id="create_name" name="name" class="form-control template-control" required>
                    </div>
                    <div class="form-group">
                        <label for="create_type" class="template-field-label">Type</label>
                        <select id="create_type" name="type" class="form-control template-control" required>
                            @foreach($templateTypeOptions as $optionValue => $optionLabel)
                                <option value="{{ $optionValue }}" {{ $optionValue === 'general' ? 'selected' : '' }}>{{ $optionLabel }}</option>
                            @endforeach
                        </select>
                        <small class="text-muted template-help">Select template type for mail triggering.</small>
                    </div>
                    <div class="form-group">
                        <label for="create_subject" class="template-field-label">Subject</label>
                        <input type="text" id="create_subject" name="subject" class="form-control template-control">
                    </div>
                    <div class="form-group mb-0 template-switch-row">
                        <div class="custom-control custom-switch mb-0">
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

    <div class="modal fade template-modal" id="editTemplateModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog template-modal-dialog" role="document">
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
                        <label for="edit_name" class="template-field-label">Name</label>
                        <input type="text" id="edit_name" name="name" class="form-control template-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_type" class="template-field-label">Type</label>
                        <select id="edit_type" name="type" class="form-control template-control" required>
                            @foreach($templateTypeOptions as $optionValue => $optionLabel)
                                <option value="{{ $optionValue }}">{{ $optionLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_subject" class="template-field-label">Subject</label>
                        <input type="text" id="edit_subject" name="subject" class="form-control template-control">
                    </div>
                    <div class="form-group mb-0 template-switch-row">
                        <div class="custom-control custom-switch mb-0">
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
    <style>
        .template-modal .modal-content {
            border-radius: 12px;
            border: 1px solid #d9dee6;
            overflow: hidden;
        }

        .template-modal-dialog {
            max-width: 640px;
        }

        .template-modal .modal-header {
            padding: 1rem 1.2rem;
            border-bottom: 1px solid #e4e8ef;
            align-items: center;
        }

        .template-modal .modal-title {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1f2937;
        }

        .template-modal .modal-body {
            padding: 1.2rem;
        }

        .template-modal .form-group {
            margin-bottom: 1rem;
        }

        .template-field-label {
            font-weight: 700;
            font-size: 1.05rem;
            color: #111827;
            margin-bottom: 0.4rem;
        }

        .template-control {
            min-height: 46px;
            border-radius: 10px;
            border: 1px solid #d6dce5;
            padding: 0.55rem 0.8rem;
        }

        .template-help {
            margin-top: 0.35rem;
            display: inline-block;
        }

        .template-switch-row {
            padding-top: 0.2rem;
            display: flex;
            justify-content: center;
        }

        .template-switch-row .custom-control {
            display: inline-flex;
            align-items: center;
        }

        .template-switch-row .custom-control-label {
            font-size: 1.05rem;
            font-weight: 600;
        }

        .template-modal .modal-footer {
            padding: 0.9rem 1.2rem;
            border-top: 1px solid #e4e8ef;
            justify-content: center;
            gap: 0.55rem;
        }

        .template-modal .modal-footer .btn {
            min-width: 90px;
        }
    </style>
    <script>
        function ensureTypeOption(selectElement, value) {
            if (!selectElement || !value) {
                return;
            }

            const hasOption = Array.from(selectElement.options).some((option) => option.value === value);
            if (!hasOption) {
                const option = document.createElement('option');
                option.value = value;
                option.text = value + ' (Custom)';
                selectElement.appendChild(option);
            }
        }

        $(document).on('click', '.edit-template-btn', function () {
            const id = $(this).data('id');
            const name = $(this).data('name');
            const type = $(this).data('type');
            const subject = $(this).data('subject');
            const isActive = String($(this).data('is-active')) === '1';

            $('#edit_name').val(name);
            const editTypeSelect = document.getElementById('edit_type');
            ensureTypeOption(editTypeSelect, type);
            $('#edit_type').val(type);
            $('#edit_subject').val(subject);
            $('#edit_is_active').prop('checked', isActive);

            const baseUrl = @json(route('admin.mail-template.update', [$shopRouteValue, 'TEMPLATE_ID_PLACEHOLDER']));
            $('#editTemplateForm').attr('action', baseUrl.replace('TEMPLATE_ID_PLACEHOLDER', id));
        });

        $(document).on('submit', '.js-mail-template-delete-form', function (event) {
            event.preventDefault();

            const form = this;
            const templateName = $(form).data('template-name') || 'this template';

            Swal.fire({
                title: 'Delete template?',
                text: `Are you sure you want to delete "${templateName}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete',
                cancelButtonText: 'Cancel',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    </script>
@endsection

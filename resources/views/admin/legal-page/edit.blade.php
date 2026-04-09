@extends('admin.layout.app')

@section('content')
    @php
        use App\Models\ShopLegalPage;
        $sections = !empty($sections) ? $sections : [['heading' => '', 'content' => '']];
    @endphp

    <section class="section">
        <div class="wrapper p-4">
            <div class="container-fluid px-0">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Edit {{ ShopLegalPage::labelForType($legalPage->type) }}</h5>
                        <!-- <div class="justify-content-end d-flex">
                            <a href="{{ $backRoute }}" class="btn btn-secondary">Go Back</a>
                        </div> -->

                    </div>
                    <div class="card-body">
                        <form action="{{ $formAction }}" method="post">
                            @csrf
                            <div class="row justify-content-center">
                                <div class="col-sm-12 col-lg-12">
                                    <div class="d-flex align-items-end">
                                        <div class="form-group w-75 mr-4">
                                            <label for="title">Title</label>
                                            <input type="text" id="title" name="title" class="form-control @error('title') is-invalid @enderror"
                                                value="{{ old('title', $legalPage->title) }}">
                                            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="form-group d-flex justify-content-center align-items-center mb-4">
                                            <label class="mb-0 mr-2" for="legalPageActiveSwitch">Active</label>
                                            <div class="custom-control custom-switch">
                                                <input type="hidden" name="is_active" value="0">
                                                <input type="checkbox" class="custom-control-input" id="legalPageActiveSwitch" name="is_active" value="1"
                                                    {{ old('is_active', $legalPage->is_active) ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="legalPageActiveSwitch"></label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h5 class="mb-0">Sections</h5>
                                        <button type="button" class="btn btn-primary btn-sm" id="add-legal-section">Add Section</button>
                                    </div>

                                    <div id="legal-sections-wrapper">
                                        @foreach($sections as $index => $section)
                                            <div class="card mb-3 legal-section-card" data-index="{{ $index }}">
                                                <div class="card-header d-flex justify-content-between align-items-center position-relative" >
                                                    <strong>Section {{ $index + 1 }}</strong>
                                                    <button type="button" class="btn btn-danger btn-sm remove-legal-section position-absolute" style="right: 22px;">Remove</button>
                                                </div>
                                                <div class="card-body">
                                                    <div class="form-group">
                                                        <label>Heading</label>
                                                        <input type="text" class="form-control @error("sections.$index.heading") is-invalid @enderror"
                                                            name="sections[{{ $index }}][heading]"
                                                            value="{{ old("sections.$index.heading", $section['heading'] ?? '') }}">
                                                        @error("sections.$index.heading")<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                    </div>
                                                    <div class="form-group mb-0">
                                                        <label>Content</label>
                                                        <textarea class="form-control ckeditor-field @error("sections.$index.content") is-invalid @enderror"
                                                            name="sections[{{ $index }}][content]" rows="5">{{ old("sections.$index.content", $section['content'] ?? '') }}</textarea>
                                                        @error("sections.$index.content")<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    @error('sections')<div class="text-danger mb-3">{{ $message }}</div>@enderror

                                    <div class="text-center mt-4">
                                        <button type="submit" class="btn btn-primary mx-2">Save Legal Page</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
    <script>
        $(document).ready(function () {
            const wrapper = $('#legal-sections-wrapper');
            const editors = new Map();

            function initEditor(element) {
                if (!element || editors.has(element)) {
                    return;
                }

                ClassicEditor
                    .create(element, {
                        toolbar: [
                            'heading',
                            '|',
                            'bold',
                            'italic',
                            'bulletedList',
                            'numberedList',
                            '|',
                            'link',
                            'undo',
                            'redo',
                        ],
                    })
                    .then(function (editor) {
                        editors.set(element, editor);
                    })
                    .catch(function (error) {
                        console.error(error);
                    });
            }

            function destroyEditor(element) {
                if (!element || !editors.has(element)) {
                    return Promise.resolve();
                }

                const editor = editors.get(element);
                editors.delete(element);

                return editor.destroy();
            }

            function sectionTemplate(index) {
                return `
                    <div class="card mb-3 legal-section-card" data-index="${index}">
                        <div class="card-header d-flex justify-content-between position-relative align-items-center">
                            <strong>Section ${index + 1}</strong>
                            <button type="button" class="btn btn-danger btn-sm remove-legal-section position-absolute" style="right: 22px;">Remove</button>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label>Heading</label>
                                <input type="text" class="form-control" name="sections[${index}][heading]">
                            </div>
                            <div class="form-group mb-0">
                                <label>Content</label>
                                <textarea class="form-control ckeditor-field" name="sections[${index}][content]" rows="5"></textarea>
                            </div>
                        </div>
                    </div>
                `;
            }

            function refreshLabels() {
                wrapper.find('.legal-section-card').each(function(index) {
                    $(this).attr('data-index', index);
                    $(this).find('.card-header strong').text(`Section ${index + 1}`);
                    $(this).find('input, textarea').each(function() {
                        const name = $(this).attr('name');
                        $(this).attr('name', name.replace(/sections\[\d+\]/, `sections[${index}]`));
                    });
                });
            }

            $('#add-legal-section').on('click', function () {
                const sectionHtml = $(sectionTemplate(wrapper.find('.legal-section-card').length));
                wrapper.append(sectionHtml);
                initEditor(sectionHtml.find('.ckeditor-field').get(0));
            });

            $(document).on('click', '.remove-legal-section', function () {
                if (wrapper.find('.legal-section-card').length === 1) {
                    return;
                }

                const card = $(this).closest('.legal-section-card');
                const textarea = card.find('.ckeditor-field').get(0);

                destroyEditor(textarea).finally(function () {
                    card.remove();
                    refreshLabels();
                });
            });

            wrapper.find('.ckeditor-field').each(function () {
                initEditor(this);
            });

            $('form').on('submit', function () {
                editors.forEach(function (editor) {
                    editor.updateSourceElement();
                });
            });
        });
    </script>
@endsection

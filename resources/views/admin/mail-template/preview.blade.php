@extends('admin.layout.app')

@section('content')
    <section class="section">
        <div class="wrapper p-4">
            <div class="container-fluid">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center position-relative">
                        <h5 class="card-title mb-0">Preview: {{ $template->name }}</h5>
                        <button class="btn btn-secondary btn-sm position-absolute right-20" onclick="window.close()">Close</button>
                    </div>
                    <div class="card-body p-0">
                        <iframe
                            id="mailTemplatePreviewFrame"
                            title="mail-template-preview"
                            style="width: 100%; min-height: 80vh; border: 0;"
                            srcdoc="">
                        </iframe>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <script>
        (function () {
            const frame = document.getElementById('mailTemplatePreviewFrame');
            if (!frame) {
                return;
            }

            frame.srcdoc = @json($content);
        })();
    </script>
@endsection

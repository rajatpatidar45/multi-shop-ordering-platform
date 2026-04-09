@extends('admin.layout.app')

@push('page-styles')
    <link rel="stylesheet" href="https://unpkg.com/grapesjs/dist/css/grapes.min.css">
    <style>
        .mail-builder-shell {
            height: calc(100vh - 240px);
            min-height: 620px;
            border: 1px solid #dbe3ee;
            border-radius: 8px;
            overflow: hidden;
            background: #fff;
        }

        #gjs {
            height: 100%;
        }
    </style>
@endpush

@section('content')
    <section class="section">
        <div class="wrapper p-4">
            <div class="container-fluid">
                <div class="card mb-3">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-1">{{ $template->name }}</h5>
                            <div class="text-muted">Type: {{ strtoupper($template->type) }} @if($template->subject) | Subject: {{ $template->subject }} @endif</div>
                        </div>
                        <div class="d-flex" style="gap: 8px;">
                            <a href="{{ route('admin.shop.mail-template.index', $shopRouteValue) }}" class="btn btn-secondary">Back</a>
                            <button type="button" id="saveBuilderBtn" class="btn btn-primary">Save</button>
                        </div>
                    </div>
                </div>

                <div class="mail-builder-shell">
                    <div id="gjs"></div>
                </div>
            </div>
        </div>
    </section>

    <form id="builderSaveForm" action="{{ route('admin.shop.mail-template.update-builder', [$shopRouteValue, $template]) }}" method="post" class="d-none">
        @csrf
        <input type="hidden" name="gp_data" id="gp_data">
        <input type="hidden" name="content" id="content">
        <input type="hidden" name="html_content" id="html_content">
    </form>
@endsection

@section('scripts')
    <script src="https://unpkg.com/grapesjs"></script>
    <script src="https://unpkg.com/grapesjs-mjml"></script>
    <script src="https://unpkg.com/grapesjs-custom-code"></script>
    <script src="https://unpkg.com/grapesjs-plugin-export"></script>
    <script>
        const defaultMjml = '<mjml><mj-body><mj-section><mj-column><mj-text>Start here</mj-text></mj-column></mj-section></mj-body></mjml>';

        let projectData = {};
        try {
            projectData = JSON.parse(@json($projectData ?: '{}'));
        } catch (error) {
            projectData = {};
        }

        if (!projectData || Object.keys(projectData).length === 0) {
            projectData = {
                pages: [{
                    name: 'Page 1',
                    component: @json($template->content ?: '<mjml><mj-body><mj-section><mj-column><mj-text>Start here</mj-text></mj-column></mj-section></mj-body></mjml>'),
                }],
            };
        }

        const editor = grapesjs.init({
            container: '#gjs',
            plugins: ['grapesjs-mjml', 'grapesjs-custom-code', 'grapesjs-plugin-export'],
            storageManager: false,
            projectData: projectData,
            height: '100%',
            canvas: {
                styles: ['{{ asset('assets/admin/css/adminlte.min.css') }}'],
            },
        });

        document.getElementById('saveBuilderBtn').addEventListener('click', function () {
            const selectedPage = editor.Pages.getSelected();
            const selectedComponent = selectedPage ? selectedPage.getMainComponent() : null;
            const mjmlMarkup = editor.getHtml({ component: selectedComponent }) || defaultMjml;

            let htmlOutput = '';
            try {
                const result = editor.runCommand('mjml-code-to-html');
                htmlOutput = result && result.html ? result.html : '';
            } catch (error) {
                htmlOutput = '';
            }

            document.getElementById('gp_data').value = JSON.stringify(editor.getProjectData());
            document.getElementById('content').value = mjmlMarkup;
            document.getElementById('html_content').value = htmlOutput || '<html><body>' + mjmlMarkup + '</body></html>';
            document.getElementById('builderSaveForm').submit();
        });
    </script>
@endsection


<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Mail Template Builder</title>
    <link rel="stylesheet" href="https://unpkg.com/grapesjs/dist/css/grapes.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        html,
        body {
            margin: 0;
            height: 100%;
            overflow: hidden;
            background: #f1f3f5;
            font-family: Arial, sans-serif;
        }

        #gjs {
            height: 100vh;
        }

        #loader {
            display: none;
        }

        #loader.loading {
            display: block;
            position: fixed;
            z-index: 99999;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.55);
        }

        #loader.loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 42px;
            height: 42px;
            margin-top: -21px;
            margin-left: -21px;
            border-radius: 50%;
            border: 3px solid #fff;
            border-top-color: transparent;
            animation: spin 0.7s linear infinite;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .builder-toast {
            position: fixed;
            top: 14px;
            left: 14px;
            z-index: 100000;
            border-radius: 6px;
            padding: 8px 12px;
            font-size: 13px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.25);
            background: #111827;
            color: #fff;
        }

        .builder-toast--error {
            background: #b91c1c;
        }

        .builder-toast--success {
            background: #065f46;
        }
    </style>
</head>
<body>
<div id="loader"></div>

@if(session('success'))
    <div class="builder-toast builder-toast--success">{{ session('success') }}</div>
@endif

<div id="gjs"></div>

<script src="https://cdn.jsdelivr.net/npm/grapesjs@0.22.2"></script>
<script src="https://unpkg.com/grapesjs-mjml"></script>
<script src="https://unpkg.com/grapesjs-custom-code"></script>
<script src="https://unpkg.com/grapesjs-plugin-export"></script>
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const routes = {
        back: @json(route('admin.mail-template.index', $shopRouteValue)),
        gpData: @json(route('admin.mail-template.gp-data', [$shopRouteValue, $template])),
        save: @json(route('admin.mail-template.update-builder', [$shopRouteValue, $template])),
        upload: @json(route('admin.mail-template.upload', [$shopRouteValue, $template])),
        images: @json(route('admin.mail-template.images', [$shopRouteValue, $template])),
    };

    const defaultMjml = '<mjml><mj-body><mj-section><mj-column><mj-text>Start here</mj-text></mj-column></mj-section></mj-body></mjml>';

    function showLoading() {
        document.getElementById('loader').classList.add('loading');
    }

    function hideLoading() {
        document.getElementById('loader').classList.remove('loading');
    }

    function showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = 'builder-toast ' + (type === 'error' ? 'builder-toast--error' : 'builder-toast--success');
        toast.textContent = message;
        document.body.appendChild(toast);

        setTimeout(() => {
            toast.remove();
        }, 2800);
    }

    function parseProjectData(rawValue) {
        if (rawValue && typeof rawValue === 'object' && !Array.isArray(rawValue)) {
            return rawValue;
        }

        if (typeof rawValue === 'string' && rawValue.trim() !== '') {
            try {
                const parsed = JSON.parse(rawValue);
                if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
                    return parsed;
                }
            } catch (error) {
                return {};
            }
        }

        return {};
    }

    function ensureDefaultPage(projectData) {
        if (!projectData.pages || !Array.isArray(projectData.pages) || projectData.pages.length === 0) {
            projectData.pages = [{
                name: 'Page 1',
                component: @json($template->content ?: '<mjml><mj-body><mj-section><mj-column><mj-text>Start here</mj-text></mj-column></mj-section></mj-body></mjml>'),
            }];
        }

        return projectData;
    }

    async function fetchProjectData() {
        try {
            const response = await fetch(routes.gpData, {
                headers: {
                    'Accept': 'application/json',
                },
            });

            if (!response.ok) {
                throw new Error('Failed to load project data');
            }

            const data = await response.json();
            return ensureDefaultPage(parseProjectData(data));
        } catch (error) {
            const fallbackData = parseProjectData(@json($projectData ?: '{}'));
            return ensureDefaultPage(fallbackData);
        }
    }

    async function saveProject(editor) {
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

        const body = new FormData();
        body.append('gp_data', JSON.stringify(editor.getProjectData()));
        body.append('content', mjmlMarkup);
        body.append('html_content', htmlOutput || '<html><body>' + mjmlMarkup + '</body></html>');
        body.append('_token', csrfToken);

        showLoading();

        try {
            const response = await fetch(routes.save, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body,
            });

            const result = await response.json();
            if (!response.ok || result.status === false) {
                throw new Error(result.message || 'Unable to save template.');
            }

            showToast(result.message || 'Template saved successfully.');
        } catch (error) {
            showToast(error.message || 'Unable to save template.', 'error');
        } finally {
            hideLoading();
        }
    }

    async function uploadImagesToServer(files, editor) {
        const body = new FormData();
        for (let index = 0; index < files.length; index += 1) {
            body.append('images[]', files[index]);
        }
        body.append('_token', csrfToken);

        showLoading();

        try {
            const response = await fetch(routes.upload, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body,
            });

            const result = await response.json();
            if (!response.ok || result.status === false) {
                throw new Error(result.message || 'Upload failed.');
            }

            if (Array.isArray(result.images) && result.images.length) {
                editor.AssetManager.add(result.images);
            }

            showToast(result.message || 'Images uploaded successfully.');
        } catch (error) {
            showToast(error.message || 'Upload failed.', 'error');
        } finally {
            hideLoading();
        }
    }

    async function loadImages(editor) {
        try {
            const response = await fetch(routes.images, {
                headers: {
                    'Accept': 'application/json',
                },
            });

            if (!response.ok) {
                return;
            }

            const result = await response.json();
            if (Array.isArray(result.images) && result.images.length) {
                editor.AssetManager.add(result.images);
            }
        } catch (error) {
            // ignore image preload failure
        }
    }

    function addCustomToolbarButtons(editor) {
        editor.Commands.add('builder-back', {
            run() {
                window.location.href = routes.back;
            },
        });

        editor.Commands.add('builder-save', {
            run() {
                saveProject(editor);
            },
        });

        editor.Commands.add('builder-reset', {
            run(ed) {
                if (!window.confirm('Do you want to reset the template?')) {
                    return;
                }

                ed.loadProjectData({
                    pages: [{
                        name: 'Page 1',
                        component: defaultMjml,
                    }],
                });
            },
        });

        const optionsPanel = editor.Panels.getPanel('options');
        if (!optionsPanel) {
            return;
        }

        const buttons = optionsPanel.get('buttons');

        const findById = (id) => buttons.find((button) => button.get('id') === id);
        const ensureButton = (config) => {
            const existing = findById(config.id);
            if (existing) {
                return existing;
            }

            buttons.add(config);
            return findById(config.id);
        };

        const backButton = ensureButton({
            id: 'builder-back',
            command: 'builder-back',
            className: 'fa fa-arrow-left',
            attributes: { title: 'Back' },
        });

        const resetButton = ensureButton({
            id: 'builder-reset',
            command: 'builder-reset',
            className: 'fa fa-rotate-left',
            attributes: { title: 'Reset' },
        });

        const saveButton = ensureButton({
            id: 'builder-save',
            command: 'builder-save',
            className: 'fa fa-save',
            attributes: { title: 'Save' },
        });

        const reorderButtons = () => {
            const allButtons = buttons.models.slice();
            const customIds = new Set(['builder-back', 'builder-reset', 'builder-save']);
            const defaultButtons = allButtons.filter((button) => !customIds.has(button.get('id')));

            const downloadIndex = defaultButtons.findIndex((button) => {
                const className = String(button.get('className') || '').toLowerCase();
                return className.includes('download');
            });

            const saveInsertIndex = downloadIndex >= 0 ? downloadIndex : defaultButtons.length;
            defaultButtons.splice(saveInsertIndex, 0, saveButton);

            const finalOrder = [backButton, resetButton, ...defaultButtons].filter(Boolean);
            buttons.reset(finalOrder);
        };

        // GrapesJS and plugins can inject buttons after init; enforce final order once loaded.
        editor.on('load', () => {
            reorderButtons();
            setTimeout(reorderButtons, 50);
        });
    }

    (async function initBuilder() {
        const projectData = await fetchProjectData();

        const editor = grapesjs.init({
            container: '#gjs',
            plugins: ['grapesjs-mjml', 'grapesjs-custom-code', 'grapesjs-plugin-export'],
            projectData,
            storageManager: false,
            height: '100vh',
            assetManager: {
                uploadFile(event) {
                    const files = event.dataTransfer ? event.dataTransfer.files : event.target.files;
                    if (!files || !files.length) {
                        return;
                    }

                    uploadImagesToServer(files, editor);
                },
            },
        });

        addCustomToolbarButtons(editor);
        loadImages(editor);
    })();
</script>
</body>
</html>
